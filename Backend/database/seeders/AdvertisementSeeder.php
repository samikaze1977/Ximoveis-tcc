<?php

namespace Database\Seeders;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\MediaType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Media;
use App\Models\Property;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Catálogo de demonstração: 20 imóveis à venda, 20 para alugar e 20 serviços,
 * cada um com uma foto real do Unsplash.
 *
 * Os anúncios são escritos à mão, e não sorteados. Um gerador aleatório produz
 * incoerências que aparecem na tela — chácara com 3 quartos, faxina cobrada por
 * diária a R$ 2.800, foto de jardim num anúncio de mudança. Cada foto aqui foi
 * conferida uma a uma contra o texto que acompanha.
 *
 * É idempotente pelo título: rodar de novo repõe o que falta sem duplicar o que
 * já existe.
 */
class AdvertisementSeeder extends Seeder
{
    /**
     * Ids de foto do Unsplash. Todos verificados: a URL responde 200 e a imagem
     * corresponde ao anúncio em que é usada.
     */
    private const PHOTO = [
        // fachadas
        'casa_moderna_piscina' => '1613977257363-707ba9348227',
        'casa_campo' => '1449844908441-8829872d2607',
        'casa_piscina_lateral' => '1512917774080-9991f1c4c750',
        'casa_terrea_piscina' => '1613490493576-7fde63acd811',
        'casa_gramado' => '1600585154340-be6161a56a0c',
        'casa_madeira_noite' => '1568605114967-8130f3a36994',
        'casa_branca_grande' => '1570129477492-45c003edd2be',
        'casa_telhado_vermelho' => '1576941089067-2de3c901e126',
        'casa_palmeiras' => '1583608205776-bfd35f0d9f83',
        'casa_contemporanea' => '1600047509807-ba8f99d2cdde',
        'casa_rosa_piscina' => '1580587771525-78b9dba3b914',
        'sobrados_geminados' => '1567496898669-ee935f5f647a',
        'casa_vidro_piscina' => '1600573472550-8090b5e0745e',
        'casa_compacta' => '1600566753190-17f0baa2a6c3',
        'casa_suburbio' => '1605276374104-dee2a0ed3cd6',
        'predio_noite' => '1600585154526-990dced4db0d',

        // interiores
        'sala_madeira' => '1600607687939-ce8a6c25118c',
        'sala_jantar_clara' => '1522708323590-d24dbb6b0267',
        'cozinha_branca' => '1556909212-d5b604d0c90d',
        'escada_interna' => '1502005229762-cf1b2da7c5d6',
        'quarto_amplo' => '1512918728675-ed5a9ecdebfd',
        'sala_janelas' => '1560448204-e02f11c3d0e2',
        'sala_espinha_peixe' => '1493809842364-78817add7ffb',
        'cozinha_ilha' => '1484154218962-a197022b5858',
        'sala_plantas' => '1502672260266-1c1ef2d93688',
        'quarto_minimalista' => '1522771739844-6a9f6d5f14af',
        'sala_pe_direito' => '1600566753086-00f18fb6b3ea',
        'sala_cinza' => '1600121848594-d8644e57abab',
        'sala_jantar_pendentes' => '1560185007-cde436f6a4d0',
        'sala_lareira_branca' => '1613545325278-f24b0cae1224',
        'sala_classica' => '1598928506311-c55ded91a20c',
        'sala_neutra' => '1616486338812-3dadae4b4ace',
        'sala_duplex' => '1600210492486-724fe5c67fb0',
        'jantar_moderno' => '1600607687920-4e2a09cf159d',
        'banheiro_moderno' => '1600566752355-35792bedcfea',
        'sala_bege' => '1615529182904-14819c35db37',
        'sala_sofa_claro' => '1583847268964-b28dc8f51f92',
        'cozinha_jantar' => '1560440021-33f9b867899d',
        'sala_integrada' => '1554995207-c18c203602cb',
        'quarto_claro' => '1595526114035-0d45ed16cfbf',
        'sala_boho' => '1631679706909-1844bbd07221',
        'sala_pendentes' => '1556228453-efd6c1ff04f6',
        'sala_escada' => '1565182999561-18d7dc61c393',
        'quarto_aconchegante' => '1615874959474-d609969a20ed',
        'sala_poltrona_amarela' => '1586023492125-27b2c045efd7',
        'cozinha_corredor' => '1502005097973-6a7082348e28',
        'quarto_suite' => '1616594039964-ae9021a400a0',
        'sala_lareira' => '1615874694520-474822394e73',
        'quarto_simples' => '1531835551805-16d864c8d311',
        'cozinha_bancada' => '1600585152220-90363fe7e115',
        'banheiro_claro' => '1584622650111-993a426fbf0a',
        'banheiro_cinza' => '1604709177225-055f99402ea3',

        // serviços
        'limpeza_janela' => '1581578731548-c64695cc6952',
        'limpeza_aspirador' => '1527515637462-cff94eecc1ac',
        'lavanderia' => '1626806787461-102c1bfaaea1',
        'jardim_terra' => '1416879595882-3373a0480b5b',
        'jardim_caminho' => '1585320806297-9794b3e4eeae',
        'jardim_plantio' => '1589923188900-85dae523342b',
        'mudanca_caminhao' => '1600518464441-9154a4dea21b',
        'eletronica_reparo' => '1581092918056-0c4c3acd3789',
        'eletricista' => '1621905251189-08b45d6a269e',
        'encanamento' => '1607472586893-edb57bdc0e39',
        'operario_obra' => '1621905252507-b35492cc74b4',
        'furadeira' => '1504148455328-c376907d081c',
        'projeto_planta' => '1581092160562-40aa08e78837',
        'isolamento_parede' => '1607400201889-565b1ee75f8e',
        'canteiro_obra' => '1626885930974-4b69aa21bbf9',
        'azulejo_pia' => '1523413651479-597eb2da0ad6',
    ];

