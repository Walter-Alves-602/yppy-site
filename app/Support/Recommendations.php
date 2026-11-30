<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ordem "Para você": obras com mais gêneros, tags e estilo em comum com o que a pessoa já leu;
 * obras que ela leu mais pesam mais.
 *
 * Só para quem tem conta, maior de 18 anos (data de nascimento informada), com a opção ligada
 * no perfil, e nunca no Modo Infantil (decisão da CEO, 30/11/2026).
 */
final class Recommendations
{
    public static function eligible(?User $user, ?Request $request = null): bool
    {
        if ($user === null || ($request && KidsMode::active($request))) {
            return false;
        }
        $enabled = $user->getAttributes()['recommendations_enabled'] ?? true;
        $age = $user->age();

        return (bool) $enabled && $age !== null && $age >= 18;
    }

    /**
     * Quantos capítulos a pessoa leu em cada obra (work_id => total).
     *
     * @return array<int, int>
     */
    public static function history(User $user): array
    {
        return DB::table('user_chapter_reads')
            ->where('user_id', $user->id)
            ->groupBy('work_id')
            ->selectRaw('work_id, count(*) as total')
            ->pluck('total', 'work_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public static function record(User $user, int $workId, int $chapterId): void
    {
        DB::table('user_chapter_reads')->insertOrIgnore([
            'user_id' => $user->id,
            'chapter_id' => $chapterId,
            'work_id' => $workId,
            'read_at' => now(),
        ]);
    }

    /**
     * Ordena as obras candidatas para a pessoa. As que ela já leu vão para o fim
     * (ou saem, com $excludeRead). Empate: mais lidas nos últimos 30 dias, depois total.
     *
     * @param  array<int, int>  $candidateIds
     * @return list<int>
     */
    public static function order(User $user, array $candidateIds, bool $excludeRead = false): array
    {
        $history = self::history($user);
        if ($candidateIds === []) {
            return [];
        }

        // Peso de cada característica (g:gênero, t:tag, s:estilo) = capítulos lidos nas obras que a têm.
        $weights = [];
        foreach (self::features(array_keys($history)) as $workId => $keys) {
            foreach ($keys as $key) {
                $weights[$key] = ($weights[$key] ?? 0) + $history[$workId];
            }
        }

        $monthly = DB::table('chapter_daily_reads')
            ->whereIn('work_id', $candidateIds)
            ->where('day', '>=', now()->subDays(ReadingStats::RANKING_DAYS - 1)->toDateString())
            ->groupBy('work_id')
            ->selectRaw('work_id, sum(read_count) as total')
            ->pluck('total', 'work_id');
        $views = DB::table('works')->whereIn('id', $candidateIds)->pluck('views_count', 'id');

        $rows = [];
        foreach (self::features($candidateIds) as $workId => $keys) {
            $read = isset($history[$workId]);
            if ($read && $excludeRead) {
                continue;
            }
            $rows[] = [
                'id' => $workId,
                'read' => $read ? 1 : 0,
                'score' => array_sum(array_map(fn (string $k) => $weights[$k] ?? 0, $keys)),
                'monthly' => (int) ($monthly[$workId] ?? 0),
                'views' => (int) ($views[$workId] ?? 0),
            ];
        }

        usort($rows, fn (array $a, array $b) => [$a['read'], $b['score'], $b['monthly'], $b['views'], $a['id']]
            <=> [$b['read'], $a['score'], $a['monthly'], $a['views'], $b['id']]);

        return array_map(fn (array $r) => $r['id'], $rows);
    }

    /**
     * Características de cada obra (inclui obras sem nenhuma, com lista vazia).
     *
     * @param  array<int, int>  $workIds
     * @return array<int, list<string>>
     */
    private static function features(array $workIds): array
    {
        $features = array_fill_keys($workIds, []);
        if ($workIds === []) {
            return $features;
        }

        foreach (DB::table('genre_work')->whereIn('work_id', $workIds)->get(['work_id', 'genre_id']) as $row) {
            $features[$row->work_id][] = "g:{$row->genre_id}";
        }
        foreach (DB::table('tag_work')->whereIn('work_id', $workIds)->get(['work_id', 'tag_id']) as $row) {
            $features[$row->work_id][] = "t:{$row->tag_id}";
        }
        foreach (DB::table('works')->whereIn('id', $workIds)->whereNotNull('style_id')->get(['id', 'style_id']) as $row) {
            $features[$row->id][] = "s:{$row->style_id}";
        }

        return $features;
    }
}
