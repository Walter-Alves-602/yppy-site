<?php

/**
 * Gera o SQL (MySQL/MariaDB) de todas as migrations, sem conectar em banco nenhum.
 * Usado para criar o banco pelo phpMyAdmin da Hostinger.
 *
 * Uso: php database/scripts/export-schema-sql.php [arquivo-de-saida]
 *      (padrão: database/schema/yppy-schema.sql)
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config(['database.connections.schema_export' => [
    'driver' => 'mariadb',
    'host' => '0.0.0.0',
    'database' => 'yppy',
    'username' => 'none',
    'password' => '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'strict' => true,
    'engine' => 'InnoDB',
]]);

$connection = DB::connection('schema_export');
// Nenhum servidor é contatado: as migrations rodam em modo "pretend". O PDO em memória
// só é usado pelo Laravel para escapar textos ao registrar consultas com valores.
$connection->setPdo(new PDO('sqlite::memory:'));
DB::setDefaultConnection('schema_export');

$files = glob(database_path('migrations/*.php')) ?: [];
sort($files);

$out = [];
$out[] = '-- Esquema do banco do novo yppy.com.br';
$out[] = '-- Gerado a partir de database/migrations em '.date('Y-m-d H:i');
$out[] = '-- NÃO edite à mão: altere as migrations e gere de novo.';
$out[] = '';
$out[] = 'SET NAMES utf8mb4;';
$out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
$out[] = '';

$batch = 1;
$migrationRows = [];
foreach ($files as $file) {
    $name = basename($file, '.php');
    $migration = require $file;
    $queries = $connection->pretend(fn () => $migration->up());
    $out[] = "-- {$name}";
    foreach ($queries as $q) {
        $sql = $q['query'];
        // Consultas de leitura (usadas para mover dados) não fazem sentido num banco novo.
        if (preg_match('/^\s*select\b/i', $sql)) {
            continue;
        }
        foreach ($q['bindings'] as $b) {
            $sql = preg_replace('/\?/', "'".addslashes((string) $b)."'", $sql, 1);
        }
        $out[] = $sql.';';
    }
    $out[] = '';
    $migrationRows[] = "('{$name}', {$batch})";
}

// Tabela de controle do Laravel: assim `php artisan migrate` sabe que tudo já foi aplicado.
$out[] = '-- Controle de migrations do Laravel';
$out[] = 'create table `migrations` (`id` int unsigned not null auto_increment primary key, `migration` varchar(255) not null, `batch` int not null) default character set utf8mb4 collate \'utf8mb4_unicode_ci\' engine = InnoDB;';
$out[] = 'insert into `migrations` (`migration`, `batch`) values '.implode(",\n  ", $migrationRows).';';
$out[] = '';
$out[] = 'SET FOREIGN_KEY_CHECKS = 1;';

$target = $argv[1] ?? database_path('schema/yppy-schema.sql');
@mkdir(dirname($target), 0775, true);
file_put_contents($target, implode("\n", $out)."\n");
fwrite(STDOUT, "SQL gerado em {$target}\n");
