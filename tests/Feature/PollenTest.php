<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Creator;
use App\Models\User;
use App\Models\WalletEntry;
use App\Models\Work;
use App\Support\Pollen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PollenTest extends TestCase
{
    use RefreshDatabase;

    private Work $work;

    private Chapter $chapter;

    private User $author;

    private Creator $linked;

    private Creator $unlinked;

    protected function setUp(): void
    {
        parent::setUp();
        $this->work = Work::factory()->published()->create(['slug' => 'obra']);
        $this->chapter = Chapter::factory()->for($this->work)->published()->create(['slug' => 'cap-1']);

        // Roteirista com conta ligada; artista sem conta (Pólen fica reservado).
        $this->author = User::factory()->create();
        $this->linked = Creator::factory()->create(['user_id' => $this->author->id]);
        $this->unlinked = Creator::factory()->create();
        $this->work->creators()->attach($this->linked, ['role' => 'author', 'position' => 0]);
        $this->work->creators()->attach($this->unlinked, ['role' => 'artist', 'position' => 1]);
        // A mesma pessoa em duas funções recebe uma vez só.
        $this->work->creators()->attach($this->unlinked, ['role' => 'colorist', 'position' => 2]);
    }

    private function balance(User $user): int
    {
        return (int) $user->fresh()->pollen_balance;
    }

    private function like(User $reader): void
    {
        $this->actingAs($reader)->post('/leronline/obra/cap-1/curtir');
    }

    public function test_liking_credits_reader_and_each_author_once(): void
    {
        $reader = User::factory()->create();

        $this->like($reader);
        $this->like($reader); // descurte
        $this->like($reader); // curte de novo: não gera outra vez

        $this->assertSame(1, $this->balance($reader));
        $this->assertSame(1, $this->balance($this->author));
        $this->assertSame(1, $this->unlinked->fresh()->pollen_reserved, 'artista sem conta: reservado, uma vez só');
        $this->assertSame(1, \DB::table('chapter_likes')->count());
    }

    public function test_comment_credits_once_per_chapter_per_day_and_is_reversed_if_removed(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)->post('/leronline/obra/cap-1/comentarios', ['body' => 'Que capítulo lindo!']);
        $this->actingAs($reader)->post('/leronline/obra/cap-1/comentarios', ['body' => 'Mais um comentário']);
        $this->assertSame(2, $this->balance($reader));
        $this->assertSame(2, $this->balance($this->author));

        // Na obra (outro lugar) vale de novo.
        $this->actingAs($reader)->post('/leronline/obra/comentarios', ['body' => 'Amei a obra toda']);
        $this->assertSame(4, $this->balance($reader));

        // Moderação marca o 1º como spam: estorna para todos.
        $editor = User::factory()->create();
        $editor->grantRole(Role::Editor);
        $first = Comment::orderBy('id')->firstOrFail();
        $this->actingAs($editor)->put("/admin/comentarios/{$first->id}", ['status' => 'spam']);

        $this->assertSame(2, $this->balance($reader));
        $this->assertSame(2, $this->balance($this->author));
        $this->assertSame(2, $this->unlinked->fresh()->pollen_reserved);
        $this->assertSame(1, WalletEntry::whereNotNull('reversed_at')->where('user_id', $reader->id)->count());
    }

    public function test_comment_waiting_for_moderation_earns_only_when_published(): void
    {
        $reader = User::factory()->create();
        $this->actingAs($reader)->post('/leronline/obra/cap-1/comentarios', ['body' => 'Veja www.exemplo.com']);
        $this->assertSame(0, $this->balance($reader));

        $editor = User::factory()->create();
        $editor->grantRole(Role::Editor);
        $this->actingAs($editor)->put('/admin/comentarios/'.Comment::firstOrFail()->id, ['status' => 'approved']);

        $this->assertSame(2, $this->balance($reader));
    }

    public function test_author_acting_on_own_work_earns_nothing(): void
    {
        $this->like($this->author);

        $this->assertSame(0, WalletEntry::count());
    }

    public function test_kids_and_unpublished_works_do_not_earn(): void
    {
        $this->work->forceFill(['age_rating' => 'L', 'is_kids' => true])->save();
        $this->like(User::factory()->create());

        $this->assertSame(0, WalletEntry::count());
    }

    public function test_daily_limit(): void
    {
        $reader = User::factory()->create();
        $chapters = Chapter::factory()->for($this->work)->published()->count(Pollen::DAILY_LIMIT + 3)->create();

        foreach ($chapters as $chapter) {
            Pollen::reward('like', $reader, $this->work, $chapter, "{$reader->id}:{$chapter->id}");
        }

        $this->assertSame(Pollen::DAILY_LIMIT, $this->balance($reader));
    }

    public function test_share_counts_when_someone_opens_the_link(): void
    {
        $sharer = User::factory()->create();
        $code = $sharer->shareCode();

        // O próprio dono abrindo o link não conta.
        $this->actingAs($sharer)->get("/leronline/obra?ref={$code}")->assertRedirect('/leronline/obra');
        $this->assertSame(0, $this->balance($sharer));

        auth()->logout();
        $this->get("/leronline/obra?ref={$code}")->assertRedirect('/leronline/obra');
        $this->assertSame(1, $this->balance($sharer));
        $this->assertSame(1, $this->balance($this->author));

        // Mesma obra no mesmo dia (outro visitante): não conta de novo.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get("/leronline/obra/cap-1?ref={$code}");
        $this->assertSame(1, $this->balance($sharer));

        // Robô não conta.
        $other = Work::factory()->published()->create(['slug' => 'outra']);
        $this->withHeader('User-Agent', 'WhatsApp/2.23')->get("/leronline/outra?ref={$code}");
        $this->assertSame(1, $this->balance($sharer));
    }

    public function test_share_daily_limit_is_five(): void
    {
        $sharer = User::factory()->create();
        $works = Work::factory()->published()->count(7)->create();

        foreach ($works as $i => $work) {
            Pollen::reward('share', $sharer, $work, $work, "{$sharer->id}:{$work->id}:".now()->toDateString());
        }

        $this->assertSame(Pollen::SHARE_DAILY_LIMIT, $this->balance($sharer));
    }

    public function test_wallet_is_private_and_lists_history(): void
    {
        $reader = User::factory()->create();
        $this->like($reader);

        $this->actingAs($reader)->get('/settings/carteira')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('settings/Wallet')
            ->where('balance', 1)
            ->has('entries.data', 1)
            ->where('entries.data.0.amount', 1));

        $this->actingAs($this->author)->get('/settings/carteira')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('balance', 1)
            ->where('entries.data.0.asAuthor', true));

        // Visitante não vê saldo de ninguém (nem o reservado do autor).
        auth()->logout();
        $this->get('/autores/'.$this->linked->slug)->assertDontSee('pollen_balance')->assertDontSee('pollen_reserved');
    }

    public function test_switched_off_pollen_credits_nothing_and_hides_the_wallet(): void
    {
        config(['yppy.pollen_enabled' => false]);
        $reader = User::factory()->create();

        $this->like($reader);
        $this->assertSame(0, WalletEntry::count());
        $this->assertSame(1, \DB::table('chapter_likes')->count(), 'curtir continua funcionando');

        $this->actingAs($reader)->get('/settings/carteira')->assertNotFound();
        $this->actingAs($reader)->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('shareUrl', route('works.show', $this->work))
            ->where('pollenEnabled', false));
    }

    public function test_admin_linking_a_creator_transfers_reserved_pollen(): void
    {
        $this->like(User::factory()->create());
        $artist = User::factory()->create(['email' => 'artista@example.com']);
        $admin = User::factory()->create();
        $admin->grantRole(Role::Admin);

        $this->actingAs($admin)->put("/admin/produtores/{$this->unlinked->id}", [
            'name' => $this->unlinked->name, 'account_email' => 'artista@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->balance($artist));
        $this->assertSame(0, $this->unlinked->fresh()->pollen_reserved);
    }
}
