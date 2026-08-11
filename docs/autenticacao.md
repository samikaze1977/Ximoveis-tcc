# Autenticação — login e cadastro

Referência técnica e funcional do fluxo de entrada do ImóvelHub, atualizada após
as correções do *Relatório de testes — Login e Cadastro*.

- **Frontend:** React 18 + Vite, em `src/`
- **Backend:** Laravel 12 + Sanctum, em `backend/Ximoveis-tcc-main/`
- **Estratégia:** token Bearer (Sanctum *API token*), sem sessão por cookie

Para o histórico das mudanças anteriores, veja [`MUDANCAS-AUTENTICACAO.md`](../MUDANCAS-AUTENTICACAO.md).

---

## 1. Visão geral

```
Navegador                    Vite (dev)              Laravel
─────────                    ──────────              ───────
LoginModal
RegisterModal
    │  useAuth()
    ▼
AuthContext ──► authService ──► api.js ──► /api/* ──► proxy ──► 127.0.0.1:8000
    │                                                              │
    │                                                    UserLoginRequest
    ▼                                                    UserStoreRequest
authStorage                                                        │
(localStorage)                                            AuthController
                                                          UserController
                                                                   │
                                                          AuthTokenService
                                                                   ▼
                                                       personal_access_tokens
```

A separação tem três níveis, e nenhum componente de tela conhece mais de um:

| Camada | Arquivo | O que sabe |
|---|---|---|
| HTTP | `src/services/api.js` | `fetch`, cabeçalhos, tradução de erro. Nada de negócio |
| Endpoints | `src/services/authService.js` | Rotas da API e o formato snake_case do Laravel |
| Estado | `src/context/AuthContext.jsx` | Sessão da aplicação; expõe `signIn`, `signUp`, `signOut` |
| Persistência | `src/context/authStorage.js` | Leitura e escrita no `localStorage` |

A tela fala apenas com `useAuth()`.

---

## 2. Passo a passo do login

1. O usuário abre o modal pelo botão **Entrar** do header.
2. Preenche **um único campo**, que aceita e-mail ou CPF, e a senha.
3. `LoginModal.validate()` roda no navegador:
   - campo vazio → “Informe seu e-mail ou CPF.”;
   - se `looksLikeCPF()` (onze dígitos e sem `@`) → valida os dígitos verificadores;
   - caso contrário → valida o formato de e-mail.
4. Com o formulário válido, `signIn({ identifier, password })` é chamado. O botão
   fica desabilitado e exibe “Entrando...”; um segundo envio é ignorado enquanto
   a requisição está em curso.
5. `authService.login()` decide o campo que a API recebe:
   - CPF → `{ cpf: <só dígitos>, password }`
   - e-mail → `{ email: <minúsculo, sem espaços>, password }`

   Os dois nunca são enviados juntos.
6. `POST /api/users/login`. O `UserLoginRequest` normaliza de novo no servidor —
   a validação do navegador é conveniência, a do servidor é a que vale.
7. `AuthController::login()` busca por CPF ou e-mail e compara a senha com
   `Hash::check()`. Usuário inexistente e senha errada produzem **a mesma**
   resposta `401`, para que a API não sirva para descobrir e-mails cadastrados.
8. Com sucesso, `AuthTokenService::issueFor()` emite os tokens e a resposta traz
   `user`, `access_token`, `admin_token` e `token_type`.
9. `AuthContext.startSession()` guarda a sessão em memória e no `localStorage`.
   O header passa a exibir “Olá, {primeiro nome}” e o modal fecha sozinho.

### Ao recarregar a página

`AuthProvider` lê a sessão do `localStorage` no primeiro render e, em seguida,
confere o token com `GET /api/users/{id}`:

- **200** → a sessão continua, e os dados do usuário são atualizados com a
  resposta do servidor;
- **401** → o token foi revogado ou expirou; a sessão é apagada da memória e do
  `localStorage`;
- **403** → o token não corresponde ao usuário guardado na sessão. Uma sessão de
  dono válido nunca chega a esse estado, então ela também é apagada; tratá-lo
  como falha comum deixaria a sessão presa, sem nunca se recuperar;
- **falha de rede** → a sessão é mantida. API fora do ar não deve deslogar quem
  tem credencial válida.

