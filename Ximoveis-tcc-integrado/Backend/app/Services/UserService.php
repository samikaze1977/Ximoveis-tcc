<?php
namespace App\Services;

use App\Models\User;
use App\Exceptions\CpfApiUnavailableException;
use App\Http\Requests\UserStoreRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    /**
     * Troca a foto da conta. A anterior é apagada do disco no mesmo passo:
     * guardada só a última no banco, a antiga viraria um arquivo órfão que
     * ninguém mais alcança e que ocupa espaço para sempre.
     */
    public static function storeAvatar(User $user, UploadedFile $avatar): void {
        self::deleteAvatarFile($user);

        $path = $avatar->store('avatars', 'public');

        //caminho relativo, como em medias.url: o front e a API saem pela mesma
        //origem, e um host fixo aqui quebraria fora de produção
        $user->avatar_url = '/storage/'.$path;
        $user->save();
    }

    /** Volta ao avatar de iniciais, apagando o arquivo enviado antes. */
    public static function removeAvatar(User $user): void {
        self::deleteAvatarFile($user);

        $user->avatar_url = null;
        $user->save();
    }

    /**
     * Apaga a conta e tudo que só existe por causa dela, numa transação só.
     *
     * Avaliações, preferências, favoritos, denúncias e a linha de admin saem
     * pela cascata do banco (migração fix_user_owned_foreign_keys), e quem foi
     * promovido a admin por esta conta continua admin. Os anúncios não: saem
     * um a um pelo caminho da exclusão avulsa, porque o banco não apaga as
     * fotos e o modelo 3D do disco.
     */
    public static function deleteAccount(User $user): void {
        DB::transaction(function () use ($user) {
            foreach ($user->advertisements()->with(['property', 'service', 'medias'])->get() as $advertisement) {
                AdvertisementService::deleteAdvertisement($advertisement);
            }

            //o token não tem chave estrangeira: a relação é polimórfica
            $user->tokens()->delete();
            $user->delete();
        });

        //a foto sai depois da transação: apagada antes, uma falha no meio
        //deixaria a conta de pé apontando para um arquivo que não existe mais
        self::deleteAvatarFile($user);
    }

    private static function deleteAvatarFile(User $user): void {
        //a coluna guarda o caminho com o prefixo público; o disco só conhece o resto
        if (! str_starts_with((string) $user->avatar_url, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(substr($user->avatar_url, strlen('/storage/')));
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
        $token = config('services.cpf.token');

        //sem o token a API sempre recusa, e a pessoa leria "CPF inválido" por
        //um problema de configuração do servidor: vira "serviço indisponível"
        if (blank($token)) {
            \Illuminate\Support\Facades\Log::warning('CPF_API_TOKEN não configurado no .env: cadastro por CPF indisponível');
            throw new CpfApiUnavailableException('CPF_API_TOKEN não configurado');
        }

        $url = 'https://api.cpfcnpj.com.br/'.$token.'/26/'.$cpf;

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