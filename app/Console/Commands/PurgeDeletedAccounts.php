<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Apaga de vez as contas cujo prazo para desistir da exclusão já acabou.
 * Agendar uma vez por dia no hPanel (ver deploy/BACKUP.md).
 */
class PurgeDeletedAccounts extends Command
{
    protected $signature = 'accounts:purge';

    protected $description = 'Apaga as contas com exclusão pedida há mais de 30 dias (prazo para desistir)';

    public function handle(): int
    {
        $count = 0;

        User::query()
            ->whereNotNull('deletion_requested_at')
            ->where('deletion_requested_at', '<=', now()->subDays(User::DELETION_GRACE_DAYS))
            ->each(function (User $user) use (&$count) {
                $user->delete();
                $count++;
            });

        $this->info("{$count} conta(s) apagada(s).");

        return self::SUCCESS;
    }
}
