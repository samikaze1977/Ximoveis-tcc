<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * "Continuar com o Google": confere o token de identidade que o botão do
 * Google entrega ao navegador (Google Identity Services).
 *
 * O token é um JWT assinado pelo Google. Em vez de trazer uma biblioteca só
 * para conferir a assinatura, a conferência é pedida ao próprio Google, no
 * endpoint tokeninfo: ele só responde 200 para um token autêntico e dentro da
 * validade. O que sobra para conferir aqui é se o token foi emitido para ESTE
 * site (`aud`), senão um token de outro site qualquer serviria de login.
 *
 * O ID do cliente fica em GOOGLE_CLIENT_ID (o mesmo valor de
 * VITE_GOOGLE_CLIENT_ID no Front-end; não é segredo).
 */
class GoogleAuthService
{
    private const TOKENINFO_URL = 'https://oauth2.googleapis.com/tokeninfo';

    private const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    public static function isEnabled(): bool
    {
        return self::clientId() !== '';
    }

    /**
     * A identidade confirmada pelo Google, ou null quando o token não serve:
     * falso, vencido, de outro site ou de um e-mail que o Google não verificou.
     *
     * @return array{google_id: string, email: string, name: string}|null
     *
     * @throws RuntimeException quando o Google não responde
     */
    public static function verify(string $credential): ?array
    {
        try {
            $response = Http::connectTimeout(5)
                ->timeout(max(1, (int) config('services.google.timeout', 10)))
                ->get(self::TOKENINFO_URL, ['id_token' => $credential]);
        } catch (ConnectionException $exception) {
            Log::warning('Google tokeninfo inacessível por erro de conexão.');
            throw new RuntimeException('O Google não respondeu.');
        }

        if ($response->serverError()) {
            Log::warning('Google tokeninfo respondeu HTTP '.$response->status());
            throw new RuntimeException('O Google não respondeu.');
        }

        //400 é a resposta do Google para token falso ou vencido
        if (! $response->successful()) {
            return null;
        }

        $claims = $response->json();

        if (! is_array($claims)
            || ! hash_equals(self::clientId(), (string) ($claims['aud'] ?? ''))
            || ! in_array($claims['iss'] ?? null, self::ISSUERS, true)
            || (int) ($claims['exp'] ?? 0) <= time()
            //o tokeninfo devolve "true" como texto
            || ! in_array($claims['email_verified'] ?? null, [true, 'true'], true)
            || blank($claims['sub'] ?? null)
            || blank($claims['email'] ?? null)) {
            return null;
        }

        $email = Str::lower(trim((string) $claims['email']));

        return [
            'google_id' => (string) $claims['sub'],
            'email' => $email,
            //conta sem nome no Google: o que vem antes do @ serve de nome
            'name' => trim((string) ($claims['name'] ?? '')) ?: Str::before($email, '@'),
        ];
    }

    private static function clientId(): string
    {
        return trim((string) config('services.google.client_id'));
    }
}
