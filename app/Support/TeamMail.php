<?php

namespace App\Support;

use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Avisos por e-mail para a equipe. Os destinatários de cada tipo ficam em config/yppy.php
 * (variáveis NOTIFY_* do .env, vários e-mails separados por vírgula).
 *
 * O aviso é complementar: a informação já está salva no painel, então uma falha
 * de envio é só registrada no log e nunca interrompe a ação do usuário.
 */
final class TeamMail
{
    /**
     * @param  'contact'|'curation'|'reports'|'author_applications'  $channel
     */
    public static function send(string $channel, BaseNotification $notification): void
    {
        $recipients = self::recipients($channel);
        if ($recipients === []) {
            return;
        }

        try {
            Notification::route('mail', $recipients)->notify($notification);
        } catch (Throwable $e) {
            Log::warning('Falha ao enviar aviso por e-mail', ['canal' => $channel, 'erro' => $e->getMessage()]);
        }
    }

    /**
     * @return list<string>
     */
    public static function recipients(string $channel): array
    {
        $value = $channel === 'contact' ? config('yppy.contact_email') : config("yppy.notify.{$channel}");

        return array_values(array_filter(
            array_map('trim', explode(',', (string) $value)),
            fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        ));
    }
}
