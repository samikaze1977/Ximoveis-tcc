<?php

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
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
        Schema::create('advertisements', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('created_by', false, true)->nullable(false);
            $table->bigInteger('city_id', false, true)->nullable(false);
            $table->unsignedBigInteger('property_id')->nullable();
            $table->string('title', 100)->nullable(false);
            $table->text('description')->nullable();
            $table->enum('status', array_column(AdvertisementStatus::cases(), 'value'));
            $table->enum('type', array_column(AdvertisementType::cases(), 'value'));
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('city_id')->references('id')->on('cities');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('advertisements');
    }
};
