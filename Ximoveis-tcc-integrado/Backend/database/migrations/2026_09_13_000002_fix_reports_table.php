<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A tabela nasceu sem chaves estrangeiras e sem lugar para o relato: o
     * formulário de denúncia pede um motivo e uma descrição, e só existia a
     * coluna do motivo. Nenhuma denúncia chegou a ser gravada — a tela exibia
     * "Denúncia Realizada!" sem enviar nada —, então a tabela está vazia.
     *
     * Conta ou anúncio apagados levam as denúncias junto: sem o anúncio não
     * sobra o que moderar. O índice serve à checagem de denúncia já aberta,
     * feita a cada envio.
     */
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            //nulável só para a coluna poder ser adicionada; a validação exige
            $table->text('details')->nullable();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('advertisement_id')->references('id')->on('advertisements')->cascadeOnDelete();

            $table->index(['user_id', 'advertisement_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'advertisement_id', 'status']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['advertisement_id']);
            $table->dropColumn('details');
        });
    }
};
