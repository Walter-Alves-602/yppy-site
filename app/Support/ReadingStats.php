<?php

namespace App\Support;

use App\Models\Chapter;
use App\Models\Work;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Registro e consulta de leituras.
 *
 * Leitura válida: capítulo e obra publicados, 1x por capítulo por sessão
 * (recarregar não conta de novo) e sem robôs/prévias de link. Grava o total
 * (views_count) e o agregado diário (chapter_daily_reads) para o ranking (últimos 30 dias).
 */
final class ReadingStats
{
    /** Janela do ranking "mais lidas": últimos 30 dias (decisão da CEO). */
    public const RANKING_DAYS = 30;

    /** Robôs de busca e geradores de prévia de link (WhatsApp, Facebook...). */
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|discord|curl|wget|python|headless/i';

    public static function isBot(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || (bool) preg_match(self::BOT_PATTERN, $agent);
    }

    /**
     * Conta a leitura se for válida. Retorna true quando contou.
     */
    public static function record(Request $request, Work $work, Chapter $chapter): bool
    {
        $sessionKey = "viewed_chapters.{$chapter->id}";

        if (! $chapter->isPublished() || ! $work->isPublished() || self::isBot($request) || $request->session()->has($sessionKey)) {
            return false;
        }

        $request->session()->put($sessionKey, true);
        $chapter->increment('views_count');
        $work->increment('views_count');

        DB::table('chapter_daily_reads')->upsert(
            [['chapter_id' => $chapter->id, 'work_id' => $work->id, 'day' => now()->toDateString(), 'read_count' => 1]],
            ['chapter_id', 'day'],
            ['read_count' => DB::raw('read_count + 1')],
        );

        return true;
    }

    /**
     * Obras publicadas mais lidas nos últimos $days dias (inclui hoje), em ordem decrescente.
     *
     * @return Collection<int, Work>
     */
    public static function topWorks(int $days = self::RANKING_DAYS, int $limit = 5): Collection
    {
        $totals = DB::table('chapter_daily_reads')
            ->where('day', '>=', now()->subDays($days - 1)->toDateString())
            ->groupBy('work_id')
            ->select('work_id', DB::raw('sum(read_count) as period_reads'));

        return Work::query()
            ->published()
            ->joinSub($totals, 'period', 'period.work_id', '=', 'works.id')
            ->orderByDesc('period.period_reads')
            ->orderByDesc('works.views_count')
            ->limit($limit)
            ->get(['works.*', 'period.period_reads']);
    }
}
