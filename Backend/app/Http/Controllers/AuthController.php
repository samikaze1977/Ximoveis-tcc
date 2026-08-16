<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserLoginRequest;
use App\Models\Admin;
use App\Models\User;
use Hash;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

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

        if(!isset($user) || !Hash::check($validated['password'], $user->password)){
            return response()->json([
                'message' => 'Credenciais Inválidas'
            ], 400);
        }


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