A sessão lida do `localStorage` também é conferida antes de chegar ao render:
`readSession()` descarta o que não tiver `accessToken` e um `user` com `id`. Um
JSON válido em formato inesperado deixava `isAuthenticated` verdadeiro com
`user` nulo, e o cabeçalho derrubava a página inteira ao ler o nome — o efeito
que encerraria a sessão só roda depois desse render.

### Logout

`signOut()` chama `POST /api/users/logout`, que apaga o token atual em
`personal_access_tokens`. A sessão local é limpa **mesmo se a chamada falhar**:
um token que o servidor não conseguiu revogar ainda assim não deve seguir no
navegador.

---

## 3. Passo a passo do cadastro

1. O usuário abre o modal pelo botão **Cadastre-se**.
2. Preenche nome, CPF, e-mail, telefone, senha e confirmação. CPF e telefone são
   mascarados enquanto digita (`maskCPF`, `maskPhone`); o telefone distingue
   celular de fixo pela quantidade de dígitos.
3. `RegisterModal.validate()` confere tudo no navegador antes de enviar.
4. `signUp()` envia com CPF e telefone **sem máscara** e o e-mail normalizado.
   `passwordConfirmation` vira `password_confirmation`.
5. `POST /api/users`. O `UserStoreRequest` revalida e normaliza no servidor.
6. `UserController::store()` grava o usuário com a senha em hash bcrypt
   (`Hash::make`) e já emite os tokens — o frontend não precisa de uma segunda
   ida ao servidor para autenticar quem acabou de se cadastrar.
7. Resposta **201** no mesmo formato do login; a sessão começa na hora.

Campos extras enviados pelo cliente (`is_admin`, `id`, `document_status`) são
ignorados: o controller atribui as colunas explicitamente, uma a uma.

---

## 4. Regras de validação

As duas colunas coincidem de propósito. Onde o navegador é mais rigoroso, isso
está anotado.

| Campo | Frontend | Backend | Observação |
|---|---|---|---|
| `name` | mínimo 3 caracteres, sem contar espaços | `required, string, min:3, max:100` | — |
| `email` | formato `algo@algo.dominio` | `required, email, max:254, unique:users,email` | Gravado e comparado em minúsculas |
| `cpf` | 11 dígitos, não repetidos, dígitos verificadores conferidos | `bail, required, string, size:11, App\Rules\Cpf, unique:users,cpf` | Máscara removida antes de validar |
| `phone_number` | mínimo 10 dígitos | `bail, required, string, digits_between:10,11, unique:users,phone_number` | Máscara removida antes de validar |
| `password` | entre 8 caracteres e 72 bytes, e não pode ser só espaços | `required, confirmed, string, min:8`, máximo de 72 bytes | O `required` do Laravel já recusa só-espaços |

O `bail` em `cpf` e `phone_number` existe por um motivo concreto: `digits_between`
mede o tamanho convertendo o valor para texto. Um cliente que enviasse uma lista
nesses campos derrubava a requisição com `500` antes de a regra `string`
responder `422`.

O teto de **72 bytes** na senha é o limite do bcrypt. Sem ele, uma senha maior
era aceita e cortada em silêncio: o excedente nunca entrava no hash, e os 72
primeiros bytes passavam a autenticar sozinhos. A conta é em bytes porque é o
byte que o bcrypt corta — uma letra acentuada ocupa dois. O navegador aplica o
mesmo limite em `validators.isPasswordTooLong()`.
| `password_confirmation` | igual a `password` | regra `confirmed` | — |

No **login**, `email` e `cpf` usam `required_without` um do outro: a validação
garante que ao menos um identificador chegou.

### Normalização aplicada antes de validar

| Entrada | Vira | Onde |
|---|---|---|
| `529.982.247-25` | `52998224725` | `UserStoreRequest`, `UserLoginRequest`, `authService` |
| `(11) 98888-7777` | `11988887777` | `UserStoreRequest`, `RegisterModal` |
| `  Maria@Example.COM  ` | `maria@example.com` | `UserStoreRequest`, `UserLoginRequest`, `validators.normalizeEmail` |

Normalizar o e-mail antes do `unique` é o que impede duas contas que só diferem
pela caixa — em SQLite a comparação é sensível a maiúsculas, em MySQL com
`utf8mb4_unicode_ci` não é, e o comportamento não pode depender do banco.

---

## 5. Sessão, tokens e cookies

- **Não há cookie de sessão nem CSRF.** A autenticação é por header
  `Authorization: Bearer <token>`, então o `sanctum/csrf-cookie` e os domínios
  *stateful* não entram na configuração.
