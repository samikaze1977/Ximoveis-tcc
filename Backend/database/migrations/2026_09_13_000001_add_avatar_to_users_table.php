<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A conta não tinha onde guardar uma foto, e o avatar era montado a partir
     * das iniciais do nome. A coluna guarda o caminho público do arquivo —
     * '/storage/avatars/...' — no mesmo formato que `medias.url` já usa, para
     * que o cliente não precise montar URL nenhuma.
     *
     * Nula é o estado normal: quem nunca enviou foto continua no avatar de
     * iniciais.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_url')->nullable()->after('cpf');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_url');
        });
    }
};
