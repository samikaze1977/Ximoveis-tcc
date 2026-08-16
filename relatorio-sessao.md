# Relatório de sessão — HomeLink Backend

Data: 2026-08-16

---

## ⚠️ Aviso sobre a base de evidências

O relatório foi solicitado com base em `git status`, `git diff --stat` e `git log`. **Isso não foi possível: o projeto não é um repositório git.**

```
$ git rev-parse --is-inside-work-tree
fatal: not a git repository (or any of the parent directories): .git
```

Verificado tanto em `HomeLink/` quanto em `HomeLink/Backend/`. Não há diretório `.git` em lugar nenhum.

Observação relevante: a sessão **começou** com marcadores de conflito de merge (`<<<<<<< HEAD`, `>>>>>>> 86fae65...`) espalhados por 12 arquivos. Ou seja, houve um merge em algum momento, mas o `.git` não está presente — os arquivos provavelmente foram copiados para cá, ou o diretório foi removido depois. **Recomendação: inicializar git antes de qualquer outra alteração.** Sem versionamento, nada nesta sessão é reversível.

Na ausência de git, o relatório foi construído a partir de:

- timestamps de modificação do filesystem (`LastWriteTime`)
- leitura do conteúdo atual dos arquivos
- `php artisan migrate:status` (estado real das migrations)
- `php artisan test` (contagens reais)
- consulta direta ao `sqlite_master` (schema real)

---

## 1. Visão geral

### Estado inicial

O projeto estava em três camadas de quebra sobrepostas:

1. **Conflitos de merge não resolvidos** em 12 arquivos, incluindo `vendor/composer/installed.php` — que é carregado pelo autoloader em toda requisição. A aplicação inteira estava com erro de sintaxe PHP.
2. **Ambiente sem bootstrap**: não existia `.env` nem `database/database.sqlite`. Toda query falhava na conexão, derrubando login, rotas de admin e qualquer endpoint autenticado.
3. **Bugs de código**: falha de autorização, erro fatal em model, validações impossíveis, mass assignment silencioso, entre outros.

A suíte de testes tinha **2 testes boilerplate, com 1 falhando** — e, pior, mascarava o problema principal: o `phpunit.xml` usa `DB_DATABASE=:memory:`, então os testes construíam o banco do zero e passavam enquanto o app real não tinha banco nenhum.

### Estado atual

- Autenticação funcionando de ponta a ponta, validada contra servidor real (não só suíte)
- 12 bugs identificados e corrigidos
- **67 testes, 175 assertions**, todos passando
- 3 guardas estáticos que varrem o projeto inteiro contra reincidência de padrões que já se repetiram

### Arquivos alterados/criados

| Categoria | Quantidade |
|---|---|
| Código de aplicação alterado | 17 |
| Arquivos de teste novos | 7 |
| Arquivos de teste alterados | 2 |
| Configuração alterada | 4 |
| Migrations novas | 2 |
| Seeder alterado | 1 |
| Arquivo gerado (vendor) corrigido | 1 |
| Banco de dados criado | 1 |
| **Total** | **35** |

### Evolução da suíte

| Marco | Testes | Assertions |
|---|---|---|
| Início absoluto da sessão | 2 (1 falhando) | 2 |
| Após resolução de conflitos + bootstrap do ambiente | 2 | 2 |
| Após primeiros testes de controller | 20 | 53 |
| **Início da rodada A–E** | **23** | **62** |
| Após item A | 41 | 99 |
| Após item B | 41 | 99 |
| Após item C | 44 | 108 |
| Após item D | 47 | 116 |
| **Após item E (fim da rodada A–E)** | **49** | **118** |
| Após item I | 51 | 120 |
| Após item H | 51 | 120 |
| Após item G | 53 | 127 |
| Após item J | 54 | 130 |
| Após item K | 58 | 148 |
| Após item F | 65 | 167 |
| **Após item L (fim da rodada F–L)** | **65** | **167** |
| Após ajuste final em K | 66 | 170 |
| **Após ajuste final em G (atual)** | **67** | **175** |

Nota: o número 23 citado como "início" é o estado no começo da rodada A–E. O início real da sessão foram 2 testes.

---

## 2. Arquivos tocados

### Código de aplicação (17)

**Enums — resolução de conflito de merge (8)**

- `Backend/app/Enum/AdvertisementType.php`
- `Backend/app/Enum/AmbientType.php`
- `Backend/app/Enum/MediaType.php`
- `Backend/app/Enum/ReportStatus.php`
- `Backend/app/Enum/PropertyType.php`
- `Backend/app/Enum/ContactType.php`
- `Backend/app/Enum/BusinessType.php`
- `Backend/app/Enum/Amenities.php`

