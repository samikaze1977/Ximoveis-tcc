<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserLoginRequest;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->only('logout');
    }

    public function login(UserLoginRequest $request){
        $validated = $request->validated();        

        $user = new User();
        //buscar o usuário pelo cpf ou pelo email
        if(isset($request->cpf)){
            $user = User::whereCpf($validated['cpf'])->get()->first();  
        }else{
            $user = User::whereEmail($validated['email'])->get()->first();
        }

        if(!isset($user) || $user->password === null || !Hash::check($validated['password'], $user->password)){
            return response()->json([
                'message' => 'Credenciais Inválidas'
            ], 400);
        }

        return $this->authenticatedResponse($user);
    }

    public function loginWithGoogle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
        ]);
        $clientId = config('services.google_auth.client_id');

        if (! is_string($clientId) || $clientId === '') {
            return response()->json(['message' => 'Login com Google não está configurado'], 503);
        }

        $googleResponse = Http::acceptJson()
            ->timeout((int) config('services.google_auth.timeout', 10))
            ->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $validated['id_token']]);

        if ($googleResponse->serverError() || $googleResponse->status() === 429) {
            return response()->json(['message' => 'Não foi possível validar o token no Google'], 503);
        }

        if (! $googleResponse->successful()) {
            return response()->json(['message' => 'Token do Google inválido'], 401);
        }

        $claims = $googleResponse->json();
        if (! is_array($claims)
            || ($claims['aud'] ?? null) !== $clientId
            || ! in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            || ! is_numeric($claims['exp'] ?? null)
            || (int) $claims['exp'] <= now()->timestamp
            || ! filter_var($claims['email'] ?? null, FILTER_VALIDATE_EMAIL)
            || filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) !== true
            || ! is_string($claims['sub'] ?? null)
            || $claims['sub'] === ''
            || (isset($claims['azp']) && $claims['azp'] !== $clientId)) {
            return response()->json(['message' => 'Token do Google inválido'], 401);
        }

        $email = strtolower($claims['email']);
        $googleId = $claims['sub'];
        $user = DB::transaction(function () use ($claims, $email, $googleId) {
            $user = User::where('google_id', $googleId)->first()
                ?? User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user && $user->google_id !== null && $user->google_id !== $googleId) {
                return null;
            }

            if (! $user) {
                $user = new User();
                $user->email = $email;
            }

            $fullName = trim((string) ($claims['name'] ?? ''));
            if ($fullName === '') {
                $fullName = trim(implode(' ', array_filter([
                    $claims['given_name'] ?? null,
                    $claims['family_name'] ?? null,
                ])));
            }
            if ($fullName === '') {
                $fullName = Str::before($email, '@');
            }

            $user->google_id = $googleId;
            $user->name = $user->exists && $user->name !== '' ? $user->name : Str::limit($fullName, 100, '');
            $user->given_name ??= $claims['given_name'] ?? null;
            $user->family_name ??= $claims['family_name'] ?? null;
            $user->locale ??= $claims['locale'] ?? null;
            $user->avatar_url ??= $claims['picture'] ?? null;
            $user->email_verified_at ??= now();
            $user->save();

            return $user;
        });

        if (! $user) {
            return response()->json(['message' => 'Este email já está vinculado a outra conta Google'], 409);
        }

        return $this->authenticatedResponse($user);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:254'],
        ]);

        Password::sendResetLink(['email' => strtolower($validated['email'])]);

        return response()->json([
            'message' => 'Se o email estiver cadastrado, você receberá um link para redefinir sua senha.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        $status = Password::reset(
            [
                'email' => strtolower($validated['email']),
                'token' => $validated['token'],
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'O link de redefinição é inválido ou expirou. Solicite um novo link.',
            ], 422);
        }

        return response()->json(['message' => 'Senha redefinida com sucesso.']);
    }

    private function authenticatedResponse(User $user): JsonResponse
    {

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
