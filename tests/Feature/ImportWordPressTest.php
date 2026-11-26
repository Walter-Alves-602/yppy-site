<?php

namespace Tests\Feature;

use App\Support\IpHash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportWordPressTest extends TestCase
{
    use RefreshDatabase;

    private function import(): void
    {
        $this->artisan('legacy:import-wordpress', ['dump' => base_path('tests/Fixtures/wordpress-mini.sql')])
            ->assertSuccessful();
    }

    public function test_imports_the_catalog(): void
    {
        $this->import();

        $work = DB::table('works')->where('slug', 'obra-de-teste')->first();
        $this->assertSame('Obra de Teste', $work->title);
        $this->assertSame("Uma história engraçada.\nSegundo parágrafo.", $work->synopsis);
        $this->assertSame('completed', $work->status);
        $this->assertSame('wp/2025/08/capa.png', $work->cover_path);
        $this->assertSame(2025, (int) $work->release_year);
        $this->assertSame(1234, (int) $work->views_count);
        $this->assertNull($work->seo_title, 'modelos do AIOSEO com # não devem ser importados');
        $this->assertNull($work->age_rating);

        $this->assertSame('Comédia', DB::table('genres')->value('name'));

        // "Ana Autora" aparece como autora e como artista: vira um produtor só, com os dois papéis.
        $this->assertSame(2, DB::table('creators')->count());
        $ana = DB::table('creators')->where('slug', 'ana-autora')->value('id');
        $this->assertEqualsCanonicalizing(['author', 'artist'], DB::table('creator_work')->where('creator_id', $ana)->pluck('role')->all());
    }

    public function test_imports_chapters_in_reading_order_with_pages(): void
    {
        $this->import();

        $chapters = DB::table('chapters')->orderBy('position')->get();
        $this->assertSame(['Capítulo 1', 'Capítulo 2 – O retorno'], $chapters->pluck('title')->all());
        $this->assertSame('1', $chapters[0]->number);
        $this->assertSame('Contém violência', $chapters[0]->warning);

        $this->assertSame(
            ['wp/WP-manga/data/aaa/01.png', 'wp/WP-manga/data/aaa/02.png'],
            DB::table('chapter_pages')->where('chapter_id', $chapters[0]->id)->orderBy('position')->pluck('path')->all(),
        );
        $this->assertSame(3, DB::table('chapter_pages')->count(), 'dados de capítulos apagados são ignorados');
    }

    public function test_imports_users_comments_ratings_and_history(): void
    {
        $this->import();

        $admin = DB::table('users')->where('legacy_wp_id', 1)->first();
        $this->assertSame(['admin'], DB::table('role_user')->where('user_id', $admin->id)->pluck('role')->all());
        $this->assertSame('admin@example.com', $admin->email);
        $this->assertNull($admin->username, 'login que é e-mail não vira username');
        $this->assertStringStartsWith('$wp$', $admin->password);

        $reader = DB::table('users')->where('legacy_wp_id', 2)->first();
        $this->assertSame(0, DB::table('role_user')->where('user_id', $reader->id)->count(), 'leitor não tem perfil');
        $this->assertSame('leitora', $reader->username);
        $this->assertSame('11999990000', $reader->phone);

        // Spam fica de fora; a resposta fica no capítulo e aponta para o comentário pai.
        $this->assertSame(2, DB::table('comments')->count());
        $reply = DB::table('comments')->where('legacy_wp_id', 2)->first();
        $this->assertSame('chapter', $reply->commentable_type);
        $this->assertSame($reader->id, $reply->user_id);
        $this->assertSame(DB::table('comments')->where('legacy_wp_id', 1)->value('id'), $reply->parent_id);
        $this->assertSame(IpHash::make('198.51.100.1'), DB::table('comments')->where('legacy_wp_id', 1)->value('ip_hash'));

        // 1 voto de usuário + 2 de visitantes (IP vira hash)
        $this->assertSame(3, DB::table('ratings')->count());
        $this->assertSame(4, (int) DB::table('ratings')->where('user_id', $reader->id)->value('score'));
        $this->assertSame(0, DB::table('ratings')->where('ip_hash', '203.0.113.9')->count());
        $work = DB::table('works')->first();
        $this->assertSame(3, (int) $work->rating_count);
        $this->assertEquals(4.0, (float) $work->rating_avg);

        $progress = DB::table('reading_progress')->first();
        $this->assertSame($reader->id, $progress->user_id);
        $this->assertSame(DB::table('chapters')->where('legacy_wp_id', 11)->value('id'), $progress->chapter_id);
        $this->assertSame(3, (int) $progress->page);

        $this->assertSame(['sobre'], DB::table('pages')->pluck('slug')->all());
        $this->assertSame('/pagina-nova/', DB::table('redirects')->where('from_path', '/pagina-velha/')->value('to_path'));
    }

    public function test_imported_content_is_already_approved_by_curation(): void
    {
        $this->import();

        $this->assertSame(['approved'], DB::table('works')->distinct()->pluck('review_status')->all());
        $this->assertSame(['approved'], DB::table('chapters')->distinct()->pluck('review_status')->all());
        $this->assertSame(0, DB::table('works')->whereNull('reviewed_at')->count());
    }

    public function test_reimport_keeps_passwords_and_roles_changed_in_the_new_site(): void
    {
        $this->import();
        $reader = DB::table('users')->where('legacy_wp_id', 2)->first();

        // No site novo: a leitora entrou (senha convertida) e virou autora.
        DB::table('users')->where('id', $reader->id)->update(['password' => Hash::make('senha-nova')]);
        DB::table('role_user')->insert(['user_id' => $reader->id, 'role' => 'author', 'created_at' => now()]);

        $this->import();

        $this->assertTrue(Hash::check('senha-nova', DB::table('users')->where('id', $reader->id)->value('password')));
        $this->assertSame(['author'], DB::table('role_user')->where('user_id', $reader->id)->pluck('role')->all());
        // Quem ainda não entrou continua com o hash do WordPress.
        $this->assertStringStartsWith('$wp$', DB::table('users')->where('legacy_wp_id', 1)->value('password'));
    }

    public function test_running_twice_does_not_duplicate_anything(): void
    {
        $this->import();
        $counts = fn () => collect(['users', 'role_user', 'works', 'creators', 'creator_work', 'chapters', 'chapter_pages', 'comments', 'ratings', 'reading_progress', 'pages', 'redirects'])
            ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();

        $first = $counts();
        $this->import();

        $this->assertSame($first, $counts());
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->artisan('legacy:import-wordpress', ['dump' => base_path('tests/Fixtures/wordpress-mini.sql'), '--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(0, DB::table('works')->count());
        $this->assertSame(0, DB::table('users')->count());
    }
}
