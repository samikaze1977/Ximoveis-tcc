<?php

namespace Database\Seeders;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\AmbientType;
use App\Enum\LocationPrecision;
use App\Enum\MediaType;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Enum\ReportStatus;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Models\Report;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dados de demonstração do Sprint 03: vitrine, busca com IA ("casa perto da
 * praia", "a 300 m de uma escola") e fila de denúncias do painel admin.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Coordenadas reais [latitude, longitude], para a proximidade ser conferida
 * no mapa; a proximidade também está escrita na descrição, como um anunciante
 * faria. Contas: demo@homelink.test, joao@homelink.test e ana@homelink.test,
 * todas com a senha Demo@1234. Só para ambiente local.
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'Demo@1234';

    public function run(): void
    {
        if (User::where('email', 'demo@homelink.test')->exists()) {
            //bancos semeados antes das fotos existirem só ganham as fotos
            $added = $this->attachMissingPhotos();
            $this->command?->info("Dados de demonstração já existem. Fotos adicionadas: {$added}.");

            return;
        }

        $demo = $this->user('Maria Demo', 'demo@homelink.test');
        $joao = $this->user('João Anunciante', 'joao@homelink.test');
        $ana = $this->user('Ana Corretora', 'ana@homelink.test');

        $sp = $this->city('São Paulo', 'São Paulo', 'SP');
        $rj = $this->city('Rio de Janeiro', 'Rio de Janeiro', 'RJ');
        $santos = $this->city('Santos', 'São Paulo', 'SP');
        $ubatuba = $this->city('Ubatuba', 'São Paulo', 'SP');
        $floripa = $this->city('Florianópolis', 'Santa Catarina', 'SC');
        $campinas = $this->city('Campinas', 'São Paulo', 'SP');

        //[dono, cidade, título, descrição, negócio, tipo, preço, quartos, banheiros, área, bairro, endereço, coordenadas, comodidades]
        $properties = [
            [$joao, $sp, 'Apartamento 2 quartos perto do metrô', 'Apartamento bem localizado, a 5 minutos do metrô, próximo a comércio.', BusinessType::RENT, PropertyType::APARTMENT, 2800, 2, 1, 65, 'Vila Mariana', 'Rua Vergueiro, 3000', [-23.5890, -46.6340], ['Parking']],
            [$joao, $sp, 'Casa com quintal e 3 quartos', 'Casa com quintal amplo, churrasqueira e garagem.', BusinessType::SALE, PropertyType::HOUSE, 850000, 3, 2, 140, 'Butantã', 'Rua Alvarenga, 1200', [-23.5710, -46.7080], ['Grill', 'Parking']],
            [$joao, $rj, 'Studio mobiliado em Copacabana', 'Studio mobiliado, pronto para morar.', BusinessType::RENT, PropertyType::APARTMENT, 3500, 1, 1, 32, 'Copacabana', 'Rua Barata Ribeiro, 500', [-22.9680, -43.1870], ['Furnished']],
            [$demo, $sp, 'Cobertura com vista para o parque', 'Cobertura duplex com terraço e vista.', BusinessType::SALE, PropertyType::APARTMENT, 1450000, 3, 3, 180, 'Moema', 'Av. Ibirapuera, 2500', [-23.6000, -46.6620], ['Terrace', 'Pool']],
            [$joao, $rj, 'Apartamento 3 quartos com varanda', 'Apartamento com varanda, andar alto.', BusinessType::SALE, PropertyType::APARTMENT, 990000, 3, 2, 110, 'Tijuca', 'Rua Conde de Bonfim, 800', [-22.9260, -43.2330], ['Elevator']],
            //perto da praia
            [$joao, $santos, 'Casa a 2 quadras da praia do Gonzaga', 'Casa térrea a 200 metros da praia do Gonzaga, com quintal e churrasqueira. Dá para ir à praia a pé.', BusinessType::SALE, PropertyType::HOUSE, 780000, 3, 2, 150, 'Gonzaga', 'Av. Ana Costa, 480', [-23.9668, -46.3336], ['Grill', 'Parking']],
            [$joao, $ubatuba, 'Casa pé na areia em Ubatuba', 'Casa de frente para o mar na praia do Itaguá, varanda com vista para a praia e piscina.', BusinessType::SALE, PropertyType::HOUSE, 1250000, 4, 3, 220, 'Itaguá', 'Av. Leovegildo Dias Vieira, 1200', [-23.4481, -45.0686], ['Pool', 'Terrace', 'Parking']],
            [$ana, $floripa, 'Casa para alugar perto da praia de Jurerê', 'Casa em Jurerê Internacional a 5 minutos a pé da praia. Mobiliada, aceita pets.', BusinessType::RENT, PropertyType::HOUSE, 6500, 3, 2, 170, 'Jurerê Internacional', 'Av. dos Búzios, 900', [-27.4394, -48.4955], ['Furnished', 'Pet Friendly', 'Pool']],
            [$ana, $rj, 'Casa em condomínio perto da praia da Barra', 'Casa em condomínio fechado a 400 m da praia da Barra da Tijuca, com área de lazer e portaria 24h.', BusinessType::RENT, PropertyType::HOUSE, 9000, 4, 4, 260, 'Barra da Tijuca', 'Av. Lúcio Costa, 3600', [-23.0106, -43.3406], ['Leisure Area', 'Ordinance', 'Pool']],
            //perto de escola
            [$joao, $sp, 'Casa ao lado de escola em Pinheiros', 'Sobrado a 100 metros de uma escola de ensino fundamental e médio, ótimo para famílias com crianças.', BusinessType::SALE, PropertyType::HOUSE, 1350000, 3, 3, 180, 'Pinheiros', 'Rua dos Pinheiros, 700', [-23.5657, -46.6823], ['Parking', 'Terrace']],
            [$ana, $campinas, 'Casa perto de escolas no Cambuí', 'Casa no Cambuí com duas escolas e uma creche num raio de 300 m. Rua tranquila e arborizada.', BusinessType::RENT, PropertyType::HOUSE, 4200, 3, 2, 140, 'Cambuí', 'Rua Coronel Quirino, 1100', [-22.8961, -47.0544], ['Parking', 'Pet Friendly']],
            [$joao, $sp, 'Casa próxima a colégio e metrô na Vila Mariana', 'Casa a 3 quadras de um colégio tradicional e a 5 minutos do metrô Ana Rosa.', BusinessType::RENT, PropertyType::HOUSE, 5800, 3, 2, 130, 'Vila Mariana', 'Rua Domingos de Morais, 1500', [-23.5875, -46.6363], ['Parking']],
            //praia e escola
            [$ana, $santos, 'Casa perto da praia e de escola no Embaré', 'Casa a 300 m da praia do Embaré e ao lado de uma escola municipal. Ideal para família.', BusinessType::SALE, PropertyType::HOUSE, 690000, 3, 2, 135, 'Embaré', 'Rua Carvalho de Mendonça, 200', [-23.9755, -46.3129], ['Grill']],
            //controle: longe da praia e sem escola na descrição
            [$joao, $campinas, 'Casa em condomínio rural em Sousas', 'Casa ampla em condomínio no distrito de Sousas, cercada de verde, com pomar e lareira.', BusinessType::SALE, PropertyType::HOUSE, 1100000, 4, 3, 320, 'Sousas', 'Estrada da Rhodia, 5000', [-22.8826, -46.9716], ['Pool', 'Leisure Area']],
            [$ana, $sp, 'Casa térrea com edícula no Tatuapé', 'Casa térrea com edícula nos fundos, garagem para 2 carros e quintal.', BusinessType::RENT, PropertyType::HOUSE, 3900, 2, 2, 120, 'Tatuapé', 'Rua Tuiuti, 2100', [-23.5401, -46.5763], ['Parking']],
        ];

        $ads = [];
        foreach ($properties as [$owner, $city, $title, $description, $business, $type, $price, $rooms, $bathrooms, $area, $neighborhood, $address, $coordinates, $amenities]) {
            $ad = Advertisement::factory()->create([
                'created_by' => $owner->id,
                'city_id' => $city->id,
                'title' => $title,
                'description' => $description,
            ]);
            Property::factory()->create([
                'advertisement_id' => $ad->id,
                'business_type' => $business,
                'property_type' => $type,
                'ambient_type' => AmbientType::WHOLE,
                'price' => $price,
                'rooms' => $rooms,
                'bathrooms' => $bathrooms,
                'area' => $area,
                'neighborhood' => $neighborhood,
                'address' => $address,
                'latitude' => $coordinates[0],
                'longitude' => $coordinates[1],
                'location_precision' => LocationPrecision::ENDERECO,
                'amenities' => $amenities,
            ]);
            $ads[] = $ad;
        }

        foreach ([['Mudanças e fretes rápidos', 'Mudança'], ['Montagem de móveis', 'Montagem'], ['Limpeza pós-obra', 'Limpeza']] as [$title, $category]) {
            $ad = Advertisement::factory()->service()->create([
                'created_by' => $joao->id,
                'city_id' => $sp->id,
                'title' => $title,
                'description' => $title.' com orçamento sem compromisso.',
            ]);
            Service::factory()->create(['advertisement_id' => $ad->id, 'category' => $category]);
        }

        //o painel mostra anúncios em qualquer situação, não só os publicados
        Advertisement::factory()->withStatus(AdvertisementStatus::PAUSED)->create([
            'created_by' => $joao->id, 'city_id' => $sp->id, 'title' => 'Kitnet no centro (pausado)',
        ]);

        //fila de denúncias do painel administrativo
        foreach ([[$ads[2], 'scam', 'Pediu depósito antecipado antes de mostrar o imóvel.'], [$ads[0], 'wrong-info', 'O endereço do anúncio não corresponde às fotos.']] as [$ad, $reason, $details]) {
            Report::forceCreate([
                'user_id' => $demo->id,
                'advertisement_id' => $ad->id,
                'reason' => $reason,
                'details' => $details,
                'status' => ReportStatus::Pending,
            ]);
        }

        $this->attachMissingPhotos();

        $this->command?->info('Demonstração: '.Advertisement::count().' anúncios, '.Report::count().' denúncias. Senha das contas demo: '.self::PASSWORD);
    }

    /**
     * Duas imagens por anúncio de demonstração sem foto: fachada e ambiente.
     * Ilustrações geradas aqui (GD), e não fotos baixadas: funcionam sem
     * internet e sem questão de licença. Gravadas como o upload real grava
     * (disco public, /storage/advertisements/...), então passam pelo mesmo
     * caminho que as fotos enviadas pelos anunciantes.
     */
    private function attachMissingPhotos(): int
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->command?->warn('Extensão GD do PHP ausente: anúncios de demonstração ficam sem foto.');

            return 0;
        }

        $demoUsers = User::whereIn('email', ['demo@homelink.test', 'joao@homelink.test', 'ana@homelink.test'])->pluck('id');
        $ads = Advertisement::whereIn('created_by', $demoUsers)
            ->whereDoesntHave('medias', fn ($query) => $query->where('media_type', MediaType::IMAGE))
            ->with('property')
            ->get();

        foreach ($ads as $ad) {
            $scene = $this->sceneFor($ad);
            foreach ([$scene, 'interior'] as $order => $kind) {
                $path = "advertisements/demo-{$ad->id}-{$order}.jpg";
                Storage::disk('public')->put($path, DemoPhoto::render($kind, $ad->id));
                Media::create([
                    'advertisement_id' => $ad->id,
                    'media_type' => MediaType::IMAGE,
                    'url' => '/storage/'.$path,
                    'order' => $order,
                ]);
            }
        }

        return $ads->count();
    }

    private function sceneFor(Advertisement $ad): string
    {
        if ($ad->type === AdvertisementType::SERVICE) {
            return 'service';
        }

        //palavra inteira: "mármore" não é mar
        if (preg_match('/\b(praia|mar|orla)\b/iu', $ad->title.' '.$ad->description)) {
            return 'beach';
        }

        return $ad->property?->property_type === PropertyType::APARTMENT ? 'building' : 'house';
    }

    private function user(string $name, string $email): User
    {
        return User::factory()->create(['name' => $name, 'email' => $email, 'password' => Hash::make(self::PASSWORD)]);
    }

    private function city(string $name, string $state, string $acronym): City
    {
        return City::firstOrCreate(['name' => $name, 'acronym' => $acronym], ['state' => $state]);
    }
}
