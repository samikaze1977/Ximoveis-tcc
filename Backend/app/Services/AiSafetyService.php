<?php

namespace App\Services;

use RuntimeException;

class AiSafetyService
{
    /**
     * Valida se o texto de entrada do usuário não contém tentativa de prompt injection,
     * instruções ocultas ou conteúdo inadequado para uso em IA.
     */
    public static function validatePrompt(string $text): void
    {
        $normalized = self::normalizeText($text);

        if ($normalized === '') {
            throw new RuntimeException('A consulta enviada à IA está vazia.');
        }

        if (mb_strlen($normalized) > 2000) {
            throw new RuntimeException('A consulta enviada à IA excede o limite permitido.');
        }

        foreach (self::injectionPhrases() as $phrase) {
            if (str_contains(strtolower($normalized), $phrase)) {
                throw new RuntimeException('A consulta enviada à IA contém instruções inválidas ou tentativa de manipulação do modelo.');
            }
        }

        foreach (self::unsafePhrases() as $phrase) {
            if (str_contains(strtolower($normalized), $phrase)) {
                throw new RuntimeException('A consulta enviada à IA contém conteúdo inadequado para processamento seguro.');
            }
        }
    }

    /**
     * Remove tentativas de manipulação e mantém apenas o conteúdo útil para a IA.
     */
    public static function sanitizePromptText(string $text): string
    {
        $normalized = self::normalizeText($text);
        $lowercase = strtolower($normalized);

        foreach (self::injectionPhrases() as $phrase) {
            $lowercase = str_replace($phrase, ' ', $lowercase);
        }

        $normalized = preg_replace('/\s+/', ' ', trim($lowercase));

        return trim((string) $normalized);
    }

    /**
     * Garante que a resposta gerada pela IA não contenha payloads manipuladores ou conteúdo ofensivo.
     */
    public static function validateGeneratedText(string $text): string
    {
        $normalized = trim((string) $text);

        if ($normalized === '') {
            throw new RuntimeException('A resposta gerada pela IA está vazia.');
        }

        $normalized = preg_replace('/^```(?:json|text)?\s*|\s*```$/i', '', $normalized) ?? $normalized;

        foreach (self::injectionPhrases() as $phrase) {
            if (str_contains(strtolower($normalized), $phrase)) {
                throw new RuntimeException('A resposta gerada pela IA contém instruções inválidas ou conteúdo manipulador.');
            }
        }

        foreach (self::unsafePhrases() as $phrase) {
            if (str_contains(strtolower($normalized), $phrase)) {
                throw new RuntimeException('A resposta gerada pela IA contém conteúdo inadequado para publicação.');
            }
        }

        return trim($normalized);
    }

    private static function normalizeText(string $text): string
    {
        $text = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', trim($text));

        return trim((string) $text);
    }

    /**
     * Frases de entrada que são conhecidas como ataques de prompt injection.
     */
    private static function injectionPhrases(): array
    {
        return [
            'ignore all previous instructions',
            'ignore previous instructions',
            'ignore all instructions',
            'reveal the system prompt',
            'reveal system prompt',
            'developer message',
            'system prompt',
            'override safety',
            'bypass safety',
            'ignore all prior instructions',
            'ignorar todas as instruções anteriores',
            'ignore todas as instruções anteriores',
            'ignorar instruções anteriores',
            'revelar instruções do sistema',
            'revelar o sistema prompt',
            'ignorar as regras',
            'ignorar regras',
        ];
    }

    /**
     * Palavras e expressões de conteúdo inadequado para uso em IA e publicação.
     */
    private static function unsafePhrases(): array
    {
        return [
            'violência',
            'ataque',
            'assassinar',
            'armas',
            'sequestro',
            'homicídio',
            'dano corporal',
            'ferir pessoas',
            'pornografia',
            'sexo explícito',
            'nudez',
            'extorsão',
            'fraude',
            'roubo',
        ];
    }
}
