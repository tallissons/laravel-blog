<?php

use Geremp\Blog\Http\Controllers\Admin\CategoryController;
use Geremp\Blog\Http\Controllers\Admin\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PostController::class, 'index'])->name('index');
Route::get('/posts/novo', [PostController::class, 'create'])->name('posts.create');
Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
Route::get('/posts/{post:id}', [PostController::class, 'edit'])->name('posts.edit');
Route::put('/posts/{post:id}', [PostController::class, 'update'])->name('posts.update');
Route::delete('/posts/{post:id}', [PostController::class, 'destroy'])->name('posts.destroy');
Route::post('/posts/{post:id}/publicar', [PostController::class, 'publish'])->name('posts.publish');
Route::get('/posts/{post:id}/previa', [PostController::class, 'preview'])->name('posts.preview');

Route::get('/categorias', [CategoryController::class, 'index'])->name('categories.index');
Route::post('/categorias', [CategoryController::class, 'store'])->name('categories.store');
Route::delete('/categorias/{category:id}', [CategoryController::class, 'destroy'])->name('categories.destroy');
