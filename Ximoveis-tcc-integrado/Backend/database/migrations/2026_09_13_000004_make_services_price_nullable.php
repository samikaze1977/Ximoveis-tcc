<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Serviço com cobrança "Fazer orçamento" não tem valor fixo, e a coluna era
     * NOT NULL. Gravar 0 no lugar faria esses serviços aparecerem como grátis e
     * caírem no filtro "Até R$ 100" da vitrine; nulo é "sem preço", e nenhuma
     * faixa de preço o alcança.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //a volta exige um valor em cada linha: o que era orçamento vira 0
        DB::table('services')->whereNull('price')->update(['price' => 0]);

        Schema::table('services', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->nullable(false)->change();
        });
    }
};
