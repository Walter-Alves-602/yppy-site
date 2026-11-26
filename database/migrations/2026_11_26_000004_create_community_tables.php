<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Comentários e notas dos leitores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            // Comentário em obra ou capítulo (App\Models\Work / App\Models\Chapter)
            $table->morphs('commentable');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            // Preenchidos só para comentários antigos de visitantes sem conta
            $table->string('author_name', 100)->nullable();
            $table->string('author_email')->nullable();
            $table->text('body');
            // approved | pending | spam
            $table->string('status', 20)->default('pending')->index();
            // SHA-256 do IP com chave do app: permite antispam sem guardar o IP
            $table->char('ip_hash', 64)->nullable();
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            // Votos antigos de visitantes não têm usuário, só ip_hash
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->char('ip_hash', 64)->nullable();
            $table->unsignedTinyInteger('score'); // 1 a 5
            $table->timestamps();
            $table->unique(['work_id', 'user_id']);
            $table->unique(['work_id', 'ip_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('comments');
    }
};
