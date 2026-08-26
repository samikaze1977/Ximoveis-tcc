<?php

use App\Enum\PriceType;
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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('advertisement_id')->nullable(false);
            $table->unsignedBigInteger('created_by')->nullable(false);
            $table->string('category', 60)->nullable(false);
            $table->decimal('price', 8, 2)->nullable(false);
            $table->enum('price_type', array_column(PriceType::cases(), 'value'))->nullable();
            $table->string('price_type_custom', 60)->nullable();

            $table->foreign('advertisement_id')->references('id')->on('advertisements');
            $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
