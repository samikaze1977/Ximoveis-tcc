<?php

namespace App\Services;

use App\Enum\AdvertisementStatus;
use App\Enum\PriceType;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NaturalLanguageServiceSearchService
{
    public function search(string $text): array
    {
        $interpretation = $this->interpret($text);
        $services = ServiceService::search($interpretation['filters']);

        return [
            'query' => $text,
            'filters' => $interpretation['filters'],
            'unsupported_criteria' => $interpretation['unsupported_criteria'],
            ...$services->toArray(),
        ];
    }

    private function interpret(string $text): array
    {
        AiSafetyService::validatePrompt($text);
        $safeText = AiSafetyService::sanitizePromptText($text);

        if ($safeText === '') {
            throw new RuntimeException('A consulta enviada à IA está vazia depois da validação de segurança.');
        }

        $apiKey = config('services.google_gemini.key');

        if (empty($apiKey)) {
            throw new RuntimeException('A integração com o Gemini não está configurada. Defina GOOGLE_GEMINI_API_KEY no arquivo .env.');
        }

        try {
            $response = Http::timeout(config('services.google_gemini.timeout', 30))
                ->retry(3, 1000)
                ->acceptJson()
                ->post($this->endpoint($apiKey), [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [['text' => $this->prompt($safeText)]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'responseMimeType' => 'application/json',
                    ],
                ])
                ->throw();
        } catch (RequestException $exception) {
            throw new RuntimeException('Não foi possível interpretar a busca de serviços com o Gemini.', 0, $exception);
        }

        $content = $response->json('candidates.0.content.parts.0.text');
        $cleanedContent = AiSafetyService::validateGeneratedText((string) $content);
        $decoded = json_decode($this->cleanJson($cleanedContent), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('O Gemini retornou uma resposta inválida para a busca de serviços.');
        }

        return $this->normalize($decoded);
    }

    private function endpoint(string $apiKey): string
    {
        $model = config('services.google_gemini.model', 'gemini-flash-latest');

        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
    }

    private function prompt(string $text): string
    {
        $schema = json_encode([
            'filters' => [
                'min_price' => null,
                'max_price' => null,
                'category' => null,
                'price_type' => null,
                'city_id' => null,
                'location' => null,
                'status' => null,
                'title' => null,
                'description' => null,
            ],
            'unsupported_criteria' => [],
        ], JSON_UNESCAPED_UNICODE);

        return "Você é um extrator de filtros para busca de serviços. Analise o texto em português e responda SOMENTE com JSON válido no formato abaixo. Não invente valores. Use null para filtros não mencionados e uma lista vazia para unsupported_criteria. Converta valores monetários em números sem símbolo de moeda ou separador de milhar. Valores permitidos: status ["
            .implode(', ', array_column(AdvertisementStatus::cases(), 'value'))."], price_type ["
            .implode(', ', array_column(PriceType::cases(), 'value'))."]. Critérios como proximidade de escola ou outro ponto de interesse devem ser registrados em unsupported_criteria. Estrutura: {$schema}. Texto do usuário: {$text}";
    }

    private function cleanJson(string $content): string
    {
        return preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($content)) ?? trim($content);
    }

    private function normalize(array $data): array
    {
        $allowed = ['min_price', 'max_price', 'category', 'price_type', 'city_id', 'location', 'status', 'title', 'description'];
        $filters = array_filter($data['filters'] ?? [], static fn ($value) => $value !== null && $value !== '');
        $filters = array_intersect_key($filters, array_flip($allowed));

        foreach ([
            'status' => AdvertisementStatus::cases(),
            'price_type' => PriceType::cases(),
        ] as $field => $cases) {
            if (isset($filters[$field]) && !in_array($filters[$field], array_column($cases, 'value'), true)) {
                unset($filters[$field]);
            }
        }

        return [
            'filters' => $filters,
            'unsupported_criteria' => array_values(array_filter($data['unsupported_criteria'] ?? [], 'is_string')),
        ];
    }
}