**Controllers (5)**

- `Backend/app/Http/Controllers/UserController.php`
- `Backend/app/Http/Controllers/AdminsController.php`
- `Backend/app/Http/Controllers/AuthController.php`
- `Backend/app/Http/Controllers/PropertiesController.php`
- `Backend/app/Http/Controllers/AdvertisementsController.php`

**Models (2)**

- `Backend/app/Models/User.php`
- `Backend/app/Models/Property.php`

**Services (1)**

- `Backend/app/Services/UserService.php`

**Form Requests (3, sendo 1 novo)**

- `Backend/app/Http/Requests/UserUpdateRequest.php`
- `Backend/app/Http/Requests/AdminUpdateRequest.php`
- `Backend/app/Http/Requests/AdminStoreRequest.php` — **NOVO**

### Testes (7 novos, 2 alterados)

Novos:

- `Backend/tests/Feature/UserControllerTest.php`
- `Backend/tests/Feature/AdminsControllerTest.php`
- `Backend/tests/Feature/AuthControllerTest.php`
- `Backend/tests/Feature/TokenAbilityTest.php`
- `Backend/tests/Feature/PaginationTest.php`
- `Backend/tests/Feature/ConfigAccessTest.php`
- `Backend/tests/Feature/UserRegistrationTest.php`

Alterados:

- `Backend/tests/Feature/ExampleTest.php`
- `Backend/tests/Unit/ExampleTest.php` — não alterado, listado só para constar que permanece intacto

### Configuração (4)

- `Backend/.env` — criado do zero
- `Backend/.env.example`
- `Backend/config/services.php`
- `Backend/composer.json`
- `.gitignore` (raiz) — resolução de conflito

### Migrations novas (2)

- `Backend/database/migrations/2026_08_16_000000_fix_admins_granted_by_foreign_key.php`
- `Backend/database/migrations/2026_08_16_000001_add_unique_user_id_to_admins_table.php`

### Seeders (1)

- `Backend/database/seeders/AdminSeeder.php`

### Outros

- `Backend/vendor/composer/installed.php` — conflito de merge resolvido. **Arquivo gerado**; será sobrescrito por `composer install`. Corrigido só porque estava com erro de sintaxe e quebrava o autoloader.
- `Backend/database/database.sqlite` — criado, migrado e semeado

### Arquivos modificados hoje que NÃO são desta sessão

Os timestamps mostram atividade anterior/paralela. Estes **não** foram tocados por mim:

- `Front-end/package-lock.json`
- `Front-end/src/services/api.js`
- `Front-end/tests/api.test.mjs`
- `Backend/app/Enum/AdvertisementStatus.php`

Artefatos de runtime (regenerados automaticamente, não são alterações de código):

- `Backend/bootstrap/cache/packages.php`, `services.php`
- `Backend/storage/framework/views/*`
- `Backend/storage/logs/laravel.log`
- `Backend/.phpunit.result.cache`

---

## 3. Detalhamento por item

### Fase 0 — Conflitos de merge (antes dos itens numerados)

**Bug:** 12 arquivos com marcadores `<<<<<<< HEAD` / `=======` / `>>>>>>>`.

**Causa raiz:** merge do commit `86fae65189e41607a8c8d6cdd55eb2e887da6812` não concluído. 7 dos enums estavam *parcialmente* resolvidos — alguém apagou o lado `HEAD` e o separador, mas deixou órfã a linha `>>>>>>>`, o que quebrava o parse.

**Resolução:** mantido o lado com implementação real em todos os casos. Critério objetivo no `AdvertisementType`: a migration `create_advertisements_table` chama `array_column(AdvertisementType::cases(), 'value')`, o que **exige enum backed** — o lado `HEAD` era um stub vazio.

Outras resoluções:
- `UserController::index()` — mantido o bloco de checagem de admin **ativo** (o `HEAD` tinha comentado)
- `AdminsController::index()` — mantido `Admin::paginate(20)`; o lado descartado tinha `Admin::all()->paginate(20)`, que lança exceção
- `AdminsController::update()` — os dois lados estavam errados; `200` movido para fora do array
- `.gitignore` — mantidos os dois padrões

**Verificação:** `php -l` limpo em 27 arquivos; 20 migrations rodando contra sqlite descartável.

---

### Fase 0.5 — Bootstrap do ambiente

**Bug:** login, rotas de admin e todo endpoint autenticado falhando.

