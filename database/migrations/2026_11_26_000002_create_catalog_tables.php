<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo: obras, produtores (autores/artistas), gêneros e tags.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('works', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('alternative_title')->nullable();
            $table->text('synopsis')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('banner_path')->nullable();
            // ongoing | completed | hiatus | cancelled
            $table->string('status', 20)->default('ongoing')->index();
            // Classificação indicativa: L, 10, 12, 14, 16, 18 (null = ainda não definida)
            $table->string('age_rating', 3)->nullable();
            $table->boolean('is_adult')->default(false);
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedSmallInteger('release_year')->nullable()->index();
            // null = rascunho; data no futuro = agendado
            $table->timestamp('published_at')->nullable()->index();
            // Contadores desnormalizados para listagens rápidas
            $table->unsignedBigInteger('views_count')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamp('last_chapter_at')->nullable()->index();
            // SEO (se vazio, usa título/sinopse)
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('creators', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            // {"instagram": "...", "site": "..."}
            $table->json('links')->nullable();
            // Futuro marketplace: o produtor pode ter conta própria
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('creator_work', function (Blueprint $table) {
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            // author (roteiro) | artist (arte) | colorist | letterer | editor
            $table->string('role', 20);
            $table->unsignedTinyInteger('position')->default(0);
            $table->primary(['work_id', 'creator_id', 'role']);
            $table->index(['creator_id', 'role']);
        });

        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('genre_work', function (Blueprint $table) {
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->primary(['genre_id', 'work_id']);
            $table->index('work_id');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('tag_work', function (Blueprint $table) {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->primary(['tag_id', 'work_id']);
            $table->index('work_id');
        });

        // Links para lojas/plataformas externas (Amazon, Catarse, Tapas...)
        Schema::create('work_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60);
            $table->string('url', 2048);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_links');
        Schema::dropIfExists('tag_work');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('genre_work');
        Schema::dropIfExists('genres');
        Schema::dropIfExists('creator_work');
        Schema::dropIfExists('creators');
        Schema::dropIfExists('works');
    }
};
