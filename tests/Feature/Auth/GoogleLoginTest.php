<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\KidsMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.client_id' => 'client-id', 'services.google.client_secret' => 'client-secret']);
    }

    private function fakeGoogle(string $email = 'leitora@example.com', bool $verified = true, string $id = 'g-123'): void
    {
        $google = (new GoogleUser)->setRaw(['email_verified' => $verified])->map([
            'id' => $id,
            'name' => 'Leitora Google',
            'email' => $email,
        ]);

        Socialite::shouldReceive('driver->user')->andReturn($google);
    }

    public function test_button_only_appears_when_configured(): void
    {
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('googleLogin', true));
        $this->get(route('register'))->assertInertia(fn (Assert $page) => $page->where('googleLogin', true));

        config(['services.google.client_id' => null]);

        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('googleLogin', false));
        $this->get(route('google.redirect'))->assertNotFound();
    }

    public function test_redirects_to_google(): void
    {
        $response = $this->get(route('google.redirect'));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/', (string) $response->headers->get('Location'));
    }

    public function test_existing_account_with_same_email_is_linked_and_logged_in(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'Leitora@Example.com']);
        $this->fakeGoogle();

        $this->get(route('google.callback'))->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertSame('g-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_linked_account_logs_in_by_google_id_even_after_email_change(): void
    {
        $user = User::factory()->create(['email' => 'outro@example.com']);
        $user->forceFill(['google_id' => 'g-123'])->save();
        $this->fakeGoogle();

        $this->get(route('google.callback'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public function test_new_person_confirms_birth_date_before_account_is_created(): void
    {
        $this->fakeGoogle('nova@example.com');

        $this->get(route('google.callback'))->assertRedirect(route('google.complete'));
        $this->assertGuest();
        $this->assertSame(0, User::count());

        $this->get(route('google.complete'))->assertInertia(fn (Assert $page) => $page
            ->component('auth/GoogleComplete')
            ->where('email', 'nova@example.com')
            ->where('name', 'Leitora Google'));

        $this->post(route('google.store'), ['name' => 'Nova Leitora', 'birth_date' => '2000-05-10'])
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Nova Leitora', $user->name);
        $this->assertSame('g-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('2000-05-10', $user->birth_date?->toDateString());
    }

    public function test_minimum_age_applies_to_google_signup(): void
    {
        $this->fakeGoogle('crianca@example.com');
        $this->get(route('google.callback'));

        $this->post(route('google.store'), ['name' => 'Criança', 'birth_date' => now()->subYears(10)->toDateString()])
            ->assertSessionHasErrors('birth_date');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_unconfirmed_google_email_is_refused(): void
    {
        User::factory()->create(['email' => 'leitora@example.com']);
        $this->fakeGoogle(verified: false);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('google_error');

        $this->assertGuest();
    }

    public function test_cancelled_login_returns_to_login_page(): void
    {
        $this->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('google_error');
    }

    public function test_two_factor_is_still_required(): void
    {
        $user = User::factory()->create(['email' => 'leitora@example.com']);
        $user->forceFill([
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code'])),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->fakeGoogle();

        $this->get(route('google.callback'))
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.id', $user->id);

        $this->assertGuest();
    }

    public function test_signup_page_without_google_session_goes_to_login(): void
    {
        $this->get(route('google.complete'))->assertRedirect(route('login'));
        $this->post(route('google.store'), ['name' => 'X', 'birth_date' => '2000-01-01'])->assertRedirect(route('login'));
    }

    private function googleOnlyUser(): User
    {
        $user = User::factory()->create(['email' => 'leitora@example.com']);
        $user->forceFill(['google_id' => 'g-123', 'has_password' => false])->save();

        return $user;
    }

    public function test_google_signup_marks_account_without_password(): void
    {
        $this->fakeGoogle('nova@example.com');
        $this->get(route('google.callback'));
        $this->post(route('google.store'), ['name' => 'Nova', 'birth_date' => '2000-05-10']);

        $this->assertFalse(User::sole()->hasPassword());
    }

    public function test_google_account_confirms_identity_with_google_to_open_security_page(): void
    {
        $user = $this->googleOnlyUser();

        $this->actingAs($user)->get(route('security.edit'))->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertInertia(fn (Assert $page) => $page
            ->where('hasPassword', false)
            ->where('googleConfirm', true));

        $this->get(route('google.confirm'))->assertRedirect();
        $this->fakeGoogle();

        $this->get(route('google.callback'))->assertRedirect(route('security.edit'));
        $this->get(route('security.edit'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('hasPassword', false));
    }

    public function test_confirmation_with_another_google_account_is_refused(): void
    {
        $user = $this->googleOnlyUser();

        $this->actingAs($user)->get(route('google.confirm'));
        $this->fakeGoogle(id: 'g-outra');

        $this->get(route('google.callback'))
            ->assertRedirect(route('password.confirm'))
            ->assertSessionHas('google_error');
        $this->get(route('security.edit'))->assertRedirect(route('password.confirm'));
    }

    public function test_google_account_creates_password_without_current_one(): void
    {
        $user = $this->googleOnlyUser();

        $this->actingAs($user)
            ->put(route('user-password.update'), ['password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue($user->hasPassword());

        // A partir daí, trocar a senha volta a pedir a atual.
        $this->put(route('user-password.update'), ['password' => 'outra-senha-123', 'password_confirmation' => 'outra-senha-123'])
            ->assertSessionHasErrors('current_password');
    }

    public function test_google_account_deletes_by_typing_excluir(): void
    {
        $user = $this->googleOnlyUser();

        $this->actingAs($user)->delete(route('profile.destroy'), ['confirmation' => 'sim'])
            ->assertSessionHasErrors('confirmation');
        $this->assertNull($user->fresh()?->deletion_requested_at);

        $this->delete(route('profile.destroy'), ['confirmation' => 'EXCLUIR'])->assertRedirect(route('home'));
        $this->assertNotNull($user->fresh()?->deletion_requested_at);
    }

    public function test_kids_mode_blocks_google_login(): void
    {
        $this->withCookie(KidsMode::COOKIE, 'hash')
            ->get(route('google.redirect'))
            ->assertRedirect(route('catalog.kids'));
    }
}
