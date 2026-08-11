<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * associative table
     */
    public function up(): void
    {
        Schema::create('advertisement_tags', function (Blueprint $table) {
            $table->bigInteger('advertisement_id', false, true)->nullable(false);
            $table->bigInteger('tag_id', false, true)->nullable(false);

            $table->foreign('advertisement_id')->references('id')->on('advertisement');
            $table->foreign('tag_id')->references('id')->on('tags');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('advertisement_tags');
    }
};
