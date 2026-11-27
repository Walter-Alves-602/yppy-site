<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copia os dados do banco de produção para o banco local, preservando os IDs.
 *
 * Os caminhos das imagens incluem IDs (works/{id}/...), então o ambiente local
 * precisa dos mesmos IDs da produção para enxergar as mesmas imagens. Reimportar do
 * WordPress NÃO garante isso (o MariaDB não reaproveita IDs de transações desfeitas).
 *
 * Só roda em ambiente local, e nunca contra o próprio banco de origem.
 */
class PullDatabase extends Command
{
    protected $signature = 'dev:pull-database
        {--from=remote : Conexão de origem (config/database.php)}';

    protected $description = 'Copia o banco de produção para o banco local (só em desenvolvimento)';

    /** Tabelas de infraestrutura que não fazem sentido copiar. */
    private const SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function handle(): int
    {
        if (! app()->isLocal()) {
            $this->error('Este comando só roda com APP_ENV=local.');

            return self::FAILURE;
        }

        $from = DB::connection($this->option('from'));
        $to = DB::connection();

        if ($from->getDriverName() === $to->getDriverName() && $from->getDatabaseName() === $to->getDatabaseName()) {
            $this->error('Origem e destino são o mesmo banco.');

            return self::FAILURE;
        }

        $tables = collect(Schema::connection($this->option('from'))->getTableListing(schemaQualified: false))
            ->reject(fn (string $t) => in_array($t, self::SKIP, true))
            ->filter(fn (string $t) => Schema::hasTable($t))
            ->values();

        $this->info("Copiando {$tables->count()} tabelas de \"{$from->getDatabaseName()}\" para \"{$to->getDatabaseName()}\"...");

        Schema::withoutForeignKeyConstraints(function () use ($from, $to, $tables) {
            $to->transaction(function () use ($from, $to, $tables) {
                foreach ($tables as $table) {
                    $to->table($table)->delete();
                    $columns = Schema::getColumnListing($table);
                    $count = 0;

                    // Ordena por duas colunas: em tabelas de chave composta a 1ª se repete.
                    $query = $from->table($table)->orderBy($columns[0]);
                    if (isset($columns[1])) {
                        $query->orderBy($columns[1]);
                    }

                    $query->chunk(500, function ($rows) use ($to, $table, $columns, &$count) {
                        $to->table($table)->insert(
                            $rows->map(fn ($row) => array_intersect_key((array) $row, array_flip($columns)))->all(),
                        );
                        $count += $rows->count();
                    });

                    $this->line(sprintf('  %-22s %6d', $table, $count));
                }
            });
        });

        $this->info('Pronto. As imagens locais (storage/app/public) precisam ser as mesmas do servidor.');

        return self::SUCCESS;
    }
}