- **Dois tokens.** `access_token` tem a ability `auth_token`; `admin_token` só é
  emitido para quem tem registro em `admins`, e vem `null` para os demais. A
  ability precisa ser passada explicitamente no `createToken` — sem o segundo
  argumento o Sanctum cria o token com `['*']` e qualquer usuário passaria em
  `tokenCan('admin_token')`.
- **Armazenamento.** A sessão fica em `localStorage`, na chave
  `imovelhub.session`, como JSON com `user`, `accessToken` e `adminToken`.
- **Expiração.** `config/sanctum.php` está com `'expiration' => null`: o token não
  expira por tempo, só por logout. Se isso mudar, a revalidação do boot já trata
  o `401` e encerra a sessão sozinha.
- **Revogação.** `POST /api/users/logout` apaga a linha em
  `personal_access_tokens`. O token deixa de valer imediatamente.

---

## 6. Endpoints

| Método | Rota | Auth | Limite | Resposta de sucesso |
|---|---|---|---|---|
| `POST` | `/api/users` | — | `throttle:register` + `throttle:api` | `201` `{ message, user, access_token, admin_token, token_type }` |
| `POST` | `/api/users/login` | — | `throttle:login` + `throttle:api` | `200`, mesmo formato |
| `POST` | `/api/users/logout` | Bearer | `throttle:api` | `200` `{ message }` |
| `GET` | `/api/users/{id}` | Bearer | `throttle:api` | `200` com o usuário (dono ou admin) |

O parâmetro `{user}` do `apiResource` é restrito a `[0-9]+`. Sem isso,
`GET /api/users/login` cairia no `show()` com o id `"login"`. O `store` é
declarado fora do `apiResource` — e o recurso o exclui com `->except('store')` —
para receber o limitador próprio de cadastro.

### Limitadores (`AppServiceProvider::configureRateLimiting`)

| Nome | Regra | Chave |
|---|---|---|
| `api` | 60 por minuto | id do usuário autenticado, ou IP |
| `login` | 5 por minuto **e** 20 por minuto | `LoginThrottleKey` + IP; e IP sozinho |
| `register` | 10 por minuto | IP |

O limite por conta trava a força bruta contra um alvo conhecido; o limite por IP
impede varrer muitas contas do mesmo lugar.

**A chave do `login` não pode ser o texto digitado.** O limitador roda como
middleware, antes de o `UserLoginRequest` normalizar a entrada, então
`529.982.247-25` e `52998224725` — o mesmo CPF — abriam contadores diferentes. E
como e-mail e CPF são dois nomes para a mesma conta, bloquear pelo e-mail
deixava o CPF livre. `App\Services\LoginThrottleKey` repete a normalização e
resolve a conta existente para `user:<id>`, de modo que todos os identificadores
de um mesmo usuário compartilhem um contador só. Quem não existe é contado pelo
identificador normalizado, para a rota não virar um verificador gratuito de
e-mails.

**O `register` existe porque o cadastro confirma quem tem conta.** O login
devolve o mesmo `401` para conta inexistente e senha errada justamente para não
servir de lista de e-mails, mas o cadastro precisa dizer "este e-mail já está
cadastrado" para o formulário funcionar — e com isso confirma e-mail, CPF e
telefone alheios. Sob o limite geral de 60/min a varredura saía de graça. Veja a
ressalva em §12.

### Serviços do frontend

| Função | Arquivo | Chama |
|---|---|---|
| `login({ identifier, password })` | `services/authService.js` | `POST /users/login` |
| `register({ ... })` | `services/authService.js` | `POST /users` |
| `logout(token)` | `services/authService.js` | `POST /users/logout` |
| `fetchUser(id, token)` | `services/authService.js` | `GET /users/{id}` |

---

## 7. Respostas e estados de erro

| Status | Quando | Corpo | O que a tela mostra |
|---|---|---|---|
| `200` / `201` | Sucesso | `{ message, user, access_token, ... }` | Modal fecha, header mostra o nome |
| `401` | Senha errada **ou** conta inexistente | `{ message: "Credenciais inválidas" }` | Alerta no topo do formulário |
| `403` | Token sem permissão para o recurso | `{ message: "Acesso negado" }` | Na revalidação do boot, encerra a sessão |
| `405` | Verbo errado na rota | `{ message }` | — |
| `422` | Falha de validação | `{ message, errors: { campo: [msgs] } }` | Uma mensagem por campo |
| `429` | Limite de tentativas | `{ message: "Too Many Attempts." }` | “Muitas tentativas seguidas. Aguarde um minuto...” |
| `500` | Erro no servidor | JSON ou HTML | “Ocorreu um erro inesperado. Tente novamente.” |
| — | API fora do ar | — | “Não foi possível conectar ao servidor...” |

