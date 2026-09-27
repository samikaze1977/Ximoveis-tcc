<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * granted_by receives auth()->user()->id (a users.id), but the original
     * migration pointed the foreign key at admins.id. The two only coincide for
     * the first admin, so every later grant violated the constraint.
     */
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropForeign(['granted_by']);
            $table->foreign('granted_by')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropForeign(['granted_by']);
            $table->foreign('granted_by')->references('id')->on('admins');
        });
    }
};
