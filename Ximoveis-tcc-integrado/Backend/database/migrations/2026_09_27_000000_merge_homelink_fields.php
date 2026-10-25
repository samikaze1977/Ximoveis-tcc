<?php

use App\Enum\MediaType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('address', 200)->nullable()->change();
        });
        Schema::table('medias', function (Blueprint $table) {
            $table->enum('media_type', array_column(MediaType::cases(), 'value'))->change();
        });
    }

    // Preserva anúncios sem endereço e modelos 3D já cadastrados em um rollback.
    public function down(): void {}
};
