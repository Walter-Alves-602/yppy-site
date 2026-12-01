<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\User;
use App\Models\Work;
use App\Support\IpHash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReaderInteractionTest extends TestCase
{
    use RefreshDatabase;

    private Work $work;

    protected function setUp(): void
    {
        parent::setUp();
        $this->work = Work::factory()->published()->create(['slug' => 'obra']);
    }

    public function test_guests_cannot_comment_or_rate(): void
    {
        $this->post('/leronline/obra/comentarios', ['body' => 'Oi'])->assertRedirect('/login');
        $this->post('/leronline/obra/nota', ['score' => 5])->assertRedirect('/login');

        $this->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('interaction.canInteract', false)
            ->where('interaction.isGuest', true));
    }

    public function test_unverified_readers_cannot_comment(): void
    {
        $reader = User::factory()->unverified()->create();

        $this->actingAs($reader)->post('/leronline/obra/comentarios', ['body' => 'Oi!'])->assertRedirect(route('verification.notice'));
        $this->assertSame(0, Comment::count());
    }

    public function test_reader_comments_and_it_shows_on_the_page(): void
    {
        $reader = User::factory()->create(['name' => 'Leitora']);

        $this->actingAs($reader)->post('/leronline/obra/comentarios', ['body' => '  Amei essa história!  '])->assertSessionHasNoErrors();

        $comment = Comment::firstOrFail();
        $this->assertSame('approved', $comment->status);
        $this->assertSame('Amei essa história!', $comment->body);
        $this->assertSame('work', $comment->commentable_type);

        $this->actingAs($reader)->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('comments.0.author', 'Leitora')
            ->where('comments.0.mine', true));
    }

    public function test_comments_show_the_nickname_never_the_full_name(): void
    {
        $withNick = User::factory()->create(['name' => 'Ana Maria Souza', 'username' => 'ana_desenha']);
        $withoutNick = User::factory()->create(['name' => 'Bruno Lima Costa', 'username' => null]);

        $this->actingAs($withNick)->post('/leronline/obra/comentarios', ['body' => 'Primeiro']);
        $this->actingAs($withoutNick)->post('/leronline/obra/comentarios', ['body' => 'Segundo']);

        $this->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('comments', fn ($comments) => collect($comments)->pluck('author')->sort()->values()->all() === ['Bruno', 'ana_desenha']));
    }

    public function test_comment_with_a_link_goes_to_moderation(): void
    {
        $this->actingAs(User::factory()->create())->post('/leronline/obra/comentarios', ['body' => 'Veja www.exemplo.com']);

        $this->assertSame('pending', Comment::firstOrFail()->status);
        $this->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p->has('comments', 0));
    }

    public function test_reply_must_target_a_top_level_comment_of_the_same_place(): void
    {
        $reader = User::factory()->create();
        $this->actingAs($reader)->post('/leronline/obra/comentarios', ['body' => 'Primeiro']);
        $parent = Comment::firstOrFail();

        $this->actingAs($reader)->post('/leronline/obra/comentarios', ['body' => 'Resposta', 'parent_id' => $parent->id])->assertSessionHasNoErrors();
        $reply = Comment::latest('id')->first();
        $this->assertSame($parent->id, $reply->parent_id);

        // Resposta de resposta não pode (um nível só).
        $this->actingAs($reader)->post('/leronline/obra/comentarios', ['body' => 'Aninhada', 'parent_id' => $reply->id])->assertSessionHasErrors('parent_id');

        // Comentário de outra obra também não.
        Work::factory()->published()->create(['slug' => 'outra']);
        $this->actingAs($reader)->post('/leronline/outra/comentarios', ['body' => 'Cruzado', 'parent_id' => $parent->id])->assertSessionHasErrors('parent_id');
    }

    public function test_reader_comments_on_a_chapter(): void
    {
        Chapter::factory()->for($this->work)->published()->create(['slug' => 'cap-1']);

        $this->actingAs(User::factory()->create())->post('/leronline/obra/cap-1/comentarios', ['body' => 'Que capítulo!'])->assertSessionHasNoErrors();

        $this->assertSame('chapter', Comment::firstOrFail()->commentable_type);
    }

    public function test_cannot_comment_on_unpublished_content(): void
    {
        Work::factory()->pending()->create(['slug' => 'em-analise']);
        Chapter::factory()->for($this->work)->pending()->create(['slug' => 'novo']);
        $reader = User::factory()->create();

        $this->actingAs($reader)->post('/leronline/em-analise/comentarios', ['body' => 'Oi'])->assertNotFound();
        $this->actingAs($reader)->post('/leronline/obra/novo/comentarios', ['body' => 'Oi'])->assertNotFound();
        $this->actingAs($reader)->post('/leronline/em-analise/nota', ['score' => 5])->assertNotFound();
    }

    public function test_only_the_author_deletes_their_comment(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/leronline/obra/comentarios', ['body' => 'Meu comentário']);
        $comment = Comment::firstOrFail();

        $this->actingAs(User::factory()->create())->delete("/comentarios/{$comment->id}")->assertForbidden();
        $this->actingAs($owner)->delete("/comentarios/{$comment->id}");

        $this->assertSoftDeleted($comment);
    }

    public function test_rating_is_one_per_reader_and_updates_the_average_with_legacy_votes(): void
    {
        // Voto antigo do WordPress (visitante, só hash de IP).
        $legacy = new Rating(['score' => 3]);
        $legacy->forceFill(['work_id' => $this->work->id, 'ip_hash' => IpHash::make('203.0.113.1')])->save();
        $this->work->refreshRating();

        $reader = User::factory()->create();
        $this->actingAs($reader)->post('/leronline/obra/nota', ['score' => 5])->assertSessionHasNoErrors();
        $this->actingAs($reader)->post('/leronline/obra/nota', ['score' => 4]); // muda o voto

        $this->work->refresh();
        $this->assertSame(2, $this->work->rating_count);
        $this->assertEquals(3.5, $this->work->rating_avg);
        $this->assertSame(4, Rating::where('user_id', $reader->id)->value('score'));

        $this->actingAs($reader)->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p->where('interaction.myRating', 4));
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)->post('/leronline/obra/nota', ['score' => 6])->assertSessionHasErrors('score');
        $this->actingAs($reader)->post('/leronline/obra/nota', ['score' => 0])->assertSessionHasErrors('score');
        $this->assertSame(0, Rating::count());
    }
}