**Causa raiz:** `.env` inexistente (só havia `.env.example`) e `database/database.sqlite` inexistente. Reproduzido:

```
Illuminate\Database\QueryException
Database file at path [...\Backend\database\database.sqlite] does not exist.
```

**Resolução:** `.env` criado a partir do exemplo, `php artisan key:generate`, arquivo sqlite criado, 20 migrations aplicadas.

**Correções de código na mesma fase:**

- `UserController::show()` chamava `$this->isAdminOrOwner($id)` — método inexistente no controller. **Toda requisição `GET /api/users/{id}` retornava 500.** Corrigido para `UserService::isAdminOrOwner($id)`, forma já usada por `update()` e `destroy()` no mesmo arquivo.
- Abilities dos tokens: `createToken('admin_token')` sem segundo argumento usa o default `['*']`, que satisfaz qualquer `ability:`. O middleware era decorativo. Corrigido para `createToken('admin_token', ['admin_token'])` nos 3 pontos que emitem token.

---

### Item A — Ability com espaço (🔴 CRÍTICO)

**Bug:** admin recebia 403 em rotas de escrita de `properties`; usuário comum passava.

**Causa raiz:** `'ability:auth_token, admin_token'` — **com espaço** após a vírgula. O Sanctum faz split literal na vírgula sem trim, então a ability registrada virava `" admin_token"`, que nenhum token satisfaz.

**Esta foi uma regressão introduzida por mim.** Enquanto todos os tokens tinham `['*']`, o espaço era irrelevante. Ao tornar as abilities explícitas na Fase 0.5, o defeito latente virou quebra ativa. Corrigi o `AuthController` mas **não varri o resto do projeto** antes de declarar concluído.

**Arquivos:**
- `app/Http/Controllers/AdvertisementsController.php:17`
- `app/Http/Controllers/PropertiesController.php:17`

**Antes / depois:**

```php
// antes
$this->middleware(['auth:sanctum', 'ability:auth_token, admin_token'])->except(['index', 'show']);
// depois
$this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except(['index', 'show']);
```

**Medição antes da correção:**

| Request | Status |
|---|---|
| `admin_token` → `POST /api/properties` | 403 "Invalid ability provided." |
| `auth_token` → `POST /api/properties` | 422 (passava a ability) |

**Testes:** `tests/Feature/TokenAbilityTest.php` — 1 guarda estático + 3 funcionais. Guarda validado reintroduzindo o bug de propósito: apontou `PropertiesController.php:17 -> ' admin_token'`.

---

### Item B — Erro fatal no model Property (🔴 CRÍTICO)

**Bug:** `PHP Fatal error: Constant expression contains invalid operations in Property.php on line 13`. Qualquer request tocando `Property` matava o processo. `GET /api/properties` é rota pública, então era derrubável sem autenticação.

**Causa raiz:** `AsEnumCollection::of(Amenities::class)` dentro do inicializador da propriedade `protected $casts = [...]`. PHP não permite chamada de método em expressão constante. Adicionalmente, `AmbientType::class` era usado **sem o `use`**, resolvendo para `App\Models\AmbientType`, inexistente.

**Arquivo:** `app/Models/Property.php`

**Antes / depois:**

```php
// antes
class Property extends Model
{
    protected $casts = [
        // ...
        'amenities' => AsEnumCollection::of(Amenities::class),
    ];
}

// depois
use App\Enum\AmbientType;   // import que faltava

class Property extends Model
{
    protected function casts(): array
    {
        return [
            // ...
            'amenities' => AsEnumCollection::of(Amenities::class),
        ];
    }
}
```

A forma de método é o idioma que o próprio `User.php` já usava — não foi introduzido padrão novo.

**Verificação:** `php -l` limpo; teste no servidor real. Depois da correção `GET /api/properties` continuou em 500, **mas por outro motivo** — o fatal estava mascarando o item D.

---

### Item C — `unique` sem `ignore($id)` (🔴 CRÍTICO)

**Bug:** front-end que envie o formulário de perfil completo (o padrão) recebia 422 dizendo que o próprio e-mail do usuário já estava cadastrado. Atualização de perfil impossível na prática.

**Causa raiz:** `'unique:users,email'` sem exceção para o próprio registro, nos três campos únicos.

**Arquivo:** `app/Http/Requests/UserUpdateRequest.php`

**Antes / depois:**

