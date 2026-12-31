<?php

namespace Geremp\Blog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \Geremp\Blog\Models\Post */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'title' => $this->title,
            'slug' => $this->slug,
            'state' => $this->state(),
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'excerpt' => $this->excerpt,
            'content' => $this->when($request->routeIs('blog.api.posts.show', 'blog.api.posts.store', 'blog.api.posts.update'), $this->content),
            'cover_image' => $this->cover_image,
            'cover_url' => $this->coverUrl(),
            'cover_alt' => $this->cover_alt,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'canonical_url' => $this->canonical_url,
            'author_name' => $this->author_name,
            'category' => $this->category?->only('name', 'slug'),
            'tags' => $this->tags->map->only('name', 'slug')->values(),
            'source' => $this->source,
            'url' => $this->url(),
            'review_url' => route('blog.admin.posts.edit', ['post' => $this->id]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
