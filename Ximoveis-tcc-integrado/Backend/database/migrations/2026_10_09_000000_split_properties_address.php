<?php

use App\Services\LocationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O endereço era um texto só ("Rua X, 13 - apto 2"), e a geocodificação
     * precisava adivinhar onde estava o número. Agora rua, número e
     * complemento têm colunas próprias. A coluna address continua, montada a
     * partir das partes (veja Property::booted()), porque a busca por texto e
     * a rota antiga /properties a usam.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('street', 150)->nullable();
            $table->string('number', 20)->nullable();
            $table->string('complement', 60)->nullable();
        });

        foreach (DB::table('properties')->whereNotNull('address')->get(['id', 'address']) as $row) {
            [$street, $number, $complement] = LocationService::splitAddress($row->address);

            DB::table('properties')->where('id', $row->id)->update([
                'street' => $street,
                'number' => $number,
                'complement' => $complement,
            ]);
        }
    }

    public function down(): void
    {
        //address nunca deixou de ser preenchida: basta apagar as partes
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['street', 'number', 'complement']);
        });
    }
};