```php
// antes
'email'        => ['sometimes', 'email', 'max:254', 'unique:users,email'],
'phone_number' => ['sometimes', 'unique:users,phone_number', 'string', 'max:20'],
'cpf'          => ['sometimes', 'unique:users,cpf', 'string', 'max:11', 'min:11'],

// depois
$userId = $this->route('user');
'email'        => ['sometimes', 'email', 'max:254', Rule::unique('users', 'email')->ignore($userId)],
'phone_number' => ['sometimes', Rule::unique('users', 'phone_number')->ignore($userId), 'string', 'max:20'],
'cpf'          => ['sometimes', Rule::unique('users', 'cpf')->ignore($userId), 'string', 'max:11', 'min:11'],
```

O nome do parâmetro `{user}` foi confirmado via `php artisan route:list`, não presumido.

**Testes:** 3 em `UserControllerTest.php` — o cenário do formulário completo, mais dois garantindo que a unicidade **continua valendo** contra e-mail e CPF de terceiros.

---

### Item D — `paginate()` em Collection (🔴 CRÍTICO)

**Bug:** `GET /api/properties` → 500 `Method Illuminate\Database\Eloquent\Collection::paginate does not exist`.

**Causa raiz:** `Model::all()` devolve uma Collection, que não tem `paginate()`. O paginate tem que ser do query builder.

**Arquivos:**
- `app/Http/Controllers/PropertiesController.php:26`
- `app/Http/Controllers/AdvertisementsController.php:24`

```php
// antes
$properties = Property::all()->paginate(20);
// depois
$properties = Property::paginate(20);
```

**Verificação no servidor real:** `GET /api/properties` → **HTTP 200** com envelope de paginação.

**Testes:** `tests/Feature/PaginationTest.php` — 1 guarda estático + 2 funcionais.

Este é o **segundo** bug da mesma classe: já havia sido corrigido no `AdminsController` durante a resolução de conflitos, sem varredura do resto do projeto na ocasião.

---

### Item E — `env()` fora de config (🔴 CRÍTICO)

**Bug:** em produção, após `php artisan config:cache` (passo padrão de deploy), o token da API de CPF viraria `null` e **nenhum cadastro novo funcionaria**. Falha que só aparece em produção.

**Causa raiz:** `env()` só lê o arquivo `.env`. Com a config cacheada, o framework para de carregar o `.env` e todo `env()` fora de `config/` retorna `null`.

**Arquivos:** `config/services.php`, `app/Services/UserService.php`

```php
// config/services.php — adicionado
'cpf' => [
    'token' => env('CPF_API_TOKEN'),
],

// UserService.php — antes
$url = 'https://api.cpfcnpj.com.br/'.env('CPF_API_TOKEN').'/26/'.$cpf;
// depois
$url = 'https://api.cpfcnpj.com.br/'.config('services.cpf.token').'/26/'.$cpf;
```

**Verificação (o cenário exato que quebrava):**

```
=== ANTES do config:cache ===          === DEPOIS do config:cache ===
config(services.cpf.token) = 72c6...    config(services.cpf.token) = 72c6...
env(CPF_API_TOKEN)         = 72c6...    env(CPF_API_TOKEN)         = NULL
```

`config:clear` executado depois, para não deixar config cacheada em dev.

**Testes:** `tests/Feature/ConfigAccessTest.php`.

---

### Item I — `CPF_API_TOKEN` ausente no `.env.example` (🟡 RECOMENDADO)

**Bug:** quem clonasse o projeto não descobriria que a variável existe; cadastro quebraria silenciosamente.

**Auditoria:** comparadas todas as chaves `env()` do projeto contra o `.env.example`. Das 30 sem default que faltavam, **29 são stock do Laravel** para serviços não usados (AWS, Redis, Memcached, Postmark, Slack, SQS, Papertrail) — o próprio `.env.example` do Laravel as omite. Só a do CPF é do projeto.

**Arquivo:** `Backend/.env.example`

```
# Token da API de consulta de CPF (https://api.cpfcnpj.com.br)
# Sem ele o cadastro de usuarios falha na validacao do documento
CPF_API_TOKEN=seu-token-da-api-de-cpf
```

**Testes:** 2 — um garante que a chave está declarada; outro garante que o `.env.example` **não contém o token real**.

---

### Item H — Bootstrap do sqlite não automatizado (🟡 RECOMENDADO)

**Bug:** qualquer pessoa que clonasse o projeto bateria no mesmo erro de banco inexistente, com os testes verdes escondendo o problema.

**Causa raiz:** o `post-create-project-cmd` (stock do Laravel) **já tinha** a linha que cria o sqlite, mas ele só dispara em `composer create-project` — nunca em `git clone` + `composer install`. O script `setup` customizado do projeto, que é o caminho real, omitia o passo.

