<?php

namespace Geremp\Blog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $guarded = ['id'];

    public function getTable(): string
    {
        return config('blog.table_prefix', 'blog_').'tags';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, config('blog.table_prefix', 'blog_').'post_tag');
    }
}
