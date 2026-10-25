<?php

namespace Database\Seeders;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\LocationPrecision;
use App\Enum\PropertyType;
use App\Models\City;
use App\Models\User;
use App\Services\LocationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Teste de carga da página "Mapa": cerca de 5.000 imóveis fictícios espalhados
 * em volta das capitais e de cidades grandes. SÓ PARA DESENVOLVIMENTO.
 *
 *   php artisan db:seed --class=MapaCargaSeeder   (cria)
 *   php artisan mapa:apagar-carga                  (apaga tudo de novo)
 *
 * Tudo pertence a uma conta própria e tem o título começando por
 * "[TESTE MAPA]", para ser fácil de achar e de apagar. Não é chamado pelo
 * DatabaseSeeder nem pelo instalador, e se recusa a rodar em produção.
 */
class MapaCargaSeeder extends Seeder
{
    public const OWNER_EMAIL = 'mapa-teste@homelink.test';

    public const TITLE_PREFIX = '[TESTE MAPA]';

    private const TOTAL = 5000;

    /** Linhas por INSERT: rápido sem estourar o limite de variáveis do SQLite. */
    private const CHUNK = 500;

    /** Anúncios exatamente no mesmo ponto, para testar a lista do cluster. */
    private const SAME_SPOT = ['São Paulo', 'SP', -23.5615, -46.6560, 6];

