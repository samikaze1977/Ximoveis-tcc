<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Excluir uma conta respondia 500. Duas causas, ambas no esquema:
     *
     * - user_preferences.city_id apontava para 'citys', tabela que não existe
     *   (o mesmo erro já corrigido em advertisements). Com o SQLite validando
     *   chaves, qualquer DELETE na tabela falhava — até um que não apagava nada.
     * - avaliações, preferências e a linha de admin apontavam para a conta sem
     *   cascata, e barravam a exclusão.
     *
     * Agora o banco diz o que acontece: o que é da conta sai com ela, e quem foi
     * promovido a admin por ela continua admin, só sem a referência a quem
     * concedeu. advertisements.created_by segue sem cascata de propósito: o
     * anúncio tem fotos no disco, que só a exclusão pelo serviço apaga.
     */
    public function up(): void
    {
        Schema::table('user_preferences', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['city_id']);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['advertisement_id']);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('advertisement_id')->references('id')->on('advertisements')->cascadeOnDelete();
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['granted_by']);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('granted_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['granted_by']);

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('granted_by')->references('id')->on('users');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['advertisement_id']);

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('advertisement_id')->references('id')->on('advertisements');
        });

        Schema::table('user_preferences', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['city_id']);

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('city_id')->references('id')->on('citys');
        });
    }
};
