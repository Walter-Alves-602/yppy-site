<?php

namespace Tests\Unit;

use App\Support\Nickname;
use PHPUnit\Framework\TestCase;

class NicknameTest extends TestCase
{
    public function test_valid_legacy_logins_are_kept_as_they_are(): void
    {
        $this->assertSame('AnaDesenha', Nickname::fromLegacy('AnaDesenha'));
        $this->assertSame('Maria.Luz', Nickname::fromLegacy('  Maria.Luz '));
    }

    public function test_invalid_characters_are_cleaned_keeping_uppercase(): void
    {
        $this->assertSame('Joao_Silva', Nickname::fromLegacy('João Silva'));
        $this->assertSame('Ana_Bia', Nickname::fromLegacy('Ana--Bia!!'));
    }

    public function test_unusable_logins_are_dropped(): void
    {
        $this->assertNull(Nickname::fromLegacy('ana@example.com'));
        $this->assertNull(Nickname::fromLegacy('Al'));
        $this->assertNull(Nickname::fromLegacy('***'));
        $this->assertNull(Nickname::fromLegacy(null));
    }

    public function test_long_logins_are_cut_to_30_characters(): void
    {
        $this->assertSame(30, strlen((string) Nickname::fromLegacy(str_repeat('a', 45))));
    }
}
