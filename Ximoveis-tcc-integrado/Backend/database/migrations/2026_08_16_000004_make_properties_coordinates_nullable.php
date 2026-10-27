<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * coordinates nasceu NOT NULL como tipo geográfico, que o SQLite não
     * implementa: nenhum imóvel pode ser gravado sem um valor que o banco de
     * desenvolvimento não sabe produzir. Passa a ser opcional até existir
     * geolocalização de verdade.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->geography('coordinates', 'point')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->geography('coordinates', 'point')->nullable(false)->change();
        });
    }
};
