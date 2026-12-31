<?php

namespace Geremp\Blog\Http\Controllers\Admin;

use Geremp\Blog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('blog::admin.categories', ['categories' => Category::withCount('posts')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['slug' => Str::slug((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', Rule::unique((new Category)->getTable(), 'slug')],
            'description' => ['nullable', 'string', 'max:1000'],
        ], ['slug.unique' => 'Já existe uma categoria com esse nome.']);

        Category::create($data);

        return back()->with('blog_status', 'Categoria criada.');
    }

    public function destroy(Category $category)
    {
        $category->delete(); // os posts dela ficam sem categoria

        return back()->with('blog_status', 'Categoria excluída.');
    }
}
