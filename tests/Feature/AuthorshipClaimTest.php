<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\AuthorshipClaim;
use App\Models\Creator;
use App\Models\User;
use App\Models\Work;
use App\Notifications\AuthorshipClaimReviewed;
use App\Notifications\AuthorshipClaimSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthorshipClaimTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['yppy.notify.author_applications' => 'curadoria@example.com']);

        $this->creator = Creator::factory()->create(['slug' => 'ana', 'name' => 'Ana', 'pollen_reserved' => 0]);
        $work = Work::factory()->published()->create(['slug' => 'obra']);
        $work->creators()->attach($this->creator, ['role' => 'author']);
    }

    private function claim(User $user, array $data = [])
    {
        return $this->actingAs($user)->post('/autores/ana/reivindicar', $data + [
            'message' => 'Eu desenhei e escrevi esta HQ em 2023.',
            'evidence_urls' => ['https://instagram.com/ana/post-da-hq'],
        ]);
    }

    private function curator(): User
    {
        $curator = User::factory()->create();
        $curator->grantRole(Role::Curator);

        return $curator;
    }

    public function test_work_page_offers_the_claim_and_the_form_requires_evidence(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('claimableCreators.0.name', 'Ana'));

        $this->claim($user, ['evidence_urls' => []])->assertSessionHasErrors('evidence_urls');
        $this->claim($user)->assertSessionHasNoErrors();
        $this->claim($user); // repetir não duplica

        $this->assertSame(1, AuthorshipClaim::count());
        Notification::assertSentTimes(AuthorshipClaimSubmitted::class, 1);
        $this->actingAs($user)->get('/autores/ana/reivindicar')->assertInertia(fn (Assert $p) => $p->where('pending', true));
    }

    public function test_approval_links_the_account_grants_author_and_transfers_pollen(): void
    {
        $this->creator->forceFill(['pollen_reserved' => 0])->save();
        $user = User::factory()->create();
        $rival = User::factory()->create();
        $this->claim($user);
        $this->claim($rival);

        // Pólen acumulado antes da conta existir.
        $reader = User::factory()->create();
        $this->actingAs($reader)->post('/leronline/obra/comentarios', ['body' => 'Comentário bacana']);
        $this->assertSame(2, $this->creator->fresh()->pollen_reserved);

        $claim = AuthorshipClaim::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($this->curator())->post("/admin/curadoria/autoria/{$claim->id}/aprovar")->assertSessionHasNoErrors();

        $this->assertSame($user->id, $this->creator->fresh()->user_id);
        $this->assertTrue($user->fresh()->hasRole(Role::Author));
        $this->assertSame(2, $user->fresh()->pollen_balance, 'retroativo');
        $this->assertSame(0, $this->creator->fresh()->pollen_reserved);
        $this->assertSame(ReviewStatus::Rejected, AuthorshipClaim::where('user_id', $rival->id)->firstOrFail()->status);
        Notification::assertSentTo($user, AuthorshipClaimReviewed::class);

        // Agora a conta edita a obra (como autora).
        $this->assertTrue($user->fresh()->can('update', Work::where('slug', 'obra')->firstOrFail()));
    }

    public function test_rejection_requires_a_note(): void
    {
        $user = User::factory()->create();
        $this->claim($user);
        $claim = AuthorshipClaim::firstOrFail();
        $curator = $this->curator();

        $this->actingAs($curator)->post("/admin/curadoria/autoria/{$claim->id}/recusar")->assertSessionHasErrors('notes');
        $this->actingAs($curator)->post("/admin/curadoria/autoria/{$claim->id}/recusar", ['notes' => 'Os links não mostram a HQ.']);

        $this->assertSame(ReviewStatus::Rejected, $claim->fresh()->status);
        $this->assertNull($this->creator->fresh()->user_id);
        Notification::assertSentTo($user, AuthorshipClaimReviewed::class);
    }

    public function test_cannot_claim_a_linked_creator_or_with_an_account_already_linked(): void
    {
        $owner = User::factory()->create();
        Creator::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($owner)->get('/autores/ana/reivindicar')->assertForbidden();

        $this->creator->forceFill(['user_id' => User::factory()->create()->id])->save();
        $this->actingAs(User::factory()->create())->get('/autores/ana/reivindicar')->assertForbidden();
    }

    public function test_only_reviewers_decide_and_guests_must_log_in(): void
    {
        $this->get('/autores/ana/reivindicar')->assertRedirect('/login');

        $this->claim(User::factory()->create());
        $editor = User::factory()->create();
        $editor->grantRole(Role::Editor);
        $this->actingAs($editor)->post('/admin/curadoria/autoria/'.AuthorshipClaim::firstOrFail()->id.'/aprovar')->assertForbidden();
    }
}
