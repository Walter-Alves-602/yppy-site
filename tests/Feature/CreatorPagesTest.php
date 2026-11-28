<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Creator;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CreatorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_page_shows_bio_affiliation_and_published_works_only(): void
    {
        $ana = Creator::factory()->create(['slug' => 'ana', 'name' => 'Ana Souza', 'bio' => 'Quadrinista paulista.', 'affiliation' => 'Autora licenciada']);
        $published = Work::factory()->published()->create(['title' => 'Publicada']);
        $published->creators()->attach($ana, ['role' => 'author']);
        $published->creators()->attach($ana, ['role' => 'artist']);
        Work::factory()->pending()->create(['title' => 'Em análise'])->creators()->attach($ana, ['role' => 'author']);

        $this->get('/autores/ana')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('public/creators/Show')
            ->where('creator.name', 'Ana Souza')
            ->where('creator.bio', 'Quadrinista paulista.')
            ->where('creator.affiliation', 'Autora licenciada')
            ->has('works', 1)
            ->where('works.0.title', 'Publicada')
            ->where('works.0.roles', ['Roteiro', 'Arte']));
    }

    public function test_author_without_published_works_is_not_public(): void
    {
        $bia = Creator::factory()->create(['slug' => 'bia']);
        Work::factory()->pending()->create()->creators()->attach($bia, ['role' => 'author']);

        $this->get('/autores/bia')->assertNotFound();
        $this->get('/autores')->assertInertia(fn (Assert $p) => $p->has('creators', 0));
    }

    public function test_authors_index_counts_each_work_once(): void
    {
        $ana = Creator::factory()->create(['slug' => 'ana', 'name' => 'Ana']);
        $work = Work::factory()->published()->create();
        $work->creators()->attach($ana, ['role' => 'author']);
        $work->creators()->attach($ana, ['role' => 'artist']);

        $this->get('/autores')->assertInertia(fn (Assert $p) => $p
            ->has('creators', 1)
            ->where('creators.0.works', 1)
            ->where('creators.0.url', route('creators.show', $ana)));
    }

    public function test_old_wordpress_urls_redirect(): void
    {
        Creator::factory()->create(['slug' => 'ana']);

        $this->get('/escritores/ana')->assertRedirect('/autores/ana')->assertStatus(301);
        $this->get('/ilustradores/ana')->assertRedirect('/autores/ana');
        $this->get('/escritores/nao-existe')->assertRedirect('/autores');
        $this->get('/generos/acao')->assertRedirect('/leronline?genero=acao')->assertStatus(301);
    }

    public function test_staff_sets_affiliation_in_the_panel(): void
    {
        $editor = User::factory()->create();
        $editor->grantRole(Role::Editor);

        $this->actingAs($editor)->post('/admin/produtores', ['name' => 'Caio', 'affiliation' => 'Equipe Yppy'])->assertSessionHasNoErrors();

        $this->assertSame('Equipe Yppy', Creator::firstOrFail()->affiliation);
    }

    public function test_work_page_links_credits_to_author_pages(): void
    {
        $ana = Creator::factory()->create(['slug' => 'ana']);
        Work::factory()->published()->create(['slug' => 'obra'])->creators()->attach($ana, ['role' => 'author']);

        $this->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p->where('work.creators.0.slug', 'ana'));
    }
}