**Arquivo:** `Backend/composer.json`

```json
"setup": [
    "composer install",
    "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
    "@php artisan key:generate",
    "@php -r \"file_exists('database/database.sqlite') || touch('database/database.sqlite');\"",   // ← adicionado
    "@php artisan migrate --force",
    "npm install",
    "npm run build"
],
```

**Verificação:** `composer validate` → válido; snippet testado isoladamente, cria o arquivo e é idempotente.

O README não foi tocado — é boilerplate stock do Laravel, e reescrevê-lo seria outro escopo.

---

### Item G — `AdminsController::store()` sem validação (🟡 RECOMENDADO)

**Bug:** `POST /api/admins` com `user_id` inexistente → 500.

**Reproduzido antes da correção:**

```
Expected response status code [422] but received 500.
PDOException: SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
```

**Causa raiz:** action recebia `Request` cru; o `user_id` chegava direto no insert e só falhava na FK.

**Arquivos:** `app/Http/Requests/AdminStoreRequest.php` (novo), `app/Http/Controllers/AdminsController.php`

Form Request criado espelhando o padrão do projeto (mesmas mensagens em português, mesmo label `usuário`).

**Varredura:** os outros 11 controllers com `Request` cru são stubs vazios do scaffolding (`//`) e **nenhum está roteado** — criar Form Requests para eles seria inventar regras de funcionalidades inexistentes.

**Testes:** 2 em `AdminsControllerTest.php`.

---

### Item J — FK `granted_by` apontando para a tabela errada (🟡 RECOMENDADO)

**Bug:** a partir do segundo admin do sistema, promover alguém dava 500.

**Causa raiz:** o código grava `auth()->user()->id` (um `users.id`) em dois lugares independentes, mas a migration apontava a FK para `admins.id`.

**Prova concreta:**

```
granter users.id=3, seu admins.id=1
POST /api/admins → HTTP 500
SQLSTATE[23000]: FOREIGN KEY constraint failed
DDL: foreign key("granted_by") references admins("id")
```

Passava despercebido porque, em banco recém-semeado, `admins.id=1` e `users.id=1` são a mesma pessoa por coincidência.

**Decisão validada com o usuário** antes de aplicar — ver seção 6.

**Arquivo:** `database/migrations/2026_08_16_000000_fix_admins_granted_by_foreign_key.php` (novo)

```php
Schema::table('admins', function (Blueprint $table) {
    $table->dropForeign(['granted_by']);
    $table->foreign('granted_by')->references('id')->on('users');
});
```

Nenhum código de aplicação alterado — só o schema passou a descrever o que o código já fazia.

**Testes:** 1 de regressão. Ciclo completo validado: falhava com 500 antes, passa depois.

---

### Item K — CPF alterável no update sem revalidação (🟡 RECOMENDADO)

**Bug:** o update contornava a barreira de verificação de documento do cadastro.

```
1. Cadastro com CPF regular → document_status = 'Regular', verified_on = hoje
2. PUT /api/users/{id} {"cpf": "<CPF cancelado>"} → 200
3. Estado final: CPF cancelado, marcado como 'Regular', com data de verificação
```

**Causa raiz:** `UserService::prepareUser()` consulta a API externa e recusa CPF cancelado/suspenso, mas isso só acontece no cadastro. O update aceitava `cpf`, gravava, e `document_status`/`document_verified_on` permaneciam os do CPF anterior. O passo 2 nem consultava a API.

**Decisão validada com o usuário** (3 opções apresentadas) — ver seção 6.

**Arquivo:** `app/Http/Requests/UserUpdateRequest.php`

Implementação inicial (Opção 3, bloqueio total):

```php
'cpf' => ['prohibited'],
```

Ajustada depois a pedido — ver "Ajustes finais".

**Testes:** 5 — incluindo verificação com `refresh()` de que `document_status` e `document_verified_on` permanecem inalterados, e 2 confirmando que o cadastro segue exigindo e validando CPF.

---

### Item F — `DocumenStatus::from()` sem tratamento (🟡 RECOMENDADO)

**Bug:** se a API externa retornasse uma `situacao` fora do enum, o cadastro estourava 500 (`ValueError`).

**Causa raiz:** `from()` lança exceção em valor desconhecido. Depende de um terceiro fora do controle do projeto.

**Arquivo:** `app/Services/UserService.php`

```php
// antes
'status' => DocumenStatus::from($response->json('situacao'))

// depois
$status = DocumenStatus::tryFrom((string) $response->json('situacao'));

if($status === null){
    return null;
}

return [
    'message' => 'CPF válido',
    'status' => $status
];
```

