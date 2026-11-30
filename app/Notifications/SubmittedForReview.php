<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso para a curadoria: algo novo esperando aprovação.
 */
class SubmittedForReview extends Notification
{
    /**
     * @param  string  $kind  ex.: "Obra", "Capítulo", "Alteração de obra"
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly ?string $submittedBy,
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
        return (new MailMessage)
            ->subject("Curadoria: {$this->kind} aguardando análise — {$this->title}")
            ->greeting('Novo envio para a curadoria')
            ->line("**{$this->kind}:** {$this->title}")
            ->line('**Enviado por:** '.($this->submittedBy ?? '—'))
            ->line('Nada é publicado antes da aprovação de um curador ou administrador.')
            ->action('Abrir a curadoria', route('admin.curation.index'));
    }
}
