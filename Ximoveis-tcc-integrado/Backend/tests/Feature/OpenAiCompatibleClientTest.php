<?php

namespace Tests\Feature;

use App\Services\GeminiClient;
use App\Services\OpenAiCompatibleClient;
use App\Services\TextGenerator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\TestCase;

/**
 * Provedor no formato da OpenAI (ex.: Xiaomi MiMo), escolhido por AI_PROVIDER.
 * Mesmo contrato do Gemini: texto limpo, 503 repetido, 429 falha na hora.
 */
class OpenAiCompatibleClientTest extends TestCase
{
    private const URL = 'https://api.mimo.test/v1/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.ai', [
            'provider' => 'openai',
            'base_url' => 'https://api.mimo.test/v1/',
            'api_key' => 'test-key',
            'model' => 'mimo-v2-flash',
            'timeout' => 30,
        ]);
        Sleep::fake();
    }

    private static function answer(string $content, string $finish = 'stop'): array
    {
        return ['choices' => [['finish_reason' => $finish, 'message' => ['role' => 'assistant', 'content' => $content]]]];
    }

    public function test_the_provider_setting_picks_the_client(): void
    {
        $this->assertInstanceOf(OpenAiCompatibleClient::class, app(TextGenerator::class));

        config()->set('services.ai.provider', 'gemini');
        $this->assertInstanceOf(GeminiClient::class, app(TextGenerator::class));
    }

    public function test_it_sends_a_chat_completion_and_returns_clean_text(): void
    {
        Http::fake([self::URL => Http::response(self::answer("<think>analisando</think>\n```json\n{\"filters\":{}}\n```"))]);

        $this->assertSame('{"filters":{}}', app(TextGenerator::class)->generate('prompt', true));

        Http::assertSent(fn ($request) => $request->url() === self::URL
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'mimo-v2-flash'
            && $request['messages'][0]['content'] === 'prompt'
            && ! isset($request['temperature']));
    }

    public function test_overload_is_retried(): void
    {
        Http::fakeSequence(self::URL)
            ->push(['error' => ['message' => 'busy']], 503)
            ->push(self::answer('ok'));

        $this->assertSame('ok', app(TextGenerator::class)->generate('prompt'));
        Http::assertSentCount(2);
    }

    public function test_exhausted_quota_is_not_retried(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['message' => 'quota']], 429)]);

        try {
            app(TextGenerator::class)->generate('prompt');
            $this->fail('Esperava uma falha.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('O limite de uso do assistente foi atingido', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_truncated_or_missing_config_fails_with_a_user_message(): void
    {
        Http::fake([self::URL => Http::response(self::answer('meia resposta', 'length'))]);

        try {
            app(TextGenerator::class)->generate('prompt');
            $this->fail('Esperava uma falha.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('não retornou uma resposta válida', $exception->getMessage());
        }

        config()->set('services.ai.api_key', null);
        $this->expectExceptionMessage('indisponível');
        app(TextGenerator::class)->generate('prompt');
    }
}
