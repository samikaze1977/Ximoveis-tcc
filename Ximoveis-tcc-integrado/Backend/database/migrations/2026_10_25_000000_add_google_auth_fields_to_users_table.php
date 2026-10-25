<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password', 128)->nullable()->change();
            $table->string('phone_number', 20)->nullable()->change();
            $table->char('cpf', 11)->nullable()->change();
            $table->string('google_id')->nullable()->unique();
            $table->string('given_name')->nullable();
            $table->string('family_name')->nullable();
            $table->string('locale', 35)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'given_name', 'family_name', 'locale']);
            $table->string('password', 128)->nullable(false)->change();
            $table->string('phone_number', 20)->nullable(false)->change();
            $table->char('cpf', 11)->nullable(false)->change();
        });
    }
};
