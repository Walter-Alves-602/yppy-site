<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - users.birth_date: idade do leitor (menores: sem recomendações personalizadas; 18+).
 * - users.recommendations_enabled: o leitor pode desligar o "Para você".
 * - chapters.review_flag: pedido de conferência para a curadoria (ex.: possível duplicata),
 *   sem tirar o capítulo do ar.
 * - Ajustes de dados decididos pela CEO em 30/11/2026 (só têm efeito no banco real).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('bio');
            $table->boolean('recommendations_enabled')->default(true)->after('birth_date');
        });

        Schema::table('chapters', function (Blueprint $table) {
            $table->string('review_flag', 500)->nullable()->after('review_notes');
        });

        // Possível duplicata na Yppy-ê: a curadoria decide qual capítulo fica.
        $yppye = DB::table('works')->where('slug', 'yppy-e')->value('id');
        if ($yppye) {
            DB::table('chapters')->where('work_id', $yppye)->whereIn('slug', ['yppy-e-9', 'edicao-9'])->update([
                'review_flag' => 'Possível duplicata: "Yppy-ê 9" e "Edição 9" parecem ser a mesma edição. Mantenha um e tire o outro do site.',
            ]);
        }

        // Cadastro errado vindo do WordPress (era um link, não uma pessoa), sem obras.
        $wrong = DB::table('creators')->where('slug', 'quero-colaborar-com-a-yppy')->value('id');
        if ($wrong && ! DB::table('creator_work')->where('creator_id', $wrong)->exists()) {
            DB::table('creators')->where('id', $wrong)->delete();
        }

        // Obras licenciadas de classificação livre (informado pela CEO).
        DB::table('works')->whereIn('slug', ['a-bruxinha-lu', 'caica-a-curica', 'nullun'])->update([
            'licensing' => 'licensed',
            'age_rating' => 'L',
        ]);
    }

    public function down(): void
    {
        Schema::table('chapters', fn (Blueprint $table) => $table->dropColumn('review_flag'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['birth_date', 'recommendations_enabled']));
    }
};
