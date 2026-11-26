<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Login antigo do WordPress (user_login). Mantido para quem entrava pelo nome de usuário.
            $table->string('username', 60)->nullable()->unique()->after('name');
            // admin: tudo | editor: obras, produtores, capítulos, comentários | reader: leitor
            $table->string('role', 20)->default('reader')->index()->after('password');
            $table->string('phone', 30)->nullable()->after('email');
            $table->text('bio')->nullable()->after('phone');
            $table->string('avatar_path')->nullable()->after('bio');
            // ID em wp_users, para a importação ser idempotente e rastreável.
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['legacy_wp_id']);
            $table->dropIndex(['role']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'role', 'phone', 'bio', 'avatar_path', 'legacy_wp_id']);
        });
    }
};