O `null` entra no **mesmo caminho de falha que já existia** (→ 400 "CPF inválido ou falha na requisição a API"). Não foi inventado erro novo, e o comportamento é fail-closed: documento não classificável é recusado, não registrado no chute.

**Testes:** `tests/Feature/UserRegistrationTest.php` — 7 testes; o `store()` não tinha cobertura nenhuma. Cobrem `situacao` desconhecida, ausente, CPF inválido, API fora do ar, cancelado, suspenso e o caminho feliz. Validado nos dois sentidos: com `from()` de volta, os testes acusam 500.

---

### Item L — Cache/sessão/fila em SQLite (🟢 OPCIONAL)

**Aplicado parcialmente, por decisão baseada em evidência.**

**Arquivos:** `Backend/.env`, `Backend/.env.example`

```
SESSION_DRIVER=database  →  file
CACHE_STORE=database     →  file
QUEUE_CONNECTION=database →  mantido
```

`QUEUE_CONNECTION` não foi alterado: o script `composer dev` roda `php artisan queue:listen`, indicando intenção de usar filas. Verificado que `SyncQueue::pop()` tem corpo vazio — com `sync`, aquele worker viraria um processo que nunca faz nada, silenciosamente.

**Ressalva registrada:** ao investigar, descobriu-se que **o código não usa cache, sessão nem fila** (zero ocorrências de `Cache::`, `Session::`, `dispatch(`, `ShouldQueue`, `session(`). A API é stateless com tokens Sanctum. O risco de contenção que motivou o item não se materializava. A mudança é preventiva, não corretiva — a classificação original foi mais assertiva do que a evidência sustentava.

---

### Ajuste final 1 — Item K, de `prohibited` para `Rule::in`

**Motivo:** `prohibited` rejeita a *presença* do campo, então um front-end que reenviasse o formulário completo com o CPF inalterado tomava 422 — mesma classe de atrito que o item C tinha acabado de resolver.

**Arquivo:** `app/Http/Requests/UserUpdateRequest.php`

```php
// antes
'cpf' => ['prohibited'],
// mensagem: 'cpf.prohibited'

// depois
$currentCpf = User::whereKey($userId)->value('cpf');
'cpf' => ['sometimes', Rule::in([$currentCpf])],
// mensagem: 'cpf.in' => 'A alteração de CPF não é permitida por esta rota'
```

Mesmo padrão de busca por rota do `ignore($userId)` do item C.

**Testes:** reenvio do próprio CPF → 200 sem alteração; troca → 422; CPF de terceiro → 422. O `cpf` foi restaurado no teste do formulário completo — aquele cenário passou a ser justamente o que funciona.

---

### Ajuste final 2 — Item G, unique em `admins.user_id`

**Bug reproduzido antes da correção:**

```
[1a promocao] status=200
[2a promocao] status=200
linhas em admins para user_id=2: 2
```

O mesmo usuário podia ser promovido a admin repetidamente, gerando linhas duplicadas que apareciam repetidas em toda listagem de admins.

**Arquivos:** `database/migrations/2026_08_16_000001_add_unique_user_id_to_admins_table.php` (novo), `app/Http/Requests/AdminStoreRequest.php`

```php
// migration
Schema::table('admins', function (Blueprint $table) {
    $table->unique('user_id');
});

// AdminStoreRequest
'user_id' => ['required', 'integer', 'exists:users,id', 'unique:admins,user_id'],
// mensagem: 'unique' => 'Este :attribute já é um administrador'
```

Duas camadas complementares: a validação dá o 422 legível, o índice garante a integridade mesmo para inserções que não passam pelo Form Request.

**Testes:** 1 de regressão — segunda promoção → 422, contagem final = 1.

---

## 4. Mudanças de banco de dados

### ✅ Nenhuma tabela nova foi criada

Confirmado por consulta direta ao `sqlite_master`: **23 tabelas**, todas originadas das migrations pré-existentes.

```
admins, advertisement_tags, advertisements, cache, cache_locks, cities,
contacts, failed_jobs, favorites, job_batches, jobs, medias, migrations,
password_reset_tokens, personal_access_tokens, properties, reports,
reviews, services, sessions, tags, user_preferences, users
```

Confirmado também no código: **ambas as migrations novas usam `Schema::table()`** (alteração), nenhuma usa `Schema::create()`.

### ✅ Nenhuma migration antiga foi editada

