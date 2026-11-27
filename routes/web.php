<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\CurationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\WorkController as AdminWorks;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\WorkController;
use Illuminate\Http\Request;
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
    // "Minha conta": equipe e autores vão para o painel; leitores, para o perfil.
    Route::get('dashboard', fn (Request $request) => $request->user()->isStaff() || $request->user()->hasRole(Role::Author)
        ? to_route('admin.dashboard')
        : to_route('profile.edit'))->name('dashboard');
});

// Painel: equipe (admin, curador, editor) e autores. Permissões finas nas policies.
Route::middleware(['auth', 'verified', 'painel'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboard::class)->name('dashboard');

    Route::get('obras', [AdminWorks::class, 'index'])->name('works.index');
    Route::get('obras/nova', [AdminWorks::class, 'create'])->name('works.create');
    Route::post('obras', [AdminWorks::class, 'store'])->name('works.store');
    Route::get('obras/{work:id}/editar', [AdminWorks::class, 'edit'])->name('works.edit');
    Route::put('obras/{work:id}', [AdminWorks::class, 'update'])->name('works.update');
    Route::post('obras/{work:id}/enviar', [AdminWorks::class, 'submit'])->name('works.submit');
    Route::delete('obras/{work:id}', [AdminWorks::class, 'destroy'])->name('works.destroy');

    Route::prefix('curadoria')->name('curation.')->controller(CurationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('obras/{work:id}/aprovar', 'approveWork')->name('works.approve');
        Route::post('obras/{work:id}/recusar', 'rejectWork')->name('works.reject');
        Route::post('capitulos/{chapter:id}/aprovar', 'approveChapter')->name('chapters.approve');
        Route::post('capitulos/{chapter:id}/recusar', 'rejectChapter')->name('chapters.reject');
        Route::post('alteracoes/{revision}/aprovar', 'approveRevision')->name('revisions.approve');
        Route::post('alteracoes/{revision}/recusar', 'rejectRevision')->name('revisions.reject');
        Route::post('autores/{application}/aprovar', 'approveApplication')->name('applications.approve');
        Route::post('autores/{application}/recusar', 'rejectApplication')->name('applications.reject');
    });
});

require __DIR__.'/settings.php';

// Último recurso: páginas institucionais (/sobre, /colabore-com-a-yppy...) e
// redirecionamentos de URLs antigas. Nunca conflita com as rotas acima.
Route::fallback([PageController::class, 'show']);
