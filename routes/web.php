<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WorkController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Leitura: mesmas URLs do site antigo (WordPress/Madara) para não perder Google e links compartilhados.
Route::get('/leronline', [CatalogController::class, 'index'])->name('catalog');
Route::get('/leronline/{work:slug}', [WorkController::class, 'show'])->name('works.show');
Route::get('/leronline/{work:slug}/{chapter:slug}', [ChapterController::class, 'show'])
    ->scopeBindings()
    ->name('chapters.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
