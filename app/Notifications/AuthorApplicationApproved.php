<?php

namespace App\Notifications;

use App\Models\AuthorApplication;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Pedido para publicar aprovado. Autor menor de idade: pede a autorização dos pais
 * (sem ela, a obra só vai ao ar quando o autor fizer 18 anos).
 */
class AuthorApplicationApproved extends Notification
{
    public function __construct(public readonly AuthorApplication $application) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->application->work_title ?? 'sua obra';
        $mail = (new MailMessage)
            ->subject("Sua obra foi aprovada pela curadoria da Yppy: {$title}")
            ->greeting('Parabéns!')
            ->line("A curadoria da Yppy aprovou **{$title}**. Sua conta agora é de autor.")
            ->line('Pelo painel você cadastra a obra, envia as páginas e acompanha a publicação.');

        if ($this->application->is_minor && $this->application->guardian_authorized_at === null) {
            $mail->line('**Como você tem menos de 18 anos**, precisamos de um documento de autorização dos seus pais ou responsáveis. Responda este e-mail com a autorização assinada.')
                ->line('Caso o documento não seja enviado, a obra aprovada só será liberada no portal quando você fizer 18 anos (a publicação acontece automaticamente nessa data).');
        }

        $contact = config('mail.reply_to.address') ?: config('yppy.contact_email');

        return $mail
            ->action('Abrir o painel', route('admin.dashboard'))
            ->line("Dúvidas? Fale com a equipe pelo e-mail: {$contact}");
    }
}