    /**
     * [título, cidade, bairro, tipo, quartos, banheiros, vagas, área, preço, foto, comodidades]
     */
    private const SALE = [
        ['Cobertura duplex com terraço — Vila Madalena', 'São Paulo', 'Vila Madalena', 'Apartment', 3, 3, 2, 178, 2350000, 'sala_duplex', ['Elevator', 'Terrace', 'Grill', 'Parking']],
        ['Casa térrea com piscina — Alphaville', 'São Paulo', 'Alphaville', 'House', 4, 4, 4, 320, 2890000, 'casa_terrea_piscina', ['Pool', 'Grill', 'Parking', 'Leisure Area']],
        ['Apartamento reformado 2 quartos — Pinheiros', 'São Paulo', 'Pinheiros', 'Apartment', 2, 2, 1, 74, 890000, 'sala_madeira', ['Elevator', 'Ordinance', 'Parking']],
        ['Sobrado 3 quartos com quintal — Perdizes', 'São Paulo', 'Perdizes', 'House', 3, 2, 2, 165, 1150000, 'sobrados_geminados', ['Parking', 'Grill', 'Pet Friendly']],
        ['Studio mobiliado no coração dos Jardins', 'São Paulo', 'Jardins', 'Apartment', 1, 1, 1, 38, 720000, 'sala_plantas', ['Furnished', 'Elevator', 'Ordinance', 'Gym']],
        ['Apartamento alto padrão — Itaim Bibi', 'São Paulo', 'Itaim Bibi', 'Apartment', 3, 4, 3, 210, 3450000, 'sala_pe_direito', ['Pool', 'Gym', 'Elevator', 'Ordinance', 'Parking']],
        ['Casa de arquitetura moderna — Morumbi', 'São Paulo', 'Morumbi', 'House', 5, 5, 4, 480, 4200000, 'casa_moderna_piscina', ['Pool', 'Leisure Area', 'Grill', 'Parking', 'Air Conditioning']],
        ['Apartamento com varanda gourmet — Moema', 'São Paulo', 'Moema', 'Apartment', 3, 2, 2, 96, 1290000, 'sala_janelas', ['Terrace', 'Grill', 'Elevator', 'Parking']],
        ['Casa em condomínio fechado — Campinas', 'Campinas', 'Barão Geraldo', 'House', 4, 3, 3, 260, 1680000, 'casa_gramado', ['Pool', 'Ordinance', 'Parking', 'Leisure Area']],
        ['Apartamento novo 2 quartos — Cambuí', 'Campinas', 'Cambuí', 'Apartment', 2, 2, 1, 68, 640000, 'sala_neutra', ['Elevator', 'Gym', 'Ordinance']],
        ['Casa com piscina e área gourmet — Curitiba', 'Curitiba', 'Água Verde', 'House', 4, 3, 2, 240, 1450000, 'casa_piscina_lateral', ['Pool', 'Grill', 'Parking', 'Leisure Area']],
        ['Apartamento em prédio novo — Batel', 'Curitiba', 'Batel', 'Apartment', 3, 2, 2, 110, 1120000, 'sala_lareira_branca', ['Elevator', 'Gym', 'Ordinance', 'Parking']],
        ['Casa de campo com lareira — Curitiba', 'Curitiba', 'Santa Felicidade', 'House', 3, 2, 3, 190, 980000, 'casa_madeira_noite', ['Grill', 'Parking', 'Pet Friendly']],
        ['Apartamento vista mar — Barra', 'Salvador', 'Barra', 'Apartment', 3, 3, 2, 128, 1380000, 'sala_sofa_claro', ['Pool', 'Elevator', 'Ordinance', 'Parking']],
        ['Casa colonial reformada — Rio Vermelho', 'Salvador', 'Rio Vermelho', 'House', 4, 3, 2, 220, 1150000, 'casa_telhado_vermelho', ['Grill', 'Parking', 'Pet Friendly']],
        ['Casa com piscina e palmeiras — Itapuã', 'Salvador', 'Itapuã', 'House', 5, 4, 4, 380, 1950000, 'casa_palmeiras', ['Pool', 'Leisure Area', 'Grill', 'Parking']],
        ['Apartamento amplo 3 quartos — Savassi', 'Belo Horizonte', 'Savassi', 'Apartment', 3, 2, 2, 118, 1050000, 'sala_classica', ['Elevator', 'Ordinance', 'Parking']],
        ['Casa contemporânea — Belvedere', 'Belo Horizonte', 'Belvedere', 'House', 4, 4, 3, 300, 2450000, 'casa_contemporanea', ['Pool', 'Grill', 'Parking', 'Air Conditioning']],
        ['Apartamento compacto reformado — Funcionários', 'Belo Horizonte', 'Funcionários', 'Apartment', 1, 1, 1, 44, 430000, 'quarto_minimalista', ['Elevator', 'Furnished']],
        ['Casa com suíte e escritório — Pampulha', 'Belo Horizonte', 'Pampulha', 'House', 3, 3, 2, 205, 1290000, 'casa_compacta', ['Parking', 'Grill', 'Accessibility']],
    ];