Detalhes que importam:

- **Toda resposta sob `/api/*` é JSON**, mesmo sem o header
  `Accept: application/json` (`shouldRenderJsonWhen` em `bootstrap/app.php`).
  Antes, uma falha de validação sem esse header virava um `302`.
- `api.js` achata `errors` de `{ campo: [msg1, msg2] }` para `{ campo: msg1 }`,
  porque o formulário exibe uma mensagem por campo.
- A mensagem do `429` é traduzida no cliente; o Laravel responde em inglês.
- Os nomes de campo do servidor são traduzidos para os do formulário:
  `phone_number` → `phoneNumber`, `password_confirmation` → `confirmPassword`, e
  no login `email`/`cpf` → `identifier`.

### Estados da interface

| Estado | Login | Cadastro |
|---|---|---|
| Carregando | Botão desabilitado, “Entrando...” | Botão desabilitado, “Cadastrando...” |
| Envio duplicado | Ignorado enquanto `isSubmitting` | Ignorado enquanto `isSubmitting` |
| Erro de campo | Abaixo do campo, com `role="alert"` e `aria-invalid` | Idem |
| Erro geral | `FormAlert` no topo do formulário | Idem |
| Sucesso | Modal fecha; header atualiza | Modal fecha; usuário já autenticado |

---

## 8. Variáveis de ambiente

Apenas os nomes; os valores ficam nos arquivos `.env`, que não vão para o
repositório.

**Frontend** (`.env`, veja `.env.example`)

| Nome | Uso |
|---|---|
| `VITE_API_URL` | Base da API. Vazio em desenvolvimento para usar o proxy do Vite |

**Backend** (`backend/Ximoveis-tcc-main/.env`)

| Nome | Uso |
|---|---|
| `APP_KEY` | Chave da aplicação; obrigatória |
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | Ambiente e exibição de erros |
| `DB_CONNECTION`, `DB_DATABASE` | Banco. O padrão é SQLite em `database/database.sqlite` |
| `CACHE_STORE` | **Onde os contadores de rate limit ficam.** Precisa de um driver funcional para o limite de login valer |
| `SESSION_DRIVER`, `SESSION_LIFETIME` | Não usados pela API por token; ficam para o Laravel |
| `BCRYPT_ROUNDS` | Custo do hash da senha |

> Nunca registre valores de `APP_KEY`, senhas ou tokens em log, commit ou
> documentação.

---

## 9. Executar e testar localmente

### Backend

```bash
cd backend/Ximoveis-tcc-main
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve                  # http://127.0.0.1:8000
```

### Frontend

```bash
npm install
npm run dev                        # http://localhost:5173
```

> **Reinicie o `npm run dev` depois de alterar `vite.config.js`.** O proxy `/api`
> é lido só na inicialização; um servidor iniciado antes da configuração responde
> `404` em todas as chamadas da API e o login não funciona.

### Comandos de verificação

| Comando | Onde | O que faz |
|---|---|---|
| `php artisan test` | `backend/Ximoveis-tcc-main/` | 65 testes (PHPUnit, SQLite em memória) |
| `composer test` | `backend/Ximoveis-tcc-main/` | Limpa o cache de config e roda o mesmo |
| `./vendor/bin/pint --test` | `backend/Ximoveis-tcc-main/` | Confere o estilo de código |
| `npm test` | raiz | 46 testes do frontend (runner nativo do Node) |
| `npm run lint` | raiz | ESLint |
| `npm run build` | raiz | Build de produção |

Os testes do backend usam SQLite em memória (`phpunit.xml`) e **não tocam** em
`database/database.sqlite`.

---

## 10. Casos de teste principais

**Cadastro** — `tests/Feature/Auth/RegistrationTest.php`

