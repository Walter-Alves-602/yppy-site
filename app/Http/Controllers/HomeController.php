<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkCardResource;
use App\Models\Chapter;
use App\Models\Work;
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

        return Inertia::render('public/Home', [
            'featured' => $cards($featured),
            'popular' => $cards(Work::published()->with('style')->orderByDesc('views_count')->limit(6)->get()),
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
