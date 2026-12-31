<?php

namespace Geremp\Blog\Http\Controllers;

use Geremp\Blog\Models\Category;
use Geremp\Blog\Models\Post;
use Geremp\Blog\Models\Tag;
use Illuminate\Routing\Controller;

class BlogController extends Controller
{
    public function index()
    {
        return view('blog::public.index', [
            'posts' => $this->listing(Post::query()),
            'heading' => config('blog.name'),
            'intro' => config('blog.description'),
            'seoTitle' => config('blog.name').' | '.config('blog.site_name'),
            'canonical' => route('blog.index'),
        ]);
    }

    public function category(Category $category)
    {
        return view('blog::public.index', [
            'posts' => $this->listing($category->posts()->getQuery()),
            'heading' => $category->name,
            'intro' => $category->description,
            'seoTitle' => $category->name.' | '.config('blog.name'),
            'canonical' => route('blog.category', $category),
        ]);
    }

    public function tag(Tag $tag)
    {
        return view('blog::public.index', [
            'posts' => $this->listing($tag->posts()->getQuery()),
            'heading' => '#'.$tag->name,
            'intro' => null,
            'seoTitle' => $tag->name.' | '.config('blog.name'),
            'canonical' => route('blog.tag', $tag),
            'noindex' => true, // páginas de tag costumam ser conteúdo repetido
        ]);
    }

    public function show(Post $post)
    {
        abort_unless($post->isVisible(), 404);

        return $this->renderPost($post);
    }

    /** Também usado pela prévia do painel. */
    public static function renderPost(Post $post, bool $preview = false)
    {
        $post->loadMissing('category', 'tags');

        $related = Post::visible()
            ->whereKeyNot($post->getKey())
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('blog::public.show', compact('post', 'related', 'preview'));
    }

    private function listing($query)
    {
        return $query->visible()
            ->with('category')
            ->latest('published_at')
            ->paginate(config('blog.per_page', 12));
    }
}
