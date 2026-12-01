<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Contas com exclusão pedida há mais de 30 dias (ver deploy/BACKUP.md para o cron da Hostinger).
Schedule::command('accounts:purge')->dailyAt('04:00');
