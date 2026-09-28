<?php

namespace App\Services\Proximity;

use Illuminate\Support\Str;

/**
 * O que a busca sabe procurar "perto de": como reconhecer o pedido (a IA
 * devolve um `type` em inglês e uma `keyword` em português), como achar no
 * texto do anúncio e como achar no OpenStreetMap.
 *
 * O catálogo (all) é só o atalho dos casos óbvios, que não dependem da IA
 * acertar a etiqueta. Qualquer outra coisa — cemitério, pet shop, "Shopping
 * Iguatemi" — vira uma categoria sob medida em fromAi.
 */
final class NearbyCategory
{
    /** Chaves do OpenStreetMap que descrevem "tipo de lugar". */
    private const OSM_KEYS = [
        'amenity', 'shop', 'leisure', 'tourism', 'natural', 'landuse', 'highway', 'railway',
        'public_transport', 'healthcare', 'office', 'craft', 'sport', 'aeroway', 'historic',
        'man_made', 'emergency', 'waterway', 'building', 'club',
    ];

    /** Lugares extensos: a distância vale até a borda (lago, rio, área). */
    private const SHAPED_KEYS = ['natural', 'landuse', 'waterway'];

    private const MAX_AI_TAGS = 4;

    /**
     * @param  list<string>  $aliases  valores de type/keyword que levam a esta categoria
     * @param  list<string>  $textTerms  termos procurados no título e na descrição
     * @param  list<string>  $osmSelectors  seletores Overpass (sem o filtro de raio)
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly array $aliases,
        public readonly array $textTerms,
        public readonly array $osmSelectors,
        //praia e parque são compridos: a distância vale até a borda, não até o centro
        public readonly bool $needsShape = false,
        //nome próprio, aplicado depois do recorte pelo raio (ver OverpassClient)
        public readonly ?string $osmName = null,
    ) {}

    /** @return list<self> */
    public static function all(): array
    {
        return [
            new self('beach', 'praia',
                ['beach', 'praia', 'mar', 'orla', 'litoral', 'areia'],
                //sem "mar" solto: casaria com "Maria" e "mármore"
                ['praia', 'praias', 'beira-mar', 'beira mar', 'orla', 'pé na areia', 'frente para o mar', 'vista para o mar'],
                ['nwr["natural"="beach"]'], needsShape: true),
            new self('school', 'escola',
                ['school', 'kindergarten', 'escola', 'colégio', 'creche', 'ensino'],
                ['escola', 'escolas', 'colégio', 'colégios', 'creche', 'creches', 'ensino fundamental', 'ensino médio'],
                ['nwr["amenity"~"^(school|kindergarten)$"]']),
            new self('university', 'faculdade',
                ['university', 'college', 'faculdade', 'universidade'],
                ['faculdade', 'faculdades', 'universidade', 'universidades', 'campus'],
                ['nwr["amenity"~"^(university|college)$"]']),
            new self('hospital', 'hospital',
                ['hospital', 'clinic', 'clínica', 'pronto-socorro', 'upa'],
                ['hospital', 'hospitais', 'clínica', 'clínicas', 'pronto-socorro'],
                ['nwr["amenity"~"^(hospital|clinic)$"]']),
            new self('supermarket', 'supermercado',
                ['supermarket', 'grocery', 'supermercado', 'mercado'],
                ['supermercado', 'supermercados', 'mercado', 'mercados'],
                ['nwr["shop"~"^(supermarket|convenience)$"]']),
            new self('pharmacy', 'farmácia',
                ['pharmacy', 'farmácia', 'drogaria'],
                ['farmácia', 'farmácias', 'drogaria', 'drogarias'],
                ['nwr["amenity"="pharmacy"]']),
            new self('park', 'parque',
                ['park', 'parque', 'praça', 'área verde'],
                ['parque', 'parques', 'praça', 'praças', 'área verde'],
                ['nwr["leisure"="park"]'], needsShape: true),
            new self('subway', 'metrô',
                ['subway', 'subway_station', 'train_station', 'railway_station', 'metro', 'metrô', 'train', 'estação', 'trem'],
                //"metro" com fronteira de palavra: "a 200 metros" não é metrô
                ['metrô', 'estação de trem', 'estação do metrô'],
                ['nwr["railway"="station"]']),
            //sem "posto" solto: "posto de saúde" não é posto de gasolina
            new self('fuel', 'posto de gasolina',
                ['fuel', 'gas_station', 'gas station', 'petrol_station', 'posto de gasolina', 'posto de combustível', 'gasolina', 'combustível'],
                ['posto de gasolina', 'postos de gasolina', 'posto de combustível'],
                ['nwr["amenity"="fuel"]']),
            new self('restaurant', 'restaurante',
                ['restaurant', 'fast_food', 'cafe', 'restaurante', 'lanchonete', 'café'],
                ['restaurante', 'restaurantes', 'lanchonete', 'lanchonetes'],
                ['nwr["amenity"~"^(restaurant|fast_food|cafe)$"]']),
            new self('bakery', 'padaria',
                ['bakery', 'padaria', 'panificadora'],
                ['padaria', 'padarias', 'panificadora'],
                ['nwr["shop"="bakery"]']),
            new self('bank', 'banco',
                ['bank', 'atm', 'banco', 'caixa eletrônico', 'agência bancária'],
                ['banco', 'bancos', 'caixa eletrônico', 'agência bancária'],
                ['nwr["amenity"~"^(bank|atm)$"]']),
            new self('gym', 'academia',
                ['gym', 'fitness', 'fitness_centre', 'academia'],
                ['academia', 'academias'],
                ['nwr["leisure"="fitness_centre"]']),
            new self('bus', 'ponto de ônibus',
                ['bus_stop', 'bus', 'bus_station', 'ônibus', 'ponto de ônibus', 'terminal de ônibus', 'rodoviária'],
                ['ponto de ônibus', 'pontos de ônibus', 'terminal de ônibus', 'rodoviária'],
                ['nwr["highway"="bus_stop"]', 'nwr["amenity"="bus_station"]']),
            new self('mall', 'shopping',
                ['mall', 'shopping_mall', 'shopping', 'shopping center'],
                ['shopping', 'shopping center'],
                ['nwr["shop"="mall"]']),
            new self('church', 'igreja',
                ['church', 'place_of_worship', 'igreja', 'templo', 'paróquia'],
                ['igreja', 'igrejas', 'templo', 'paróquia'],
                ['nwr["amenity"="place_of_worship"]']),
            new self('police', 'delegacia',
                ['police', 'police_station', 'delegacia', 'polícia', 'batalhão'],
                ['delegacia', 'posto policial', 'batalhão'],
                ['nwr["amenity"="police"]']),
            new self('health', 'posto de saúde',
                ['doctors', 'health_center', 'posto de saúde', 'ubs', 'unidade básica de saúde'],
                ['posto de saúde', 'ubs', 'unidade básica de saúde'],
                ['nwr["amenity"~"^(doctors|clinic)$"]', 'nwr["healthcare"="centre"]']),
        ];
    }

