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
            $table->id();
            $table->unsignedBigInteger('advertisement_id')->nullable(false);
            $table->unsignedBigInteger('tag_id')->nullable(false);

            $table->foreign('advertisement_id')->references('id')->on('advertisements');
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
