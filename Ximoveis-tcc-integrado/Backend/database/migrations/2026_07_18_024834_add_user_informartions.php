<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enum\DocumenStatus;
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number', 20)->nullable(false);
            $table->char('cpf', 11)->unique()->nullable(false);
            $table->enum('document_status', array_column(DocumenStatus::cases(), 'value'))->nullable();
            $table->timestamp('document_verified_on')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_number', 'cpf', 'document_status', 'document_verified_on']);
        });
    }
};
