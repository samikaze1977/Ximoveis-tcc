<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GeminiClient implements TextGenerator
{
    /** "High demand": a mesma pergunta costuma passar segundos depois. */
    private const OVERLOADED = 503;

    /**
     * Cota esgotada (RESOURCE_EXHAUSTED). Não se repete: o limite é por minuto
     * ou por dia, e cada nova tentativa só consumiria mais da cota.
     */
    private const QUOTA_EXCEEDED = 429;

    public function generate(string $prompt, bool $json = false): string
    {
        $key = config('services.google_gemini.key');
        $model = config('services.google_gemini.model', 'gemini-flash-latest');
        if (! $key || ! preg_match('/^[a-zA-Z0-9._-]+$/', $model)) {
            throw new RuntimeException('O assistente está indisponível no momento.');
        }
        try {
            $response = Http::connectTimeout(5)
                ->timeout(min(30, max(1, (int) config('services.google_gemini.timeout', 30))))
                ->withHeaders(['x-goog-api-key' => $key])->acceptJson()
                ->retry([700, 1500], when: fn ($exception) => $exception instanceof RequestException
                    && $exception->response->status() === self::OVERLOADED, throw: false)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['temperature' => $json ? 0 : 0.4, 'responseMimeType' => $json ? 'application/json' : 'text/plain'],
                ]);
        } catch (ConnectionException $exception) {
            //a causa (timeout, DNS, certificado) só aparece no log: a mensagem
            //ao usuário não distingue, e sem o log o diagnóstico fica às cegas
            Log::warning('Gemini inacessível: '.$exception->getMessage());
            throw new RuntimeException('O assistente demorou para responder. Tente novamente.');
        }
        if ($response->status() === self::QUOTA_EXCEEDED) {
            Log::warning('Gemini: cota esgotada ('.$response->json('error.message').')');
            throw new RuntimeException('O limite de uso do assistente foi atingido. Tente novamente mais tarde.');
        }
        if ($response->status() === self::OVERLOADED) {
            throw new RuntimeException('O assistente está sobrecarregado agora. Tente novamente em instantes.');
        }
        $content = $response->json('candidates.0.content.parts.0.text');
        if (! $response->successful() || ! is_string($content) || trim($content) === '' || $response->json('candidates.0.finishReason') !== 'STOP') {
            throw new RuntimeException('O assistente não retornou uma resposta válida. Tente novamente.');
        }
        return trim(preg_replace('/^```(?:json|text)?\s*|\s*```$/i', '', trim($content)) ?? $content);
    }
}
