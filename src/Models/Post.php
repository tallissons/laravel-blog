<?php

namespace Geremp\Blog\Models;

use Geremp\Blog\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_API = 'api';

    protected $guarded = ['id'];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('blog.table_prefix', 'blog_').'posts';
    }

    protected static function booted(): void
    {
        static::creating(function (Post $post) {
            $post->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, config('blog.table_prefix', 'blog_').'post_tag');
    }

    public function apiToken(): BelongsTo
    {
        return $this->belongsTo(ApiToken::class);
    }

    /** Publicado e com data de publicação já alcançada. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', self::PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isVisible(): bool
    {
        return $this->status === self::PUBLISHED && $this->published_at && $this->published_at->lte(now());
    }

    /** draft | scheduled | published */
    public function state(): string
    {
        if ($this->status !== self::PUBLISHED) {
            return 'draft';
        }

        return $this->published_at && $this->published_at->isFuture() ? 'scheduled' : 'published';
    }

    public function stateLabel(): string
    {
        return ['draft' => 'Rascunho', 'scheduled' => 'Agendado', 'published' => 'Publicado'][$this->state()];
    }

    public function html(): string
    {
        return Markdown::toHtml($this->content);
    }

    public function readingMinutes(): int
    {
        $words = count(preg_split('/\s+/u', trim(strip_tags(Markdown::toHtml($this->content))), -1, PREG_SPLIT_NO_EMPTY));

        return max(1, (int) ceil($words / 200));
    }

    public function summary(): string
    {
        if ($this->excerpt) {
            return $this->excerpt;
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(Markdown::toHtml($this->content)))), 160);
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: $this->summary();
    }

    public function url(): string
    {
        return route('blog.show', $this);
    }

    public function canonical(): string
    {
        return $this->canonical_url ?: $this->url();
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        if (Str::startsWith($this->cover_image, ['http://', 'https://'])) {
            return $this->cover_image;
        }

        return Storage::disk(config('blog.media.disk'))->url($this->cover_image);
    }

    public function author(): ?string
    {
        return $this->author_name ?: config('blog.default_author');
    }
}
