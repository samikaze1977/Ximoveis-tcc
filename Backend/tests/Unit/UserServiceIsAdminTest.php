<?php

use App\Models\User;
use App\Services\UserService;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Pure unit test: UserService::isAdmin() only reads the name off the token
 * currently attached to the user, so the User is mocked and no application,
 * database or HTTP client is involved.
 */

test('reconhece como admin o usuário autenticado com admin_token', function () {
    // 1. Cenário (arrange) - usuário falso carregando um token de admin
    $token = new PersonalAccessToken();
    $token->name = 'admin_token';

    $user = $this->createMock(User::class);
    $user->method('currentAccessToken')->willReturn($token);

    // 2. Ação (act)
    $resultado = UserService::isAdmin($user);

    // 3. Verificação (assert)
    expect($resultado)->toBeTrue();
});

test('não reconhece como admin o usuário autenticado com user_token', function () {
    // 1. Cenário (arrange)
    $token = new PersonalAccessToken();
    $token->name = 'user_token';

    $user = $this->createMock(User::class);
    $user->method('currentAccessToken')->willReturn($token);

    // 2. Ação (act)
    $resultado = UserService::isAdmin($user);

    // 3. Verificação (assert)
    expect($resultado)->toBeFalse();
});

test('compara o nome do token de forma exata (case sensitive, sem prefixo)', function (string $nomeDoToken) {
    // 1. Cenário (arrange)
    $token = new PersonalAccessToken();
    $token->name = $nomeDoToken;

    $user = $this->createMock(User::class);
    $user->method('currentAccessToken')->willReturn($token);

    // 2. Ação (act)
    $resultado = UserService::isAdmin($user);

    // 3. Verificação (assert)
    expect($resultado)->toBeFalse();
})->with([
    'maiúsculas'      => 'Admin_Token',
    'com sufixo'      => 'admin_token_extra',
    'string vazia'    => '',
]);
