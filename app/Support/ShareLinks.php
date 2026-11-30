<?php

namespace App\Support;

use App\Models\User;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Links compartilhados com código pessoal (?ref=CODIGO).
 *
 * O compartilhamento só vale quando ALGUÉM ABRE o link (não basta clicar no botão):
 * visitante que não é robô, não é quem compartilhou, 1 vez por IP por dia para cada
 * pessoa que compartilhou, 1 crédito por obra por dia e até 5 Pólen/dia (Pollen::reward).
 */
final class ShareLinks
{
    public static function urlFor(?User $user, string $url): string
    {
        return $user && Pollen::enabled() ? $url.'?ref='.$user->shareCode() : $url;
    }

    /**
     * Se a URL veio de um link compartilhado, credita (quando válido) e redireciona para a URL limpa.
     */
    public static function handle(Request $request, Work $work): ?RedirectResponse
    {
        $code = $request->query('ref');
        if (! is_string($code) || $code === '') {
            return null;
        }

        $clean = $request->url().(($query = http_build_query($request->except('ref'))) !== '' ? "?{$query}" : '');
        $sharer = User::where('share_code', $code)->first();

        if ($sharer && $sharer->id !== $request->user()?->id && ! ReadingStats::isBot($request)) {
            $day = now()->toDateString();
            // Mesmo visitante (IP) só conta uma vez por dia para quem compartilhou.
            $visitorKey = "share-visit:{$sharer->id}:".IpHash::make((string) $request->ip()).":{$day}";
            if (Cache::add($visitorKey, true, now()->endOfDay())) {
                Pollen::reward('share', $sharer, $work, $work, "{$sharer->id}:{$work->id}:{$day}");
            }
        }

        return redirect()->to($clean);
    }
}