    private const RENT = [
        ['Apartamento mobiliado 2 quartos — Pinheiros', 'São Paulo', 'Pinheiros', 'Apartment', 2, 1, 1, 62, 4200, 'sala_jantar_clara', ['Furnished', 'Elevator', 'Ordinance']],
        ['Studio novo para morar sozinho — Consolação', 'São Paulo', 'Consolação', 'Apartment', 1, 1, 0, 32, 2400, 'quarto_claro', ['Furnished', 'Elevator', 'Gym']],
        ['Apartamento com varanda — Vila Mariana', 'São Paulo', 'Vila Mariana', 'Apartment', 2, 2, 1, 78, 3800, 'sala_bege', ['Terrace', 'Elevator', 'Parking', 'Ordinance']],
        ['Casa térrea para família — Butantã', 'São Paulo', 'Butantã', 'House', 3, 2, 2, 145, 5500, 'casa_suburbio', ['Parking', 'Grill', 'Pet Friendly']],
        ['Cobertura com terraço — Vila Madalena', 'São Paulo', 'Vila Madalena', 'Apartment', 2, 2, 1, 92, 7200, 'sala_poltrona_amarela', ['Terrace', 'Elevator', 'Grill']],
        ['Apartamento 3 quartos próximo ao metrô — Tatuapé', 'São Paulo', 'Tatuapé', 'Apartment', 3, 2, 2, 88, 3500, 'sala_cinza', ['Elevator', 'Ordinance', 'Parking', 'Leisure Area']],
        ['Quarto privativo em apartamento compartilhado — Bela Vista', 'São Paulo', 'Bela Vista', 'Apartment', 1, 1, 0, 18, 1450, 'quarto_simples', ['Furnished', 'Elevator']],
        ['Apartamento alto padrão mobiliado — Itaim Bibi', 'São Paulo', 'Itaim Bibi', 'Apartment', 3, 3, 2, 160, 12500, 'sala_escada', ['Pool', 'Gym', 'Furnished', 'Ordinance', 'Parking']],
        ['Casa com quintal para pets — Lapa', 'São Paulo', 'Lapa', 'House', 2, 1, 1, 96, 3200, 'casa_compacta', ['Pet Friendly', 'Parking', 'Grill']],
        ['Apartamento reformado — Santana', 'São Paulo', 'Santana', 'Apartment', 2, 1, 1, 70, 2900, 'sala_pendentes', ['Elevator', 'Ordinance']],
        ['Apartamento próximo à Unicamp — Barão Geraldo', 'Campinas', 'Barão Geraldo', 'Apartment', 2, 1, 1, 58, 2100, 'quarto_aconchegante', ['Elevator', 'Ordinance', 'Parking']],
        ['Casa em condomínio com lazer — Campinas', 'Campinas', 'Taquaral', 'House', 3, 3, 2, 180, 6500, 'casa_vidro_piscina', ['Pool', 'Leisure Area', 'Ordinance', 'Parking']],
        ['Apartamento mobiliado no Batel — Curitiba', 'Curitiba', 'Batel', 'Apartment', 2, 2, 1, 76, 3900, 'sala_integrada', ['Furnished', 'Elevator', 'Gym', 'Ordinance']],
        ['Casa ampla com jardim — Curitiba', 'Curitiba', 'Bigorrilho', 'House', 4, 3, 3, 230, 7800, 'casa_branca_grande', ['Grill', 'Parking', 'Pet Friendly', 'Leisure Area']],
        ['Apartamento de temporada na Barra — Salvador', 'Salvador', 'Barra', 'Apartment', 2, 2, 1, 68, 4500, 'sala_boho', ['Furnished', 'Air Conditioning', 'Elevator', 'Ordinance']],
        ['Casa de praia com área gourmet — Salvador', 'Salvador', 'Stella Maris', 'House', 4, 3, 3, 260, 8900, 'casa_rosa_piscina', ['Pool', 'Grill', 'Leisure Area', 'Parking']],
        ['Apartamento 1 quarto no centro — Salvador', 'Salvador', 'Campo Grande', 'Apartment', 1, 1, 0, 42, 1600, 'sala_jantar_pendentes', ['Elevator', 'Ordinance']],
        ['Apartamento com suíte — Savassi', 'Belo Horizonte', 'Savassi', 'Apartment', 2, 2, 1, 84, 3400, 'quarto_suite', ['Elevator', 'Ordinance', 'Parking', 'Gym']],
        ['Casa para república estudantil — Pampulha', 'Belo Horizonte', 'Pampulha', 'House', 5, 3, 2, 210, 4800, 'casa_campo', ['Furnished', 'Parking', 'Pet Friendly']],
        ['Apartamento próximo ao parque — Belo Horizonte', 'Belo Horizonte', 'Sion', 'Apartment', 3, 2, 2, 105, 4100, 'sala_espinha_peixe', ['Elevator', 'Ordinance', 'Parking', 'Accessibility']],
    ];