- CPF com dígito verificador inválido, repetido ou de tamanho errado → `422`
- E-mail já cadastrado, mesmo em caixa diferente → `422`
- E-mail é gravado em minúsculas
- Nome com menos de 3 caracteres → `422`
- Telefone com menos de 10 ou mais de 11 dígitos → `422`; fixo de 10 → `201`
- Senha só de espaços, curta ou com confirmação divergente → `422`
- Senha acima de 72 bytes → `422`; o limite é medido em bytes, não em caracteres
- `phone_number` que não é texto → `422`, não `500`
- O cadastro tem limite próprio: `429` na 11ª tentativa do mesmo IP
- Máscara de CPF e telefone removida antes de gravar
- Senha gravada em hash; hash nunca aparece na resposta
- Campos extras do cliente são ignorados
- Erro de validação é JSON mesmo sem o header `Accept`

**Login** — `tests/Feature/Auth/LoginTest.php`

- E-mail em maiúsculas, com espaços, ou gravado antes da normalização → `200`
- CPF com e sem máscara → `200`
- Senha errada e conta inexistente → o mesmo `401`
- Bloqueio no 6º erro seguido; o bloqueio também barra a senha certa; o bloqueio
  é por conta, não derruba outra conta
- O bloqueio segue a conta entre identificadores: travar pelo e-mail também
  trava pelo CPF, com ou sem máscara
- `email` ou `cpf` que não é texto → `422`, não `500`
- Token emitido não tem poder de administrador
- Logout revoga o token; o token revogado passa a receber `401`
- `GET /api/users/login` → `405`

**Regra de CPF** — `tests/Unit/Rules/CpfTest.php`: 4 CPFs válidos e 10 inválidos,
incluindo o caso em que o resto do cálculo é 10 e o dígito vira 0.

**Frontend** — `tests/*.test.mjs`

- `maskPhone` formata celular e fixo; `maskCPF` progressivo; ida e volta da máscara
- `isValidPassword` recusa só-espaços; `isValidCPF` confere dígitos verificadores
- `looksLikeCPF` separa CPF de e-mail no campo único
- `authService` envia `email` **ou** `cpf`, nunca os dois, e normaliza o e-mail
- `api.js` sempre envia `Accept`, achata `errors`, traduz `429`, trata rede e `500`
- `isPasswordTooLong` mede o limite do bcrypt em bytes
- `authStorage` tolera JSON corrompido e falha de escrita, e descarta sessão sem
  token ou sem usuário em vez de deixá-la chegar ao render

---

## 11. Relatório de testes × correção

| # | Problema | Correção | Onde |
|---|---|---|---|
| R01 | Proxy `/api` respondia 404 | Nenhuma alteração de código: a configuração já estava certa, o servidor de desenvolvimento é que era anterior a ela. Documentado em §9 | — |
| R02 | Login sensível à caixa do e-mail | Normalização em `prepareForValidation()` | `UserLoginRequest.php` |
| R03 | Duas contas com o mesmo e-mail | Normalização no cadastro + migração das linhas existentes | `UserStoreRequest.php`, `2026_07_25_120000_normalize_user_emails_to_lowercase.php` |
| R04 | Login sem limite de tentativas | Limitadores `api` e `login`; `throttleApi()` no grupo de API | `AppServiceProvider.php`, `bootstrap/app.php`, `routes/api.php` |
| R05 | CPF inválido aceito | Regra de validação com dígitos verificadores | `app/Rules/Cpf.php`, `UserStoreRequest.php` |
| R06 | Máscara deformava telefone fixo | Ponto do hífen decidido pela quantidade de dígitos | `src/utils/masks.js` |
| R07 | Validações divergentes | `min:3` no nome, `digits_between:10,11` no telefone; senha só-espaços recusada no navegador | `UserStoreRequest.php`, `src/utils/validators.js`, `RegisterModal.jsx` |
| R08 | Sessão restaurada sem revalidar | `useEffect` confere o token no boot e encerra a sessão só em `401` | `AuthContext.jsx`, `authService.fetchUser()` |
| R09 | `302` em vez de `422` sem `Accept` | `shouldRenderJsonWhen` para `api/*` | `bootstrap/app.php` |
| R10 | `GET /api/users/login` dava `401` | `{user}` restrito a `[0-9]+`; agora responde `405` | `routes/api.php` |
| R11 | Token em texto puro no `localStorage` | Risco aceito e documentado; ver §12 | — |
| R12 | Login por CPF sem interface | Campo único “E-mail ou CPF” | `LoginModal.jsx`, `authService.js`, `validators.looksLikeCPF()` |

### Segunda rodada

