# Integração de autenticação — registro de mudanças

Documento que descreve o que foi alterado para o login sair do estado de protótipo
(formulário com `setTimeout`) e passar a autenticar de verdade contra a API Laravel.

- **Frontend:** React 18 + Vite, na raiz do repositório (`src/`)
- **Backend:** Laravel 12 + Sanctum, em `Ximoveis-tcc-main/`
- **Estratégia de autenticação:** token Bearer (Sanctum *API token*), não sessão por cookie

---

## 1. Diagnóstico: por que o login não funcionava

Eram dois problemas independentes — corrigir só um não resolveria.

| # | Onde | Problema | Efeito |
|---|------|----------|--------|
| 1 | `UserLoginRequest` | Regra `confirmed` na senha exigia `password_confirmation` | **Todo** login retornava 422 antes de chegar ao controller |
| 2 | `AuthController` | "Usuário não encontrado" e "credenciais inválidas" retornavam **200 OK** | O frontend não conseguia distinguir sucesso de falha |
| 3 | `AuthController` | `createToken('auth_token')` sem o 2º argumento | Sanctum criava o token com abilities `['*']` → `tokenCan('admin_token')` era `true` para **qualquer** usuário |
| 4 | `AuthController` | Middleware `abilities:` (exige todas) | Usuário comum não conseguiria fazer logout |
| 5 | `routes/api.php` | Rota de logout inexistente | O método `logout()` era inalcançável |
| 6 | `UserController::store` | `sendEmailVerificationNotification()` sem a rota `verification.verify` registrada | Cadastro gravava o usuário e devolvia **500** |
| 7 | `UserController` | `'ability:auth_token, admin_token'` (espaço após a vírgula) | A ability virava `" admin_token"` e nunca casava |
| 8 | `src/` (todo o frontend) | Nenhuma chamada HTTP, nenhum estado de sessão | O login era um `setTimeout` de 1,2 s |
| 9 | `RegisterModal` | CPF enviado mascarado; sem `phone_number`; sem `password_confirmation` | Cadastro impossível (422) |

---

## 2. Mudanças no backend (`Ximoveis-tcc-main/`)

### 2.1 Novo — `app/Services/AuthTokenService.php`

