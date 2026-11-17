<?php

namespace App\Http\Controllers;

use App\Enum\DocumenStatus;
use App\Exceptions\CpfApiUnavailableException;
use App\Http\Requests\GoogleLoginRequest;
use App\Http\Requests\UserLoginRequest;
use App\Models\Admin;
use App\Models\User;
use App\Services\GoogleAuthService;
use App\Services\UserService;
use Hash;
use RuntimeException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** Tentativas falhas por minuto: para a mesma conta vinda do mesmo IP, e no total por IP. */
    private const MAX_FAILED_PER_ACCOUNT = 5;

    private const MAX_FAILED_PER_IP = 20;

    private const DECAY_SECONDS = 60;

    /** Hash bcrypt (custo 12) de um valor aleatório descartado: só serve para igualar o tempo da conta inexistente. */
    private const TIMING_HASH = '$2y$12$1PDibhoh1n0VbR5q5kToWOe65gZWkDi1r4q/p6Chx1XOJuWnX8Bwm';

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->only('logout');
    }

    public function login(UserLoginRequest $request){
        $validated = $request->validated();

        //o limite conta só as tentativas que falham: acertar a senha não gasta
        //cota (quem divide o IP com outros, atrás de um NAT, não é barrado por
        //causa dos vizinhos) e zera o contador da conta
        $identifier = isset($request->cpf) ? $validated['cpf'] : Str::lower($validated['email']);
        $accountKey = 'login:'.sha1($identifier.'|'.$request->ip());
        $ipKey = 'login-ip:'.$request->ip();

        if(RateLimiter::tooManyAttempts($accountKey, self::MAX_FAILED_PER_ACCOUNT)
            || RateLimiter::tooManyAttempts($ipKey, self::MAX_FAILED_PER_IP)){
            $seconds = max(RateLimiter::availableIn($accountKey), RateLimiter::availableIn($ipKey), 1);

            return response()->json([
                'message' => "Muitas tentativas de login. Tente novamente em {$seconds} segundos.",
                'error' => 'too_many_login_attempts',
            ], 429)->header('Retry-After', $seconds);
        }

        $user = new User();
        //buscar o usuário pelo cpf ou pelo email
        if(isset($request->cpf)){
            $user = User::whereCpf($validated['cpf'])->get()->first();
        }else{
            $user = User::whereEmail($validated['email'])->get()->first();
        }

        //conta inexistente também paga o custo do bcrypt: sem isso a resposta
        //mais rápida entregaria quais e-mails e CPFs estão cadastrados
        $passwordMatches = Hash::check($validated['password'], $user->password ?? self::TIMING_HASH);

        if(!isset($user) || !$passwordMatches){
            RateLimiter::hit($accountKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);

            return response()->json([
                'message' => 'Credenciais Inválidas'
            ], 400);
        }

        RateLimiter::clear($accountKey);


        //the ability must be granted explicitly, otherwise createToken() defaults
        //to ['*'] and every token satisfies the 'ability' middleware
        if(Admin::where('user_id', $user->id)->exists()){
            $token = $user->createToken('admin_token', ['admin_token'])->plainTextToken;
        }else{
            $token = $user->createToken('auth_token', ['auth_token'])->plainTextToken;
        }

        //o cliente precisa do usuário aqui: sem ele não há id para consultar
        ///users/{id} depois, e a sessão fica sem dono
        return response()->json([
            'message' => 'Usuário logado com sucesso',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user
        ], 200);
    }

    /**
     * GET /api/users/google/config — o ID do cliente do Google, para o front
     * mostrar o botão sem precisar de uma segunda cópia da configuração: basta
     * GOOGLE_CLIENT_ID no .env do back-end. O ID é público (aparece em toda
     * página que tem o botão), então não há segredo aqui.
     */
    public function googleConfig(){
        return response()->json([
            'enabled' => GoogleAuthService::isEnabled(),
            'client_id' => GoogleAuthService::isEnabled() ? trim((string) config('services.google.client_id')) : null,
        ]);
    }

    /**
     * POST /api/users/google — "Continuar com o Google".

     *
     * Três desfechos, todos com o token do Google conferido antes:
     * - a conta já existe: entra (mesma resposta do login comum);
     * - não existe e veio só o token: `registration_required`, com o nome e o
     *   e-mail do Google para o front pedir o que falta (CPF e telefone);
     * - não existe e vieram CPF e telefone: cria a conta e já entra.
     */
    public function google(GoogleLoginRequest $request){
        $unavailable = response()->json([
            'message' => 'O login com o Google não está disponível agora. Entre com e-mail ou CPF e senha.',
            'error' => 'google_login_unavailable',
        ], 503);

        if(!GoogleAuthService::isEnabled()){
            return $unavailable;
        }

        $validated = $request->validated();

        try {
            $identity = GoogleAuthService::verify($validated['credential']);
        } catch (RuntimeException $e) {
            return $unavailable;
        }

        if($identity === null){
            return response()->json([
                'message' => 'Não foi possível confirmar sua conta do Google. Tente de novo.',
                'error' => 'google_token_invalid',
            ], 400);
        }

        $user = User::where('google_id', $identity['google_id'])->first();

        if(!$user){
            $user = User::whereEmail($identity['email'])->first();

            //conta criada com senha, com este e-mail. Só é ligada ao Google se o
            //e-mail dela foi confirmado: sem isso, quem cadastrasse o e-mail de
            //outra pessoa antes ficaria com uma senha válida para a conta em que
            //o dono do e-mail entra depois pelo Google
            if($user && ($user->google_id !== null || $user->email_verified_at === null)){
                return response()->json([
                    'message' => 'Já existe uma conta com este e-mail. Entre com e-mail ou CPF e a senha.',
                    'error' => 'google_account_not_linked',
                ], 409);
            }

            if($user){
                $user->google_id = $identity['google_id'];
                $user->save();
            }
        }

        if($user){
            return $this->sessionResponse($user, 'Usuário logado com sucesso', 200);
        }

        //primeira vez deste e-mail: falta o que o Google não informa
        if(!isset($validated['cpf'])){
            return response()->json([
                'message' => 'Complete o cadastro para criar sua conta.',
                'registration_required' => true,
                'name' => $identity['name'],
                'email' => $identity['email'],
            ], 200);
        }

        try {
            $documentStatus = UserService::checkAndReturnDocumentStatus($validated['cpf']);
        } catch (CpfApiUnavailableException $e) {
            return response()->json([
                'message' => 'Não foi possível validar o CPF no momento. Tente novamente em instantes.',
                'error' => 'cpf_api_unavailable'
            ], 503);
        }

        if($documentStatus == null || $documentStatus['status'] == DocumenStatus::CANCELED || $documentStatus['status'] == DocumenStatus::SUSPENDED){
            return response()->json([
                'message' => 'CPF inválido ou falha na requisição a API'
            ], 400);
        }

        $user = new User();
        $user->name = Str::limit($validated['name'] ?? $identity['name'], 100, '');
        $user->email = $identity['email'];
        //a conta entra pelo Google; a senha aleatória só existe porque a coluna
        //é obrigatória, e ninguém a conhece
        $user->password = Hash::make(Str::random(64));
        $user->phone_number = $validated['phone_number'];
        $user->cpf = $validated['cpf'];
        $user->document_status = $documentStatus['status'];
        $user->document_verified_on = now();
        $user->google_id = $identity['google_id'];
        //o Google já confirmou que o e-mail é da pessoa
        $user->email_verified_at = now();
        $user->save();

        return $this->sessionResponse($user, 'Registro realizado com sucesso', 201);
    }

    /** A resposta de sessão, no mesmo formato do login e do cadastro comuns. */
    private function sessionResponse(User $user, string $message, int $status){
        //a ability é sempre explícita: createToken() sem ela concede ['*']
        $name = Admin::where('user_id', $user->id)->exists() ? 'admin_token' : 'auth_token';

        return response()->json([
            'message' => $message,
            'access_token' => $user->createToken($name, [$name])->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $user->fresh(),
        ], $status);
    }

    public function logout(){
       auth()->user()->currentAccessToken()->delete();
        
        return response()->json([
            'message' => 'Logout realizado com sucesso'
        ], 200);
    }

}
