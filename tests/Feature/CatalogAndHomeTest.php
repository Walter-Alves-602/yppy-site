<?php

namespace Tests\Feature;

use App\Enums\WorkStatus;
use App\Models\Chapter;
use App\Models\Genre;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogAndHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_lists_only_published_works(): void
    {
        Work::factory()->published()->create(['title' => 'Publicada']);
        Work::factory()->pending()->create(['title' => 'Em análise']);
        Work::factory()->create(['title' => 'Rascunho']);

        $this->get('/leronline')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/catalog/Index')
                ->has('works', 1)
                ->where('works.0.title', 'Publicada')
                ->where('pagination.total', 1));
    }

    public function test_catalog_filters_by_search_genre_and_status(): void
    {
        $romance = Genre::create(['slug' => 'romance', 'name' => 'Romance']);
        $a = Work::factory()->published()->create(['title' => 'Vitória Régia', 'status' => WorkStatus::Completed]);
        $b = Work::factory()->published()->create(['title' => 'Meu amigo é um gamer', 'status' => WorkStatus::Ongoing]);
        $a->genres()->attach($romance);

        $titles = fn (string $query) => collect($this->get("/leronline?{$query}")->assertOk()->viewData('page')['props']['works'])->pluck('title')->all();

        $this->assertSame(['Meu amigo é um gamer'], $titles('q=gamer'));
        $this->assertSame(['Vitória Régia'], $titles('genero=romance'));
        $this->assertSame(['Vitória Régia'], $titles('status=completed'));
        $this->assertSame([], $titles('q=gamer&genero=romance'));
    }

    public function test_search_treats_wildcards_as_plain_text(): void
    {
        Work::factory()->published()->create(['title' => 'Obra qualquer']);

        $this->get('/leronline?q=%25')->assertInertia(fn (Assert $page) => $page->has('works', 0));
    }

    public function test_catalog_sorts_by_popularity(): void
    {
        Work::factory()->published()->create(['title' => 'Pouco lida', 'views_count' => 5]);
        Work::factory()->published()->create(['title' => 'Muito lida', 'views_count' => 500]);

        $this->get('/leronline?ordem=populares')
            ->assertInertia(fn (Assert $page) => $page->where('works.0.title', 'Muito lida'));
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->get('/leronline?ordem=hack')->assertSessionHasErrors('ordem');
        $this->get('/leronline?status=xyz')->assertSessionHasErrors('status');
    }

    public function test_only_genres_with_published_works_are_offered(): void
    {
        $used = Genre::create(['slug' => 'acao', 'name' => 'Ação']);
        Genre::create(['slug' => 'vazio', 'name' => 'Vazio']);
        Work::factory()->published()->create()->genres()->attach($used);

        $this->get('/leronline')->assertInertia(fn (Assert $page) => $page
            ->has('options.genres', 1)
            ->where('options.genres.0.slug', 'acao'));
    }

    public function test_filtered_catalog_is_not_indexed(): void
    {
        $this->get('/leronline')->assertDontSee('<meta name="robots" content="noindex">', false);
        $this->get('/leronline?q=abc')->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_home_shows_latest_visible_chapters_and_popular_works(): void
    {
        $work = Work::factory()->published()->create(['title' => 'Yppy-ê', 'views_count' => 100]);
        Chapter::factory()->for($work)->published()->create(['title' => 'Edição 16']);
        Chapter::factory()->for($work)->pending()->create(['title' => 'Edição 17']);
        Chapter::factory()->for(Work::factory()->pending())->published()->create(['title' => 'De obra oculta']);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Home')
                ->has('latestChapters', 1)
                ->where('latestChapters.0.title', 'Edição 16')
                ->where('popular.0.title', 'Yppy-ê'));
    }

    public function test_reading_counts_once_per_session(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'obra', 'views_count' => 10]);
        $chapter = Chapter::factory()->for($work)->published()->create(['slug' => 'cap-1', 'views_count' => 3]);

        $this->get('/leronline/obra/cap-1')->assertOk();
        $this->get('/leronline/obra/cap-1')->assertOk();

        $this->assertSame(4, $chapter->fresh()->views_count);
        $this->assertSame(11, $work->fresh()->views_count);
    }
}
