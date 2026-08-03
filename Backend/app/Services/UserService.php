<?php
namespace App\Services;

use App\Models\User;
use App\Http\Requests\UserStoreRequest;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Hash;
use App\Enum\DocumenStatus;
use Illuminate\Support\Facades\http;

class UserService {
    public static function isAdmin(User $user): bool {
        return $user->currentAccessToken()->name == 'admin_token';
    }

    public static function prepareUser(UserStoreRequest $request){
        $user = new User();
        $validated = $request->validated();
        $documentStatus = UserService::checkAndReturnDocumentStatus($validated['cpf']);

        //if the document status is null, cpf is invalid or the request to the api failed
        if($documentStatus == null || $documentStatus['status'] == DocumenStatus::CANCELED || $documentStatus['status'] == DocumenStatus::SUSPENDED){
            return null;
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->phone_number = $validated['phone_number'];
        $user->cpf = $validated['cpf'];
        $user->document_status = $documentStatus['status'];
        $user->document_verified_on = now();
        return $user;
    }

    public static function isAdminOrOwner(int $id): bool {
        if(auth()->user()->id != $id && !UserService::isAdmin(auth()->user())){
            return false;
        }
        return true;
    }

    public static function checkAndReturnDocumentStatus(String $cpf){
        $url = 'https://api.cpfcnpj.com.br/'.env('CPF_API_TOKEN').'/26/'.$cpf;
        $response = http::timeout(60)->get($url);

        //retorn null if the request failed or the status is not 1
        if($response->failed() || $response->json('status') != 1){
            return null;
        }else{
            return [
                'message' => 'CPF válido',
                'status' => DocumenStatus::from($response->json('situacao'))
            ];
        }

    }
}