<?php

use App\Enum\MediaType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('medias', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('advertisement_id', false, true)->nullable(false);
            $table->enum('media_type', array_column(MediaType::cases(), 'value'))->nullable(false);
            $table->string('url', 500)->nullable(false);
            $table->smallInteger('order', false, true)->nullable();
            $table->timestamps();

            $table->foreign('advertisement_id')->references('id')->on('advertisements');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medias');
    }
};
