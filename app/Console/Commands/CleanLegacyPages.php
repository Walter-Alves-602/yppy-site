<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Support\HtmlSanitizer;
use Illuminate\Console\Command;

/**
 * Limpa o HTML do Elementor das páginas importadas (lista de permissões) e,
 * com --publish, publica as páginas institucionais que estavam no ar no site antigo.
 * Pode rodar várias vezes: a limpeza é idempotente.
 */
class CleanLegacyPages extends Command
{
    protected $signature = 'legacy:clean-pages {--publish : Publica as páginas de conteúdo do site antigo}';

    protected $description = 'Limpa o HTML das páginas importadas do WordPress';

    /** Páginas de conteúdo que estavam no ar. "contato" virou formulário próprio. */
    private const CONTENT_PAGES = ['sobre', 'colabore-com-a-yppy', 'participe-da-yppy-e', 'concurso-de-hqs-da-yppy-2'];

    public function handle(): int
    {
        $sanitizer = new HtmlSanitizer('yppy.com.br');

        foreach (Page::orderBy('id')->get() as $page) {
            $before = strlen((string) $page->body);
            $page->body = $sanitizer->clean($page->body);

            if ($this->option('publish') && in_array($page->slug, self::CONTENT_PAGES, true) && ! $page->published_at) {
                $page->published_at = now();
            }

            $page->save();

            $this->line(sprintf(
                '  %-28s %6d -> %5d bytes  %s',
                $page->slug,
                $before,
                strlen($page->body),
                $page->published_at ? 'publicada' : 'rascunho',
            ));
        }

        return self::SUCCESS;
    }
}
