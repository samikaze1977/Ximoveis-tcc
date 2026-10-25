<?php

use App\Enum\ContactType;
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
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('advertisement_id', false, true)->nullable(false);
            $table->enum('contact_type', array_column(ContactType::cases(), 'value'))->nullable(false);
            $table->string('contact_name', 80)->nullable(false);
            $table->string('contact_value', 100)->nullable();
            $table->smallInteger('order')->nullable();
            $table->timestamps();

            $table->foreign('advertisement_id')->references('id')->on('advertisements');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
