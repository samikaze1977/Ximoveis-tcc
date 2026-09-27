<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A user is either an admin or not, so admins holds at most one row per
     * user. Without the constraint, repeated promotions silently piled up
     * duplicate rows that every admin listing then reported.
     */
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
    }
};
