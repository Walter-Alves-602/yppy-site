<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CommentReportTest extends TestCase
{
    use RefreshDatabase;

    private Comment $comment;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();
        $work = Work::factory()->published()->create(['slug' => 'obra']);
        $this->author = User::factory()->create();
        $this->comment = new Comment(['body' => 'Comentário qualquer']);
        $this->comment->commentable()->associate($work);
        $this->comment->forceFill(['user_id' => $this->author->id, 'status' => 'approved'])->save();
    }

    private function report(?User $user = null, string $reason = 'offensive')
    {
        return $this->actingAs($user ?? User::factory()->create())
            ->post("/comentarios/{$this->comment->id}/denunciar", ['reason' => $reason]);
    }

    public function test_reader_reports_once_and_sees_it_marked(): void
    {
        $reader = User::factory()->create();

        $this->report($reader)->assertSessionHasNoErrors();
        $this->report($reader); // repetir não cria outra

        $this->assertSame(1, CommentReport::count());
        $this->assertSame('approved', $this->comment->fresh()->status, 'uma denúncia não tira do ar');

        $this->actingAs($reader)->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('comments.0.reported', true));
        $this->actingAs(User::factory()->create())->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p
            ->where('comments.0.reported', false));
    }

    public function test_comment_leaves_the_site_after_enough_reports(): void
    {
        for ($i = 0; $i < CommentReport::AUTO_HIDE_AT; $i++) {
            $this->report();
        }

        $this->assertSame('pending', $this->comment->fresh()->status);
        $this->get('/leronline/obra')->assertInertia(fn (Assert $p) => $p->has('comments', 0));
    }

    public function test_rules_for_reporting(): void
    {
        $this->post("/comentarios/{$this->comment->id}/denunciar", ['reason' => 'spam'])->assertRedirect('/login');
        $this->report($this->author)->assertForbidden();
        $this->report(reason: 'nao-existe')->assertSessionHasErrors('reason');
        $this->report(User::factory()->unverified()->create())->assertRedirect(route('verification.notice'));

        $this->comment->forceFill(['status' => 'spam'])->save();
        $this->report()->assertNotFound();
    }

    public function test_staff_sees_reports_and_keeping_the_comment_clears_them(): void
    {
        $this->report(reason: 'spam');
        $this->report(reason: 'offensive');
        $editor = User::factory()->create();
        $editor->grantRole(Role::Editor);

        $this->actingAs($editor)->get('/admin/comentarios?status=denunciados')->assertInertia(fn (Assert $p) => $p
            ->has('comments.data', 1)
            ->where('comments.data.0.reports', 2)
            ->where('reportedComments', 1));

        $this->actingAs($editor)->put("/admin/comentarios/{$this->comment->id}", ['status' => 'approved']);

        $this->assertSame(0, CommentReport::count());
        $this->assertSame('approved', $this->comment->fresh()->status);
    }
}
