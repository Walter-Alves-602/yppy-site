<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\User;
use App\Models\Work;
use App\Notifications\CommentReported;
use App\Notifications\ContactMessageReceived;
use App\Notifications\SubmittedForReview;
use App\Support\TeamMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TeamNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config([
            'yppy.contact_email' => 'atendimento@example.com',
            'yppy.notify.curation' => 'curadoria@example.com, outra@example.com',
            'yppy.notify.reports' => 'moderacao@example.com',
        ]);
    }

    private function sentTo(string $class): array
    {
        $emails = [];
        Notification::assertSentTo(new AnonymousNotifiable, $class, function ($n, $channels, $notifiable) use (&$emails) {
            $emails = array_merge($emails, (array) $notifiable->routes['mail']);

            return true;
        });

        return $emails;
    }

    public function test_recipients_accept_several_emails_and_ignore_invalid_ones(): void
    {
        config(['yppy.notify.curation' => ' a@example.com, nao-e-email ,b@example.com,']);

        $this->assertSame(['a@example.com', 'b@example.com'], TeamMail::recipients('curation'));
        config(['yppy.notify.curation' => null]);
        $this->assertSame([], TeamMail::recipients('curation'));
    }

    public function test_submitting_a_work_or_chapter_notifies_the_curation(): void
    {
        $author = User::factory()->create(['name' => 'Ana']);
        $author->grantRole(Role::Author);
        $work = Work::factory()->create(['created_by' => $author->id, 'cover_path' => 'works/1/capa.webp']);

        $this->actingAs($author)->post("/admin/obras/{$work->id}/enviar")->assertSessionHasNoErrors();
        $this->assertSame(['curadoria@example.com', 'outra@example.com'], $this->sentTo(SubmittedForReview::class));

        $chapter = Chapter::factory()->for(Work::factory()->published()->create(['created_by' => $author->id]))->create();
        (new ChapterPage(['position' => 1, 'path' => 'x.webp']))->chapter()->associate($chapter)->save();
        $this->actingAs($author)->post("/admin/capitulos/{$chapter->id}/enviar")->assertSessionHasNoErrors();

        Notification::assertSentTimes(SubmittedForReview::class, 2);
    }

    public function test_reports_notify_on_the_first_report_and_when_the_comment_is_hidden(): void
    {
        $work = Work::factory()->published()->create();
        $comment = new Comment(['body' => 'Spam aqui']);
        $comment->commentable()->associate($work);
        $comment->forceFill(['status' => 'approved'])->save();

        for ($i = 0; $i < CommentReport::AUTO_HIDE_AT; $i++) {
            $this->actingAs(User::factory()->create())->post("/comentarios/{$comment->id}/denunciar", ['reason' => 'spam']);
        }

        Notification::assertSentTimes(CommentReported::class, 2);
        $this->assertSame(['moderacao@example.com', 'moderacao@example.com'], $this->sentTo(CommentReported::class));
    }

    public function test_contact_form_notifies_the_contact_address(): void
    {
        $this->post('/contato', ['name' => 'Bia', 'email' => 'bia@example.com', 'message' => 'Quero publicar com vocês!'])->assertSessionHasNoErrors();

        $this->assertSame(['atendimento@example.com'], $this->sentTo(ContactMessageReceived::class));
    }

    public function test_nothing_is_sent_when_no_address_is_configured(): void
    {
        config(['yppy.contact_email' => null]);

        $this->post('/contato', ['name' => 'Bia', 'email' => 'bia@example.com', 'message' => 'Quero publicar com vocês!']);

        Notification::assertNothingSent();
    }

    public function test_contact_email_replies_go_to_the_sender(): void
    {
        // Envia de verdade (transporte "array", em memória) para conferir o cabeçalho.
        Notification::swap(new ChannelManager($this->app));
        config(['mail.default' => 'array', 'mail.reply_to.address' => 'atendimento@example.com']);

        $sent = [];
        Event::listen(MessageSending::class, function (MessageSending $e) use (&$sent) {
            $sent[] = $e->message;
        });

        $this->post('/contato', ['name' => 'Bia', 'email' => 'bia@example.com', 'message' => 'Quero publicar com vocês!']);

        $this->assertCount(1, $sent);
        $replyTo = array_map(fn ($a) => $a->getAddress(), $sent[0]->getReplyTo());
        $this->assertSame(['bia@example.com'], $replyTo);
    }
}
