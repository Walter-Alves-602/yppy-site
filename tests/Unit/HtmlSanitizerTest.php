<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    private function clean(string $html): string
    {
        return (new HtmlSanitizer('yppy.com.br'))->clean($html);
    }

    public function test_keeps_text_structure_and_drops_elementor_wrappers(): void
    {
        $html = '<div class="elementor-widget"><section style="color:red"><h1 class="x">Título</h1>'
            .'<p data-id="1">Olá <b>negrito</b> e <i>itálico</i></p><ul><li>um</li></ul></section></div>';

        $this->assertSame(
            '<h2>Título</h2><p>Olá <strong>negrito</strong> e <em>itálico</em></p><ul><li>um</li></ul>',
            $this->clean($html),
        );
    }

    public function test_removes_scripts_handlers_and_dangerous_links(): void
    {
        $out = $this->clean(
            '<p onclick="alert(1)">a</p><script>alert(2)</script><a href="javascript:alert(3)">x</a>'
            .'<img src=x onerror="alert(4)"><iframe src="https://evil"></iframe><a href="//evil.com">y</a>'
            .'<form><input name="senha"></form><svg><script>alert(5)</script></svg>'
        );

        $this->assertStringNotContainsStringIgnoringCase('alert', $out);
        $this->assertStringNotContainsStringIgnoringCase('javascript', $out);
        $this->assertStringNotContainsString('evil', $out);
        $this->assertStringNotContainsString('<img', $out);
        $this->assertStringNotContainsString('onclick', $out);
        $this->assertSame('<p>a</p>xy', $out);
    }

    public function test_external_links_open_safely_and_own_site_links_become_relative(): void
    {
        $out = $this->clean('<a href="https://forms.gle/abc">Form</a> <a href="https://www.yppy.com.br/participe-da-yppy-e/">Participe</a>');

        $this->assertStringContainsString('<a href="https://forms.gle/abc" target="_blank" rel="noopener noreferrer">Form</a>', $out);
        $this->assertStringContainsString('<a href="/participe-da-yppy-e">Participe</a>', $out);
    }

    public function test_wordpress_emoji_images_become_characters(): void
    {
        $this->assertSame(
            '<p>Prêmio 🏆</p>',
            $this->clean('<p>Prêmio <img draggable="false" role="img" class="emoji" alt="🏆" src="https://s.w.org/images/core/emoji/16.0.1/svg/1f3c6.svg"></p>'),
        );
    }

    public function test_removes_empty_paragraphs_and_is_idempotent(): void
    {
        $once = $this->clean('<p>&nbsp;</p><p>Texto</p><p> </p>');

        $this->assertSame('<p>Texto</p>', $once);
        $this->assertSame($once, $this->clean($once));
    }
}
