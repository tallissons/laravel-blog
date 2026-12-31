<?php

namespace Geremp\Blog\Http\Controllers;

use Geremp\Blog\Models\Category;
use Geremp\Blog\Models\Post;
use Illuminate\Routing\Controller;

class FeedController extends Controller
{
    public function rss()
    {
        $posts = Post::visible()->with('category')->latest('published_at')->limit(30)->get();

        return response()
            ->view('blog::xml.rss', compact('posts'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function sitemap()
    {
        $posts = Post::visible()->latest('published_at')->get(['id', 'slug', 'updated_at', 'published_at', 'canonical_url']);
        $categories = Category::whereHas('posts', fn ($q) => $q->visible())->get();

        return response()
            ->view('blog::xml.sitemap', compact('posts', 'categories'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
