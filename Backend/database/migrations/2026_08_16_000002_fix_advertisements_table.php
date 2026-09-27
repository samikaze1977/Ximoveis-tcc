<?php

use App\Enum\AdvertisementStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A migration original usou array_column(cases(), 'values') — no plural. A
     * propriedade é 'value', então a lista saiu vazia e a coluna nasceu com
     * check ("status" in ()), que nenhum valor satisfaz: a tabela não aceitava
     * uma linha sequer. A FK de city_id também apontava para 'citys', tabela
     * que não existe (a correta é 'cities').
     */
    public function up(): void
    {
        Schema::table('advertisements', function (Blueprint $table) {
            $table->enum('status', array_column(AdvertisementStatus::cases(), 'value'))
                ->nullable(false)
                ->change();
        });

        Schema::table('advertisements', function (Blueprint $table) {
            $table->dropForeign(['city_id']);
            $table->foreign('city_id')->references('id')->on('cities');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('advertisements', function (Blueprint $table) {
            $table->dropForeign(['city_id']);
            $table->foreign('city_id')->references('id')->on('citys');
        });
    }
};