    /** [título, cidade, categoria, unidade, preço, foto, descrição] */
    private const SERVICES = [
        ['Faxina residencial completa', 'São Paulo', 'Limpeza', 'por hora', 65, 'limpeza_aspirador', 'Limpeza de todos os cômodos, incluindo vidros e áreas externas. Material próprio.'],
        ['Limpeza pós-obra pesada', 'São Paulo', 'Limpeza', 'por serviço', 850, 'limpeza_janela', 'Remoção de respingos de tinta, cimento e poeira fina depois da reforma.'],
        ['Lavanderia e passadoria com coleta', 'São Paulo', 'Limpeza', 'por diária', 220, 'lavanderia', 'Coleta na sua casa, devolução em até 48 horas com as peças passadas.'],
        ['Higienização de sofás e colchões', 'Campinas', 'Limpeza', 'por serviço', 380, 'sala_sofa_claro', 'Lavagem a seco com extratora, remove ácaros e odores. Secagem em 4 horas.'],
        ['Mudança residencial completa com içamento', 'São Paulo', 'Mudanças', 'por serviço', 2200, 'mudanca_caminhao', 'Caminhão baú, embalagem do frágil e içamento quando necessário.'],
        ['Mudança de apartamento pequeno', 'Curitiba', 'Mudanças', 'por serviço', 890, 'quarto_simples', 'Ideal para studios e quitinetes. Dois ajudantes e veículo médio.'],
        ['Transporte de móveis avulsos', 'Belo Horizonte', 'Mudanças', 'por serviço', 320, 'sala_integrada', 'Levamos um móvel ou eletrodoméstico grande, com carregadores.'],
        ['Guarda-móveis com retirada e entrega', 'Salvador', 'Mudanças', 'por diária', 95, 'mudanca_caminhao', 'Box individual e climatizado, com retirada e devolução inclusas.'],
        ['Reparos hidráulicos e desentupimento', 'São Paulo', 'Manutenção', 'por hora', 120, 'encanamento', 'Vazamentos, entupimentos e pequenos reparos no mesmo dia.'],
        ['Instalação e reparo elétrico predial', 'São Paulo', 'Manutenção', 'por serviço', 640, 'eletricista', 'Troca de quadro de distribuição, aterramento e revisão da fiação.'],
        ['Conserto de eletrodomésticos', 'Campinas', 'Manutenção', 'por serviço', 260, 'eletronica_reparo', 'Máquina de lavar, geladeira e micro-ondas. Orçamento sem compromisso.'],
        ['Manutenção predial mensal', 'Belo Horizonte', 'Manutenção', 'por diária', 480, 'operario_obra', 'Zelador técnico para condomínios: rondas, pequenos reparos e relatórios.'],
        ['Montagem e desmontagem de móveis planejados', 'São Paulo', 'Montagem', 'por hora', 90, 'furadeira', 'Guarda-roupas, camas, estantes e cozinhas planejadas.'],
        ['Instalação de suportes e prateleiras', 'Curitiba', 'Montagem', 'por serviço', 180, 'sala_plantas', 'TV, prateleiras e quadros com bucha adequada para cada parede.'],
        ['Montagem de cozinha planejada', 'Salvador', 'Montagem', 'por serviço', 1200, 'cozinha_bancada', 'Montagem completa com ajuste de portas e instalação de eletros embutidos.'],
        ['Reforma completa de apartamento com projeto', 'São Paulo', 'Reformas', 'por serviço', 28000, 'canteiro_obra', 'Projeto, demolição, hidráulica, elétrica e acabamento. Prazo fechado em contrato.'],
        ['Reforma de banheiro em 10 dias', 'São Paulo', 'Reformas', 'por serviço', 9500, 'banheiro_cinza', 'Troca de louças, metais e revestimento com equipe fixa.'],
        ['Pintura interna e externa', 'Campinas', 'Reformas', 'por diária', 320, 'azulejo_pia', 'Massa corrida, textura e pintura. Proteção de piso e móveis inclusa.'],
        ['Projeto de interiores e execução', 'Curitiba', 'Reformas', 'por serviço', 6500, 'projeto_planta', 'Do desenho à obra, com acompanhamento semanal e lista de compras.'],
        ['Paisagismo e desenho de jardins', 'Belo Horizonte', 'Jardinagem', 'por diária', 280, 'jardim_caminho', 'Projeto de canteiros, escolha de espécies e execução do plantio.'],
        ['Poda de árvores e manutenção de jardim', 'Campinas', 'Jardinagem', 'por serviço', 450, 'jardim_plantio', 'Poda de formação, limpeza de canteiros e retirada dos resíduos.'],
        ['Plantio e adubação de canteiros', 'Curitiba', 'Jardinagem', 'por diária', 240, 'jardim_terra', 'Preparo do solo, adubação orgânica e plantio de mudas.'],
    ];

