<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\CommentReport;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso para a moderação: comentário denunciado (na 1ª denúncia e quando sai do ar).
 */
class CommentReported extends Notification
{
    public function __construct(
        public readonly Comment $comment,
        public readonly CommentReport $report,
        public readonly int $totalReports,
        public readonly bool $hidden,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reason = CommentReport::REASONS[$this->report->reason] ?? $this->report->reason;

        return (new MailMessage)
            ->subject($this->hidden
                ? "Comentário saiu do ar após {$this->totalReports} denúncias"
                : 'Novo comentário denunciado')
            ->greeting($this->hidden ? 'Comentário ocultado automaticamente' : 'Comentário denunciado')
            ->line("**Autor do comentário:** {$this->comment->authorName()}")
            ->line('**Comentário:** '.str($this->comment->body)->limit(500))
            ->line("**Motivo da denúncia:** {$reason}".($this->report->details ? " — {$this->report->details}" : ''))
            ->line($this->hidden
                ? 'Ele fica fora do ar até a equipe analisar.'
                : 'Ele continua no ar. Com '.CommentReport::AUTO_HIDE_AT.' denúncias, sai do ar automaticamente.')
            ->action('Ver denúncias no painel', route('admin.comments.index', ['status' => 'denunciados']));
    }
}
