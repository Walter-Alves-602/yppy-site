<?php

namespace App\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirmação do pedido de exclusão, com o caminho para desistir dentro do prazo.
 */
class AccountDeletionScheduled extends Notification
{
    public function __construct(public readonly CarbonImmutable $deletesOn) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = $this->deletesOn->format('d/m/Y');

        return (new MailMessage)
            ->subject('Sua conta na Yppy será excluída')
            ->greeting('Olá!')
            ->line('Recebemos o seu pedido para excluir a sua conta na Yppy. Ela já está suspensa e não aparece mais no site.')
            ->line("**A exclusão definitiva acontece em {$date}.** Depois disso, não será possível recuperar o seu Pólen, o seu histórico de leitura e as suas notas.")
            ->line('Mudou de ideia? É só entrar na sua conta até essa data que tudo volta ao normal.')
            ->action('Cancelar exclusão', route('login'))
            ->line('Se não foi você quem pediu, entre na sua conta e troque a sua senha.');
    }
}
