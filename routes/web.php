<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\WorkController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Leitura: mesmas URLs do site antigo (WordPress/Madara) para não perder Google e links compartilhados.
Route::get('/leronline', [CatalogController::class, 'index'])->name('catalog');
Route::get('/leronline/{work:slug}', [WorkController::class, 'show'])->name('works.show');
Route::get('/leronline/{work:slug}/{chapter:slug}', [ChapterController::class, 'show'])
    ->scopeBindings()
    ->name('chapters.show');

Route::get('/contato', [ContactController::class, 'show'])->name('contact');
Route::post('/contato', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

// Último recurso: páginas institucionais (/sobre, /colabore-com-a-yppy...) e
// redirecionamentos de URLs antigas. Nunca conflita com as rotas acima.
Route::fallback([PageController::class, 'show']);
