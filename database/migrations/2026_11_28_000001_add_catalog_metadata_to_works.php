<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Metadados pedidos no briefing do MVP:
 * - estilo/categoria (HQ, mangá, tirinha...), um por obra, editável no painel;
 * - vínculo de licenciamento (licenciada x produção independente);
 * - justificativa da classificação indicativa;
 * - marcação de obra da área infantil (só com classificação Livre).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('styles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Lista provisória: a equipe ajusta em Painel > Gêneros, tags e estilos.
        $now = now();
        DB::table('styles')->insert(array_map(fn (array $s) => $s + ['created_at' => $now, 'updated_at' => $now], [
            ['slug' => 'hq', 'name' => 'HQ'],
            ['slug' => 'manga', 'name' => 'Mangá'],
            ['slug' => 'tirinha', 'name' => 'Tirinha'],
            ['slug' => 'webtoon', 'name' => 'Webtoon'],
        ]));

        Schema::table('works', function (Blueprint $table) {
            $table->foreignId('style_id')->nullable()->after('status')->constrained()->nullOnDelete();
            // licensed | independent (null = ainda não conferido pela equipe)
            $table->string('licensing', 20)->nullable()->after('style_id')->index();
            $table->string('age_rating_reason', 500)->nullable()->after('age_rating');
            $table->boolean('is_kids')->default(false)->after('age_rating_reason')->index();
        });
    }

    public function down(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->dropConstrainedForeignId('style_id');
            $table->dropIndex(['licensing']);
            $table->dropIndex(['is_kids']);
            $table->dropColumn(['licensing', 'age_rating_reason', 'is_kids']);
        });
        Schema::dropIfExists('styles');
    }
};