    /**
     * [cidade, UF, raio em graus, [[lat, lng], ...]]: as 27 capitais e algumas
     * cidades grandes.
     *
     * Sortear em volta do centro jogava muitos pontos no mar e nas baías. Por
     * isso cidades com mar, baía, lagoa ou rio grande usam bairros do interior
     * como centros, com raio pequeno (0,004° a 0,006°, cerca de 500 m); só as
     * cidades longe da água usam o centro com um raio maior.
     */
    private const CITIES = [
        ['Rio de Janeiro', 'RJ', 0.006, [[-22.9250, -43.2350], [-22.9020, -43.2800], [-22.8720, -43.3380], [-22.9030, -43.5610], [-22.9380, -43.3420]]], //Tijuca, Méier, Madureira, Campo Grande, Freguesia
        ['Salvador', 'BA', 0.005, [[-12.9850, -38.4950], [-12.9570, -38.4610], [-12.9450, -38.4900], [-12.9300, -38.4500]]], //Brotas, Cabula, Liberdade, Sussuarana
        ['Recife', 'PE', 0.005, [[-8.0250, -34.9170], [-8.0460, -34.9550], [-8.0500, -34.9300], [-8.0750, -34.9100], [-8.1150, -34.9400]]], //Casa Amarela, Várzea, Cordeiro, Afogados, Ibura
        ['Florianópolis', 'SC', 0.004, [[-27.5880, -48.5220], [-27.5800, -48.5000], [-27.5970, -48.5050], [-27.5890, -48.5110]]], //Trindade, Itacorubi, Córrego Grande, Santa Mônica
        ['Maceió', 'AL', 0.005, [[-9.6450, -35.7300], [-9.5900, -35.7150], [-9.5510, -35.7220], [-9.5650, -35.7550]]], //Farol, Serraria, Benedito Bentes, Tabuleiro
        ['Fortaleza', 'CE', 0.006, [[-3.7370, -38.5020], [-3.8330, -38.4920], [-3.7740, -38.5640], [-3.7620, -38.5450]]], //Aldeota, Messejana, Parangaba, Montese
        ['Natal', 'RN', 0.005, [[-5.8200, -35.2100], [-5.8350, -35.2150], [-5.8320, -35.2400], [-5.8240, -35.2560]]], //Lagoa Nova, Candelária, Cid. Esperança, Felipe Camarão
        ['João Pessoa', 'PB', 0.005, [[-7.1230, -34.8650], [-7.1500, -34.8380], [-7.1700, -34.8350], [-7.1350, -34.8900]]], //Torre, Bancários, Mangabeira, Cruz das Armas
        ['Aracaju', 'SE', 0.004, [[-10.9250, -37.0750], [-10.9500, -37.0650], [-10.9140, -37.0730], [-10.8850, -37.0750]]], //Ponto Novo, Farolândia, Siqueira Campos, Santos Dumont
        ['São Luís', 'MA', 0.005, [[-2.5400, -44.2100], [-2.5120, -44.2260], [-2.5400, -44.2450], [-2.5700, -44.2000]]], //Cohatrac, Turu, Anil, Cidade Operária
        ['Belém', 'PA', 0.005, [[-1.4320, -48.4650], [-1.4380, -48.4750], [-1.4000, -48.4530], [-1.4530, -48.4850]]], //Marco, Pedreira, Marambaia, Nazaré
        ['Macapá', 'AP', 0.005, [[0.0300, -51.0900], [0.0500, -51.0800]]],
        ['Manaus', 'AM', 0.006, [[-3.0750, -60.0200], [-3.0400, -59.9900], [-3.0850, -60.0100], [-3.0950, -59.9950]]], //Flores, Cidade Nova, Parque 10, Aleixo
        ['Vitória', 'ES', 0.003, [[-20.2950, -40.3150], [-20.3000, -40.3180]]], //Maruípe e arredores, no meio da ilha
        ['Porto Alegre', 'RS', 0.006, [[-30.0400, -51.1900], [-30.0600, -51.1800], [-29.9900, -51.1300], [-30.1450, -51.1400]]], //Petrópolis, Partenon, Sarandi, Restinga
        ['Santos', 'SP', 0.003, [[-23.9520, -46.3380], [-23.9550, -46.3430]]], //Vila Belmiro, Campo Grande
        ['Joinville', 'SC', 0.012, [[-26.3000, -48.8600], [-26.2700, -48.8500]]],
        ['Porto Velho', 'RO', 0.012, [[-8.7600, -63.8800], [-8.7900, -63.8700]]],
        ['Palmas', 'TO', 0.012, [[-10.1840, -48.3200], [-10.3200, -48.3000]]], //centro e Taquaralto, longe do lago
        ['Brasília', 'DF', 0.010, [[-15.8150, -47.9050], [-15.7650, -47.8850], [-15.8330, -48.0560], [-15.8170, -48.1050]]], //Asa Sul, Asa Norte, Taguatinga, Ceilândia
        ['Belo Horizonte', 'MG', 0.030, [[-19.9170, -43.9350]]],
        ['Teresina', 'PI', 0.020, [[-5.0890, -42.8020]]],
        ['Boa Vista', 'RR', 0.020, [[2.8200, -60.6900]]],
        ['Rio Branco', 'AC', 0.030, [[-9.9750, -67.8100]]],
        ['Goiânia', 'GO', 0.040, [[-16.6860, -49.2640]]],
        ['Cuiabá', 'MT', 0.030, [[-15.6010, -56.0970]]],
        ['Campo Grande', 'MS', 0.040, [[-20.4690, -54.6200]]],
        ['Curitiba', 'PR', 0.040, [[-25.4290, -49.2710]]],
        ['São Paulo', 'SP', 0.060, [[-23.5500, -46.6330]]],
        ['Campinas', 'SP', 0.040, [[-22.9060, -47.0610]]],
        ['Ribeirão Preto', 'SP', 0.040, [[-21.1770, -47.8100]]],
        ['Uberlândia', 'MG', 0.040, [[-18.9190, -48.2770]]],
        ['Londrina', 'PR', 0.040, [[-23.3100, -51.1630]]],
        ['Feira de Santana', 'BA', 0.040, [[-12.2660, -38.9660]]],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('MapaCargaSeeder é só para desenvolvimento e não roda em produção.');

            return;
        }

        if (User::where('email', self::OWNER_EMAIL)->exists()) {
            $this->command?->warn('A carga do mapa já existe. Para recriar: php artisan mapa:apagar-carga');

            return;
        }

        //sorteio repetível: rodar de novo gera os mesmos pontos
        mt_srand(2026);

        $owner = User::create([
            'name' => 'Carga do mapa (teste)',
            'email' => self::OWNER_EMAIL,
            'password' => Hash::make(Str::random(40)),
            'phone_number' => '00000000000',
            'cpf' => '00000000099',
        ]);

