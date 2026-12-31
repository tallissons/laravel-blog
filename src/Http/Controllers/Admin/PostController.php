<?php

namespace Geremp\Blog\Http\Controllers\Admin;

use Geremp\Blog\Http\Controllers\BlogController;
use Geremp\Blog\Models\Category;
use Geremp\Blog\Models\Post;
use Geremp\Blog\Services\MediaStore;
use Geremp\Blog\Services\PostWriter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('estado');

        $posts = Post::with('category')
            ->when($filter === 'draft', fn ($q) => $q->where('status', Post::DRAFT))
            ->when($filter === 'scheduled', fn ($q) => $q->where('status', Post::PUBLISHED)->where('published_at', '>', now()))
            ->when($filter === 'published', fn ($q) => $q->visible())
            ->when($request->query('q'), fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->orderByRaw('case when status = ? then 0 else 1 end', [Post::DRAFT])
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        $drafts = Post::where('status', Post::DRAFT)->count();

        return view('blog::admin.index', compact('posts', 'filter', 'drafts'));
    }

    public function create()
    {
        return view('blog::admin.form', ['post' => new Post(['status' => Post::DRAFT]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request, PostWriter $writer, MediaStore $media)
    {
        $data = $this->input($request, $writer, $media);
        $post = $writer->save($data, null, ['source' => Post::SOURCE_ADMIN]);

        return redirect()->route('blog.admin.posts.edit', ['post' => $post->id])
            ->with('blog_status', 'Post criado.')
            ->with('blog_warnings', $writer->warnings);
    }

    public function edit(Post $post)
    {
        return view('blog::admin.form', ['post' => $post->load('tags', 'category'), 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Post $post, PostWriter $writer, MediaStore $media)
    {
        $data = $this->input($request, $writer, $media);
        $writer->save($data, $post);

        return redirect()->route('blog.admin.posts.edit', ['post' => $post->id])
            ->with('blog_status', 'Alterações salvas.')
            ->with('blog_warnings', $writer->warnings);
    }

    public function publish(Post $post, PostWriter $writer)
    {
        $writer->save(['status' => 'published'], $post);

        return back()->with('blog_status', 'Post publicado.');
    }

    public function destroy(Post $post)
    {
        $post->delete();

        return redirect()->route('blog.admin.index')->with('blog_status', 'Post excluído.');
    }

    public function preview(Post $post)
    {
        return BlogController::renderPost($post, true);
    }

    private function input(Request $request, PostWriter $writer, MediaStore $media): array
    {
        $input = $request->except(['_token', '_method', 'cover_file', 'remove_cover', 'category_id']);

        // Campos vazios do formulário viram null.
        $input = array_map(fn ($v) => $v === '' ? null : $v, $input);
        $input['tags'] ??= [];
        $input['category'] = optional(Category::find($request->input('category_id')))->slug;

        if ($request->boolean('remove_cover')) {
            $input['cover_image'] = null;
        }

        if ($request->hasFile('cover_file')) {
            $input['cover_image'] = $media->storeUpload($request->file('cover_file'));
        }

        if (! array_key_exists('cover_image', $input)) {
            unset($input['cover_image']);
        }

        return $writer->validate($input);
    }
}
