<?php

namespace App\Support;

/**
 * Metadados de SEO e de compartilhamento (Open Graph) renderizados no HTML do
 * servidor. Necessário porque o site não usa SSR: WhatsApp, Facebook e o Google
 * leem estas tags antes de qualquer JavaScript rodar.
 */
final class Seo
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description = null,
        public readonly ?string $image = null,
        public readonly ?string $url = null,
        public readonly string $type = 'website',
        public readonly bool $index = true,
    ) {}

    public function fullTitle(): string
    {
        $site = (string) config('app.name');

        return $this->title === $site ? $site : "{$this->title} - {$site}";
    }

    public function canonical(): string
    {
        return $this->url ?? url()->current();
    }
}
