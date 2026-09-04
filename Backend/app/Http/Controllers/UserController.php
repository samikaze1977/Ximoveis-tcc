<?php

namespace App\Http\Controllers;

use App\Enum\DocumenStatus;
use App\Http\Requests\UserLoginRequest;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Hash;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Services\UserService;

class UserController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except('store', 'show');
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

        $users = User::paginate(20);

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
        $storedUser = UserService::prepareUser($request);
        
        if($storedUser == null){
            return response()->json([
                'message' => 'CPF inválido ou falha na requisição a API'
            ], 400);
        }

        $storedUser->save();

        $token = $storedUser->createToken('auth_token')->plainTextToken;
        $storedUser->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Registro realizado com sucesso',
            'access_token' => $token,
            'token_type' => 'Bearer'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        
        $user = User::findOrFail($id);
        return response()->json($user, 200);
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

        $documentStatus = UserService::checkAndReturnDocumentStatus($validated['cpf']);

        if($documentStatus == null || $documentStatus['status'] == DocumenStatus::CANCELED || $documentStatus['status'] == DocumenStatus::SUSPENDED){
            return response()->json([
                'message' => 'CPF inválido ou falha na requisição a API'
            ], 400);
        }

        $validated['document_status'] = $documentStatus['status'];
        $validated['document_verified_on'] = now();
    
        $user->update($validated);
        $user->sendEmailVerificationNotification();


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
