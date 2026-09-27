<?php

namespace Tests\Feature;

use App\Services\GeminiClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\TestCase;

/**
 * O Gemini devolve 503 ("high demand") com frequência, e a mesma pergunta
 * costuma passar segundos depois: o cliente tenta de novo antes de desistir.
 * O 429 é cota esgotada — repetir só gastaria mais cota —, então falha na hora
 * com uma mensagem própria.
 */
class GeminiClientTest extends TestCase
{
    private const URL = 'https://generativelanguage.googleapis.com/*';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.google_gemini.key', 'test-gemini-key');
        Sleep::fake();
    }

    private static function answer(string $text): array
    {
        return ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => $text]]]]]];
    }

    public function test_it_retries_when_gemini_is_temporarily_overloaded(): void
    {
        Http::fakeSequence(self::URL)
            ->push(['error' => ['status' => 'UNAVAILABLE']], 503)
            ->push(['error' => ['status' => 'UNAVAILABLE']], 503)
            ->push(self::answer('Descrição pronta.'), 200);

        $this->assertSame('Descrição pronta.', app(GeminiClient::class)->generate('prompt'));

        Http::assertSentCount(3);
    }

    public function test_exhausted_quota_is_not_retried_and_says_so(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED', 'message' => 'You exceeded your current quota']], 429)]);

        try {
            app(GeminiClient::class)->generate('prompt');
            $this->fail('Esperava uma falha.');
        } catch (RuntimeException $exception) {
            $this->assertSame('O limite de uso do assistente foi atingido. Tente novamente mais tarde.', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_persistent_overload_becomes_a_clear_message(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503)]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('O assistente está sobrecarregado agora. Tente novamente em instantes.');

        try {
            app(GeminiClient::class)->generate('prompt');
        } finally {
            Http::assertSentCount(3);
        }
    }

    public function test_it_does_not_retry_errors_that_will_not_go_away(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['status' => 'PERMISSION_DENIED']], 403)]);

        try {
            app(GeminiClient::class)->generate('prompt');
            $this->fail('Esperava uma falha.');
        } catch (RuntimeException $exception) {
            $this->assertSame('O assistente não retornou uma resposta válida. Tente novamente.', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }
}
