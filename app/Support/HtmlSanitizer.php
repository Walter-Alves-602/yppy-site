<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Limpa HTML de páginas institucionais por lista de permissões: só ficam
 * estrutura de texto e links. Remove estilos, classes, scripts, formulários,
 * iframes e qualquer atributo não listado (inclusive on*="...").
 *
 * Aplicado ao salvar E ao exibir (o Vue renderiza com v-html).
 */
final class HtmlSanitizer
{
    /** Elemento permitido => atributos permitidos */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'strong' => [], 'em' => [], 'u' => [], 's' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [],
        'a' => ['href'],
    ];

    /** Trocados por um equivalente permitido */
    private const RENAME = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'b' => 'strong', 'i' => 'em'];

    /** Removidos junto com todo o conteúdo */
    private const DROP_WITH_CONTENT = ['script', 'style', 'form', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'select', 'textarea', 'button', 'input', 'label', 'head', 'title', 'meta', 'link'];

    public function __construct(private readonly ?string $siteHost = null) {}

    public function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $html = preg_replace('/<!--.*?-->/s', '', $html);
        // Emojis do WordPress viram imagens: devolve o caractere (alt).
        $html = preg_replace('/<img[^>]*class="[^"]*emoji[^"]*"[^>]*alt="([^"]*)"[^>]*>/i', '$1', $html);

        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('root');
        if (! $root) {
            return '';
        }

        $this->cleanChildren($root, $doc);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        // Remove parágrafos vazios e espaços sobrando.
        $out = preg_replace('#<p>(\s|&nbsp;|\xC2\xA0|<br>)*</p>#u', '', $out);
        $out = preg_replace("/\n{3,}/", "\n\n", $out);

        return trim($out);
    }

    private function cleanChildren(DOMNode $parent, DOMDocument $doc): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMText) {
                continue;
            }
            if (! $node instanceof DOMElement) {
                $parent->removeChild($node);

                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($node);

                continue;
            }

            if (isset(self::RENAME[$tag])) {
                $node = $this->rename($node, self::RENAME[$tag], $doc);
                $tag = self::RENAME[$tag];
            }

            if (! isset(self::ALLOWED[$tag])) {
                // Elemento não permitido (div, span, section, img...): mantém só o conteúdo.
                $this->cleanChildren($node, $doc);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            foreach (iterator_to_array($node->attributes) as $attr) {
                if (! in_array(strtolower($attr->name), self::ALLOWED[$tag], true)) {
                    $node->removeAttribute($attr->name);
                }
            }

            if ($tag === 'a' && ! $this->fixLink($node)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            $this->cleanChildren($node, $doc);
        }
    }

    /**
     * Só http(s), mailto e caminhos do próprio site. Links para o próprio domínio
     * viram relativos; externos abrem em nova aba sem dar acesso à página.
     */
    private function fixLink(DOMElement $a): bool
    {
        $href = trim(html_entity_decode($a->getAttribute('href')));
        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        if ($href === '' || ! in_array($scheme, ['', 'http', 'https', 'mailto'], true) || str_starts_with($href, '//')) {
            return false;
        }

        $host = strtolower((string) parse_url($href, PHP_URL_HOST));
        if ($this->siteHost && $host !== '' && preg_replace('/^www\./', '', $host) === preg_replace('/^www\./', '', strtolower($this->siteHost))) {
            $path = parse_url($href, PHP_URL_PATH) ?: '/';
            $href = rtrim($path, '/') ?: '/';
        }

        $a->setAttribute('href', $href);
        if (in_array($scheme, ['http', 'https'], true) && str_starts_with($href, 'http')) {
            $a->setAttribute('target', '_blank');
            $a->setAttribute('rel', 'noopener noreferrer');
        }

        return true;
    }

    private function rename(DOMElement $node, string $tag, DOMDocument $doc): DOMElement
    {
        $new = $doc->createElement($tag);
        while ($node->firstChild) {
            $new->appendChild($node->firstChild);
        }
        $node->parentNode->replaceChild($new, $node);

        return $new;
    }
}
