<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Creator;
use App\Models\Page;
use App\Models\Work;
use Illuminate\Http\Response;

/**
 * sitemap.xml (só conteúdo publicado) e robots.txt.
 * Fora de produção (ex.: subdomínio de teste) o robots.txt bloqueia tudo.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $entry = fn (string $loc, string $priority, ?string $lastmod = null): array => ['loc' => $loc, 'lastmod' => $lastmod, 'priority' => $priority];

        $urls = collect([
            $entry(route('home'), '1.0'),
            $entry(route('catalog'), '0.9'),
            $entry(route('catalog.kids'), '0.7'),
            $entry(route('creators.index'), '0.6'),
            $entry(route('contact'), '0.3'),
        ]);

        Work::published()->get(['id', 'slug', 'updated_at', 'last_chapter_at'])
            ->each(fn (Work $w) => $urls->push($entry(route('works.show', $w), '0.8', ($w->last_chapter_at ?? $w->updated_at)?->toAtomString())));

        Chapter::visible()->with('work:id,slug')->get(['id', 'work_id', 'slug', 'updated_at'])
            ->each(fn (Chapter $c) => $urls->push($entry(route('chapters.show', [$c->work, $c]), '0.6', $c->updated_at?->toAtomString())));

        Creator::whereHas('works', fn ($w) => $w->published())->get(['id', 'slug', 'updated_at'])
            ->each(fn (Creator $c) => $urls->push($entry(route('creators.show', $c), '0.5', $c->updated_at?->toAtomString())));

        Page::published()->get(['slug', 'updated_at'])
            ->each(fn (Page $p) => $urls->push($entry(url($p->slug), '0.4', $p->updated_at?->toAtomString())));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$urls->map(fn (array $u) => '  <url><loc>'.e($u['loc']).'</loc>'
                .($u['lastmod'] !== null ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')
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
