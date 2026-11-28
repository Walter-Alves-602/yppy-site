<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Creator;
use App\Models\Page;
use App\Models\User;
use App\Models\Work;
use App\Support\Media\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Preparação para o lançamento: 404 com a marca, sitemap, robots, og:image JPEG e textos em português.
 */
class LaunchPrepTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_the_branded_404(): void
    {
        $this->get('/pagina-que-nao-existe')
            ->assertNotFound()
            ->assertInertia(fn (Assert $p) => $p->component('public/Error')->where('status', 404))
            ->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_sitemap_lists_only_published_content(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'publicada']);
        Chapter::factory()->for($work)->published()->create(['slug' => 'cap-1']);
        Chapter::factory()->for($work)->pending()->create(['slug' => 'cap-oculto']);
        Work::factory()->pending()->create(['slug' => 'em-analise']);
        $work->creators()->attach(Creator::factory()->create(['slug' => 'ana']), ['role' => 'author']);
        Page::create(['slug' => 'sobre', 'title' => 'Sobre', 'body' => '<p>Oi</p>', 'published_at' => now()->subDay()]);
        Page::create(['slug' => 'rascunho', 'title' => 'Rascunho', 'body' => '<p>Oi</p>']);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

        foreach (['/leronline/publicada<', '/leronline/publicada/cap-1<', '/autores/ana<', '/sobre<', '/infantil<'] as $url) {
            $this->assertStringContainsString($url, $xml);
        }
        foreach (['em-analise', 'cap-oculto', 'rascunho'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $xml);
        }
        $this->assertNotFalse(simplexml_load_string($xml), 'XML válido');
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:');

        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertSee('Disallow: /admin', false)->assertSee('Sitemap: '.route('sitemap'), false);
    }

    public function test_old_wordpress_sitemaps_redirect(): void
    {
        $this->get('/wp-sitemap.xml')->assertRedirect('/sitemap.xml')->assertStatus(301);
        $this->get('/sitemap_index.xml')->assertRedirect('/sitemap.xml');
    }

    public function test_share_image_uses_the_jpeg_copy_when_it_exists(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(300, 450);
        ob_start();
        imagewebp($image);
        Storage::disk('public')->put('works/1/cover-abcdef1234.webp', ob_get_clean());

        $work = Work::factory()->published()->create(['slug' => 'obra', 'cover_path' => 'works/1/cover-abcdef1234.webp']);
        $this->get('/leronline/obra')->assertSee('cover-abcdef1234.webp', false);

        $this->artisan('media:share-images')->assertSuccessful();
        Storage::disk('public')->assertExists('works/1/cover-og-abcdef1234.jpg');
        $this->assertSame('works/1/cover-og-abcdef1234.jpg', ImageOptimizer::jpegCopyPath($work->cover_path));

        $this->get('/leronline/obra')->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url('works/1/cover-og-abcdef1234.jpg').'">', false);
    }

    public function test_validation_and_login_messages_are_in_portuguese(): void
    {
        $this->post('/contato', [])->assertSessionHasErrors(['email' => 'O campo e-mail é obrigatório.']);

        User::factory()->create(['email' => 'ana@example.com']);
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'errada'])
            ->assertSessionHasErrors(['email' => 'E-mail (ou usuário) ou senha incorretos.']);
    }
}