    public function run(): void
    {
        $author = User::first() ?? User::factory()->create();
        $cities = $this->cityIndex();
        $created = 0;

        foreach (self::SALE as $row) {
            $created += $this->seedProperty($row, BusinessType::SALE, $author, $cities);
        }

        foreach (self::RENT as $row) {
            $created += $this->seedProperty($row, BusinessType::RENT, $author, $cities);
        }

        foreach (self::SERVICES as $row) {
            $created += $this->seedService($row, $author, $cities);
        }

        $this->command?->info($created === 0
            ? 'Catálogo já estava completo; nada criado.'
            : "Criados {$created} anúncios com foto.");
    }

    /**
     * As cidades do catálogo são procuradas pelo nome. Se o banco não tiver uma
     * delas, ela é criada — sem isso o anúncio cairia numa cidade errada e o
     * card mostraria uma localização que não corresponde ao texto.
     */
    private function cityIndex(): array
    {
        $states = [
            'São Paulo' => ['São Paulo', 'SP'],
            'Campinas' => ['São Paulo', 'SP'],
            'Curitiba' => ['Paraná', 'PR'],
            'Salvador' => ['Bahia', 'BA'],
            'Belo Horizonte' => ['Minas Gerais', 'MG'],
        ];

        $index = [];

        foreach ($states as $name => [$state, $acronym]) {
            $index[$name] = City::firstOrCreate(
                ['name' => $name, 'acronym' => $acronym],
                ['state' => $state],
            )->id;
        }

        return $index;
    }

