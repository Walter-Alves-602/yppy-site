<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Cópia de segurança extra no Google Drive (redundância do backup da própria Hostinger).
 *
 * - Banco: mysqldump → gzip → criptografado (AES-256, senha BACKUP_PASSPHRASE) → Drive.
 *   O banco tem dados pessoais: nunca sai do servidor sem criptografia.
 * - Imagens (--images): sincroniza storage/app/public com o Drive (obras publicadas, sem dados pessoais).
 * - Guarda os últimos BACKUP_KEEP_DAYS dias no Drive e 2 cópias no servidor.
 * - Envio pelo rclone (BACKUP_RCLONE_BIN, remoto BACKUP_RCLONE_REMOTE, ex.: "gdrive:Backups Yppy").
 * - Falhou? Avisa por e-mail (NOTIFY_BACKUP_EMAIL).
 *
 * Agendado no painel da Hostinger (Tarefas Cron), ex.: toda semana:
 *   /opt/alt/php83/usr/bin/php ~/domains/yppy.com.br/yppy-site/artisan backup:run --images
 * Restaurar: ver deploy/BACKUP.md.
 */
class RunBackup extends Command
{
    protected $signature = 'backup:run {--images : Também sincroniza as imagens} {--local : Só gera o arquivo, sem enviar ao Drive}';

    protected $description = 'Gera o backup criptografado do banco (e das imagens) e envia ao Google Drive';

    public function handle(): int
    {
        try {
            $file = $this->dumpDatabase();
            $this->info('Banco: '.basename($file).' ('.round(filesize($file) / 1048576, 1).' MB)');

            if (! $this->option('local')) {
                $remote = $this->remote();
                $this->rclone(['copy', $file, "{$remote}/banco"]);
                $this->rclone(['delete', "{$remote}/banco", '--min-age', $this->keepDays().'d']);
                $this->info('Enviado ao Drive.');

                if ($this->option('images')) {
                    $this->rclone(['sync', storage_path('app/public'), "{$remote}/imagens", '--transfers', '2']);
                    $this->info('Imagens sincronizadas.');
                }
            }

            $this->pruneLocal();

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Backup falhou', ['erro' => $e->getMessage()]);
            $this->error('Backup falhou: '.$e->getMessage());
            $this->notifyFailure($e->getMessage());

            return self::FAILURE;
        }
    }

    private function dumpDatabase(): string
    {
        $passphrase = (string) config('backup.passphrase');
        if (strlen($passphrase) < 16) {
            throw new \RuntimeException('Defina BACKUP_PASSPHRASE (16+ caracteres) no .env.');
        }

        $db = config('database.connections.'.config('database.default'));
        if (($db['driver'] ?? null) !== 'mysql' && ($db['driver'] ?? null) !== 'mariadb') {
            throw new \RuntimeException('O backup do banco é para MySQL/MariaDB.');
        }

        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir, 0700);
        $target = $dir.'/banco-'.now()->format('Y-m-d-His').'.sql.gz.enc';

        // Senha do banco num arquivo temporário (não aparece na lista de processos).
        $defaults = tempnam($dir, 'my');
        file_put_contents($defaults, "[client]\nuser=\"{$db['username']}\"\npassword=\"{$db['password']}\"\nhost=\"{$db['host']}\"\nport={$db['port']}\n");
        chmod($defaults, 0600);

        try {
            $process = Process::fromShellCommandline(
                'mysqldump --defaults-extra-file="$DEFAULTS" --single-transaction --quick --no-tablespaces --routines "$DATABASE"'
                .' | gzip -9 | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass env:BACKUP_PASSPHRASE -out "$TARGET"',
                null,
                ['DEFAULTS' => $defaults, 'DATABASE' => $db['database'], 'TARGET' => $target, 'BACKUP_PASSPHRASE' => $passphrase],
                null,
                900,
            );
            $process->mustRun();
        } finally {
            @unlink($defaults);
        }

        if (! is_file($target) || filesize($target) < 1024) {
            throw new \RuntimeException('O arquivo de backup saiu vazio.');
        }

        return $target;
    }

    /**
     * @param  list<string>  $args
     */
    private function rclone(array $args): void
    {
        (new Process([(string) config('backup.rclone_bin'), ...$args], null, null, null, 3600))->mustRun();
    }

    private function remote(): string
    {
        $remote = (string) config('backup.rclone_remote');
        if ($remote === '') {
            throw new \RuntimeException('Defina BACKUP_RCLONE_REMOTE (ex.: "gdrive:Backups Yppy") no .env.');
        }

        return rtrim($remote, '/');
    }

    private function keepDays(): int
    {
        return max(7, (int) config('backup.keep_days'));
    }

    /** Mantém só as 2 cópias mais recentes no próprio servidor. */
    private function pruneLocal(): void
    {
        $files = glob(storage_path('app/backups/banco-*.sql.gz.enc')) ?: [];
        rsort($files);
        foreach (array_slice($files, 2) as $old) {
            @unlink($old);
        }
    }

    private function notifyFailure(string $message): void
    {
        $to = array_values(array_filter(array_map('trim', explode(',', (string) config('backup.notify')))));
        if ($to === []) {
            return;
        }

        try {
            Mail::raw('O backup automático do site falhou em '.now()->format('d/m/Y H:i').".\n\nErro: {$message}\n\nO backup da própria Hostinger continua valendo.", function ($mail) use ($to) {
                $mail->to($to)->subject('Backup do site falhou');
            });
        } catch (Throwable) {
            // Sem e-mail, fica só o log.
        }
    }
}
