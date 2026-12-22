<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\ChapterController as AdminChapters;
use App\Http\Controllers\Admin\CommentController as AdminComments;
use App\Http\Controllers\Admin\CreatorController as AdminCreators;
use App\Http\Controllers\Admin\CurationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\MessageController as AdminMessages;
use App\Http\Controllers\Admin\PageController as AdminPages;
use App\Http\Controllers\Admin\TaxonomyController as AdminTaxonomies;
use App\Http\Controllers\Admin\UserController as AdminUsers;
use App\Http\Controllers\Admin\WorkController as AdminWorks;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\AuthorApplicationController;
use App\Http\Controllers\AuthorshipClaimController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\ChapterFeedController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KidsModeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReaderInteractionController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WorkController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Login com o Google (só aparece quando GOOGLE_CLIENT_ID está configurado).
Route::controller(GoogleAuthController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/auth/google', 'redirect')->middleware('throttle:10,1')->name('google.redirect');
        Route::get('/cadastro/google', 'complete')->name('google.complete');
        Route::post('/cadastro/google', 'store')->middleware('throttle:5,1')->name('google.store');
    });
    // Já logado: confirmar a identidade pelo Google em vez da senha.
    Route::get('/auth/google/confirmar', 'confirm')->middleware(['auth', 'throttle:10,1'])->name('google.confirm');
    // Volta do Google: serve tanto para o login quanto para a confirmação.
    Route::get('/auth/google/callback', 'callback')->middleware('throttle:10,1')->name('google.callback');
});

// Leitura: mesmas URLs do site antigo (WordPress/Madara) para não perder Google e links compartilhados.
Route::get('/leronline', [CatalogController::class, 'index'])->name('catalog');
Route::get('/infantil', [CatalogController::class, 'kids'])->name('catalog.kids');
// Modo Infantil (trava dos pais por código; ver App\Support\KidsMode).
Route::get('/infantil/ativar', [KidsModeController::class, 'create'])->name('kids.activate.show');
Route::post('/infantil/ativar', [KidsModeController::class, 'store'])->middleware('throttle:10,1')->name('kids.activate');
Route::get('/infantil/sair', [KidsModeController::class, 'confirmExit'])->name('kids.exit.show');
Route::post('/infantil/sair', [KidsModeController::class, 'exit'])->middleware('throttle:5,1')->name('kids.exit');
Route::get('/autores', [CreatorController::class, 'index'])->name('creators.index');
Route::get('/autores/{creator:slug}', [CreatorController::class, 'show'])->name('creators.show');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/quero-ser-autor', [AuthorApplicationController::class, 'create'])->name('author-application.create');
    Route::post('/quero-ser-autor', [AuthorApplicationController::class, 'store'])->middleware('throttle:5,1')->name('author-application.store');
    Route::get('/autores/{creator:slug}/reivindicar', [AuthorshipClaimController::class, 'create'])->name('claims.create');
    Route::post('/autores/{creator:slug}/reivindicar', [AuthorshipClaimController::class, 'store'])->middleware('throttle:5,1')->name('claims.store');
});

// URLs antigas do WordPress/Madara (taxonomias de autor, artista e gênero).
Route::get('/escritores/{slug}', [CreatorController::class, 'legacy']);
Route::get('/ilustradores/{slug}', [CreatorController::class, 'legacy']);
Route::get('/generos/{slug}', fn (string $slug) => redirect()->to(route('catalog', ['genero' => $slug]), 301));
Route::get('/leronline/{work:slug}', [WorkController::class, 'show'])->name('works.show');
Route::get('/leronline/{work:slug}/{chapter:slug}', [ChapterController::class, 'show'])
    ->scopeBindings()
    ->name('chapters.show');

// Leitores logados com e-mail confirmado: comentar e dar nota.
Route::middleware(['auth', 'verified', 'throttle:10,1'])->controller(ReaderInteractionController::class)->group(function () {
    Route::post('/leronline/{work:slug}/comentarios', 'commentOnWork')->name('works.comments.store');
    Route::post('/leronline/{work:slug}/{chapter:slug}/comentarios', 'commentOnChapter')->scopeBindings()->name('chapters.comments.store');
    Route::delete('/comentarios/{comment}', 'destroyComment')->name('comments.destroy');
    Route::post('/comentarios/{comment}/denunciar', 'reportComment')->name('comments.report');
    Route::post('/leronline/{work:slug}/nota', 'rate')->name('works.rate');
    Route::post('/leronline/{work:slug}/{chapter:slug}/curtir', 'like')->scopeBindings()->name('chapters.like');
});

