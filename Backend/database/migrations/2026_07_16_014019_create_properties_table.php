<?php

use App\Enum\AmbientType;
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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->enum('business_type', array_column(BusinessType::cases(), 'value'))->nullable(false);
            $table->enum('property_type', array_column(PropertyType::cases(), 'value'))->nullable(false);
            $table->string('property_type_custom', 60)->nullable();
            $table->decimal('price', 12, 2)->nullable(false);
            $table->decimal('area', 8, 2)->nullable(); //in square meters
            $table->smallInteger('rooms')->nullable(false);
            $table->smallInteger('bathrooms')->nullable(false);
            $table->smallInteger('parking')->nullable(false);
            $table->string('neighborhood', 80)->nullable(false);
            $table->char('postal_code', 9)->nullable();
            $table->string('address', 200)->nullable(false);
            $table->geography('coordinates', 'point')->nullable();
            $table->enum('ambient_type', array_column(AmbientType::cases(), 'value'));
            $table->smallInteger('floor')->nullable();
            $table->smallInteger('construction_year')->nullable();
            $table->smallInteger('guest_capacity')->nullable();
            $table->decimal('price_condominium', 8, 2)->nullable();
            $table->decimal('price_urban_property_tax', 8, 2)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
