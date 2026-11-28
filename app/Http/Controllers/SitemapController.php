<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Creator;
use App\Models\Page;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

/**
 * sitemap.xml (só conteúdo publicado) e robots.txt.
 * Fora de produção (ex.: subdomínio de teste) o robots.txt bloqueia tudo.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('catalog'), 'priority' => '0.9'],
            ['loc' => route('catalog.kids'), 'priority' => '0.7'],
            ['loc' => route('creators.index'), 'priority' => '0.6'],
            ['loc' => route('contact'), 'priority' => '0.3'],
        ]);

        Work::published()->get(['id', 'slug', 'updated_at', 'last_chapter_at'])->each(fn (Work $w) => $urls->push([
            'loc' => route('works.show', $w),
            'lastmod' => ($w->last_chapter_at ?? $w->updated_at)?->toAtomString(),
            'priority' => '0.8',
        ]));

        Chapter::visible()->with('work:id,slug')->get(['id', 'work_id', 'slug', 'updated_at'])->each(fn (Chapter $c) => $urls->push([
            'loc' => route('chapters.show', [$c->work, $c]),
            'lastmod' => $c->updated_at?->toAtomString(),
            'priority' => '0.6',
        ]));

        Creator::whereHas('works', fn (Builder $w) => $w->published())->get(['id', 'slug', 'updated_at'])->each(fn (Creator $c) => $urls->push([
            'loc' => route('creators.show', $c),
            'lastmod' => $c->updated_at?->toAtomString(),
            'priority' => '0.5',
        ]));

        Page::published()->get(['slug', 'updated_at'])->each(fn (Page $p) => $urls->push([
            'loc' => url($p->slug),
            'lastmod' => $p->updated_at?->toAtomString(),
            'priority' => '0.4',
        ]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$urls->map(fn (array $u) => '  <url><loc>'.e($u['loc']).'</loc>'
                .(isset($u['lastmod']) ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')
                .'<priority>'.$u['priority'].'</priority></url>')->implode("\n")
            ."\n</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $body = app()->isProduction()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /settings\nDisallow: /confirmar-idade\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
