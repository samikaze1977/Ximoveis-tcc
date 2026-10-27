<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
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
     * Resumo da conta para a tela de perfil: quantos imóveis e serviços a conta
     * publicou e quantos anúncios ela salvou.
     *
     * Rota separada de show() porque o custo é outro: show() é chamado a cada
     * abertura da aplicação para revalidar o token, e não precisa das contagens.
     *
     * Anúncio pausado ou encerrado entra na conta — é do dono, e a página "Meus
     * anúncios" também o mostra. O número aqui e a lista de lá contam a mesma
     * história.
     */
    public function summary(User $user)
    {
        if(!UserService::isAdminOrOwner($user->id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        return response()->json([
            'properties' => $user->advertisements()->where('type', AdvertisementType::PROPERTY)->count(),
            'services' => $user->advertisements()->where('type', AdvertisementType::SERVICE)->count(),
            //mesma regra da lista de favoritos, que só mostra o que está no ar:
            //contar os pausados aqui faria os dois números divergirem
            'favorites' => $user->favorites()
                ->whereHas('advertisement', fn ($ad) => $ad->where('status', AdvertisementStatus::ACTIVE))
                ->count(),
        ], 200);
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

        //a foto é arquivo, não coluna: sai do lote antes do update() para que
        //só o que é texto chegue à atribuição em massa
        unset($validated['avatar'], $validated['remove_avatar']);

        $user->update($validated);

        //trocar e remover no mesmo envio não faz sentido; enviar o arquivo é o
        //pedido mais específico dos dois e por isso vence
        if($request->hasFile('avatar')){
            UserService::storeAvatar($user, $request->file('avatar'));
        }elseif($request->boolean('remove_avatar')){
            UserService::removeAvatar($user);
        }

        //devolve o usuário salvo: a sessão do cliente guarda nome e foto, e sem
        //isso a tela precisaria de uma segunda requisição para se atualizar
        return response()->json([
            'message' => 'Usuário atualizado com sucesso',
            'user' => $user->fresh()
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

        //o delete() direto esbarrava na chave estrangeira dos anúncios e
        //respondia 500 para qualquer conta que já tivesse anunciado
        UserService::deleteAccount($user);

        return response()->json([
            'message' => 'Usuário deletado com sucesso'
        ], 200);
    }

}
