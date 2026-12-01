<?php

use App\Support\Nickname;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Apelidos importados do WordPress entraram como estavam. Ajusta os que fogem da regra do
 * site (espaço, acento, símbolos, tamanho), mantendo as maiúsculas. Os que não dá para
 * aproveitar, ou que ficariam repetidos (sem diferenciar maiúsculas), ficam vazios: a pessoa
 * continua entrando pelo e-mail e pode escolher um apelido no perfil.
 */
return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')->whereNotNull('username')->orderBy('id')->get(['id', 'username']);
        $valid = fn (string $nick) => preg_match(Nickname::PATTERN, $nick) === 1;
        $taken = [];

        // Os que já estão certos têm prioridade sobre os convertidos.
        foreach ($users as $user) {
            if ($valid((string) $user->username)) {
                $taken[mb_strtolower((string) $user->username)] = true;
            }
        }

        foreach ($users as $user) {
            if ($valid((string) $user->username)) {
                continue;
            }

            $nick = Nickname::fromLegacy($user->username);
            if ($nick !== null && isset($taken[mb_strtolower($nick)])) {
                $nick = null;
            }
            if ($nick !== null) {
                $taken[mb_strtolower($nick)] = true;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $nick]);
        }
    }

    public function down(): void
    {
        // Sem volta: os apelidos originais não são guardados.
    }
};
