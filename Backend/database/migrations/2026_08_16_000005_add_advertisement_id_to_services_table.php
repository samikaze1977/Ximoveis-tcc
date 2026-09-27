<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O enum AdvertisementType já prevê 'Service', mas a tabela services não
     * tinha vínculo com advertisements: um serviço não tinha como ter título,
     * descrição ou cidade. Passa a pendurar no anúncio, como properties.
     */
    public function up(): void
    {
        if (Schema::hasColumn('services', 'advertisement_id')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dropForeign(['advertisement_id']);
                $table->foreign('advertisement_id')->references('id')->on('advertisements')->cascadeOnDelete();
            });
            return;
        }
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedBigInteger('advertisement_id')->nullable()->after('id');
            $table->foreign('advertisement_id')->references('id')->on('advertisements')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['advertisement_id']);
            $table->foreign('advertisement_id')->references('id')->on('advertisements');
        });
    }
};