Route::post('/confirmar-idade', [ChapterController::class, 'confirmAge'])->middleware('throttle:20,1')->name('age.confirm');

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
    Route::post('obras/{id}/restaurar', [AdminWorks::class, 'restore'])->whereNumber('id')->name('works.restore');

    // Capítulos (autor nas próprias obras; equipe em todas). Páginas: uma por requisição.
    Route::controller(AdminChapters::class)->group(function () {
        Route::get('obras/{work:id}/capitulos', 'index')->name('chapters.index');
        Route::get('obras/{work:id}/capitulos/novo', 'create')->name('chapters.create');
        Route::post('obras/{work:id}/capitulos', 'store')->name('chapters.store');
        Route::get('capitulos/{chapter:id}/editar', 'edit')->name('chapters.edit');
        Route::put('capitulos/{chapter:id}', 'update')->name('chapters.update');
        Route::post('capitulos/{chapter:id}/enviar', 'submit')->name('chapters.submit');
        Route::delete('capitulos/{chapter:id}', 'destroy')->name('chapters.destroy');
        Route::post('capitulos/{chapter:id}/paginas', 'storePage')->name('chapters.pages.store');
        Route::put('capitulos/{chapter:id}/paginas/ordem', 'reorderPages')->name('chapters.pages.reorder');
        Route::delete('paginas-de-capitulo/{page}', 'destroyPage')->name('chapters.pages.destroy');
    });

    // Só a equipe (admin, curador, editor).
    Route::middleware('can:staff')->group(function () {
        Route::get('comentarios', [AdminComments::class, 'index'])->name('comments.index');
        Route::put('comentarios/{comment}', [AdminComments::class, 'update'])->name('comments.update');
        Route::delete('comentarios/{comment}', [AdminComments::class, 'destroy'])->name('comments.destroy');

        Route::get('mensagens', [AdminMessages::class, 'index'])->name('messages.index');
        Route::put('mensagens/{message}/lida', [AdminMessages::class, 'toggleRead'])->name('messages.read');
        Route::delete('mensagens/{message}', [AdminMessages::class, 'destroy'])->name('messages.destroy');

        Route::get('generos-e-tags', [AdminTaxonomies::class, 'index'])->name('taxonomies.index');
        Route::post('generos-e-tags/{type}', [AdminTaxonomies::class, 'store'])->name('taxonomies.store');
        Route::put('generos-e-tags/{type}/{id}', [AdminTaxonomies::class, 'update'])->name('taxonomies.update');
        Route::delete('generos-e-tags/{type}/{id}', [AdminTaxonomies::class, 'destroy'])->name('taxonomies.destroy');

        Route::get('produtores', [AdminCreators::class, 'index'])->name('creators.index');
        Route::get('produtores/novo', [AdminCreators::class, 'create'])->name('creators.create');
        Route::post('produtores', [AdminCreators::class, 'store'])->name('creators.store');
        Route::get('produtores/{creator:id}/editar', [AdminCreators::class, 'edit'])->name('creators.edit');
        Route::put('produtores/{creator:id}', [AdminCreators::class, 'update'])->name('creators.update');
        Route::delete('produtores/{creator:id}', [AdminCreators::class, 'destroy'])->name('creators.destroy');

        Route::get('paginas', [AdminPages::class, 'index'])->name('pages.index');
        Route::get('paginas/nova', [AdminPages::class, 'create'])->name('pages.create');
        Route::post('paginas', [AdminPages::class, 'store'])->name('pages.store');
        Route::get('paginas/{page:id}/editar', [AdminPages::class, 'edit'])->name('pages.edit');
        Route::put('paginas/{page:id}', [AdminPages::class, 'update'])->name('pages.update');
        Route::delete('paginas/{page:id}', [AdminPages::class, 'destroy'])->name('pages.destroy');
    });

    // Só admin.
    Route::middleware('can:admin')->group(function () {
        Route::get('usuarios', [AdminUsers::class, 'index'])->name('users.index');
        Route::put('usuarios/{user}/perfis', [AdminUsers::class, 'updateRoles'])->name('users.roles');
    });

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
        Route::post('autoria/{claim}/aprovar', 'approveClaim')->name('claims.approve');
        Route::get('autores/{application}/obra', 'applicationFile')->name('applications.file');
        Route::post('autores/{application}/autorizacao-dos-pais', 'guardianAuthorized')->name('applications.guardian');
        Route::post('capitulos/{chapter:id}/conferir', 'resolveFlag')->name('chapters.flag');
        Route::post('autoria/{claim}/recusar', 'rejectClaim')->name('claims.reject');
    });
});

require __DIR__.'/settings.php';

// Capítulos publicados de uma obra em JSON (só leitura), para outros sistemas da Yppy.
Route::get('/api/obras/{slug}/capitulos', ChapterFeedController::class)
    ->middleware('throttle:60,1')
    ->name('api.works.chapters');

// Último recurso: páginas institucionais (/sobre, /colabore-com-a-yppy...) e
// redirecionamentos de URLs antigas. Nunca conflita com as rotas acima.
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
// Sitemaps do WordPress (nativo e de plugins de SEO) apontam para o novo.
Route::get('/{legacy}', fn () => redirect()->route('sitemap', status: 301))
    ->where('legacy', 'wp-sitemap\.xml|sitemap_index\.xml|wp-sitemap-[a-z0-9-]+\.xml');

Route::fallback([PageController::class, 'show']);
