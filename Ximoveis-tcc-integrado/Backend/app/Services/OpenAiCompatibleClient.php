<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Qualquer API no formato Chat Completions da OpenAI: a Xiaomi MiMo
 * (https://api.xiaomimimo.com/v1), OpenRouter, Groq, um Ollama local...
 * Trocar de provedor é trocar AI_BASE_URL, AI_API_KEY e AI_MODEL.
 *
 * Mesmo contrato de erros do GeminiClient: 503 é repetido, 429 (cota) não.
 */
class OpenAiCompatibleClient implements TextGenerator
{
    private const OVERLOADED = 503;

    private const QUOTA_EXCEEDED = 429;

    public function generate(string $prompt, bool $json = false): string
    {
        $baseUrl = rtrim((string) config('services.ai.base_url'), '/');
        $key = config('services.ai.api_key');
        $model = (string) config('services.ai.model');

        if (! $baseUrl || ! $key || ! preg_match('/^[a-zA-Z0-9._:\/-]+$/', $model)) {
            throw new RuntimeException('O assistente está indisponível no momento.');
        }

        $requestData = [
            'model' => $model,
            // sem response_format: nem todo provedor compatível aceita; o
            // prompt da busca já exige JSON e a resposta é limpa abaixo
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ];
        $host = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
        if ($json && in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
            $requestData['enable_thinking'] = false;
        }

        try {
            $response = Http::connectTimeout(5)
                ->timeout(max(1, min(60, (int) config('services.ai.timeout', 30))))
                ->withToken($key)->acceptJson()
                ->retry([700, 1500], when: fn ($exception) => $exception instanceof RequestException
                    && $exception->response->status() === self::OVERLOADED, throw: false)
                ->post($baseUrl.'/chat/completions', $requestData);
        } catch (ConnectionException $exception) {
            Log::warning('IA ('.$baseUrl.') inacessível: '.$exception->getMessage());
            throw new RuntimeException('O assistente demorou para responder. Tente novamente.');
        }

        if ($response->status() === self::QUOTA_EXCEEDED) {
            Log::warning('IA: cota esgotada ('.$response->json('error.message').')');
            throw new RuntimeException('O limite de uso do assistente foi atingido. Tente novamente mais tarde.');
        }
        if ($response->status() === self::OVERLOADED) {
            throw new RuntimeException('O assistente está sobrecarregado agora. Tente novamente em instantes.');
        }

        $content = $response->json('choices.0.message.content');
        if (! $response->successful() || ! is_string($content) || trim($content) === '' || $response->json('choices.0.finish_reason') !== 'stop') {
            if (! $response->successful()) {
                Log::warning('IA respondeu '.$response->status().': '.$response->json('error.message'));
            }
            throw new RuntimeException('O assistente não retornou uma resposta válida. Tente novamente.');
        }

        // modelos de raciocínio às vezes deixam o pensamento em <think>...</think>
        $content = preg_replace('/<think>.*?<\/think>/s', '', $content) ?? $content;

        return trim(preg_replace('/^```(?:json|text)?\s*|\s*```$/i', '', trim($content)) ?? $content);
    }
}
