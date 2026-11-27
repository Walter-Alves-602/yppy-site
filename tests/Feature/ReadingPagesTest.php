<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Creator;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReadingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_work_page_uses_the_legacy_url_and_lists_only_published_chapters(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'fila-do-pao', 'title' => 'Fila do pão']);
        Chapter::factory()->for($work)->published()->create(['slug' => 'capitulo-1', 'position' => 1]);
        Chapter::factory()->for($work)->pending()->create(['slug' => 'capitulo-2', 'position' => 2]);

        $this->get('/leronline/fila-do-pao')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/works/Show')
                ->where('work.title', 'Fila do pão')
                ->has('chapters', 1)
                ->where('chapters.0.url', url('/leronline/fila-do-pao/capitulo-1'))
                ->where('firstChapterUrl', url('/leronline/fila-do-pao/capitulo-1')));
    }

    public function test_share_preview_tags_are_in_the_server_html(): void
    {
        Work::factory()->published()->create(['slug' => 'onion-tears', 'title' => 'Onion tears', 'synopsis' => 'Uma história sobre cebolas.']);

        $this->get('/leronline/onion-tears')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Onion tears">', false)
            ->assertSee('<meta name="description" content="Uma história sobre cebolas.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/leronline/onion-tears').'">', false);
    }

    public function test_unpublished_work_is_404_for_the_public_and_a_preview_for_its_author(): void
    {
        $work = Work::factory()->pending()->create(['slug' => 'em-analise']);
        $author = User::factory()->create();
        $author->grantRole(Role::Author);
        $work->creators()->attach(Creator::factory()->create(['user_id' => $author->id]), ['role' => 'author']);

        $this->get('/leronline/em-analise')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/leronline/em-analise')->assertNotFound();

        $this->actingAs($author)->get('/leronline/em-analise')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('work.isPublished', false))
            ->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_reader_shows_pages_in_order_with_previous_and_next(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'yppy-e']);
        foreach ([1, 2, 3] as $n) {
            Chapter::factory()->for($work)->published()->create(['slug' => "edicao-{$n}", 'title' => "Edição {$n}", 'position' => $n]);
        }
        $middle = Chapter::where('slug', 'edicao-2')->first();
        $middle->pages()->createMany([
            ['position' => 2, 'path' => 'works/1/chapters/2/002-bbbbbbbbbb.webp', 'width' => 1600, 'height' => 2400],
            ['position' => 1, 'path' => 'works/1/chapters/2/001-aaaaaaaaaa.webp', 'width' => 1600, 'height' => 2400],
        ]);

        $this->get('/leronline/yppy-e/edicao-2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/chapters/Read')
                ->has('pages', 2)
                ->where('pages.0.position', 1)
                ->where('pages.0.width', 1600)
                ->where('previous.title', 'Edição 1')
                ->where('next.title', 'Edição 3')
                ->has('chapters', 3));
    }

    public function test_chapter_of_another_work_is_404(): void
    {
        $a = Work::factory()->published()->create(['slug' => 'obra-a']);
        $b = Work::factory()->published()->create(['slug' => 'obra-b']);
        Chapter::factory()->for($b)->published()->create(['slug' => 'capitulo-1']);

        $this->get('/leronline/obra-a/capitulo-1')->assertNotFound();
        $this->get('/leronline/obra-b/capitulo-1')->assertOk();
    }

    public function test_pending_chapter_is_404_for_the_public(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'obra']);
        Chapter::factory()->for($work)->pending()->create(['slug' => 'novo']);

        $this->get('/leronline/obra/novo')->assertNotFound();
    }

    public function test_reading_saves_progress_for_logged_in_users(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'obra']);
        $chapter = Chapter::factory()->for($work)->published()->create(['slug' => 'capitulo-1']);
        $reader = User::factory()->create();

        $this->actingAs($reader)->get('/leronline/obra/capitulo-1')->assertOk();

        $this->assertSame($chapter->id, $reader->readingProgress()->where('work_id', $work->id)->value('chapter_id'));
        $this->get('/leronline/obra')->assertInertia(fn (Assert $page) => $page->where('continueReading.url', url('/leronline/obra/capitulo-1')));
    }

    public function test_comments_never_expose_email_or_ip(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'obra']);
        $comment = new Comment(['body' => 'Adorei!']);
        $comment->forceFill([
            'commentable_type' => 'work', 'commentable_id' => $work->id, 'status' => 'approved',
            'author_name' => 'Visitante', 'author_email' => 'segredo@example.com', 'ip_hash' => str_repeat('a', 64),
        ])->save();

        $this->get('/leronline/obra')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('comments.0.author', 'Visitante')
                ->where('comments.0.body', 'Adorei!')
                ->where('comments.0.replies', []))
            ->assertDontSee('segredo@example.com')
            ->assertDontSee(str_repeat('a', 64));
    }
}
