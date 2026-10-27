<?php

namespace App\Services;

/**
 * Quem gera texto para a busca e para a descrição de anúncio. O provedor é
 * escolhido por AI_PROVIDER (AppServiceProvider): Gemini ou qualquer API no
 * formato da OpenAI, como a da Xiaomi MiMo.
 *
 * Falhas chegam como RuntimeException com mensagem pronta para o usuário.
 */
interface TextGenerator
{
    /** @param  bool  $json  a resposta deve ser um JSON (a busca), não texto livre */
    public function generate(string $prompt, bool $json = false): string;
}
