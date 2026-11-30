<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Capítulos que cada leitor logado já leu (uma linha por capítulo).
 * Base das recomendações "Para você": obras que a pessoa mais leu pesam mais.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_chapter_reads', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->primary(['user_id', 'chapter_id']);
            $table->index(['user_id', 'work_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_chapter_reads');
    }
};