    private function seedProperty(array $row, BusinessType $businessType, User $author, array $cities): int
    {
        [$title, $city, $neighborhood, $type, $rooms, $bathrooms, $parking, $area, $price, $photo, $amenities] = $row;

        if (Advertisement::where('title', $title)->exists()) {
            return 0;
        }

        $advertisement = $this->makeAdvertisement(
            $title,
            $cities[$city],
            $author,
            AdvertisementType::PROPERTY,
            $this->propertyDescription($neighborhood, $city, $rooms, $bathrooms, $parking, $area, $amenities),
        );

        Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => $businessType,
            'property_type' => PropertyType::from($type),
            //um quarto avulso é privativo; o resto do catálogo é imóvel inteiro
            'ambient_type' => $rooms === 1 && $area < 25 ? AmbientType::PRIVATE : AmbientType::WHOLE,
            'price' => $price,
            'area' => $area,
            'rooms' => $rooms,
            'bathrooms' => $bathrooms,
            'parking' => $parking,
            'neighborhood' => $neighborhood,
            'amenities' => $amenities,
        ]);

        $this->attachPhoto($advertisement, $photo);

        return 1;
    }

    /** Rótulos em português das comodidades, para a descrição não sair em inglês. */
    private const AMENITY_LABELS = [
        'Parking' => 'garagem', 'Pool' => 'piscina', 'Gym' => 'academia',
        'Elevator' => 'elevador', 'Ordinance' => 'portaria 24h', 'Furnished' => 'mobiliado',
        'Air Conditioning' => 'ar-condicionado', 'Terrace' => 'varanda',
        'Grill' => 'churrasqueira', 'Leisure Area' => 'área de lazer',
        'Pet Friendly' => 'aceita pets', 'Accessibility' => 'acessibilidade',
    ];

    private function propertyDescription(
        string $neighborhood,
        string $city,
        int $rooms,
        int $bathrooms,
        int $parking,
        int $area,
        array $amenities,
    ): string {
        $comodos = $rooms === 1 ? '1 quarto' : "{$rooms} quartos";
        $banheiros = $bathrooms === 1 ? '1 banheiro' : "{$bathrooms} banheiros";
        $vagas = match (true) {
            $parking === 0 => 'sem vaga de garagem',
            $parking === 1 => '1 vaga de garagem',
            default => "{$parking} vagas de garagem",
        };

        $extras = array_values(array_filter(array_map(
            fn ($amenity) => self::AMENITY_LABELS[$amenity] ?? null,
            $amenities,
        )));

        $frase = "Imóvel com {$area} m², {$comodos}, {$banheiros} e {$vagas}, no bairro {$neighborhood}, em {$city}.";

        return $extras === []
            ? $frase
            : $frase.' Conta com '.$this->enumerate($extras).'.';
    }

    /** "a, b e c" — a vírgula antes do último item não existe em português. */
    private function enumerate(array $items): string
    {
        if (count($items) === 1) {
            return $items[0];
        }

        $last = array_pop($items);

        return implode(', ', $items).' e '.$last;
    }

    private function seedService(array $row, User $author, array $cities): int
    {
        [$title, $city, $category, $unit, $price, $photo, $description] = $row;

        if (Advertisement::where('title', $title)->exists()) {
            return 0;
        }

        $advertisement = $this->makeAdvertisement(
            $title,
            $cities[$city],
            $author,
            AdvertisementType::SERVICE,
            $description,
        );

        Service::create([
            'advertisement_id' => $advertisement->id,
            'category' => $category,
            'price' => $price,
            'price_type_custom' => $unit,
        ]);

        $this->attachPhoto($advertisement, $photo);

        return 1;
    }

    private function makeAdvertisement(
        string $title,
        int $cityId,
        User $author,
        AdvertisementType $type,
        ?string $description = null,
    ): Advertisement {
        //status e type são $guarded: atribuídos direto, sem passar por create()
        $advertisement = new Advertisement();
        $advertisement->created_by = $author->id;
        $advertisement->city_id = $cityId;
        $advertisement->title = $title;
        $advertisement->description = $description;
        $advertisement->status = AdvertisementStatus::ACTIVE;
        $advertisement->type = $type;
        $advertisement->save();

        return $advertisement;
    }

    private function attachPhoto(Advertisement $advertisement, string $key): void
    {
        Media::create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::IMAGE,
            'url' => self::photoUrl(self::PHOTO[$key]),
            'order' => 1,
        ]);
    }

    public static function photoUrl(string $photoId): string
    {
        return "https://images.unsplash.com/photo-{$photoId}?auto=format&fit=crop&w=800&h=600&q=80";
    }
}
