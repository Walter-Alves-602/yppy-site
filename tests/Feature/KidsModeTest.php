<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\User;
use App\Models\Work;
use App\Support\KidsMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KidsModeTest extends TestCase
{
    use RefreshDatabase;

    private Work $kids;

    private Work $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kids = Work::factory()->published()->create(['slug' => 'infantil-obra', 'age_rating' => 'L', 'is_kids' => true]);
        Chapter::factory()->for($this->kids)->published()->create(['slug' => 'cap-1']);
        $this->other = Work::factory()->published()->create(['slug' => 'adulta', 'age_rating' => '16']);
    }

    /** Requisições "com o modo ligado" (cookie com o hash do código). */
    private function inKidsMode(string $pin = '1234'): static
    {
        return $this->withCookie(KidsMode::COOKIE, Hash::make($pin));
    }

    public function test_parent_turns_it_on_with_a_four_digit_code(): void
    {
        $this->post('/infantil/ativar', ['pin' => '12', 'pin_confirmation' => '12'])->assertSessionHasErrors('pin');
        $this->post('/infantil/ativar', ['pin' => '1234', 'pin_confirmation' => '4321'])->assertSessionHasErrors('pin');

        $this->post('/infantil/ativar', ['pin' => '1234', 'pin_confirmation' => '1234'])
            ->assertRedirect('/infantil')
            ->assertCookie(KidsMode::COOKIE);
    }

    public function test_only_the_kids_area_opens_while_it_is_on(): void
    {
        $this->inKidsMode()->get('/infantil')->assertOk()->assertInertia(fn (Assert $p) => $p->where('kidsMode', true));
        $this->inKidsMode()->get('/leronline/infantil-obra')->assertOk();
        $this->inKidsMode()->get('/leronline/infantil-obra/cap-1')->assertOk();

        foreach (['/', '/leronline', '/leronline/adulta', '/autores', '/login', '/register', '/contato', '/settings/profile', '/sobre'] as $url) {
            $this->inKidsMode()->get($url)->assertRedirect('/infantil');
        }
    }

    public function test_nothing_can_be_posted_while_it_is_on(): void
    {
        $reader = User::factory()->create();

        $this->inKidsMode()->actingAs($reader)->post('/leronline/infantil-obra/comentarios', ['body' => 'Oi!'])->assertRedirect('/infantil');
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_leaving_requires_the_code(): void
    {
        $this->inKidsMode()->get('/infantil/sair')->assertOk()->assertInertia(fn (Assert $p) => $p->component('public/kids/Exit'));

        $this->inKidsMode()->post('/infantil/sair', ['pin' => '0000'])->assertSessionHasErrors('pin');
        $this->inKidsMode()->post('/infantil/sair', ['pin' => '1234'])->assertRedirect('/')->assertCookieExpired(KidsMode::COOKIE);
    }

    public function test_kids_area_invites_parents_when_it_is_off(): void
    {
        $this->get('/infantil')->assertInertia(fn (Assert $p) => $p->where('kidsMode', false));
        $this->get('/infantil/ativar')->assertOk()->assertInertia(fn (Assert $p) => $p->component('public/kids/Activate'));
        $this->get('/leronline/adulta')->assertOk();
    }
}
