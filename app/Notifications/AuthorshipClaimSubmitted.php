<?php

namespace App\Notifications;

use App\Models\AuthorshipClaim;
use App\Models\Creator;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso para a curadoria: alguém pediu para ser reconhecido como autor de obras já publicadas.
 */
class AuthorshipClaimSubmitted extends Notification
{
    public function __construct(
        public readonly AuthorshipClaim $claim,
        public readonly Creator $creator,
        public readonly User $user,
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
        $mail = (new MailMessage)
            ->subject("Reivindicação de autoria: {$this->creator->name}")
            ->greeting('Novo pedido de autoria')
            ->line("**{$this->user->name}** ({$this->user->email}) diz ser **{$this->creator->name}**.")
            ->line('**Mensagem:** '.str($this->claim->message)->limit(800))
            ->line('**Comprovação:**');

        foreach ($this->claim->evidence_urls as $url) {
            $mail->line("- {$url}");
        }

        return $mail
            ->line('Se aprovado, a conta passa a editar essas obras (com curadoria) e recebe o Pólen acumulado.')
            ->action('Analisar na curadoria', route('admin.curation.index'));
    }
}
