<?php

namespace Tests\Feature;

use App\Enums\WorkLicensing;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Style;
use App\Models\Tag;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Seções (vínculo), filtros combinados e área infantil.
 */
class CatalogFiltersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function titles(string $url): array
    {
        $titles = [];
        $this->get($url)->assertOk()->assertInertia(function (Assert $page) use (&$titles) {
            $titles = collect($page->toArray()['props']['works'])->pluck('title')->sort()->values()->all();
        });

        return $titles;
    }

    public function test_sections_split_licensed_and_independent_works(): void
    {
        Work::factory()->published()->create(['title' => 'Licenciada', 'licensing' => WorkLicensing::Licensed]);
        Work::factory()->published()->create(['title' => 'Independente', 'licensing' => WorkLicensing::Independent]);

        $this->assertSame(['Licenciada'], $this->titles('/leronline?vinculo=licenciadas'));
        $this->assertSame(['Independente'], $this->titles('/leronline?vinculo=independentes'));
        $this->assertSame(['Independente', 'Licenciada'], $this->titles('/leronline'));
    }

    public function test_filters_combine(): void
    {
        $manga = Style::where('slug', 'manga')->firstOrFail();
        $acao = Genre::create(['slug' => 'acao', 'name' => 'Ação']);
        $gore = Tag::create(['slug' => 'gore', 'name' => 'Gore']);
        $ana = Creator::factory()->create(['slug' => 'ana', 'name' => 'Ana Souza']);

        $match = Work::factory()->published()->create(['title' => 'Certa', 'style_id' => $manga->id, 'age_rating' => '14']);
        $match->genres()->attach($acao);
        $match->tags()->attach($gore);
        $match->creators()->attach($ana, ['role' => 'author']);

        // Mesmo gênero, mas outro estilo.
        Work::factory()->published()->create(['title' => 'Outro estilo'])->genres()->attach($acao);
        // Mesmo estilo e gênero, mas classificação acima do limite.
        $older = Work::factory()->published()->create(['title' => 'Mais velha', 'style_id' => $manga->id, 'age_rating' => '18']);
        $older->genres()->attach($acao);

        $this->assertSame(['Certa', 'Mais velha'], $this->titles('/leronline?estilo=manga&genero=acao'));
        $this->assertSame(['Certa'], $this->titles('/leronline?estilo=manga&genero=acao&classificacao=16'));
        $this->assertSame(['Certa'], $this->titles('/leronline?tag=gore&autor=ana'));
        $this->assertSame(['Certa'], $this->titles('/leronline?q=souza'), 'busca também pelo nome do autor');
    }

    public function test_rating_filter_means_up_to_that_age(): void
    {
        Work::factory()->published()->create(['title' => 'Livre', 'age_rating' => 'L']);
        Work::factory()->published()->create(['title' => 'Doze', 'age_rating' => '12']);
        Work::factory()->published()->create(['title' => 'Dezesseis', 'age_rating' => '16']);

        $this->assertSame(['Doze', 'Livre'], $this->titles('/leronline?classificacao=12'));

        $this->get('/leronline')->assertInertia(fn (Assert $p) => $p
            ->where('options.ratings.0.label', 'Livre')
            ->where('options.ratings.2.label', 'Até 16 anos')
            ->has('options.ratings', 3));
    }

    public function test_kids_area_shows_only_free_kids_works(): void
    {
        Work::factory()->published()->create(['title' => 'Infantil', 'age_rating' => 'L', 'is_kids' => true]);
        Work::factory()->published()->create(['title' => 'Livre adulta', 'age_rating' => 'L']);
        Work::factory()->published()->create(['title' => 'Marcada errado', 'age_rating' => '14', 'is_kids' => true]);
        Work::factory()->pending()->create(['title' => 'Em análise', 'age_rating' => 'L', 'is_kids' => true]);

        $this->assertSame(['Infantil'], $this->titles('/infantil'));
        $this->get('/infantil')->assertInertia(fn (Assert $p) => $p->where('area', 'kids'));
    }

    public function test_kids_area_ignores_the_rating_filter(): void
    {
        Work::factory()->published()->create(['title' => 'Infantil', 'age_rating' => 'L', 'is_kids' => true]);

        $this->assertSame(['Infantil'], $this->titles('/infantil?classificacao=18&vinculo=licenciadas'));
    }

    public function test_kids_filter_options_only_list_what_is_in_the_kids_area(): void
    {
        $kids = Genre::create(['slug' => 'aventura', 'name' => 'Aventura']);
        $other = Genre::create(['slug' => 'terror', 'name' => 'Terror']);
        Work::factory()->published()->create(['age_rating' => 'L', 'is_kids' => true])->genres()->attach($kids);
        Work::factory()->published()->create(['age_rating' => '16'])->genres()->attach($other);

        $this->get('/infantil')->assertInertia(fn (Assert $p) => $p
            ->has('options.genres', 1)
            ->where('options.genres.0.slug', 'aventura'));
    }

    public function test_invalid_section_is_rejected(): void
    {
        $this->get('/leronline?vinculo=xyz')->assertSessionHasErrors('vinculo');
    }
}
