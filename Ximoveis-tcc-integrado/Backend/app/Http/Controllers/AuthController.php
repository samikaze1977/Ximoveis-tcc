<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserLoginRequest;
use App\Models\Admin;
use App\Models\User;
use Hash;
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

    public function logout(){
       auth()->user()->currentAccessToken()->delete();
        
        return response()->json([
            'message' => 'Logout realizado com sucesso'
        ], 200);
    }

}