    public static function resolve(string $keyword, string $type): ?self
    {
        $candidates = array_filter([self::normalize($type), self::normalize($keyword)]);
        $categories = array_map(
            fn (self $category) => [$category, array_map(self::normalize(...), $category->aliases)],
            self::all()
        );

        //primeiro a expressão inteira em todas as categorias: "posto de saúde"
        //precisa achar a própria categoria antes que "posto" solto decida
        foreach ($candidates as $candidate) {
            foreach ($categories as [$category, $aliases]) {
                if (in_array($candidate, $aliases, true)) {
                    return $category;
                }
            }
        }

        //depois palavra por palavra: "escolas", "praia do centro"
        foreach ($candidates as $candidate) {
            foreach (preg_split('/[\s_]+/', $candidate) as $word) {
                foreach ($categories as [$category, $aliases]) {
                    if (in_array($word, $aliases, true) || in_array(rtrim($word, 's'), $aliases, true)) {
                        return $category;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Categoria sob medida com o que a IA devolveu. Nada da IA vai cru para a
     * consulta ao mapa: a chave precisa estar em OSM_KEYS, o valor só tem
     * [a-z0-9_] e o nome só letras, números e espaços — não há como fechar
     * aspas nem injetar outro comando no Overpass.
     *
     * @param  mixed  $osmTags  [['key' => 'amenity', 'value' => 'fuel'], ...]
     */
    public static function fromAi(string $keyword, mixed $osmTags, ?string $name): self
    {
        $selectors = [];
        $needsShape = false;

        foreach (array_slice(is_array($osmTags) ? $osmTags : [], 0, self::MAX_AI_TAGS) as $tag) {
            $key = is_array($tag) && is_string($tag['key'] ?? null) ? Str::lower(trim($tag['key'])) : '';
            $value = is_array($tag) && is_string($tag['value'] ?? null) ? Str::lower(trim($tag['value'])) : '';

            if (in_array($key, self::OSM_KEYS, true) && preg_match('/^[a-z0-9_]{1,40}$/', $value)) {
                $selectors[] = "nwr[\"{$key}\"=\"{$value}\"]";
                $needsShape = $needsShape || in_array($key, self::SHAPED_KEYS, true);
            }
        }

        $name = $name !== null ? trim(preg_replace('/\s+/u', ' ', $name)) : '';
        $validName = $name !== '' && mb_strlen($name) <= 60 && preg_match('/^[\p{L}\p{N} ]{2,}$/u', $name);
        if ($validName) {
            //nome próprio é mais específico que o tipo: "Parque Ibirapuera", não
            //qualquer parque. Sem tipo, vale qualquer lugar com nome
            $selectors = $selectors === [] ? ['nwr["name"]'] : $selectors;
            $needsShape = true;
        }

        $terms = array_values(array_filter([$keyword, $keyword !== '' ? $keyword.'s' : '', $validName ? $name : '']));

        return new self(
            key: 'custom',
            label: $validName ? $name : $keyword,
            aliases: [],
            textTerms: $terms,
            osmSelectors: array_values(array_unique($selectors)),
            needsShape: $needsShape,
            osmName: $validName ? $name : null,
        );
    }

    public function isMentionedIn(string $text): bool
    {
        return self::mentions($text, $this->textTerms);
    }

    /**
     * Palavra inteira, sem acento nem caixa. Os plurais vêm escritos na lista:
     * um plural automático faria "metrô" (metro, sem acento) casar "metros".
     *
     * @param  list<string>  $terms
     */
    public static function mentions(string $text, array $terms): bool
    {
        $haystack = self::normalize($text);

        foreach ($terms as $term) {
            $needle = preg_quote(self::normalize($term), '/');
            if ($needle !== '' && preg_match('/\b'.$needle.'\b/u', $haystack)) {
                return true;
            }
        }

        return false;
    }

    private static function normalize(string $value): string
    {
        return trim(Str::lower(Str::ascii($value)));
    }
}
