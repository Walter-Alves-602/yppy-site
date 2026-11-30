<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class ContactMessageReceived extends Notification
{
    public function __construct(public readonly ContactMessage $contact) {}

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
            ->subject("Nova mensagem pelo site: {$this->contact->name}")
            // "Responder" vai direto para quem escreveu (substitui o responder-para padrão do site).
            ->withSymfonyMessage(fn (Email $email) => $email->replyTo(new Address($this->contact->email, $this->contact->name)))
            ->greeting('Nova mensagem pelo formulário de contato')
            ->line("**De:** {$this->contact->name} ({$this->contact->email})")
            ->line($this->contact->message)
            ->line('Responda este e-mail para falar direto com a pessoa.');
    }
}
