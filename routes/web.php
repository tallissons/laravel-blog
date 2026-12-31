<?php

use Geremp\Blog\Http\Controllers\BlogController;
use Geremp\Blog\Http\Controllers\FeedController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BlogController::class, 'index'])->name('index');
Route::get('/feed', [FeedController::class, 'rss'])->name('feed');
Route::get('/sitemap.xml', [FeedController::class, 'sitemap'])->name('sitemap');
Route::get('/categoria/{category}', [BlogController::class, 'category'])->name('category');
Route::get('/tag/{tag}', [BlogController::class, 'tag'])->name('tag');
Route::get('/{post}', [BlogController::class, 'show'])->name('show');
