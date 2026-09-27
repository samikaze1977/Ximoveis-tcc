<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * As duas chaves estrangeiras nasceram apontando para 'user' e
     * 'advertisement', no singular — tabelas que não existem (as corretas são
     * 'users' e 'advertisements'). Com o SQLite validando chaves, nenhum
     * favorito chegava a ser gravado.
     *
     * O par (user_id, advertisement_id) também ganha índice único: favoritar é
     * um interruptor, e sem ele o mesmo anúncio entraria duas vezes na lista de
     * quem clicasse duas vezes seguidas.
     *
     * O anúncio apagado leva os favoritos junto: a linha órfã só apareceria na
     * lista como um card vazio.
     */
    public function up(): void
    {
        Schema::table('favorites', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['advertisement_id']);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('advertisement_id')->references('id')->on('advertisements')->cascadeOnDelete();

            $table->unique(['user_id', 'advertisement_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('favorites', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'advertisement_id']);

            $table->dropForeign(['user_id']);
            $table->dropForeign(['advertisement_id']);

            $table->foreign('user_id')->references('id')->on('user');
            $table->foreign('advertisement_id')->references('id')->on('advertisement');
        });
    }
};
