<?php

use App\Enum\AmbientType;
use App\Enum\Amenities;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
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
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id', false, true)->nullable(false);
            $table->bigInteger('city_id', false, true)->nullable();
            $table->enum('business_type', array_column(BusinessType::cases(), 'value'))->nullable();
            $table->enum('property_type', array_column(PropertyType::cases(), 'value'))->nullable();
            $table->decimal('minimun_price', 12, 2)->nullable();
            $table->decimal('maximum_price', 12, 2)->nullable();
            $table->decimal('minimun_area', 8, 2)->nullable();
            $table->smallInteger('minimun_rooms', false, true)->nullable();
            $table->smallInteger('minimun_bathrooms', false, true)->nullable();
            $table->smallInteger('minimun_parking', false, true)->nullable();
            $table->string('neighborhood', 80)->nullable();
            $table->enum('ambient_type', array_column(AmbientType::cases(), 'value'))->nullable();
            $table->enum('amenities', array_column(Amenities::cases(), 'value'))->nullable();
            $table->string('service_category', 60)->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('city_id')->references('id')->on('cities');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
