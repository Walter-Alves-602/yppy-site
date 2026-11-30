<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Carteira de Pólen (e, no futuro, Seeds).
 *
 * - wallet_entries: livro-razão. Cada crédito/débito é uma linha; o saldo é a soma.
 *   Toda linha tem uma chave única (idempotency_key): a mesma ação nunca credita duas vezes.
 *   Pólen de autor sem conta fica reservado no produtor (creator_id, user_id nulo) e é
 *   transferido quando a autoria é confirmada.
 * - users.pollen_balance / creators.pollen_reserved: saldo em cache (atualizado junto com o razão).
 * - chapter_likes: curtidas (1 por leitor por capítulo).
 * - users.share_code: código pessoal nos links compartilhados (?ref=).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained()->cascadeOnDelete();
            // pollen | seeds
            $table->string('currency', 10)->default('pollen');
            $table->integer('amount');
            // like | comment | share (leitor) · author_like | author_comment | author_share (autor) · reversal
            $table->string('reason', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('work_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->string('idempotency_key', 191)->unique();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['actor_id', 'reason', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->integer('pollen_balance')->default(0)->after('avatar_path');
            $table->string('share_code', 16)->nullable()->unique()->after('pollen_balance');
        });

        Schema::table('creators', function (Blueprint $table) {
            $table->integer('pollen_reserved')->default(0)->after('links');
        });

        Schema::create('chapter_likes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'chapter_id']);
            $table->index('chapter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_likes');
        Schema::table('creators', fn (Blueprint $table) => $table->dropColumn('pollen_reserved'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['share_code']);
            $table->dropColumn(['pollen_balance', 'share_code']);
        });
        Schema::dropIfExists('wallet_entries');
    }
};
