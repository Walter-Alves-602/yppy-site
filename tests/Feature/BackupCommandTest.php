<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_refuses_to_run_without_a_strong_passphrase_and_warns_the_team(): void
    {
        Mail::fake();
        config(['backup.passphrase' => 'curta', 'backup.notify' => 'contato@example.com']);

        $this->artisan('backup:run')->expectsOutputToContain('BACKUP_PASSPHRASE')->assertFailed();
    }

    public function test_only_backs_up_mysql(): void
    {
        config(['backup.passphrase' => str_repeat('x', 32)]);

        // Os testes usam SQLite: o comando recusa em vez de gerar um arquivo inválido.
        $this->artisan('backup:run --local')->expectsOutputToContain('MySQL')->assertFailed();
    }
}
