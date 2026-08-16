<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A FK apontava para 'advertisement', no singular; a tabela é
     * 'advertisements'.
     */
    public function up(): void
    {
        Schema::table('medias', function (Blueprint $table) {
            $table->dropForeign(['advertisement_id']);
            $table->foreign('advertisement_id')->references('id')->on('advertisements')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medias', function (Blueprint $table) {
            $table->dropForeign(['advertisement_id']);
            $table->foreign('advertisement_id')->references('id')->on('advertisement');
        });
    }
};
