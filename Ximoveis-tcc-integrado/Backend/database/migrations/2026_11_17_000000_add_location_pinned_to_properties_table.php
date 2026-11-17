<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marca o imóvel cujo ponto no mapa foi posto à mão pelo anunciante (o
     * passo "Ponto no mapa" do formulário). Esse ponto vale mais do que o do
     * geocodificador e não é refeito enquanto o endereço não mudar.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->boolean('location_pinned')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('location_pinned');
        });
    }
};