Classe extraída para concentrar a emissão de tokens, que antes estava duplicada
entre login e cadastro (e era a origem do problema #3).

```php
public const AUTH_ABILITY = 'auth_token';
public const ADMIN_ABILITY = 'admin_token';

public function issueFor(User $user): array   // access_token, admin_token, token_type
```

O nome da ability virou constante: o valor aparecia como string literal em quatro
lugares diferentes (`createToken`, dois middlewares e `tokenCan`), e foi exatamente
por isso que o espaço extra em `'ability:auth_token, admin_token'` passou despercebido.

### 2.2 `app/Http/Requests/UserLoginRequest.php`

```diff
- 'email'    => ['sometimes', 'email', 'max:254'],
- 'password' => ['required', 'confirmed', 'string'],
- 'cpf'      => ['sometimes', 'string', 'max:11', 'min:11'],
+ 'email'    => ['required_without:cpf', 'email', 'max:254'],
+ 'cpf'      => ['required_without:email', 'string', 'size:11'],
+ 'password' => ['required', 'string'],
```

- `confirmed` removida — é regra de cadastro, não de login.
- `sometimes` → `required_without`: a validação passa a garantir que ao menos um
  identificador veio, regra que antes estava escrita à mão dentro do controller.
- `max:11 + min:11` → `size:11`, que expressa a mesma coisa em uma regra só.
- Adicionado `prepareForValidation()` para normalizar o CPF (remove pontos e traço).

### 2.3 `app/Http/Controllers/AuthController.php`

- `login()` deixou de ser `static` (era chamado de dentro do `UserController`, o que
  acoplava os dois controllers) e passou a receber `AuthTokenService` por injeção.
- Usuário inexistente e senha errada agora produzem **a mesma** resposta `401`.
  Respostas distintas permitiriam descobrir quais e-mails estão cadastrados.
- Middleware corrigido de `abilities:` para `ability:` — o primeiro exige **todas**
  as abilities listadas, o segundo exige **qualquer uma**.
- A resposta passou a incluir o objeto `user`, que o frontend precisa para exibir o
  nome no header sem uma segunda requisição.
- Removidos `$user->update()` sem argumentos (não fazia nada) e a busca em duas
  etapas `->get()->first()` (substituída por `->first()`, que é uma consulta só).

### 2.4 `app/Http/Controllers/UserController.php`

- `store()` não chama mais `AuthController::login()`; usa o `AuthTokenService`.
- Removida a chamada a `sendEmailVerificationNotification()`. A notificação monta a
  URL com `route('verification.verify')`, rota que não existe — `routes/web.php` está
  vazio. Ver a pendência em §5.
- `store()` retorna **201 Created** em vez de 200.
- Middleware com a ability corrigida (sem o espaço).
- `isAdminOrOwner()` reescrito como uma expressão booleana direta.
- Removidos `create()` e `edit()`, vazios e não roteados por `apiResource`.

### 2.5 `app/Http/Requests/UserStoreRequest.php`

- `cpf` com `size:11` e `prepareForValidation()` removendo a máscara de CPF e telefone.
  Sem isso, `unique:users,cpf` compararia `"111.222.333-44"` com `"11122233344"` e
  aceitaria o mesmo CPF duas vezes.
- Adicionado `min:8` na senha, alinhando o backend à validação que a tela já fazia.

### 2.6 `routes/api.php`

```php
Route::post('users/login',  [AuthController::class, 'login']);
Route::post('users/logout', [AuthController::class, 'logout']);   // não existia
Route::apiResource('users', UserController::class);
```

As rotas nomeadas vêm antes do `apiResource` para que `login` nunca seja interpretado
como um `{user}`.

---

## 3. Mudanças no frontend (`src/`)

### 3.1 Novos arquivos

| Arquivo | Responsabilidade |
|---|---|
| `src/services/api.js` | `fetch` + tratamento de erro; exporta `ApiError` |
| `src/services/authService.js` | Os três endpoints de auth; traduz camelCase ↔ snake_case |
| `src/context/AuthContext.jsx` | Estado da sessão; expõe `signIn`, `signUp`, `signOut` |
| `src/context/authStorage.js` | Leitura/escrita da sessão no `localStorage` |
| `src/components/Modal/FormAlert.jsx` | Exibe o erro geral do formulário |

A separação segue a mesma ideia em três níveis: `api.js` conhece HTTP e nada de
negócio; `authService.js` conhece os endpoints e o formato do backend; o contexto
conhece o estado da aplicação. Um componente de tela não conhece nenhum dos três
diretamente — fala apenas com `useAuth()`.

**Tratamento de erro.** `api.js` converte toda falha em um `ApiError` com uma
`message` legível e `fieldErrors` já achatado (o Laravel devolve
`{ campo: [msg1, msg2] }`; o formulário mostra uma mensagem por campo). Falha de rede
vira `ApiError` com `status: 0` e mensagem própria, em vez do `TypeError: Failed to
fetch` cru do navegador.

### 3.2 Arquivos alterados

- **`src/main.jsx`** — aplicação envolvida em `<AuthProvider>`.
- **`src/components/Modal/LoginModal.jsx`** — `handleSubmit` virou `async` e chama
  `signIn()`; erros da API alimentam o `FormAlert` e os campos; o modal fecha sozinho
  no sucesso. A validação de formulário saiu para uma função pura `validate()`.
- **`src/components/Modal/RegisterModal.jsx`** — mesmo tratamento, mais: campo
  **Telefone** (obrigatório no backend), envio de `password_confirmation`, CPF e
  telefone enviados só com dígitos, e um mapa `API_FIELD_TO_FORM_FIELD` que traduz
  `phone_number` → `phoneNumber` ao exibir erros do servidor.
- **`src/components/Header/Header.jsx`** — extraído o componente `AuthActions`, que
  mostra "Olá, {nome} / Sair" quando há sessão e os botões de entrar/cadastrar quando
  não há. Antes o par de botões estava duplicado entre desktop e mobile.
- **`src/utils/masks.js`** — adicionados `maskPhone()` e `onlyDigits()`.
- **`vite.config.js`** — proxy de `/api` para `http://127.0.0.1:8000`.
- **`.env.example`** (novo) — documenta `VITE_API_URL`.

**Sobre o proxy:** em desenvolvimento o navegador enxerga API e frontend na mesma
origem, então não há CORS envolvido. Em produção basta preencher `VITE_API_URL`; como
a autenticação é por header `Authorization`, o CORS padrão do Laravel 12
(`HandleCors`, `paths: ['api/*']`) já atende, sem precisar de `sanctum/csrf-cookie`
nem de domínios *stateful*.

---

## 4. Como rodar

### Backend

```bash
cd Ximoveis-tcc-main
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # .env já vem com DB_CONNECTION=sqlite
php artisan migrate
php artisan serve                   # http://127.0.0.1:8000
```

### Frontend

```bash
npm install
npm run dev                         # http://localhost:5173
```

### Verificação rápida via curl

```bash
# cadastro
curl -X POST http://127.0.0.1:8000/api/users \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"name":"Maria Silva","email":"maria@teste.com","cpf":"11122233344","phone_number":"11900000000","password":"senha12345","password_confirmation":"senha12345"}'

# login
curl -X POST http://127.0.0.1:8000/api/users/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"maria@teste.com","password":"senha12345"}'
```

> O CPF do exemplo não passa na validação de dígito verificador do **frontend**
> (`isValidCPF`), que é mais rigorosa que a do backend. Pelo formulário, use um CPF
> válido.

### Contrato dos endpoints

| Método | Rota | Auth | Resposta |
|---|---|---|---|
| `POST` | `/api/users` | — | `201` `{ message, user, access_token, admin_token, token_type }` |
| `POST` | `/api/users/login` | — | `200` mesmo formato · `401` `{ message }` · `422` `{ message, errors }` |
| `POST` | `/api/users/logout` | Bearer | `200` `{ message }` |

---

## 5. Pendências conhecidas

> Situação após a rodada 2 (§7): os itens **3**, **5** e **6** foram resolvidos.
> A lista completa e atualizada está em [`docs/autenticacao.md`](docs/autenticacao.md) §12.

1. **Verificação de e-mail desativada.** Para reativar, registre as rotas em
   `routes/web.php` (`Auth::routes(['verify' => true])`, do `laravel/ui`, que já está
   no `composer.json`), faça `User` implementar `MustVerifyEmail` e só então volte a
   chamar `sendEmailVerificationNotification()` — de preferência via evento
   `Registered`, para que uma falha no envio não derrube o cadastro.
2. **"Esqueceu a senha?"** continua sendo um `href="#"`; não há endpoint de reset.
3. **Login por CPF** é suportado pela API, mas a tela só oferece e-mail.
4. **Expiração de token.** `config/sanctum.php` está com `'expiration' => null`
   (token sem validade). Se isso mudar, o frontend precisará tratar `401` em respostas
   de rotas protegidas e limpar a sessão automaticamente.
5. **Sem testes automatizados** para o fluxo — só existem os arquivos de exemplo em
   `tests/`.
6. **Não foi possível executar `npm run build` nem `php artisan`** neste ambiente:
   Node e PHP não estão instalados na máquina. As alterações foram revisadas
   manualmente, mas ainda não passaram por uma execução real.

---

## 6. Padrão de comentários adotado

Os comentários seguem as diretrizes de *Código Limpo* (Robert C. Martin, cap. 4):

- **Comentário explica o "porquê", nunca o "o quê".** O código já diz o que faz.
  Comentários como `// buscar o usuário pelo cpf ou pelo email`, que existiam antes,
  foram substituídos pelo método `findByCredentials()` — nome que dispensa a nota.
- *"Não comente código ruim — reescreva-o."* Boa parte dos comentários antigos sumiu
  porque o trecho comentado virou uma função com nome descritivo.
- Os comentários que ficaram são dos tipos que o livro considera legítimos:
  **explicação de intenção** (por que a resposta de erro é idêntica nos dois casos de
  falha) e **advertência sobre consequências** (por que a ability precisa ser passada
  explicitamente no `createToken`, por que o espaço na string do middleware quebra a
  verificação).
- **Nenhum código comentado.** O livro é categórico: sistemas de controle de versão
  existem para isso.
- Sem cabeçalhos de autoria, changelogs em comentário ou ruído tipo
  `// construtor`.

---

## 7. Rodada 2 — correções do relatório de testes (26/07/2026)

Origem: *Relatório de testes — Login e Cadastro*, 12 defeitos. A referência
completa do fluxo final está em [`docs/autenticacao.md`](docs/autenticacao.md).

### 7.1 Backend

| Arquivo | Mudança |
|---|---|
| `app/Rules/Cpf.php` *(novo)* | Regra de validação com dígitos verificadores. `size:11` sozinha aceitava `00000000000` e CPFs com DV errado (R05) |
| `app/Providers/AppServiceProvider.php` | Limitadores `api` (60/min) e `login` (5/min por conta, 20/min por IP). O Laravel 11+ não aplica `throttle` por padrão (R04) |
| `bootstrap/app.php` | `throttleApi()` no grupo de API; `shouldRenderJsonWhen` para que `api/*` responda JSON mesmo sem o header `Accept` (R04, R09) |
| `routes/api.php` | `throttle:login` na rota de login; `{user}` restrito a `[0-9]+`, o que faz `GET /users/login` responder `405` em vez de `401` (R04, R10) |
| `app/Http/Requests/UserLoginRequest.php` | E-mail normalizado (trim + minúsculas) em `prepareForValidation()` (R02) |
| `app/Http/Requests/UserStoreRequest.php` | E-mail normalizado; `min:3` no nome; `digits_between:10,11` no telefone; regra `Cpf` (R03, R05, R07) |
| `database/migrations/2026_07_25_120000_normalize_user_emails_to_lowercase.php` *(nova)* | Alinha as linhas gravadas antes da normalização. Aborta com mensagem descritiva se houver contas que só diferem pela caixa — qual preservar é decisão de negócio (R03) |

### 7.2 Frontend

| Arquivo | Mudança |
|---|---|
| `src/utils/masks.js` | `maskPhone()` decide o ponto do hífen pela quantidade de dígitos; fixo saía como `(11) 33334-444` (R06) |
| `src/utils/validators.js` | `isValidPassword()` recusa senha só de espaços, alinhando ao `required` do Laravel; novos `normalizeEmail()` e `looksLikeCPF()` (R07, R12) |
| `src/services/api.js` | Mensagem em português para `429`; `import.meta.env?.` para o módulo poder ser importado fora do Vite, nos testes |
| `src/services/authService.js` | `login()` recebe um identificador e decide entre `email` e `cpf`; novo `fetchUser()` para revalidar a sessão (R08, R12) |
| `src/context/AuthContext.jsx` | `useEffect` confere o token no boot. Encerra a sessão **só** em `401`: API fora do ar não pode deslogar quem tem credencial válida (R08) |
| `src/components/Modal/LoginModal.jsx` | Campo único “E-mail ou CPF”; erros de `email`/`cpf` do servidor caem no mesmo campo; envio duplicado bloqueado (R12) |
| `src/components/Modal/RegisterModal.jsx` | Mensagem própria para senha em branco; envio duplicado bloqueado (R07) |

### 7.3 Testes e ferramentas

| Arquivo | Conteúdo |
|---|---|
| `tests/Feature/Auth/RegistrationTest.php` *(novo)* | 20 testes de cadastro |
| `tests/Feature/Auth/LoginTest.php` *(novo)* | 19 testes de login, sessão e contrato HTTP |
| `tests/Unit/Rules/CpfTest.php` *(novo)* | 4 métodos, 16 casos com *data provider* |
| `tests/Feature/ExampleTest.php` | O teste do scaffold exigia `200` em `/`, mas este backend não serve páginas. Passou a verificar o health check `/up`, que é o contrato real declarado em `bootstrap/app.php` |
| `tests/*.test.mjs` *(novos)* | 40 testes do frontend com o runner nativo do Node, sem dependência nova |
| `tests/resolver.mjs` *(novo)* | Hook que completa a extensão dos imports durante os testes. O código importa como o Vite resolve (`./api`); o Node exige a extensão. Evita alterar o estilo de import da aplicação |
| `package.json` | Script `test` |
| `.eslintrc.cjs` *(novo)* | O script `lint` já existia, mas sem configuração o ESLint abortava |

### 7.4 O que não foi alterado

- **Proxy do Vite (R01).** A configuração já estava correta; o servidor de
  desenvolvimento em execução é que era anterior a ela. Documentado o passo de
  reiniciar o `npm run dev`.
- **Token no `localStorage` (R11).** Risco aceito e documentado. Trocar por cookie
  `httpOnly` mudaria o desenho da autenticação inteira — CSRF, domínios
  *stateful*, `api.js`, `AuthContext` e controllers.
- **`UserUpdateRequest`.** Tem defeitos conhecidos, mas não faz parte do fluxo de
  login e cadastro. Registrado em `docs/autenticacao.md` §12.
