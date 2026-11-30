<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulário "Quero publicar na Yppy" (definido pela CEO em 01/12/2026).
 * O pedido traz a obra inteira para a curadoria avaliar.
 *
 * - answers: todas as respostas do formulário (JSON), para a curadoria ler.
 * - age_at_submission / is_minor: idade na data do envio (pesquisa de público e regra de menores).
 * - guardian_authorized_at: autorização dos pais recebida (autor menor aprovado).
 * - work_file_path / work_url: a obra inteira (arquivo privado ou link).
 * - incomplete_story: pede para publicar história ainda em andamento (precisa de aval da equipe).
 * - rejection_reasons: motivos marcados pela curadoria (vão no e-mail ao autor).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('author_applications', function (Blueprint $table) {
            $table->text('message')->nullable()->change();
            $table->string('artistic_name')->nullable()->after('user_id');
            $table->string('work_title')->nullable()->after('artistic_name');
            $table->unsignedTinyInteger('age_at_submission')->nullable()->after('work_title');
            $table->boolean('is_minor')->default(false)->after('age_at_submission');
            $table->boolean('incomplete_story')->default(false)->after('is_minor');
            $table->string('work_file_path')->nullable()->after('portfolio_url');
            $table->string('work_url', 2048)->nullable()->after('work_file_path');
            $table->json('answers')->nullable()->after('work_url');
            $table->json('rejection_reasons')->nullable()->after('review_notes');
            $table->timestamp('guardian_authorized_at')->nullable()->after('rejection_reasons');
        });
    }

    public function down(): void
    {
        Schema::table('author_applications', function (Blueprint $table) {
            $table->dropColumn([
                'artistic_name', 'work_title', 'age_at_submission', 'is_minor', 'incomplete_story',
                'work_file_path', 'work_url', 'answers', 'rejection_reasons', 'guardian_authorized_at',
            ]);
        });
    }
};
