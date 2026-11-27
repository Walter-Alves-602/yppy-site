<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\AuthorApplication;
use App\Models\Chapter;
use App\Models\Creator;
use App\Models\User;
use App\Models\Work;
use App\Policies\WorkPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurationTest extends TestCase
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

    private function authorOf(Work $work): User
    {
        $author = $this->userWith(Role::Author);
        $creator = Creator::factory()->create(['user_id' => $author->id]);
        $work->creators()->attach($creator, ['role' => 'author']);

        return $author;
    }

    public function test_only_approved_and_published_works_are_public(): void
    {
        $published = Work::factory()->published()->create();
        Work::factory()->create();                                   // rascunho
        Work::factory()->pending()->create();                        // aguardando
        Work::factory()->published()->create(['published_at' => now()->addWeek()]); // agendada
        Work::factory()->create(['review_status' => ReviewStatus::Rejected, 'published_at' => now()->subDay()]);

        $this->assertSame([$published->id], Work::published()->pluck('id')->all());
    }

    public function test_pending_work_is_hidden_from_public_but_visible_to_its_author_and_staff(): void
    {
        $work = Work::factory()->pending()->create();
        $author = $this->authorOf($work);

        $this->assertFalse((new WorkPolicy)->view(null, $work));
        $this->assertFalse($this->userWith()->can('view', $work), 'leitor comum');
        $this->assertTrue($author->can('view', $work), 'o próprio autor');
        $this->assertTrue($this->userWith(Role::Curator)->can('view', $work));
        $this->assertTrue($this->userWith(Role::Editor)->can('view', $work));
    }

    public function test_only_curators_and_admins_can_approve(): void
    {
        $work = Work::factory()->pending()->create();

        $this->assertTrue($this->userWith(Role::Curator)->can('review', $work));
        $this->assertTrue($this->userWith(Role::Admin)->can('review', $work));
        $this->assertFalse($this->userWith(Role::Editor)->can('review', $work));
        $this->assertFalse($this->authorOf($work)->can('review', $work));
    }

    public function test_approving_publishes_the_work(): void
    {
        $work = Work::factory()->pending()->create();
        $curator = $this->userWith(Role::Curator);

        $work->approve($curator, 'Dentro dos critérios.');

        $work->refresh();
        $this->assertTrue($work->isPublished());
        $this->assertSame($curator->id, $work->reviewed_by);
        $this->assertSame('Dentro dos critérios.', $work->review_notes);
    }

    public function test_new_chapter_of_an_approved_work_still_needs_approval(): void
    {
        $work = Work::factory()->published()->create();
        $chapter = Chapter::factory()->for($work)->pending()->create();

        $this->assertFalse(Chapter::visible()->whereKey($chapter->id)->exists());

        $chapter->approve($this->userWith(Role::Curator));

        $this->assertTrue(Chapter::visible()->whereKey($chapter->id)->exists());
    }

    public function test_chapter_of_an_unpublished_work_is_never_public(): void
    {
        $chapter = Chapter::factory()->for(Work::factory()->pending())->published()->create();

        $this->assertFalse(Chapter::visible()->whereKey($chapter->id)->exists());
    }

    public function test_author_edits_only_their_own_works(): void
    {
        $mine = Work::factory()->create();
        $author = $this->authorOf($mine);
        $other = Work::factory()->create();

        $this->assertTrue($author->can('update', $mine));
        $this->assertFalse($author->can('update', $other));
        $this->assertTrue($author->can('create', [Chapter::class, $mine]));
        $this->assertFalse($author->can('create', [Chapter::class, $other]));
    }

    public function test_revision_keeps_the_live_version_until_approved(): void
    {
        $work = Work::factory()->published()->create(['title' => 'Título no ar']);
        $revision = $work->revisions()->make(['changes' => ['title' => 'Título novo', 'slug' => 'nao-pode']]);
        $revision->forceFill(['submitted_by' => $this->authorOf($work)->id])->save();

        $this->assertSame('Título no ar', $work->fresh()->title);

        $revision->approve($this->userWith(Role::Curator));

        $work->refresh();
        $this->assertSame('Título novo', $work->title);
        $this->assertNotSame('nao-pode', $work->slug, 'só campos permitidos são aplicados');
        $this->assertSame(ReviewStatus::Approved, $revision->fresh()->status);
    }

    public function test_approving_an_author_application_grants_the_author_role(): void
    {
        $reader = $this->userWith();
        $application = $reader->authorApplications()->create(['message' => 'Quero publicar minha HQ.']);

        $this->assertFalse($reader->hasRole(Role::Author));

        $application->approve($this->userWith(Role::Curator));

        $this->assertTrue($reader->fresh()->hasRole(Role::Author));
        $this->assertSame(ReviewStatus::Approved, AuthorApplication::first()->status);
    }

    public function test_roles_are_cumulative(): void
    {
        $user = $this->userWith(Role::Author, Role::Curator);

        $this->assertTrue($user->hasRole(Role::Author));
        $this->assertTrue($user->isReviewer());
        $this->assertTrue($user->isStaff());

        $user->revokeRole(Role::Curator);

        $this->assertFalse($user->isReviewer());
        $this->assertTrue($user->hasRole(Role::Author));
    }
}
