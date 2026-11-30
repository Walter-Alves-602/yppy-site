<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkCardResource;
use App\Models\Chapter;
use App\Models\Work;
use App\Support\ReadingStats;
use App\Support\Recommendations;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $cards = fn ($works) => WorkCardResource::collection($works)->resolve($request);

        // Destaques escolhidos pela equipe; sem nenhum marcado, mostra as mais bem avaliadas.
        $featured = Work::published()->with('style')->where('is_featured', true)->latest('published_at')->limit(6)->get();
        if ($featured->isEmpty()) {
            $featured = Work::published()->with('style')->where('rating_count', '>', 0)
                ->orderByDesc('rating_avg')->orderByDesc('rating_count')->limit(6)->get();
        }

        $latestChapters = Chapter::visible()
            ->with('work')
            ->latest('published_at')
            ->limit(8)
            ->get();

        // Mais lidas dos últimos 30 dias (decisão da CEO: no Brasil a publicação é mais lenta); sem histórico suficiente (3 obras), usa o total geral.
        $monthly = ReadingStats::topWorks(days: ReadingStats::RANKING_DAYS, limit: 6)->load('style');
        $popular = $monthly->count() >= 3
            ? $monthly
            : Work::published()->with('style')->orderByDesc('views_count')->limit(6)->get();

        // "Recomendadas para você": só 18+ com histórico; tira o que a pessoa já leu.
        $user = $request->user();
        $forYou = [];
        if (Recommendations::eligible($user, $request) && Recommendations::history($user) !== []) {
            $ids = array_slice(Recommendations::order($user, Work::published()->pluck('id')->map(fn ($id) => (int) $id)->all(), excludeRead: true), 0, 6);
            $forYou = Work::with('style')->whereIn('id', $ids)->get()->sortBy(fn (Work $w) => array_search($w->id, $ids, true))->values();
        }

        return Inertia::render('public/Home', [
            'forYou' => $cards($forYou),
            'featured' => $cards($featured),
            'popular' => $cards($popular),
            'popularPeriod' => $monthly->count() >= 3 ? 'month' : 'all',
            'latestChapters' => $latestChapters->map(fn (Chapter $c) => [
                'title' => $c->displayTitle(),
                'url' => route('chapters.show', [$c->work, $c]),
                'publishedAt' => $c->published_at?->toIso8601String(),
                'work' => [
                    'title' => $c->work->title,
                    'url' => route('works.show', $c->work),
                    'cover' => $c->work->coverUrl(400),
                ],
            ]),
        ])->withViewData(['seo' => new Seo(
            title: (string) config('app.name'),
            description: 'Criamos histórias que transformam. Leia online quadrinhos autorais e conheça os talentos da Yppy Productions.',
            url: route('home'),
        )]);
    }
}
