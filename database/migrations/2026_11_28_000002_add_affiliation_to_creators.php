<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vínculo do produtor com a Yppy, exibido na página pública do autor
 * (ex.: "Autor licenciado", "Autora independente", "Equipe Yppy").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            $table->string('affiliation', 100)->nullable()->after('bio');
        });
    }

    public function down(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            $table->dropColumn('affiliation');
        });
    }
};
