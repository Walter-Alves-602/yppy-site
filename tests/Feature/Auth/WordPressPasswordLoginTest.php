<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\Auth\WordPressPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WordPressPasswordLoginTest extends TestCase
{
    use RefreshDatabase;

    private function legacyUser(string $password, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        // Grava direto no banco: o cast "hashed" do model re-hashearia o valor.
        DB::table('users')->where('id', $user->id)->update(['password' => WordPressPassword::make($password)]);

        return $user->fresh();
    }

    public function test_wordpress_hash_is_validated(): void
    {
        $hash = WordPressPassword::make('segredo123');

        $this->assertTrue(WordPressPassword::isLegacyHash($hash));
        $this->assertTrue(WordPressPassword::check('segredo123', $hash));
        $this->assertFalse(WordPressPassword::check('errada', $hash));
        $this->assertFalse(WordPressPassword::check('segredo123', Hash::make('segredo123')));
    }

    public function test_imported_user_can_log_in_and_password_is_rehashed(): void
    {
        $user = $this->legacyUser('senha-do-wordpress');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'senha-do-wordpress',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);

        $stored = DB::table('users')->where('id', $user->id)->value('password');
        $this->assertFalse(WordPressPassword::isLegacyHash($stored));
        $this->assertTrue(Hash::check('senha-do-wordpress', $stored));
    }

    public function test_imported_user_with_wrong_password_is_rejected(): void
    {
        $user = $this->legacyUser('senha-do-wordpress');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'outra',
        ]);

        $this->assertGuest();
        $this->assertTrue(WordPressPassword::isLegacyHash(DB::table('users')->where('id', $user->id)->value('password')));
    }

    public function test_user_can_log_in_with_username_and_case_insensitive_email(): void
    {
        $user = $this->legacyUser('abc12345', ['username' => 'leitor_antigo', 'email' => 'leitor@example.com']);

        $this->post(route('login.store'), ['email' => 'leitor_antigo', 'password' => 'abc12345']);
        $this->assertAuthenticatedAs($user);

        auth()->logout();

        $this->post(route('login.store'), ['email' => 'LEITOR@Example.com', 'password' => 'abc12345']);
        $this->assertAuthenticatedAs($user);
    }
}
