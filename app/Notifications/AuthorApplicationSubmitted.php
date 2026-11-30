<?php

namespace App\Notifications;

use App\Models\AuthorApplication;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso para a curadoria: novo pedido para publicar na Yppy.
 */
class AuthorApplicationSubmitted extends Notification
{
    public function __construct(public readonly AuthorApplication $application, public readonly User $user) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->application;
        $mail = (new MailMessage)
            ->subject("Novo pedido para publicar: {$a->work_title}")
            ->greeting('Novo pedido para publicar na Yppy')
            ->line("**Obra:** {$a->work_title}")
            ->line("**Autor:** {$a->artistic_name} ({$this->user->email}), {$a->age_at_submission} anos");

        if ($a->is_minor) {
            $mail->line('**Atenção: autor menor de idade.** Exceção analisada individualmente; se aprovar, peça a autorização dos pais.');
        }
        if ($a->incomplete_story) {
            $mail->line('**Pede para publicar história ainda em andamento** (precisa do aval de um editor ou administrador).');
        }

        return $mail->action('Analisar na curadoria', route('admin.curation.index'));
    }
}
