<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Leituras por capítulo por dia: base do ranking semanal ("mais lidas da semana")
 * e dos banners automáticos. Uma linha por capítulo por dia (agregado, sem dados
 * pessoais). Leitura válida = mesma regra do contador total (1x por capítulo por
 * sessão, só conteúdo publicado, sem robôs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapter_daily_reads', function (Blueprint $table) {
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('read_count')->default(0);
            $table->primary(['chapter_id', 'day']);
            $table->index(['day', 'work_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_daily_reads');
    }
};