`php artisan migrate:status` mostra 22 migrations. As 20 originais permanecem no **batch 1**, intocadas. As 2 novas estão nos batches 2 e 3.

### Migrations novas

**1. `2026_08_16_000000_fix_admins_granted_by_foreign_key.php`** — batch 2

- `up()`: remove a FK de `granted_by` e recria apontando para `users.id`
- `down()`: reverte para `admins.id`
- **O que mudou no schema:** `foreign key("granted_by") references admins("id")` → `foreign key("granted_by") references "users"("id")`
- Dados preservados: a linha existente (`ROOT`, `granted_by=NULL`) sobreviveu ao rebuild da tabela que o SQLite exige

**2. `2026_08_16_000001_add_unique_user_id_to_admins_table.php`** — batch 3

- `up()`: `$table->unique('user_id')`
- `down()`: `$table->dropUnique(['user_id'])`
- **O que mudou no schema:** criado `CREATE UNIQUE INDEX "admins_user_id_unique" on "admins" ("user_id")`
- Verificado que não havia duplicatas preexistentes antes de aplicar

### Estado dos dados no banco de dev

```
users  = 2
  id=1  admin@admin.com   ROOT        (senha: Admin/1977)
  id=2  test@example.com  Test User   (senha: password)
admins = 1
  id=1  user_id=1 → ROOT
```

Semeado via `AdminSeeder` + `DatabaseSeeder`, nesta ordem — invertida em relação à intuitiva, porque na época o `AdminSeeder` tinha `user_id => 1` fixo.

---

## 5. Guardas de regressão

Três padrões se repetiram durante a sessão (dois deles porque a varredura inicial foi feita só no arquivo apontado). Para cada um, foi escrito um teste que varre o projeto inteiro e quebra a suíte em qualquer reincidência, em qualquer arquivo.

**Todos os três foram validados reintroduzindo o bug de propósito** e confirmando que falham apontando arquivo e linha. Um guarda que nunca falha não protege nada.

### 1. Ability com espaço

- **Arquivo:** `tests/Feature/TokenAbilityTest.php`
- **Teste:** `test_no_ability_middleware_declares_a_padded_token_name`
- **Varre:** todo `app/`, recursivo
- **Detecta:** qualquer `ability:` cujo nome de token tenha espaço em volta
- **Saída na falha:** `app\Http\Controllers\PropertiesController.php:17 -> ' admin_token'`

### 2. `paginate()` em Collection

- **Arquivo:** `tests/Feature/PaginationTest.php`
- **Teste:** `test_no_controller_paginates_an_already_loaded_collection`
- **Varre:** `app/Http/Controllers/*.php`
- **Detecta:** regex `->(all|get)\(\)\s*->paginate\(`

### 3. `env()` fora de config

- **Arquivo:** `tests/Feature/ConfigAccessTest.php`
- **Teste:** `test_no_application_code_calls_env_directly`
- **Varre:** todo `app/`, recursivo
- **Detecta:** chamadas reais a `env()`
- **Nota:** usa `token_get_all()` em vez de regex. A primeira versão usava regex e deu **falso positivo no próprio comentário** que mencionava `env()`; a versão por tokens ignora comentários e strings.

---

## 6. Decisões de produto tomadas na sessão

Duas decisões foram apresentadas ao usuário e aguardaram validação explícita antes de qualquer código ser escrito.

### Decisão 1 — Item J: `granted_by` referencia `users.id`

**A pergunta:** o código está errado (deveria gravar `admins.id`) ou a FK está mal definida (deveria apontar para `users`)?

**Evidências apresentadas:**

1. O código grava `auth()->user()->id` em **dois lugares independentes** (`AdminService:11` e `AdminsController:71`) — intenção consistente, não descuido pontual
2. A FK divergente é **uma linha só**, com cara de copy-paste da linha de cima (`user_id`)
3. Semanticamente: `user_id` = quem é admin, `granted_by` = quem concedeu. Ambos são pessoas; o par natural é `users`
4. Prova executável do cenário de falha, com os ids deixando de coincidir

**Decisão do usuário:** FK deve referenciar `users.id`; código está correto e não muda.

**Consequência:** correção puramente de schema, migration nova, zero alteração de lógica.

### Decisão 2 — Item K: bloquear troca de CPF

**A pergunta:** qual o comportamento correto quando o CPF muda? Foram apresentadas três opções com trade-offs:

