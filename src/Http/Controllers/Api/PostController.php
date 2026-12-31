<?php

namespace Geremp\Blog\Http\Controllers\Api;

use Geremp\Blog\Events\DraftCreatedViaApi;
use Geremp\Blog\Http\Resources\PostResource;
use Geremp\Blog\Models\ApiToken;
use Geremp\Blog\Models\Post;
use Geremp\Blog\Services\MediaStore;
use Geremp\Blog\Services\PostWriter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $state = $request->query('state');

        $posts = Post::with('category', 'tags')
            ->when($state === 'draft', fn ($q) => $q->where('status', Post::DRAFT))
            ->when($state === 'scheduled', fn ($q) => $q->where('status', Post::PUBLISHED)->where('published_at', '>', now()))
            ->when($state === 'published', fn ($q) => $q->visible())
            ->when($request->query('q'), fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->latest('updated_at')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return PostResource::collection($posts);
    }

    public function show(Post $post)
    {
        return new PostResource($post->load('category', 'tags'));
    }

    public function store(Request $request, PostWriter $writer, MediaStore $media)
    {
        $token = $this->token($request);
        $key = $request->header('Idempotency-Key');

        if ($key && $existing = Post::where('api_token_id', $token->id)->where('idempotency_key', $key)->first()) {
            return (new PostResource($existing->load('category', 'tags')))
                ->additional(['warnings' => ['Já existia um post com esta Idempotency-Key; nada foi criado.']])
                ->response()->setStatusCode(200);
        }

        $data = $this->input($request, $writer, $media, false);
        $data['status'] ??= 'draft';
        $this->authorizePublish($token, $data);

        $post = $writer->save($data, null, [
            'source' => Post::SOURCE_API,
            'api_token_id' => $token->id,
            'idempotency_key' => $key ? mb_substr($key, 0, 255) : null,
            'create_categories' => (bool) config('blog.api.create_categories'),
        ]);

        if ($post->status === Post::DRAFT) {
            DraftCreatedViaApi::dispatch($post);
        }

        return (new PostResource($post))
            ->additional(['warnings' => $writer->warnings])
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, Post $post, PostWriter $writer, MediaStore $media)
    {
        $token = $this->token($request);
        $data = $this->input($request, $writer, $media, true);

        // Sem permissão de publicar, o token não mexe em post já publicado ou agendado.
        if (! $token->can_publish && $post->status === Post::PUBLISHED) {
            abort(response()->json(['message' => 'Este token só edita rascunhos; o post já foi publicado ou agendado.'], 403));
        }

        $this->authorizePublish($token, $data);

        $writer->save($data, $post, ['create_categories' => (bool) config('blog.api.create_categories')]);

        return (new PostResource($post))->additional(['warnings' => $writer->warnings]);
    }

    public function destroy(Request $request, Post $post)
    {
        if (! $this->token($request)->can_publish && $post->status === Post::PUBLISHED) {
            return response()->json(['message' => 'Este token só exclui rascunhos.'], 403);
        }

        $post->delete();

        return response()->noContent();
    }

    private function token(Request $request): ApiToken
    {
        return $request->attributes->get('blog_token');
    }

    private function authorizePublish(ApiToken $token, array $data): void
    {
        $status = $data['status'] ?? null;

        if (in_array($status, ['published', 'scheduled'], true) && ! $token->can_publish) {
            abort(response()->json([
                'message' => 'Este token só cria rascunhos. Envie status "draft" (ou omita) e publique pelo painel, '
                    .'ou crie um token com: php artisan blog:token "nome" --publicar',
            ], 403));
        }
    }

    private function input(Request $request, PostWriter $writer, MediaStore $media, bool $partial): array
    {
        $input = $request->all();
        $coverUrl = $input['cover_url'] ?? null;
        unset($input['cover_url']);

        if ($coverUrl !== null && ! is_string($coverUrl)) {
            throw ValidationException::withMessages(['cover_url' => 'cover_url deve ser uma URL.']);
        }

        $data = $writer->validate($input, $partial);

        // cover_url: baixa a imagem (só depois de validar o resto, para não sobrar arquivo órfão).
        if ($coverUrl) {
            try {
                $data['cover_image'] = $media->storeFromUrl($coverUrl);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['cover_url' => $e->errors()['url'] ?? $e->getMessage()]);
            }
        }

        return $data;
    }
}
