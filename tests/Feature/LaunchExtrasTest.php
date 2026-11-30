<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\Genre;
use App\Models\User;
use App\Models\Work;
use App\Support\Recommendations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Página 404 ilustrada, conferência de capítulos na curadoria e recomendações "Para você".
 */
class LaunchExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_shows_a_panel_from_a_licensed_work(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'nullun', 'title' => 'Nullun']);
        $chapter = Chapter::factory()->for($work)->published()->create(['slug' => 'capitulo-1']);
        foreach (range(1, 4) as $position) {
            (new ChapterPage(['position' => $position, 'path' => "works/x/{$position}.webp", 'width' => 1429, 'height' => 2000]))
                ->chapter()->associate($chapter)->save();
        }

        $this->get('/nao-existe')->assertNotFound()->assertInertia(fn (Assert $p) => $p
            ->where('art.title', 'Esta página se perdeu na chuva.')
            ->where('art.workTitle', 'Nullun')
            ->where('art.crop.x', 0.231));
    }

    public function test_404_without_the_works_falls_back_to_the_plain_message(): void
    {
        $this->get('/nao-existe')->assertNotFound()->assertInertia(fn (Assert $p) => $p->where('art', null));
    }

    public function test_curator_resolves_a_flagged_chapter(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'yppy-e']);
        $keep = Chapter::factory()->for($work)->published()->create(['slug' => 'edicao-9', 'review_flag' => 'Possível duplicata']);
        $drop = Chapter::factory()->for($work)->published()->create(['slug' => 'yppy-e-9', 'review_flag' => 'Possível duplicata']);
        $curator = User::factory()->create();
        $curator->grantRole(Role::Curator);

        $this->actingAs($curator)->get('/admin/curadoria')->assertInertia(fn (Assert $p) => $p->has('flagged', 2));

        $this->actingAs($curator)->post("/admin/curadoria/capitulos/{$keep->id}/conferir", ['decision' => 'keep']);
        $this->actingAs($curator)->post("/admin/curadoria/capitulos/{$drop->id}/conferir", ['decision' => 'remove']);

        $this->assertNull($keep->fresh()->review_flag);
        $this->assertTrue($keep->fresh()->isPublished());
        $this->assertSame(ReviewStatus::Rejected, $drop->fresh()->review_status);
        auth()->logout();
        $this->get('/leronline/yppy-e/yppy-e-9')->assertNotFound();
    }

    public function test_recommendations_follow_reading_history_and_respect_age(): void
    {
        $horror = Genre::create(['slug' => 'terror', 'name' => 'Terror']);
        $romance = Genre::create(['slug' => 'romance', 'name' => 'Romance']);
        $read = Work::factory()->published()->create(['title' => 'Lida']);
        $read->genres()->attach($horror);
        $match = Work::factory()->published()->create(['title' => 'Parecida']);
        $match->genres()->attach($horror);
        $other = Work::factory()->published()->create(['title' => 'Diferente']);
        $other->genres()->attach($romance);

        $adult = User::factory()->create(['birth_date' => '1990-01-01']);
        $chapter = Chapter::factory()->for($read)->published()->create();
        Recommendations::record($adult, $read->id, $chapter->id);

        $this->assertSame([$match->id, $other->id, $read->id], Recommendations::order($adult, [$read->id, $match->id, $other->id]));
        $this->actingAs($adult)->get('/')->assertInertia(fn (Assert $p) => $p->where('forYou.0.title', 'Parecida')->has('forYou', 2));
        $this->actingAs($adult)->get('/leronline')->assertInertia(fn (Assert $p) => $p
            ->where('filters.ordem', 'para-voce')
            ->where('works.0.title', 'Parecida'));

        // Menor de idade, idade desconhecida ou opção desligada: sem recomendações.
        $teen = User::factory()->create(['birth_date' => now()->subYears(15)->toDateString()]);
        Recommendations::record($teen, $read->id, $chapter->id);
        $this->actingAs($teen)->get('/')->assertInertia(fn (Assert $p) => $p->has('forYou', 0));

        $unknown = User::factory()->create();
        $this->actingAs($unknown)->get('/leronline')->assertInertia(fn (Assert $p) => $p->where('askBirthDate', true));

        $adult->forceFill(['recommendations_enabled' => false])->save();
        $this->actingAs($adult->fresh())->get('/')->assertInertia(fn (Assert $p) => $p->has('forYou', 0));
    }

    public function test_reading_a_chapter_records_history_for_logged_readers(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'obra']);
        Chapter::factory()->for($work)->published()->create(['slug' => 'cap-1']);
        $reader = User::factory()->create();

        $this->actingAs($reader)->get('/leronline/obra/cap-1');
        $this->actingAs($reader)->get('/leronline/obra/cap-1');

        $this->assertSame([$work->id => 1], Recommendations::history($reader));
    }
}
