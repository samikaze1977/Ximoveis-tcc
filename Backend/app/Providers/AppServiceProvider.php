<?php

namespace App\Providers;

use App\Services\GeminiClient;
use App\Services\OpenAiCompatibleClient;
use App\Services\TextGenerator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //AI_PROVIDER=openai usa qualquer API no formato da OpenAI (ex.: Xiaomi
        //MiMo); o padrão continua sendo o Gemini
        $this->app->bind(TextGenerator::class, fn () => config('services.ai.provider') === 'openai'
            ? new OpenAiCompatibleClient()
            : new GeminiClient());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
