<?php

namespace App\Http\Controllers;

use App\Enum\DocumenStatus;
use App\Exceptions\CpfApiUnavailableException;
use App\Http\Requests\UserLoginRequest;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Hash;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Services\UserService;

class UserController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except('store');
    }

    /**
     * Display a listing of the resource.
     */
    
    public function index()
    {
        if(!UserService::isAdmin(auth()->user())){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        //withExists resolve o is_admin de todos numa subconsulta, em vez de uma
        //consulta por usuário serializado
        $users = User::withExists('admin')->paginate(20);

        return response()->json($users, 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserStoreRequest $request)
    {
        //prepare the user data and check the document status
        try {
            $storedUser = UserService::prepareUser($request);
        } catch (CpfApiUnavailableException $e) {
            //the document service is unreachable: nothing is registered, and the
            //user is told it is our side that is down, not their CPF.
            //'error' marks this message as written for the end user, unlike the
            //internal text Laravel puts in an unhandled 5xx
            return response()->json([
                'message' => 'Não foi possível validar o CPF no momento. Tente novamente em instantes.',
                'error' => 'cpf_api_unavailable'
            ], 503);
        }

        if($storedUser == null){
            return response()->json([
                'message' => 'CPF inválido ou falha na requisição a API'
            ], 400);
        }

        $storedUser->save();

        $token = $storedUser->createToken('auth_token', ['auth_token'])->plainTextToken;
        $storedUser->sendEmailVerificationNotification();

        //mesma forma do login: o cadastro já deixa o cliente com sessão completa
        return response()->json([
            'message' => 'Registro realizado com sucesso',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $storedUser
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        if(!UserService::isAdminOrOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }else{
            $user = User::findOrFail($id);
            return response()->json($user, 200);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserUpdateRequest $request, string $id)
    {

        if(!UserService::isAdminOrOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $user = User::findOrFail($id);
        $validated = $request->validated();
        

        $user->update($validated);

        return response()->json([
            'message' => 'Usuário atualizado com sucesso'
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        if(!UserService::isAdminOrOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);

        }    

        $user = User::findOrFail($id);
        //$user->currentAccessToken()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Usuário deletado com sucesso'
        ], 200);
    }

}
