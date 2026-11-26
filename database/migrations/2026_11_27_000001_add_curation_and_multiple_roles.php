<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Curadoria: obras, capítulos e edições de autores só vão ao ar depois que um
 * curador ou admin aprova. Perfis passam a ser acumuláveis (tabela role_user).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------- perfis
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // admin | curator | editor | author (sem perfil = leitor)
            $table->string('role', 20);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'role']);
            $table->index('role');
        });

        $now = now();
        DB::table('users')->whereIn('role', ['admin', 'editor'])->orderBy('id')
            ->each(function ($user) use ($now) {
                DB::table('role_user')->insert(['user_id' => $user->id, 'role' => $user->role, 'created_at' => $now]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        // Pedidos de leitores para virar autor
        Schema::create('author_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->string('portfolio_url', 2048)->nullable();
            // pending | approved | rejected
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        // ------------------------------------------------------ obras e capítulos
        foreach (['works', 'chapters'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                // draft | pending | approved | rejected — só "approved" é público
                $t->string('review_status', 20)->default('draft')->index();
                $t->timestamp('submitted_at')->nullable();
                $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('reviewed_at')->nullable();
                $t->text('review_notes')->nullable();
            });

            // O que já estava publicado no site antigo entra aprovado.
            DB::table($table)->whereNotNull('legacy_wp_id')->update([
                'review_status' => 'approved',
                'reviewed_at' => DB::raw('coalesce(published_at, created_at)'),
            ]);
        }

        Schema::table('chapters', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('work_id')->constrained('users')->nullOnDelete();
        });

        // Alterações propostas para obras já aprovadas: a versão no ar só muda quando aprovarem.
        Schema::create('work_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            // Só os campos alterados: {"title": "...", "synopsis": "...", "cover_path": "..."}
            $table->json('changes');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->index(['work_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_revisions');

        Schema::table('chapters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });

        foreach (['works', 'chapters'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropIndex(['review_status']);
                $t->dropConstrainedForeignId('reviewed_by');
            });
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['review_status', 'submitted_at', 'reviewed_at', 'review_notes']);
            });
        }

        Schema::dropIfExists('author_applications');

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('reader')->index()->after('password');
        });

        // Volta para a coluna única; em ordem crescente, para o perfil mais alto prevalecer.
        foreach (['editor' => 'editor', 'curator' => 'editor', 'admin' => 'admin'] as $role => $legacy) {
            $ids = DB::table('role_user')->where('role', $role)->pluck('user_id');
            DB::table('users')->whereIn('id', $ids)->update(['role' => $legacy]);
        }

        Schema::dropIfExists('role_user');
    }
};