| Opção | Prós | Contras |
|---|---|---|
| 1. Revalidar na troca | Regra única em todo o sistema | Coloca HTTP externo (timeout 60s) num endpoint hoje local; API fora impede atualizar até o nome |
| 2. Resetar status | Update rápido, dado deixa de mentir | Exige fluxo de reverificação inexistente; usuários presos em `Nulo`; não barra CPF cancelado |
| 3. Bloquear a troca | Mínima, sem I/O novo, fecha o buraco | Tira capacidade existente; sem efeito retroativo |

**Recomendação dada:** Opção 3 como correção imediata, Opção 1 como evolução — o buraco é de segurança (barreira do cadastro sendo contornada), e a Opção 1 só fica sólida junto com uma decisão sobre indisponibilidade da API externa, que é discussão maior.

**Decisão do usuário:** Opção 3, bloqueio total, sem exceção para admin. Com a instrução explícita de retornar 422 se o campo vier no payload — para não repetir o bug de descarte silencioso do `$fillable`.

**Ajuste posterior:** após a implementação com `prohibited`, foi sinalizado o efeito colateral de UX (formulário completo reenviado → 422). O usuário optou por `Rule::in([$cpfAtual])`, que aceita o valor idêntico e continua bloqueando qualquer troca real.

---

## 7. Riscos e observações abertas

Nada nesta seção foi implementado.

### 🔴 Alto

**1. Projeto sem controle de versão.** Não há `.git`. Nada desta sessão é reversível, e os marcadores de conflito encontrados no início indicam que houve merge sem histórico preservado. **Recomendação: `git init` antes de qualquer outra coisa.**

**2. `AdminService::prepareAdmin()` insere sem passar por validação.** É chamado diretamente pelo controller depois do Form Request, então a validação do `AdminStoreRequest` não o cobre se ele for invocado de outro lugar. Hoje o índice único é a garantia real de integridade, não a mensagem de erro. Mencionado no ajuste do item G, deixado fora do escopo.

**3. O `.env` contém o token real da API de CPF** e o projeto não tem git. Quando for inicializado, confirmar que `Backend/.env` está coberto pelo `.gitignore` antes do primeiro commit.

### 🟡 Médio

**4. `AdminSeeder` promove sem checar duplicata.** Com o índice único agora aplicado, rodar `db:seed --class=AdminSeeder` num banco que já tenha o `ROOT` vai falhar com violação de unicidade em vez de ser idempotente.

**5. `UserController::store()` não tem teste do caminho de e-mail.** `sendEmailVerificationNotification()` é chamado mas não há cobertura de que a notificação sai.

**6. `EmailVerificationController` sem cobertura.** A rota `/email/verify/{id}/{hash}` usa `EmailVerificationRequest`, e o model `User` tem `implements MustVerifyEmail` **comentado** (`User.php:13`). Não foi investigado se isso afeta o fluxo.

**7. Onze controllers são stubs vazios do scaffolding** (`Cities`, `Tags`, `Services`, `Reviews`, `Reports`, `Medias`, `Favorites`, `Contacts`, `UserPreferences`, `AdvertisementTags`) e não estão roteados. `AdvertisementsController` tem implementação real mas **também não está roteado** — `GET /api/advertisements` retorna 404.

**8. `'coordinates' => 'point'` em `Property::casts()`** não é um cast nativo do Laravel. Não foi exercitado por nenhum teste (a tabela está vazia) e pode falhar quando houver dados.

### 🟢 Baixo

**9. Item K sem efeito retroativo.** Se algum usuário trocou de CPF antes da correção, o `document_status` dele continua descrevendo o documento anterior. Não houve auditoria dos dados existentes.

**10. `UserUpdateRequest` permite alterar `email` sem reverificação**, apesar de o model ter `email_verified_at`.

**11. `phone_number` e `cpf` foram adicionados ao `$fillable`**, mas `document_status`, `document_verified_on` e `email_verified_at` deliberadamente não. Se alguém tentar atualizá-los por mass assignment no futuro, vão ser descartados em silêncio — o mesmo modo de falha que foi corrigido. Não há proteção contra isso, apenas a escolha de escopo.

**12. Cobertura concentrada.** Os 67 testes cobrem `users`, `admins`, `auth`, `properties` (parcial) e `config`. O sistema tem 15+ controllers.

---

## Apêndice — Como reproduzir o estado atual

```bash
cd Backend
composer setup          # agora cria o sqlite antes do migrate
php artisan db:seed --class=AdminSeeder   # ROOT primeiro
php artisan db:seed                       # Test User depois
php artisan test        # 67 passed (175 assertions)
```

Credenciais de dev: `admin@admin.com` / `Admin/1977` (admin) e `test@example.com` / `password` (comum).
