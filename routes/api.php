<?php

use Geremp\Blog\Http\Controllers\Api\MediaController;
use Geremp\Blog\Http\Controllers\Api\PostController;
use Geremp\Blog\Http\Controllers\Api\TaxonomyController;
use Illuminate\Support\Facades\Route;

Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
Route::get('/posts/{post:uuid}', [PostController::class, 'show'])->name('posts.show');
Route::patch('/posts/{post:uuid}', [PostController::class, 'update'])->name('posts.update');
Route::delete('/posts/{post:uuid}', [PostController::class, 'destroy'])->name('posts.destroy');

Route::post('/media', [MediaController::class, 'store'])->name('media.store');

Route::get('/categories', [TaxonomyController::class, 'categories'])->name('categories');
Route::get('/tags', [TaxonomyController::class, 'tags'])->name('tags');