        $cityIds = [];
        foreach (self::CITIES as [$name, $uf]) {
            $cityIds[$name] = City::firstOrCreate(
                ['name' => $name, 'acronym' => $uf],
                ['state' => LocationService::UF_NAMES[$uf]],
            )->id;
        }

        $rows = [];

        for ($i = 1; $i <= self::TOTAL; $i++) {
            //cidades em rodízio, e dentro de cada cidade os centros em rodízio
            [$name, , $spread, $centers] = self::CITIES[$i % count(self::CITIES)];
            [$lat, $lng] = $centers[intdiv($i, count(self::CITIES)) % count($centers)];
            $rows[] = $this->fakeProperty($i, $cityIds[$name], $lat + $this->jitter($spread), $lng + $this->jitter($spread));
        }

        [$name, , $lat, $lng, $count] = self::SAME_SPOT;
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = $this->fakeProperty(self::TOTAL + $i, $cityIds[$name], $lat, $lng);
        }

        DB::transaction(function () use ($rows, $owner) {
            foreach (array_chunk($rows, self::CHUNK) as $chunk) {
                $this->insertChunk($chunk, $owner->id);
            }
        });

        $this->command?->info(count($rows).' anúncios de teste criados. Para apagar: php artisan mapa:apagar-carga');
    }

    /** Um deslocamento sorteado entre -$spread e +$spread graus. */
    private function jitter(float $spread): float
    {
        return (mt_rand() / mt_getrandmax() * 2 - 1) * $spread;
    }

    private function fakeProperty(int $number, int $cityId, float $lat, float $lng): array
    {
        $isRent = $number % 3 === 0;
        $type = [PropertyType::APARTMENT, PropertyType::HOUSE, PropertyType::APARTMENT, PropertyType::COMMERCIAL][$number % 4];

        return [
            'city_id' => $cityId,
            'title' => self::TITLE_PREFIX.' Imóvel '.$number,
            'business_type' => $isRent ? BusinessType::RENT->value : BusinessType::SALE->value,
            'property_type' => $type->value,
            'price' => $isRent ? mt_rand(800, 9000) : mt_rand(150, 2500) * 1000,
            'rooms' => mt_rand(1, 4),
            'bathrooms' => mt_rand(1, 3),
            'parking' => mt_rand(0, 2),
            'area' => mt_rand(35, 300),
            'latitude' => round($lat, 7),
            'longitude' => round($lng, 7),
        ];
    }

    /**
     * Grava o lote nas duas tabelas. Os anúncios entram primeiro; os ids
     * gerados são lidos de volta (só esta conta grava anúncios dela) e cada
     * imóvel é ligado ao seu anúncio, na mesma ordem.
     */
    private function insertChunk(array $chunk, int $ownerId): void
    {
        $now = now();

        DB::table('advertisements')->insert(array_map(fn ($row) => [
            'created_by' => $ownerId,
            'city_id' => $row['city_id'],
            'title' => $row['title'],
            'description' => null,
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
            'created_at' => $now,
            'updated_at' => $now,
        ], $chunk));

        $ids = DB::table('advertisements')
            ->where('created_by', $ownerId)
            ->orderByDesc('id')
            ->limit(count($chunk))
            ->pluck('id')
            ->reverse()
            ->values();

        DB::table('properties')->insert(array_map(fn ($row, $id) => [
            'advertisement_id' => $id,
            'business_type' => $row['business_type'],
            'property_type' => $row['property_type'],
            'ambient_type' => AmbientType::WHOLE->value,
            'price' => $row['price'],
            'rooms' => $row['rooms'],
            'bathrooms' => $row['bathrooms'],
            'parking' => $row['parking'],
            'area' => $row['area'],
            'neighborhood' => 'Centro',
            'latitude' => $row['latitude'],
            'longitude' => $row['longitude'],
            'location_precision' => LocationPrecision::ENDERECO->value,
            'geocoded_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ], $chunk, $ids->all()));
    }
}
