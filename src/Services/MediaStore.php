<?php

namespace Geremp\Blog\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Guarda imagens do blog no disco configurado (upload ou download por URL). */
class MediaStore
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
    ];

    public function storeUpload(UploadedFile $file): string
    {
        $ext = self::TYPES[$file->getMimeType()] ?? null;

        if (! $ext) {
            throw ValidationException::withMessages(['file' => 'Envie uma imagem JPG, PNG, WebP, GIF ou AVIF.']);
        }

        if ($file->getSize() > $this->maxBytes()) {
            throw ValidationException::withMessages(['file' => 'Imagem maior que o limite de '.config('blog.media.max_kb').' KB.']);
        }

        return $this->put(file_get_contents($file->getRealPath()), $ext);
    }

    /** Baixa uma imagem pública. Endereços internos (localhost, rede privada) são recusados. */
    public function storeFromUrl(string $url): string
    {
        $this->assertPublicUrl($url);

        $response = Http::timeout(15)->withOptions(['allow_redirects' => false])->get($url);

        if (! $response->successful()) {
            throw ValidationException::withMessages(['url' => 'Não foi possível baixar a imagem (HTTP '.$response->status().').']);
        }

        $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        $ext = self::TYPES[$mime] ?? null;

        if (! $ext) {
            throw ValidationException::withMessages(['url' => 'O endereço não devolveu uma imagem suportada.']);
        }

        $body = $response->body();

        if (strlen($body) > $this->maxBytes()) {
            throw ValidationException::withMessages(['url' => 'Imagem maior que o limite de '.config('blog.media.max_kb').' KB.']);
        }

        return $this->put($body, $ext);
    }

    public function url(string $path): string
    {
        return Storage::disk(config('blog.media.disk'))->url($path);
    }

    private function put(string $contents, string $ext): string
    {
        $path = trim(config('blog.media.directory', 'blog'), '/').'/'.now()->format('Y/m').'/'.Str::random(32).'.'.$ext;

        Storage::disk(config('blog.media.disk'))->put($path, $contents, 'public');

        return $path;
    }

    private function maxBytes(): int
    {
        return (int) config('blog.media.max_kb', 5120) * 1024;
    }

    private function assertPublicUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw ValidationException::withMessages(['url' => 'Informe uma URL http ou https.']);
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            throw ValidationException::withMessages(['url' => 'Não foi possível resolver o endereço da imagem.']);
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw ValidationException::withMessages(['url' => 'Endereço de imagem não permitido.']);
            }
        }
    }
}
