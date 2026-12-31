<?php

namespace Geremp\Blog\Services;

use Geremp\Blog\Models\Category;
use Geremp\Blog\Models\Post;
use Geremp\Blog\Models\Tag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Único caminho de gravação de posts: o painel e a API passam por aqui,
 * com as mesmas regras de validação, slug, agendamento, categoria e tags.
 */
class PostWriter
{
    /** Avisos da última gravação (slug trocado, título parecido...). */
    public array $warnings = [];

    public function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => [$required, 'string'],
            'cover_image' => ['nullable', 'string', 'max:255'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,published,scheduled'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url', 'max:255'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    public function validate(array $input, bool $partial = false): array
    {
        if (isset($input['tags']) && is_string($input['tags'])) {
            $input['tags'] = array_values(array_filter(array_map('trim', explode(',', $input['tags']))));
        }

        $data = Validator::make($input, $this->rules($partial), [], [
            'title' => 'título', 'content' => 'conteúdo', 'excerpt' => 'resumo',
            'published_at' => 'data de publicação', 'category' => 'categoria',
        ])->validate();

        if (($data['status'] ?? null) === 'scheduled') {
            if (empty($data['published_at']) || Carbon::parse($data['published_at'])->isPast()) {
                throw ValidationException::withMessages([
                    'published_at' => 'Para agendar, informe uma data de publicação no futuro.',
                ]);
            }
        }

        return $data;
    }

    /**
     * Grava os dados já validados. Em $post existente, só os campos presentes mudam.
     *
     * @param  array{source?:string, api_token_id?:int|null, idempotency_key?:string|null, create_categories?:bool}  $context
     */
    public function save(array $data, ?Post $post = null, array $context = []): Post
    {
        $this->warnings = [];
        $post ??= new Post([
            'status' => Post::DRAFT,
            'source' => $context['source'] ?? Post::SOURCE_ADMIN,
            'api_token_id' => $context['api_token_id'] ?? null,
            'idempotency_key' => $context['idempotency_key'] ?? null,
        ]);

        $simple = ['title', 'excerpt', 'content', 'cover_image', 'cover_alt', 'meta_title',
            'meta_description', 'canonical_url', 'author_name'];

        foreach ($simple as $field) {
            if (array_key_exists($field, $data)) {
                $post->{$field} = $data[$field];
            }
        }

        if (array_key_exists('slug', $data) || ! $post->exists) {
            $post->slug = $this->uniqueSlug(($data['slug'] ?? null) ?: $post->title, $post);
        }

        $this->applyStatus($post, $data);

        if (array_key_exists('category', $data)) {
            $post->category_id = $this->resolveCategory($data['category'], $context['create_categories'] ?? true)?->id;
        }

        if ($post->meta_title && mb_strlen($post->meta_title) > 60) {
            $this->warnings[] = 'O título de SEO tem mais de 60 caracteres e pode aparecer cortado no Google.';
        }

        DB::transaction(function () use ($post, $data) {
            $post->save();

            if (array_key_exists('tags', $data)) {
                $post->tags()->sync($this->resolveTags($data['tags'] ?? []));
            }
        });

        $this->warnSimilar($post);

        return $post->load('category', 'tags');
    }

    private function applyStatus(Post $post, array $data): void
    {
        $status = $data['status'] ?? null;

        if (array_key_exists('published_at', $data)) {
            $post->published_at = $data['published_at'] ? Carbon::parse($data['published_at']) : null;
        }

        if ($status === null) {
            return;
        }

        if ($status === 'draft') {
            $post->status = Post::DRAFT;

            return;
        }

        $post->status = Post::PUBLISHED;
        $post->published_at ??= now();
    }

    public function uniqueSlug(string $source, ?Post $ignore = null): string
    {
        $base = Str::slug($source) ?: 'post';
        $base = Str::limit($base, 240, '');
        $slug = $base;
        $i = 2;

        while (Post::where('slug', $slug)->when($ignore?->exists, fn ($q) => $q->whereKeyNot($ignore->getKey()))->exists()) {
            $slug = $base.'-'.$i++;
        }

        if ($slug !== $base) {
            $this->warnings[] = "Já existia um post com o endereço \"{$base}\"; este ficou como \"{$slug}\".";
        }

        return $slug;
    }

    private function resolveCategory(?string $value, bool $create): ?Category
    {
        if (blank($value)) {
            return null;
        }

        $slug = Str::slug($value);
        $category = Category::where('slug', $slug)->first();

        if ($category) {
            return $category;
        }

        if (! $create) {
            $existing = Category::orderBy('name')->pluck('name')->implode(', ');

            throw ValidationException::withMessages([
                'category' => 'Categoria inexistente. Use uma destas: '.($existing ?: '(nenhuma cadastrada; crie pelo painel)').'.',
            ]);
        }

        return Category::create(['name' => trim($value), 'slug' => $slug]);
    }

    private function resolveTags(array $names): array
    {
        $ids = [];

        foreach ($names as $name) {
            $slug = Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $ids[] = Tag::firstOrCreate(['slug' => $slug], ['name' => trim($name)])->id;
        }

        return array_unique($ids);
    }

    private function warnSimilar(Post $post): void
    {
        $words = collect(explode('-', $post->slug))->filter(fn ($w) => mb_strlen($w) > 3)->take(4);

        if ($words->count() < 2) {
            return;
        }

        $similar = Post::whereKeyNot($post->getKey())
            ->where(function ($q) use ($words) {
                foreach ($words as $w) {
                    $q->where('slug', 'like', '%'.$w.'%');
                }
            })
            ->limit(3)
            ->pluck('title');

        foreach ($similar as $title) {
            $this->warnings[] = "Existe um post com assunto parecido: \"{$title}\".";
        }
    }
}
