<?php

namespace Geremp\Blog\Http\Controllers\Api;

use Geremp\Blog\Models\Category;
use Geremp\Blog\Models\Tag;
use Illuminate\Routing\Controller;

class TaxonomyController extends Controller
{
    public function categories()
    {
        return ['data' => Category::orderBy('name')->get(['name', 'slug', 'description'])];
    }

    public function tags()
    {
        return ['data' => Tag::withCount('posts')->orderByDesc('posts_count')->orderBy('name')->get()
            ->map(fn ($t) => ['name' => $t->name, 'slug' => $t->slug, 'posts' => $t->posts_count])];
    }
}
