<?php

use App\Enum\LocationPrecision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Street View e mapa precisam de latitude e longitude em colunas numéricas.
     * A coluna `coordinates` (um par em JSON num tipo geográfico que o SQLite
     * não entende) sai, e o que ela já guardava é copiado para as novas.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('location_precision', array_column(LocationPrecision::cases(), 'value'))->nullable();
            $table->timestamp('geocoded_at')->nullable();
        });

        foreach (DB::table('properties')->whereNotNull('coordinates')->get(['id', 'coordinates']) as $row) {
            $point = self::latLngFrom($row->coordinates);

            if ($point === null) {
                continue; //fica sem coordenadas; o imoveis:geocodificar refaz
            }

            DB::table('properties')->where('id', $row->id)->update([
                'latitude' => $point[0],
                'longitude' => $point[1],
                'location_precision' => LocationPrecision::ENDERECO->value,
                'geocoded_at' => now(),
            ]);
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('coordinates');
        });
    }

    /**
     * O Mapbox devolve [longitude, latitude]; o código antigo invertia o par,
     * mas a migração não confia nisso e decide pelos limites do Brasil:
     * latitude entre -34 e 6, longitude entre -74 e -34. Os dois intervalos
     * só se cruzam em -34, então não há par que sirva nos dois sentidos.
     *
     * @return array{0: float, 1: float}|null [latitude, longitude]
     */
    public static function latLngFrom(?string $json): ?array
    {
        $pair = json_decode((string) $json, true);

        if (! is_array($pair) || count($pair) !== 2 || ! is_numeric($pair[0] ?? null) || ! is_numeric($pair[1] ?? null)) {
            return null;
        }

        [$a, $b] = [(float) $pair[0], (float) $pair[1]];
        $isLatitude = fn (float $value) => $value >= -34 && $value <= 6;
        $isLongitude = fn (float $value) => $value >= -74 && $value <= -34;

        if ($isLatitude($a) && $isLongitude($b)) {
            return [$a, $b];
        }

        if ($isLongitude($a) && $isLatitude($b)) {
            return [$b, $a]; //veio invertido
        }

        return null; //fora do Brasil
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->geography('coordinates', 'point')->nullable();
        });

        foreach (DB::table('properties')->whereNotNull('latitude')->get(['id', 'latitude', 'longitude']) as $row) {
            DB::table('properties')->where('id', $row->id)->update([
                'coordinates' => json_encode([(float) $row->latitude, (float) $row->longitude]),
            ]);
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'location_precision', 'geocoded_at']);
        });
    }
};