| # | Problema | Correção | Onde |
|---|---|---|---|
| R13 | Bloqueio de tentativas travava o identificador digitado, não a conta: bloquear pelo e-mail deixava o CPF livre, e cada máscara de CPF abria um contador novo | Chave resolvida para `user:<id>`, com a mesma normalização do `UserLoginRequest` | `app/Services/LoginThrottleKey.php`, `AppServiceProvider.php` |
| R14 | `POST /users/login` respondia `500` com `email` ou `cpf` em lista: o limitador convertia o valor para texto antes da validação | Valor que não é texto é descartado na montagem da chave | `LoginThrottleKey.php` |
| R15 | `POST /users` respondia `500` com `phone_number` em lista: `digits_between` mede o tamanho convertendo para texto | `bail` em `phone_number` e `cpf`, para a regra `string` responder primeiro | `UserStoreRequest.php` |
| R16 | Senha acima de 72 bytes era cortada em silêncio pelo bcrypt; os 72 primeiros bytes autenticavam sozinhos | Teto de 72 **bytes** no servidor e no navegador | `UserStoreRequest.php`, `validators.js`, `RegisterModal.jsx` |
| R17 | Cadastro permitia varrer e-mails, CPFs e telefones a 60/min, desfazendo o `401` genérico do login | Limitador `register` de 10/min por IP; mitigação, não solução — ver §12 | `AppServiceProvider.php`, `routes/api.php` |
| R18 | Sessão em JSON válido mas de formato inesperado deixava `isAuthenticated` verdadeiro com `user` nulo, e o cabeçalho derrubava a página | `readSession()` confere o formato; `Header` tolera nome ausente | `authStorage.js`, `Header.jsx` |
| R19 | `GET /users/{id}` responde `403` quando o id não é do dono, e o cliente só encerrava a sessão em `401` — a sessão ficava presa | `403` passou a encerrar a sessão na revalidação do boot | `AuthContext.jsx` |

---

## 12. Limitações e pendências

1. **Token no `localStorage` (R11) — risco aceito, não corrigido.** Qualquer XSS
   na página consegue ler o token. A alternativa é cookie `httpOnly` com sessão
   *stateful* do Sanctum, o que troca o desenho da autenticação inteira: passa a
   exigir CSRF, domínios *stateful* e mudança no `api.js`, no `AuthContext` e em
   todos os controllers. Está fora do escopo de uma correção de defeito. A
   revalidação do boot (R08) reduz a janela de um token velho, mas **não**
   protege contra XSS. Decisão a tomar antes de produção.
2. **Verificação de e-mail continua desativada.** `routes/web.php` não registra
   `verification.verify`; o cadastro não envia notificação.
3. **“Esqueceu a senha?” é um `href="#"`.** Não existe endpoint de recuperação.
4. **O limite de tentativas depende do cache.** Com `CACHE_STORE` apontando para
   um driver que não persiste entre processos, o contador não acumula. Em
   produção use `redis`, `database` ou `memcached`.
7. **O cadastro ainda confirma quem tem conta (R17).** O limitador de 10/min por
   IP encarece a varredura, mas não a elimina: quem tem vários IPs continua
   conseguindo checar se um CPF ou telefone pertence a alguém cadastrado.
   Eliminar de vez exige trocar o desenho do cadastro — responder sempre `202` e
   mandar a informação por e-mail, em vez de devolver o erro no campo —, o que
   depende da verificação de e-mail do item 2. Decisão a tomar antes de produção.
8. **O limitador de login agora consulta o banco.** `LoginThrottleKey` faz uma
   busca indexada por CPF ou e-mail a cada tentativa, para descobrir de qual
   conta se trata. É o preço de contar por conta em vez de por texto digitado;
   se algum dia pesar, o caminho é cachear o par identificador → id.
5. **Sem teste automatizado de componente React.** O projeto não tem runner de
   DOM (`@testing-library/react` + `jsdom` não estão instalados). O comportamento
   da interface foi validado por automação de navegador durante esta rodada, mas
   isso **não** ficou no repositório como teste executável. Para fechar a lacuna:
   instalar `vitest`, `jsdom` e `@testing-library/react` e cobrir `LoginModal`,
   `RegisterModal` e `AuthProvider`.
6. **`UserUpdateRequest` continua com defeitos conhecidos**, fora do escopo desta
   rodada porque não fazem parte do fluxo de login e cadastro: `phone_number`
   exige `min:20` (nenhum telefone brasileiro passa), as regras `unique` não
   ignoram o próprio registro, e `cpf`/`phone_number` não estão em `$fillable` —
   a atualização responde `200` sem gravar. Vale abrir um item separado.
