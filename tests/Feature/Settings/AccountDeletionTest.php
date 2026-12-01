<?php

namespace Tests\Feature\Settings;

use App\Models\Comment;
use App\Models\User;
use App\Models\Work;
use App\Notifications\AccountDeletionScheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function requestDeletion(User $user): void
    {
        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('home'));
    }

    public function test_deletion_suspends_account_and_sends_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->requestDeletion($user);

        $this->assertGuest();
        $user->refresh();
        $this->assertNotNull($user->deletion_requested_at);
        $this->assertSame(now()->addDays(30)->toDateString(), $user->deletionDate()?->toDateString());
        Notification::assertSentTo($user, AccountDeletionScheduled::class);
    }

    public function test_logging_in_within_grace_period_cancels_deletion(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->requestDeletion($user);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()?->deletion_requested_at);
    }

    public function test_purge_only_deletes_accounts_past_the_grace_period(): void
    {
        $expired = User::factory()->create();
        $expired->forceFill(['deletion_requested_at' => now()->subDays(31)])->save();
        $recent = User::factory()->create();
        $recent->forceFill(['deletion_requested_at' => now()->subDays(29)])->save();
        $active = User::factory()->create();

        $this->artisan('accounts:purge')->assertSuccessful();

        $this->assertNull($expired->fresh());
        $this->assertNotNull($recent->fresh());
        $this->assertNotNull($active->fresh());
    }

    public function test_comments_of_suspended_account_are_hidden(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $work = Work::factory()->create();
        foreach ([$user, $other] as $author) {
            DB::table('comments')->insert([
                'commentable_type' => 'work',
                'commentable_id' => $work->id,
                'user_id' => $author->id,
                'body' => "Comentário de {$author->id}",
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $user->forceFill(['deletion_requested_at' => now()])->save();

        $this->assertSame([$other->id], Comment::approved()->pluck('user_id')->all());
    }

    public function test_other_devices_are_signed_out(): void
    {
        Notification::fake();
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'outro-aparelho',
            'user_id' => $user->id,
            'ip_address' => null,
            'user_agent' => null,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->requestDeletion($user);

        $this->assertFalse(DB::table('sessions')->where('user_id', $user->id)->exists());
    }
}
