<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'birth_date' => '2000-05-10',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_birth_date_is_required_and_children_cannot_register(): void
    {
        $data = ['name' => 'Criança', 'email' => 'kid@example.com', 'password' => 'password', 'password_confirmation' => 'password'];

        $this->post(route('register.store'), $data)->assertSessionHasErrors('birth_date');
        $this->post(route('register.store'), $data + ['birth_date' => now()->subYears(9)->toDateString()])
            ->assertSessionHasErrors(['birth_date' => 'Para criar uma conta é preciso ter pelo menos 12 anos. Crianças podem ler a Área infantil sem conta.']);
        $this->assertGuest();

        $this->post(route('register.store'), $data + ['birth_date' => now()->subYears(13)->toDateString()]);
        $this->assertAuthenticated();
        $this->assertTrue(User::where('email', 'kid@example.com')->firstOrFail()->isMinor());
    }
}
