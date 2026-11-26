<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Leitor online: capítulos, páginas e histórico de leitura.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            // Número exibido ("1", "1.5", "Extra")
            $table->string('number', 20)->nullable();
            $table->string('title')->nullable();
            $table->string('volume', 20)->nullable();
            // Ordem de leitura
            $table->unsignedInteger('position')->default(0);
            $table->text('warning')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamps();
            $table->unique(['work_id', 'slug']);
            $table->index(['work_id', 'position']);
        });

        Schema::create('chapter_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            // Caminho relativo ao disco de mídia (ex.: works/yppy-e/cap-1/01.webp)
            $table->string('path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->timestamps();
            $table->unique(['chapter_id', 'position']);
        });

        // Onde cada leitor parou em cada obra
        Schema::create('reading_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('page')->nullable();
            $table->timestamp('read_at');
            $table->unique(['user_id', 'work_id']);
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'work_id']);
            $table->index('work_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('reading_progress');
        Schema::dropIfExists('chapter_pages');
        Schema::dropIfExists('chapters');
    }
};
