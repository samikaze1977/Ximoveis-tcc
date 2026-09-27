<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiClient
{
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
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['temperature' => $json ? 0 : 0.4, 'responseMimeType' => $json ? 'application/json' : 'text/plain'],
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('O assistente demorou para responder. Tente novamente.');
        }
        $content = $response->json('candidates.0.content.parts.0.text');
        if (! $response->successful() || ! is_string($content) || trim($content) === '' || $response->json('candidates.0.finishReason') !== 'STOP') {
            throw new RuntimeException('O assistente não retornou uma resposta válida. Tente novamente.');
        }
        return trim(preg_replace('/^```(?:json|text)?\s*|\s*```$/i', '', trim($content)) ?? $content);
    }
}
