<?php

namespace App\Support;

use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\Work;

/**
 * Ilustração da página 404: um quadro de uma obra licenciada de classificação livre
 * (escolha da CEO: A Bruxinha Lu, Caíca a curica e Nullun), sorteado a cada visita.
 *
 * Usa as páginas que já estão no site, recortadas na tela (frações x, y, w, h da página):
 * nenhuma arte nova nem cópia da imagem.
 */
final class NotFoundArt
{
    /** @var list<array{work: string, chapter: string, page: int, crop: array{0: float, 1: float, 2: float, 3: float}, title: string, text: string, alt: string}> */
    public const OPTIONS = [
        [
            'work' => 'caica-a-curica', 'chapter' => 'capitulo-1', 'page' => 4,
            'crop' => [0.19, 0.555, 0.80, 0.39],
            'title' => 'A Caíca levou esta página no bico!',
            'text' => 'Procuramos por toda Piracuruca, mas esta página não está aqui.',
            'alt' => 'Caíca, a curica, empoleirada num galho com cara de surpresa.',
        ],
        [
            'work' => 'a-bruxinha-lu', 'chapter' => 'capitulo-1', 'page' => 2,
            'crop' => [0.067, 0.15, 0.31, 0.68],
            'title' => 'Ops! A Lu errou o feitiço.',
            'text' => 'E esta página desapareceu. Mas tem muita história esperando por você.',
            'alt' => 'A bruxinha Lu acenando e dizendo: Olá, eu me chamo Lu.',
        ],
        [
            'work' => 'nullun', 'chapter' => 'capitulo-1', 'page' => 4,
            'crop' => [0.231, 0.26, 0.539, 0.465],
            'title' => 'Esta página se perdeu na chuva.',
            'text' => 'Talvez o endereço esteja errado, ou ela mudou de lugar.',
            'alt' => 'Personagem de Nullun caminhando sozinho debaixo da chuva.',
        ],
    ];

    /**
     * Sorteia um quadro cuja obra está publicada; null se nenhum estiver disponível.
     *
     * @return array{image: string, crop: array{x: float, y: float, w: float, h: float}, ratio: float, title: string, text: string, alt: string, workTitle: string, workUrl: string}|null
     */
    public static function random(): ?array
    {
        foreach (collect(self::OPTIONS)->shuffle() as $option) {
            $art = self::resolve($option);
            if ($art !== null) {
                return $art;
            }
        }

        return null;
    }

    /**
     * @param  array{work: string, chapter: string, page: int, crop: array{0: float, 1: float, 2: float, 3: float}, title: string, text: string, alt: string}  $option
     * @return array{image: string, crop: array{x: float, y: float, w: float, h: float}, ratio: float, title: string, text: string, alt: string, workTitle: string, workUrl: string}|null
     */
    private static function resolve(array $option): ?array
    {
        $work = Work::published()->where('slug', $option['work'])->first();
        $chapter = $work ? Chapter::visible()->where('work_id', $work->id)->where('slug', $option['chapter'])->first() : null;
        $page = $chapter ? ChapterPage::where('chapter_id', $chapter->id)->where('position', $option['page'])->first() : null;
        $url = $page?->url();

        if (! $work || ! $page || ! $url || ! $page->width || ! $page->height) {
            return null;
        }

        [$x, $y, $w, $h] = $option['crop'];

        return [
            'image' => $url,
            'crop' => ['x' => $x, 'y' => $y, 'w' => $w, 'h' => $h],
            // Proporção do recorte (largura/altura) para a moldura não distorcer.
            'ratio' => round(($w * $page->width) / ($h * $page->height), 4),
            'title' => $option['title'],
            'text' => $option['text'],
            'alt' => $option['alt'],
            'workTitle' => $work->title,
            'workUrl' => route('works.show', $work),
        ];
    }
}
