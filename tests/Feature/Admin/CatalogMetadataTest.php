<?php

namespace Tests\Feature\Admin;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Enums\WorkLicensing;
use App\Enums\WorkStatus;
use App\Models\Style;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Metadados do briefing: estilo, vínculo, justificativa da classificação e área infantil.
 */
class CatalogMetadataTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(Role ...$roles): User
    {
        $user = User::factory()->create();
        foreach ($roles as $role) {
            $user->grantRole($role);
        }

        return $user;
    }

    private function approve(User $curator, Work $work, array $data)
    {
        return $this->actingAs($curator)->post("/admin/curadoria/obras/{$work->id}/aprovar", $data);
    }

    public function test_provisional_styles_exist(): void
    {
        $this->assertSame(['HQ', 'Mangá', 'Tirinha', 'Webtoon'], Style::orderBy('name')->pluck('name')->all());
    }

    public function test_approval_requires_reason_and_licensing(): void
    {
        $work = Work::factory()->pending()->create();
        $curator = $this->userWith(Role::Curator);

        $this->approve($curator, $work, ['age_rating' => '16'])->assertSessionHasErrors(['age_rating_reason', 'licensing']);
        $this->assertSame(ReviewStatus::Pending, $work->fresh()->review_status);

        $this->approve($curator, $work, ['age_rating' => '16', 'age_rating_reason' => 'Ecchi.', 'licensing' => 'licensed'])->assertSessionHasNoErrors();

        $work->refresh();
        $this->assertTrue($work->isPublished());
        $this->assertSame('Ecchi.', $work->age_rating_reason);
        $this->assertSame(WorkLicensing::Licensed, $work->licensing);
    }

    public function test_free_rating_needs_no_reason_and_only_free_works_go_to_the_kids_area(): void
    {
        $curator = $this->userWith(Role::Curator);

        $teen = Work::factory()->pending()->create();
        $this->approve($curator, $teen, ['age_rating' => '12', 'age_rating_reason' => 'Sustos.', 'licensing' => 'independent', 'is_kids' => '1'])
            ->assertSessionHasErrors('is_kids');

        $kids = Work::factory()->pending()->create();
        $this->approve($curator, $kids, ['age_rating' => 'L', 'licensing' => 'independent', 'is_kids' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($kids->fresh()->is_kids);
    }

    public function test_staff_sets_style_and_licensing_but_only_reviewers_set_reason_and_kids_area(): void
    {
        $style = Style::where('slug', 'manga')->firstOrFail();
        $work = Work::factory()->pending()->create();
        $payload = [
            'title' => $work->title, 'status' => WorkStatus::Ongoing->value, 'style_id' => $style->id, 'licensing' => 'licensed',
            'age_rating' => 'L', 'age_rating_reason' => 'Nada impróprio.', 'is_kids' => '1',
        ];

        $this->actingAs($this->userWith(Role::Editor))->put("/admin/obras/{$work->id}", $payload)->assertSessionHasNoErrors();
        $work->refresh();
        $this->assertSame($style->id, $work->style_id);
        $this->assertSame(WorkLicensing::Licensed, $work->licensing);
        $this->assertNull($work->age_rating_reason, 'editor não define a justificativa');
        $this->assertFalse($work->is_kids);

        $this->actingAs($this->userWith(Role::Curator))->put("/admin/obras/{$work->id}", $payload)->assertSessionHasNoErrors();
        $work->refresh();
        $this->assertSame('Nada impróprio.', $work->age_rating_reason);
        $this->assertTrue($work->is_kids);
    }

    public function test_author_cannot_set_licensing(): void
    {
        $author = $this->userWith(Role::Author);
        $this->actingAs($author)->post('/admin/obras', ['title' => 'Minha HQ', 'status' => 'ongoing', 'licensing' => 'licensed'])->assertSessionHasNoErrors();

        $this->assertNull(Work::firstOrFail()->licensing);
    }

    public function test_published_work_cannot_lose_its_licensing_or_reason(): void
    {
        $work = Work::factory()->published()->create(['age_rating' => '14', 'age_rating_reason' => 'Violência.']);

        $this->actingAs($this->userWith(Role::Curator))->put("/admin/obras/{$work->id}", [
            'title' => $work->title, 'status' => 'ongoing', 'licensing' => '', 'age_rating' => '14', 'age_rating_reason' => '',
        ])->assertSessionHasErrors(['licensing', 'age_rating_reason']);
    }

    public function test_deleting_a_style_clears_it_from_works(): void
    {
        $style = Style::firstOrFail();
        $work = Work::factory()->create(['style_id' => $style->id]);

        $this->actingAs($this->userWith(Role::Editor))->delete("/admin/generos-e-tags/estilos/{$style->id}");

        $this->assertModelMissing($style);
        $this->assertNull($work->fresh()->style_id);
    }

    public function test_work_page_shows_style_licensing_and_reason(): void
    {
        $style = Style::where('slug', 'manga')->firstOrFail();
        Work::factory()->published()->create([
            'slug' => 'obra', 'style_id' => $style->id, 'age_rating' => '16', 'age_rating_reason' => 'Ecchi.',
        ]);

        $this->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('work.style.name', 'Mangá')
            ->where('work.licensing.label', 'Produção independente')
            ->where('work.ageRating', '16')
            ->where('work.ageRatingReason', 'Ecchi.'));
    }
}
