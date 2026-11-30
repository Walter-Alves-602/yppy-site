<?php

namespace App\Notifications;

use App\Enums\ReviewStatus;
use App\Models\AuthorshipClaim;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Resposta ao autor sobre o pedido de autoria.
 */
class AuthorshipClaimReviewed extends Notification
{
    public function __construct(public readonly AuthorshipClaim $claim, public readonly string $creatorName) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->claim->status === ReviewStatus::Approved) {
            $mail = (new MailMessage)
                ->subject('Autoria confirmada!')
                ->greeting('Autoria confirmada!')
                ->line("A curadoria da Yppy confirmou que você é {$this->creatorName}. Sua conta agora está ligada às suas obras.");

            if ($this->claim->pollen_transferred > 0) {
                $mail->line("Você recebeu **{$this->claim->pollen_transferred} Pólen** acumulados pelas interações dos leitores nas suas obras.");
            }

            return $mail
                ->line('Pelo painel você pode propor edições e enviar capítulos novos (sempre com aprovação da curadoria).')
                ->action('Abrir o painel', route('admin.dashboard'));
        }

        $mail = (new MailMessage)
            ->subject('Sobre o seu pedido de autoria')
            ->greeting('Pedido de autoria não aprovado')
            ->line("Não conseguimos confirmar a autoria de {$this->creatorName} com as informações enviadas.");

        if ($this->claim->review_notes) {
            $mail->line("**Observação da curadoria:** {$this->claim->review_notes}");
        }

        return $mail->line('Se quiser, responda este e-mail com mais comprovações.');
    }
}
