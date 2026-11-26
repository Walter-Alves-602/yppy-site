<?php

namespace App\Support;

/**
 * Hash de IP com a chave do app: permite detectar voto/comentário repetido
 * sem guardar o endereço IP de ninguém.
 */
final class IpHash
{
    public static function make(?string $ip): ?string
    {
        $ip = trim((string) $ip);

        return $ip === '' ? null : hash_hmac('sha256', $ip, (string) config('app.key'));
    }
}
