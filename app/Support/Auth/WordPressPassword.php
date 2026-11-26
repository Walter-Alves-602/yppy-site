<?php

namespace App\Support\Auth;

/**
 * Valida senhas importadas do WordPress 6.8+ (formato "$wp$2y$...").
 *
 * O WordPress faz bcrypt de base64(HMAC-SHA384(senha, "wp-sha384")) e prefixa "$wp".
 * Depois do primeiro login bem-sucedido a senha é regravada no formato do Laravel,
 * então esta classe só é usada uma vez por usuário importado.
 */
final class WordPressPassword
{
    public static function isLegacyHash(?string $hash): bool
    {
        return is_string($hash) && str_starts_with($hash, '$wp$');
    }

    public static function check(string $plain, string $hash): bool
    {
        if (! self::isLegacyHash($hash) || strlen($plain) > 4096) {
            return false;
        }

        $bcrypt = substr($hash, 3);

        // O WordPress faz trim() da senha ao criar o hash.
        foreach (array_unique([$plain, trim($plain)]) as $candidate) {
            $prehashed = base64_encode(hash_hmac('sha384', $candidate, 'wp-sha384', true));

            if (password_verify($prehashed, $bcrypt)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gera um hash no formato do WordPress (usado só em testes).
     */
    public static function make(string $plain): string
    {
        $prehashed = base64_encode(hash_hmac('sha384', trim($plain), 'wp-sha384', true));

        return '$wp'.password_hash($prehashed, PASSWORD_BCRYPT);
    }
}
