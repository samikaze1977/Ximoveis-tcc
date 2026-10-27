<?php

use App\Models\Advertisement;
use App\Models\Property;
use App\Models\User;
use App\Services\GeocodingService;
use Database\Seeders\MapaCargaSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Preenche as coordenadas dos imóveis cadastrados antes da geocodificação.
 * Pode rodar quantas vezes quiser: quem já tem coordenadas é pulado, e só os
 * que falharam são tentados de novo. O GeocodingService já respeita o limite
 * de 1 requisição por segundo do Nominatim.
 */
Artisan::command('imoveis:geocodificar', function () {
    if (! config('services.nominatim.email')) {
        $this->error('Defina NOMINATIM_EMAIL no .env antes de geocodificar.');

        return 1;
    }

    $pending = Property::whereNull('latitude')->with('advertisement.city');
    $this->info("Imóveis sem coordenadas: {$pending->count()}");

    $found = 0;
    $missing = 0;

    foreach ($pending->lazyById() as $property) {
        GeocodingService::geocodeProperty($property);

        if ($property->latitude === null) {
            $missing++;
            $this->warn("#{$property->id}: sem coordenadas (veja o log)");
        } else {
            $found++;
            $this->line("#{$property->id}: {$property->location_precision->value}");
        }
    }

    $this->info("Com coordenadas: {$found}. Sem coordenadas: {$missing}.");

    return 0;
})->purpose('Preenche latitude/longitude dos imóveis que ainda não têm');

/**
 * Apaga a carga de teste do mapa (MapaCargaSeeder): a conta de teste e todos
 * os anúncios dela. Imóveis, fotos e favoritos ligados ao anúncio caem junto
 * pelas chaves estrangeiras em cascata.
 */
Artisan::command('mapa:apagar-carga', function () {
    if (app()->isProduction()) {
        $this->error('Comando de desenvolvimento: não roda em produção.');

        return 1;
    }

    $owner = User::where('email', MapaCargaSeeder::OWNER_EMAIL)->first();

    if (! $owner) {
        $this->info('Não há carga do mapa para apagar.');

        return 0;
    }

    $deleted = DB::transaction(function () use ($owner) {
        $ids = Advertisement::where('created_by', $owner->id)->pluck('id');

        //explícito, além da cascata: o SQLite só aplica a cascata com as
        //chaves estrangeiras ligadas
        Property::whereIn('advertisement_id', $ids)->delete();
        $count = Advertisement::whereIn('id', $ids)->delete();
        $owner->delete();

        return $count;
    });

    $this->info("Carga do mapa apagada: {$deleted} anúncios.");

    return 0;
})->purpose('Apaga os anúncios fictícios criados pelo MapaCargaSeeder');
