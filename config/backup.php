<?php

/*
 * Backup extra no Google Drive (comando backup:run). Ver deploy/BACKUP.md.
 */
return [

    // Senha da criptografia do banco. Guarde uma cópia FORA do servidor: sem ela o backup não abre.
    'passphrase' => env('BACKUP_PASSPHRASE'),

    // Programa rclone e o destino no Drive (nome do remoto configurado + pasta).
    'rclone_bin' => env('BACKUP_RCLONE_BIN', 'rclone'),
    'rclone_remote' => env('BACKUP_RCLONE_REMOTE', ''),

    // Quantos dias de backups do banco ficam no Drive.
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 90),

    // Quem recebe o aviso se o backup falhar (vários separados por vírgula).
    'notify' => env('NOTIFY_BACKUP_EMAIL'),

];
