<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * Lista pública (só leitura) dos capítulos publicados de uma obra, para outros
 * sistemas da Yppy acompanharem os lançamentos (ex.: o SGA avisa os jogadores
 * quando sai capítulo novo de "A Stranger Group of Adventures").
 *
 * Mesmas regras do site: obra e capítulo aprovados e com publicação já
 * passada (capítulo agendado só aparece na data). Obra fora do ar dá 404.
 */
class ChapterFeedController extends Controller
{
    public function __invoke(string $slug): JsonResponse
    {
        $work = Work::published()->where('slug', $slug)->firstOrFail();

        $chapters = $work->chapters()->published()
            ->orderBy('position')
            ->get(['id', 'work_id', 'slug', 'number', 'title', 'position', 'published_at']);

        return response()->json([
            'work' => [
                'title' => $work->title,
                'url' => route('works.show', $work),
            ],
            'chapters' => $chapters->map(fn (Chapter $chapter) => [
                'position' => $chapter->position,
                'number' => $chapter->number,
                // Título próprio do capítulo (null quando é só "Capítulo N").
                'title' => $chapter->title ?: null,
                'url' => route('chapters.show', [$work, $chapter]),
                'published_at' => $chapter->published_at?->toAtomString(),
            ])->values(),
        ])->header('Cache-Control', 'public, max-age=300');
    }
}
