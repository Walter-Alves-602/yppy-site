<?php

namespace App\Support\Legacy;

use RuntimeException;

/**
 * Lê as linhas de um dump do phpMyAdmin (INSERT INTO ... VALUES (...), (...);)
 * sem precisar de um servidor MySQL. Somente leitura, só para a migração.
 */
final class SqlDumpReader
{
    private const TOKEN = '/\G\s*+(?:\'((?:[^\'\\\\]++|\\\\.|\'\')*+)\'|(NULL\b|[^,()\s;\']++)|([(),;]))/s';

    private string $sql;

    /** @var array<string, list<array<string, string|null>>> */
    private array $cache = [];

    public function __construct(string $path)
    {
        if (! is_readable($path)) {
            throw new RuntimeException("Dump não encontrado: {$path}");
        }

        $this->sql = (string) file_get_contents($path);
    }

    public static function fromString(string $sql): self
    {
        $reader = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $reader->sql = $sql;

        return $reader;
    }

    public function hasTable(string $table): bool
    {
        return str_contains($this->sql, "CREATE TABLE `{$table}`");
    }

    /**
     * @return list<array<string, string|null>>
     */
    public function rows(string $table): array
    {
        if (isset($this->cache[$table])) {
            return $this->cache[$table];
        }

        $rows = [];
        $header = '/INSERT INTO `'.preg_quote($table, '/').'` \(([^)]*)\) VALUES\s*/';
        preg_match_all($header, $this->sql, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        foreach ($matches as $match) {
            $columns = array_map(fn ($c) => trim($c, ' `'), explode(',', $match[1][0]));
            $offset = $match[0][1] + strlen($match[0][0]);

            foreach ($this->tuples($offset) as $values) {
                if (count($values) !== count($columns)) {
                    throw new RuntimeException("Linha com número de colunas inesperado em {$table}.");
                }
                $rows[] = array_combine($columns, $values);
            }
        }

        return $this->cache[$table] = $rows;
    }

    /**
     * @return \Generator<int, list<string|null>>
     */
    private function tuples(int $offset): \Generator
    {
        $row = null;

        while (preg_match(self::TOKEN, $this->sql, $m, 0, $offset)) {
            $offset += strlen($m[0]);
            $punct = $m[3] ?? '';

            if ($punct === '(') {
                $row = [];
            } elseif ($punct === ')') {
                yield $row;
                $row = null;
            } elseif ($punct === ';') {
                return;
            } elseif ($punct === ',') {
                continue;
            } elseif (($m[2] ?? '') !== '') {
                $row[] = $m[2] === 'NULL' ? null : $m[2];
            } else {
                $row[] = self::unescape($m[1]);
            }
        }

        throw new RuntimeException('Dump truncado ou em formato inesperado.');
    }

    private static function unescape(string $value): string
    {
        return preg_replace_callback('/\\\\(.)|\'\'/s', function ($m) {
            if ($m[0] === "''") {
                return "'";
            }

            $char = $m[1] ?? '';

            return match ($char) {
                'n' => "\n",
                'r' => "\r",
                't' => "\t",
                '0' => "\0",
                'Z' => "\x1A",
                'b' => "\x08",
                default => $char,
            };
        }, $value);
    }
}
