<?php

namespace Tests\Feature\Admin;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Enums\WorkStatus;
use App\Models\Creator;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorksPanelTest extends TestCase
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

    private function cover(int $width = 600, int $height = 900): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        $path = tempnam(sys_get_temp_dir(), 'capa').'.png';
        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, 'capa.png', 'image/png', null, true);
    }

    private function workData(array $overrides = []): array
    {
        return $overrides + ['title' => 'Minha HQ', 'synopsis' => 'Uma história.', 'status' => WorkStatus::Ongoing->value];
    }

    public function test_panel_is_for_staff_and_authors_only(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->userWith())->get('/admin')->assertForbidden();
        $this->actingAs($this->userWith(Role::Author))->get('/admin')->assertOk();
        $this->actingAs($this->userWith(Role::Editor))->get('/admin')->assertOk();
    }

    public function test_my_account_link_sends_each_profile_to_the_right_place(): void
    {
        $this->actingAs($this->userWith())->get('/dashboard')->assertRedirect(route('profile.edit'));
        $this->actingAs($this->userWith(Role::Curator))->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_author_creates_a_draft_and_is_credited_automatically(): void
    {
        Storage::fake('public');
        $author = $this->userWith(Role::Author);

        $this->actingAs($author)->post('/admin/obras', $this->workData([
            'cover' => $this->cover(),
            'age_rating' => '18',     // autor não define classificação: deve ser ignorado
            'is_featured' => '1',     // nem destaque
            'slug' => 'slug-escolhido', // nem endereço
        ]))->assertRedirect();

        $work = Work::firstOrFail();
        $this->assertSame(ReviewStatus::Draft, $work->review_status);
        $this->assertNull($work->age_rating);
        $this->assertFalse((bool) $work->is_featured);
        $this->assertSame('minha-hq', $work->slug);
        $this->assertTrue($work->isOwnedBy($author));
        $this->assertSame($author->id, Creator::first()->user_id, 'perfil de produtor criado para o autor');
        $this->assertMatchesRegularExpression('#^works/'.$work->id.'/cover-[0-9a-f]{10}\.webp$#', $work->cover_path);
        Storage::disk('public')->assertExists($work->cover_path);
    }

    public function test_author_only_sees_their_own_works(): void
    {
        $author = $this->userWith(Role::Author);
        $this->actingAs($author)->post('/admin/obras', $this->workData(['title' => 'Minha']));
        Work::factory()->published()->create(['title' => 'De outra pessoa']);

        $this->actingAs($author)->get('/admin/obras')
            ->assertInertia(fn (Assert $page) => $page->has('works.data', 1)->where('works.data.0.title', 'Minha'));
        $this->actingAs($author)->get('/admin/obras/'.Work::where('title', 'De outra pessoa')->value('id').'/editar')->assertForbidden();

        $this->actingAs($this->userWith(Role::Editor))->get('/admin/obras')
            ->assertInertia(fn (Assert $page) => $page->has('works.data', 2));
    }

    public function test_submitting_requires_cover_and_synopsis(): void
    {
        $author = $this->userWith(Role::Author);
        $this->actingAs($author)->post('/admin/obras', $this->workData(['synopsis' => '']));
        $work = Work::firstOrFail();

        $this->actingAs($author)->post("/admin/obras/{$work->id}/enviar")->assertSessionHasErrors('submit');
        $this->assertSame(ReviewStatus::Draft, $work->fresh()->review_status);

        Storage::fake('public');
        $this->actingAs($author)->put("/admin/obras/{$work->id}", $this->workData(['cover' => $this->cover()]));
        $this->actingAs($author)->post("/admin/obras/{$work->id}/enviar")->assertSessionHasNoErrors();

        $this->assertSame(ReviewStatus::Pending, $work->fresh()->review_status);
    }

    public function test_curator_must_set_the_age_rating_to_approve(): void
    {
        $work = Work::factory()->pending()->create();
        $curator = $this->userWith(Role::Curator);

        $this->actingAs($curator)->post("/admin/curadoria/obras/{$work->id}/aprovar")->assertSessionHasErrors('age_rating');
        $this->assertSame(ReviewStatus::Pending, $work->fresh()->review_status);

        $this->actingAs($curator)->post("/admin/curadoria/obras/{$work->id}/aprovar", [
            'age_rating' => '14', 'age_rating_reason' => 'Violência moderada.', 'licensing' => 'licensed',
        ])->assertSessionHasNoErrors();

        $work->refresh();
        $this->assertTrue($work->isPublished());
        $this->assertSame('14', $work->age_rating);
        $this->assertSame($curator->id, $work->reviewed_by);
    }

    public function test_editor_cannot_approve_nor_set_the_age_rating(): void
    {
        $editor = $this->userWith(Role::Editor);
        $work = Work::factory()->pending()->create(['age_rating' => '12']);

        $this->actingAs($editor)->post("/admin/curadoria/obras/{$work->id}/aprovar", ['age_rating' => 'L'])->assertForbidden();
        $this->actingAs($editor)->get('/admin/curadoria')->assertForbidden();

        $this->actingAs($editor)->put("/admin/obras/{$work->id}", $this->workData(['title' => $work->title, 'age_rating' => 'L']));
        $this->assertSame('12', $work->fresh()->age_rating, 'editor não altera a classificação');
    }

    public function test_rejecting_requires_a_note_for_the_author(): void
    {
        $work = Work::factory()->pending()->create();
        $curator = $this->userWith(Role::Curator);

        $this->actingAs($curator)->post("/admin/curadoria/obras/{$work->id}/recusar")->assertSessionHasErrors('notes');
        $this->actingAs($curator)->post("/admin/curadoria/obras/{$work->id}/recusar", ['notes' => 'Faltou revisar o português.']);

        $this->assertSame(ReviewStatus::Rejected, $work->fresh()->review_status);
        $this->assertSame('Faltou revisar o português.', $work->fresh()->review_notes);
    }

    public function test_author_editing_an_approved_work_creates_a_pending_revision(): void
    {
        $author = $this->userWith(Role::Author);
        $work = Work::factory()->published()->create(['title' => 'No ar', 'age_rating' => '12']);
        $work->creators()->attach(Creator::factory()->create(['user_id' => $author->id]), ['role' => 'author']);

        $this->actingAs($author)->put("/admin/obras/{$work->id}", $this->workData(['title' => 'Título novo', 'synopsis' => $work->synopsis]));

        $this->assertSame('No ar', $work->fresh()->title, 'a versão no ar não muda');
        $revision = $work->revisions()->firstOrFail();
        $this->assertSame(['title' => 'Título novo'], $revision->proposedChanges());

        $this->actingAs($this->userWith(Role::Curator))->post("/admin/curadoria/alteracoes/{$revision->id}/aprovar");

        $this->assertSame('Título novo', $work->fresh()->title);
        $this->assertSame('12', $work->fresh()->age_rating);
    }

    public function test_cover_above_the_megapixel_limit_is_rejected_with_a_clear_message(): void
    {
        $this->actingAs($this->userWith(Role::Author))
            ->post('/admin/obras', $this->workData(['cover' => $this->cover(8000, 6000)]))
            ->assertSessionHasErrors(['cover' => 'A capa tem 8.000 × 6.000 pixels. Envie uma versão com até 40 megapixels (ex.: 4000 × 6000).']);

        $this->assertSame(0, Work::count());
    }

    public function test_only_admin_deletes_works(): void
    {
        $work = Work::factory()->create(['title' => 'Minha Obra']);

        $this->actingAs($this->userWith(Role::Curator))->delete("/admin/obras/{$work->id}", ['confirm_title' => 'Minha Obra'])->assertForbidden();
        $this->actingAs($this->userWith(Role::Admin))->delete("/admin/obras/{$work->id}", ['confirm_title' => ' minha obra '])->assertRedirect('/admin/obras');

        $this->assertSoftDeleted($work);
    }

    public function test_removing_a_work_requires_typing_its_title(): void
    {
        $work = Work::factory()->create(['title' => 'Minha Obra']);
        $admin = $this->userWith(Role::Admin);

        $this->actingAs($admin)->delete("/admin/obras/{$work->id}")->assertSessionHasErrors('confirm_title');
        $this->actingAs($admin)->delete("/admin/obras/{$work->id}", ['confirm_title' => 'Outra'])->assertSessionHasErrors('confirm_title');

        $this->assertNotSoftDeleted($work);
    }

    public function test_admin_restores_a_removed_work(): void
    {
        $work = Work::factory()->create(['title' => 'Minha Obra']);
        $work->delete();
        $admin = $this->userWith(Role::Admin);

        $this->actingAs($admin)->get('/admin/obras')->assertInertia(fn ($page) => $page
            ->where('removed.0.id', $work->id));
        $this->actingAs($this->userWith(Role::Curator))->post("/admin/obras/{$work->id}/restaurar")->assertForbidden();

        $this->actingAs($admin)->post("/admin/obras/{$work->id}/restaurar")->assertRedirect("/admin/obras/{$work->id}/editar");

        $this->assertNotSoftDeleted($work);
    }

    public function test_curation_queue_lists_pending_items(): void
    {
        Work::factory()->pending()->create(['title' => 'Aguardando']);
        Work::factory()->published()->create(['title' => 'Já aprovada']);

        $this->actingAs($this->userWith(Role::Curator))->get('/admin/curadoria')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/curation/Index')
                ->has('works', 1)
                ->where('works.0.title', 'Aguardando'));
    }
}
