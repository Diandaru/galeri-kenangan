<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PhotoController;
use App\Http\Middleware\GalleryAuth;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(GalleryAuth::class)->group(function () {
    Route::get('/', [PhotoController::class, 'index'])->name('photos.index');
    Route::resource('photos', PhotoController::class)->except(['index', 'create', 'show', 'edit']);
});

Route::patch('photos/{photo}/album', [PhotoController::class, 'moveToAlbum'])->name('photos.album');
Route::patch('photos/{photo}/album', [PhotoController::class, 'moveToAlbum'])->name('photos.album');