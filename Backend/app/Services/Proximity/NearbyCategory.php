<?php

namespace App\Services\Proximity;

use Illuminate\Support\Str;

/**
 * O que a busca sabe procurar "perto de": como reconhecer o pedido (o Gemini
 * devolve um `type` em inglês e uma `keyword` em português), como achar no
 * texto do anúncio e como achar no OpenStreetMap.
 */
final class NearbyCategory
{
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
                ['subway', 'metro', 'metrô', 'station', 'train', 'estação', 'trem'],
                //"metro" com fronteira de palavra: "a 200 metros" não é metrô
                ['metrô', 'estação de trem', 'estação do metrô'],
                ['nwr["railway"="station"]']),
        ];
    }

    public static function resolve(string $keyword, string $type): ?self
    {
        $candidates = array_filter([self::normalize($type), self::normalize($keyword)]);

        foreach (self::all() as $category) {
            $aliases = array_map(self::normalize(...), $category->aliases);
            foreach ($candidates as $candidate) {
                if (in_array($candidate, $aliases, true)) {
                    return $category;
                }
                //"escolas", "praia do centro": basta uma palavra conhecida
                foreach (preg_split('/\s+/', $candidate) as $word) {
                    if (in_array(rtrim($word, 's'), $aliases, true) || in_array($word, $aliases, true)) {
                        return $category;
                    }
                }
            }
        }

        return null;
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
