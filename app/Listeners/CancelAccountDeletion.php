<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Inertia\Inertia;

/**
 * Entrar na conta dentro do prazo cancela o pedido de exclusão.
 * Vale para qualquer forma de login (senha, Google, passkey), sempre depois da verificação em duas etapas.
 */
class CancelAccountDeletion
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User || $user->deletionDate() === null) {
            return;
        }

        $user->forceFill(['deletion_requested_at' => null])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Que bom ter você de volta! A exclusão da sua conta foi cancelada.',
        ]);
    }
}
