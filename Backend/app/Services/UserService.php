<?php
namespace App\Services;

use App\Models\User;
use App\Exceptions\CpfApiUnavailableException;
use App\Http\Requests\UserStoreRequest;
use Illuminate\Http\Client\ConnectionException;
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
        //read through config, not env(): once config:cache runs in production
        //env() returns null outside of config files
        $url = 'https://api.cpfcnpj.com.br/'.config('services.cpf.token').'/26/'.$cpf;

        //a transport failure produces no response at all, so it cannot be told
        //apart from an invalid document further down: it is signalled separately
        try {
            $response = http::timeout(60)->get($url);
        } catch (ConnectionException $e) {
            throw new CpfApiUnavailableException('Falha de conexão com a API de CPF', 0, $e);
        }

        //retorn null if the request failed or the status is not 1
        if($response->failed() || $response->json('status') != 1){
            return null;
        }

        //tryFrom instead of from: an unknown 'situacao' is a third party sending
        //something we do not model, not a reason to blow up the request. It
        //joins the same null path as the other failures, so an unclassifiable
        //document is refused rather than registered on a guess.
        $status = DocumenStatus::tryFrom((string) $response->json('situacao'));

        if($status === null){
            return null;
        }

        return [
            'message' => 'CPF válido',
            'status' => $status
        ];

    }
}