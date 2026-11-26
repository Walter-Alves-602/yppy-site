<?php

namespace Tests\Unit;

use App\Support\Legacy\SqlDumpReader;
use PHPUnit\Framework\TestCase;

class SqlDumpReaderTest extends TestCase
{
    public function test_reads_rows_with_escapes_nulls_and_multiple_statements(): void
    {
        $sql = <<<'SQL'
        CREATE TABLE `wp_t` (
          `id` int NOT NULL,
          `txt` text
        );
        INSERT INTO `wp_t` (`id`, `txt`) VALUES
        (1, 'it\'s ok'),
        (2, 'linha1\nlinha2, (com parênteses); e ponto-e-vírgula'),
        (3, NULL),
        (4, '');
        INSERT INTO `wp_outra` (`a`) VALUES (99);
        INSERT INTO `wp_t` (`id`, `txt`) VALUES
        (5, 'O''Brien \\ barra');
        SQL;

        $rows = SqlDumpReader::fromString($sql)->rows('wp_t');

        $this->assertCount(5, $rows);
        $this->assertSame(['id' => '1', 'txt' => "it's ok"], $rows[0]);
        $this->assertSame("linha1\nlinha2, (com parênteses); e ponto-e-vírgula", $rows[1]['txt']);
        $this->assertNull($rows[2]['txt']);
        $this->assertSame('', $rows[3]['txt']);
        $this->assertSame("O'Brien \\ barra", $rows[4]['txt']);
    }
}
