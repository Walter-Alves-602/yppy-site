<?php

namespace App\Notifications;

use App\Support\Rejection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail automático da curadoria quando uma obra (ou pedido para publicar) não é aprovada.
 * Texto definido pela CEO.
 */
class SubmissionRejected extends Notification
{
    /**
     * @param  list<string>  $reasons  chaves de Rejection::REASONS
     */
    public function __construct(
        public readonly string $title,
        public readonly array $reasons,
        public readonly ?string $notes,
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
            ->subject("Sobre a sua obra na Yppy: {$this->title}")
            ->greeting('Olá!')
            ->line("Sua obra **{$this->title}** não foi aprovada. Motivos:");

        foreach ($this->reasons as $reason) {
            $mail->line('- '.(Rejection::REASONS[$reason] ?? $reason));
        }
        if ($this->notes) {
            $mail->line("**Observação da curadoria:** {$this->notes}");
        }

        $contact = config('mail.reply_to.address') ?: config('yppy.contact_email');

        return $mail->line("A equipe da Yppy está disponível para eventuais esclarecimentos pelo e-mail: {$contact}");
    }
}
