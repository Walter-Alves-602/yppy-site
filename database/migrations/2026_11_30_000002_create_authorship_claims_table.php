<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reivindicação de autoria: quem tem conta pede para ligar a conta a um produtor
 * que já tem obras no site. Só vale depois de aprovada pela curadoria; aí a conta
 * passa a ser do autor e recebe o Pólen reservado (retroativo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authorship_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            // Links que comprovam a autoria (redes, portfólio, publicação original...)
            $table->json('evidence_urls');
            // pending | approved | rejected
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->unsignedInteger('pollen_transferred')->default(0);
            $table->timestamps();
            $table->index(['creator_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authorship_claims');
    }
};
