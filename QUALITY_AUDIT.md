# HomeLink — Auditoria de Qualidade (QUALITY_AUDIT)

Data: 2026-10-26 · Escopo: Backend Laravel 12 + Front-end React/Vite (`Ximoveis-tcc-integrado/`) · Estado: **somente auditoria; nenhum código da aplicação foi alterado.**

**Legenda de evidência** (usada em cada achado):
- **[R] Reproduzido** — executado e observado (API, navegador ou medição).
- **[E] Análise estática** — confirmado pela leitura do código, não executado.
- **[H] Hipótese** — plausível, ainda não confirmada.

Severidade: **CRÍTICO** (falha de segurança grave, perda de dados, bloqueio de funcionalidade essencial) · **ALTO** (funcionalidade importante quebrada) · **MÉDIO** (comportamento incorreto com alternativa) · **BAIXO** (melhoria sem impacto relevante).

---

## 1. Resumo executivo

| Item | Resultado |
|---|---|
| Testes automatizados | Backend **416 passam / 3 ignorados**; front-end **197 passam / 0 falham**; lint limpo; build ok |
| Achados | **1 crítico · 9 altos · 18 médios · 17 baixos** (45) |
| Reproduzidos | 1 crítico, **7 de 9 altos** (A07 e A08 são por leitura de código) e a maioria dos médios com rota/ação concreta |
| Pontuação (critérios na seção 9) | **63 / 100** |
| Parecer | **APTO COM RESSALVAS**, condicionado à correção dos itens **C01, A01, A02, A03, A07** antes de qualquer exposição além de uma demonstração controlada |

O núcleo funciona: cadastro/login, CRUD de anúncios com upload validado, favoritos, denúncia, moderação, anúncios de serviço, IA com falha tratada, logout offline e expiração de sessão. A autorização por dono nas rotas atuais (`advertisements`, `users`, `favorites`) resistiu a 20 tentativas de acesso indevido. Os problemas graves estão nas **rotas legadas** (`/properties`, `/admins`), na **moderação** e na **implantação** (imagens novas não servidas, credenciais de seed, debug ligado).

---

## 2. Escopo, ambiente e método

**Ambiente isolado.** Nenhum teste dinâmico tocou o banco de desenvolvimento nem dados reais. Criei um SQLite **novo** no scratchpad, apliquei as migrations nele (aditivo), semeei 3 usuários de teste (dono, outro usuário, admin) e carreguei **5.012 anúncios** com o `MapaCargaSeeder` do projeto. A API (`php -S` na porta 8000) e o Vite rodaram contra esse banco por variáveis de ambiente; os scripts de apoio (`seed.php`, `seed2.php`, `perf.php`, `h.sh`) recusam executar se o banco não estiver no scratchpad. Ao final, `database.sqlite` de desenvolvimento manteve a data de modificação anterior à auditoria e os 6 arquivos que meus uploads gravaram em `storage/app/public` foram removidos (48 antes, 48 depois).

**Não foram feitos:** ataques destrutivos, teste de carga, chamadas a serviços externos em volume (houve 1 consulta ao IBGE pela interface), `npm audit`/`composer audit` (exigem rede), migrations destrutivas, commits.

**Agentes do ECC usados** (todos somente leitura, em paralelo): `ecc:security-reviewer`, `ecc:php-reviewer`, `ecc:react-reviewer`, `ecc:silent-failure-hunter`, `ecc:pr-test-analyzer`. **Ferramenta do plugin ECC:** Chrome DevTools MCP (navegação, snapshots, Lighthouse, trace, emulação de rede/viewport, upload). Nenhum *skill* do ECC foi invocado. Os hooks (GateGuard) ficaram ativos o tempo todo; cada bloqueio foi atendido apresentando os fatos exigidos.

---

## 3. Execução dos testes

| Conjunto | Comando | Aprovados | Reprovados | Ignorados | Tempo | Observação |
|---|---|---|---|---|---|---|
| Backend (unit + feature + regressão) | `php artisan test --compact` (SQLite `:memory:`) | **416** (1.473 asserções) | 0 | **3** | 56 s (19 s sem carga) | 3 ignorados dependem de `RUN_GEMINI_INTEGRATION_TESTS` |
| Front-end (utils/services) | `npm test` (node:test) | **197** | 0 | 0 | 0,45 s | sem teste de componentes |
| Lint | `npm run lint` | 0 problemas | — | — | — | |
| Build | `npm run build` | ok | — | — | 5,2 s | chunk `model-viewer` 1.072 kB (lazy) e `index` 358 kB (112 kB gzip) |
| Estilo PHP | `vendor/bin/pint --test` | — | **128 arquivos fora do padrão** | — | — | herança do projeto (inclui `AuthController`, `UserStoreRequest`…); não normalizado, tarefa separada |
| Análise estática PHP | PHPStan/Larastan | — | — | — | — | **não instalado** (impedimento) |
| E2E automatizado | — | — | — | — | — | **não existe** (impedimento; exigiria dependência nova) |
| API manual (curl, ambiente isolado) | ~120 requisições (IDOR, upload, injeção, CORS, throttle, IA, serviços) | ver seção 6 | | | | |
| Navegador (Chrome DevTools) | login, cadastro de anúncio com upload, edição, exclusão, favoritos, denúncia, moderação admin, logout offline, sessão expirada, foco por teclado | ver seção 5 | | | | |

Linha de base anterior (377 / 183) está **superada** (416 / 197) pelos testes acrescentados na Sprint 06.

---

## 4. Desempenho (medições reais)

**API — 5.012 anúncios, mediana de 5 execuções, processo único, SQLite** (medido pelo kernel do Laravel com log de queries):

| Rota | Queries | ms | KB |
|---|---|---|---|
| `GET /advertisements` | 6 | 9 | 7,5 |
| `…?per_page=50` | 6 | 15 | 16,3 |
| `…?type=Property&business_type=Sale&rooms=2&min_price=…&max_price=…` | 6 | **2.232** | 8,6 |
| `…?q=mapa` | 6 | 13 | 7,6 |
| `…?q=apartamento+centro+sao+paulo` | 1 | **2.258** | 0,6 |
| `GET /advertisements/{id}` | 6 | 3 | 0,6 |
| `GET /map/points` | 7 | 37 | **361,6** |
| `GET /map/summaries?ids=` (50) | 10 | 19 | 14,3 |
| `GET /advertisements/mine` | 7 | 7 | 3,2 |
| `GET /favorites` | 7 | 4 | 0,3 |
| `GET /admin/overview` · `/admin/advertisements` · `/admin/reports` · `/admin/users` | 6 · 6 · 3 · 4 | 3 · 6 · 2 · 4 | |
| `GET /cities` | 1 | 2 | 2,3 |

- **N+1:** não encontrado; a contagem de queries é constante (1 a 10) e não cresce com o número de itens.
- **Gargalo:** as duas consultas de 2,2 s são `count(*)` com `EXISTS` correlacionados e **`SCAN properties` sem índice** (`EXPLAIN QUERY PLAN`). Validação **só no banco isolado**: criar 5 índices (`advertisements(status,type,id)`, `advertisements(created_by)`, `properties(advertisement_id)`, `services(advertisement_id)`, `medias(advertisement_id,order)`) levou os dois casos de **2.232 → 15 ms** e **2.258 → 11 ms**; as demais rotas não mudaram.
- **Memória:** pico de **38,0 MB** do PHP (limite 512 MB) após 16 rotas × 5 execuções.
- **Paginação:** `index` pagina (20, máx. 50); `mine`, `favorites` e `map/points` não paginam (`map/points` devolve 362 KB para 5 mil pontos; com os 100 mil do RNF002 seriam ≈ 7 MB).

**Front-end — build de produção (`vite preview`) e Chrome DevTools:**

| Condição | Página | FCP / LCP | Observação |
|---|---|---|---|
| Fast 4G | `/` | 516 ms / 516 ms | |
| Fast 4G | `/comprar` | 456 ms / 456 ms | 20 cartões |
| Fast 4G | `/anuncio/9` | 456 ms / 656 ms | |
| Slow 3G | `/comprar` | **6.764 ms** FCP, load 6.697 ms | 6 requisições, 136 KB, JS 112 KB gz; cartões ~1,8 s depois |
| Dev (Vite), Slow 3G | `/comprar` | 44.972 ms | 138 requisições; **só desenvolvimento**, não representa produção |
| Lighthouse desktop `/comprar` | | Acessibilidade **98**, Boas práticas **100**, SEO **83** | 49 auditorias ok, 5 reprovadas; **CLS 0,84** na execução do Lighthouse (0,10 no trace) |
| Trace (dev, sem throttle) | `/comprar` | LCP 377 ms, CLS 0,10 | |

- Requisições duplicadas (`/favorites`, `/users/{id}`) aparecem **só em desenvolvimento** (`StrictMode`); no build de produção cada uma sai uma vez (verificado).
- Nenhum limite de memória do navegador foi medido (sem trace de heap).

**Comparação com requisitos não funcionais**

| RNF | Resultado |
|---|---|
| RNF001 (≤3 s, banda larga) | **Atendido no laboratório** (LCP 0,45–0,66 s em Fast 4G, servidor local). Em Slow 3G, 6,8 s (fora do escopo do requisito). |
| RNF002 (busca ≤2 s, 100 mil anúncios) | **Não atendido** para filtros combinados e busca textual: 2,2 s com apenas 5 mil (achado A04). Os 100 mil não foram testados. |
| RNF021 (≤20 por página) | **Divergente**: `per_page` aceita até 50. |
| RNF003, RNF004, RNF005, RNF011, RNF014, RNF018 | **Não medidos** (sem produção, sem carga, um navegador, sem HTTPS, sem backup, sem `.glb` válido). |

---

## 5. Interface e experiência do usuário (navegador real)

**Executado e aprovado:**
- Login pela interface (erro de campo vazio acessível com `aria-invalid`/`aria-describedby`; credencial inválida; sucesso); sessão guardada.
- Sessão expirada de ponta a ponta (token inválido → `GET /users/{id}` 401 → login abre com "Sua sessão expirou", sem redirecionar, listagem pública continua).
- Cadastro de anúncio: foto de 6 MB barrada no front; arquivo de texto com extensão `.png` passa no front e é barrado pelo servidor com mensagem; criação com foto válida; edição; **exclusão** (registro e arquivo removidos).
- Favoritar/desfavoritar (otimista) e listar favoritos; denúncia com validação e confirmação; painel admin (resumo, fila de denúncias, "Procedente e reprovar anúncio" tira o anúncio do ar).
- Logout com a rede **offline**: sessão local encerrada, sem exceção não tratada.
- Placeholders de imagem (card sem foto, foto que falha, detalhe sem foto).
- XSS: título `<script>…<img onerror>` aparece como **texto**, sem executar.
- **Responsividade:** 12 páginas × 3 larguras (375/768/1280) → **0 estouros horizontais**; capturas em celular consistentes.
- Mapa sem chave autorizada: estado de erro em português com "Tentar de novo".

**Reproduzido com defeito:** modais sem armadilha de foco (A09); foto sem fallback na edição (M06); aviso "Revise os campos" persistente (B07); cartões sem quartos/banheiros (B06); "Ver detalhes" como `href="#"` (B05); `<article>` aninhado e rodapé citando OpenStreetMap com mapa Google (B10); alvos de toque pequenos (B09).

**Não verificado visualmente (bloqueado pelo ambiente):** pinos/agrupamento do mapa e Street View (a chave do Google recusa a origem `127.0.0.1`: `RefererNotAllowedMapError`), modelo 3D (sem `.glb` válido), tablet real e dispositivo físico, Safari/Firefox/Edge, leitor de tela, contraste medido por ferramenta além do Lighthouse.

---

## 6. Achados

### 6.1 CRÍTICO

**QA-C01 — Usuário reescreve o anúncio de outro pela rota legada `PUT /api/properties/{id}`** · [R]
- **Funcionalidade:** integridade dos anúncios / autorização.
- **Local:** `Backend/app/Http/Requests/PropertyUpdateRequest.php:30` (aceita `advertisement_id`), `Backend/app/Models/Property.php:21` (`$fillable`), `Backend/app/Http/Controllers/PropertiesController.php:90`, `Backend/app/Services/PropertyService.php:33-38` (autoriza pelo anúncio **atual**, não pelo novo). `ServiceUpdateRequest` tem padrão igual (**[H]**).
- **Reprodução:** A tem o imóvel 1; B publica o anúncio 7 (R$ 777.000, Moema). Com o token de A: `PUT /api/properties/1` com `{"advertisement_id":7,"price":1,"neighborhood":"FALSO",…}`.
- **Evidência:** resposta 200; o detalhe público do anúncio de **B** passou a mostrar preço **R$ 1** e bairro **"FALSO"**; o imóvel 1 mudou para o anúncio 7 e o anúncio 1 de A ficou sem imóvel (cartão sem quartos/banheiros, ver B06).
- **Causa:** `advertisement_id` é mass-assignable e validado só com `exists`; a autorização não olha o destino.
- **Correção:** remover `advertisement_id` das regras de update e do `fill` (`safe()->except('advertisement_id')`); checar o mesmo em `ServiceUpdateRequest`. Opcional: aposentar as rotas legadas (o front usa `advertisements`).
- **Teste de regressão:** `PropertiesControllerTest` — usuário A envia `advertisement_id` de B; esperar 422 ou valor ignorado e o anúncio de B intacto (`assertDatabaseHas` com os dados originais).

### 6.2 ALTO

**QA-A01 — Dono reativa anúncio rejeitado ou encerrado pela moderação** · [R]
- **Local:** `AdvertisementUpdateRequest.php:98` (`status` aceita todo o enum), `AdvertisementService.php:248-250`; rotas legadas `PropertyUpdateRequest:35`, `ServicesController` (~90).
- **Reprodução:** admin: `PATCH /api/admin/advertisements/2/status {"status":"Rejected"}` → público vê 404. Dono: `POST /api/advertisements/2` com `_method=PUT&status=Active`.
- **Evidência:** 200; o anúncio voltou a responder 200 ao público.
- **Causa:** o dono pode gravar qualquer status.
- **Correção:** dono só alterna `Active`/`Paused`/`Closed`; bloquear edição de status quando o atual for `Rejected`.
- **Teste:** `AdvertisementManagementTest` — `Rejected → Active` pelo dono recebe 4xx e o status permanece.

**QA-A02 — Admin removido por `DELETE /api/admins/{id}` continua admin** · [R]
- **Local:** `AdminsController.php` (`destroy`/`update`, ~60-86); só `AdminPanelController::revokeAdmin` (185-198) apaga tokens; `UserService.php:17-19` decide admin pelo nome do token; `config/sanctum.php` `expiration => null`.
- **Reprodução:** admin concede admin a B; B faz login (token admin); o admin faz `DELETE /api/admins/2`; com o token antigo de B: `GET /api/admin/overview` e `GET /api/users`.
- **Evidência:** ambos continuaram **200** após a remoção.
- **Causa:** a linha de `admins` some, o token não é revogado.
- **Correção:** apagar `tokens()->where('name','admin_token')` na mesma transação (ou reutilizar `revokeAdmin`); definir expiração do Sanctum.
- **Teste:** `AdminsControllerTest` — após `destroy`, o token antigo recebe 403.

**QA-A03 — Imagens recém-enviadas não são servidas (`public/storage` é uma cópia, não um link)** · [R]
- **Local:** `Backend/public/storage` (diretório comum; na pasta `advertisements/` tinha 44 arquivos contra 50 em `storage/app/public/advertisements/` no momento do teste, incluindo os enviados por mim); `scripts/instalar.ps1:213-222` trata o caso, mas esta cópia está desalinhada.
- **Reprodução:** publicar anúncio com foto → abrir `/storage/advertisements/<arquivo>.png`.
- **Evidência:** 404; na listagem a foto cai no placeholder (a correção da Sprint 06 funcionou), na edição aparece o ícone quebrado; arquivos antigos (copiados antes) continuam abrindo. `LinkType` vazio no `Get-Item`.
- **Causa:** `public/storage` não é junction/symlink para `storage/app/public`.
- **Correção:** substituir o diretório por junction (`cmd /c rmdir public\storage` e `php artisan storage:link`) ou rodar `instalar.bat`; documentar na apresentação.
- **Teste:** verificação de implantação (script que faz upload e requisita a URL), não de unidade.

**QA-A04 — Filtros combinados e busca textual levam 2,2 s com 5 mil anúncios (sem índices)** · [R]
- **Local:** migrations (nenhum índice em `properties.advertisement_id`, `services.advertisement_id`, `medias.advertisement_id`, `advertisements.created_by/status/type`); `Advertisement.php:99-129` (`scopeSearch`, `LIKE '%q%'` em 5 relações).
- **Evidência:** seção 4 (2.232 e 2.258 ms; após 5 índices 15 e 11 ms). O banco de desenvolvimento tem ~3,3 mil anúncios e deve sofrer de forma parecida (não medido).
- **Correção:** uma migration **aditiva** datada depois de `2026_10_09_000000` com os índices acima (mais `properties(latitude,longitude)`); limitar `q` a 3 palavras.
- **Teste:** teste de desempenho com semente de 5 mil linhas e asserção de contagem de queries; revisão do plano com `EXPLAIN` na migration.

**QA-A05 — Apagar anúncio com contato ou tag vinculados responde 500 com SQL e caminho do servidor** · [R]
- **Local:** FKs `contacts.advertisement_id` e `advertisement_tags.advertisement_id` sem cascata; `AdvertisementService::deleteAdvertisement` (372-393).
- **Reprodução:** admin `POST /api/contacts` para o anúncio 4; dono `DELETE /api/advertisements/4`.
- **Evidência:** 500 `SQLSTATE[23000]… FOREIGN KEY constraint failed` com `Database: C:/…`; o anúncio continuou existindo.
- **Correção:** migration aditiva com `cascadeOnDelete` ou apagar essas linhas no service.
- **Teste:** `AdvertisementManagementTest` — anúncio com contato é excluído (204/200) e o contato some.

**QA-A06 — `DELETE /api/properties/{id}` (legado) deixa arquivos órfãos** · [R]
- **Local:** `PropertiesController::destroy` (~133-148) não usa `AdvertisementService::deleteAdvertisement`.
- **Evidência:** após `DELETE /properties/3` o anúncio sumiu e o arquivo da foto **continuou no disco**.
- **Correção:** chamar `AdvertisementService::deleteAdvertisement`; verificar `ServicesController::destroy`.
- **Teste:** `Storage::fake`; após o `DELETE` legado, `assertMissing` no arquivo.

**QA-A07 — Credenciais de admin fixas no seeder executado pelo instalador** · [E]
- **Local:** `Backend/database/seeders/DbSeeder.php:21-25` (e-mail `admin@admin.com`, senha literal e CPF `00000000000`); `scripts/instalar.ps1:205` roda `db:seed --class=DbSeeder` a cada instalação. (A senha não é reproduzida neste documento.)
- **Evidência:** leitura do código; o seeder faz `firstOrCreate` com `Hash::make` da senha literal.
- **Causa:** conta administrativa previsível em qualquer instalação.
- **Correção:** gerar senha aleatória e exibi-la no fim da instalação, ou ler `ADMIN_PASSWORD` do ambiente; avisar em `INSTALACAO.md`.
- **Teste:** teste do seeder que recusa a senha literal.

**QA-A08 — Falha da API de CPF (token vencido, cota, 5xx) vira "CPF inválido" sem registro em log** · [E]
- **Local:** `UserService.php:119-122`, `UserController.php:71-75`. Só `ConnectionException` gera o 503 `cpf_api_unavailable`.
- **Impacto:** com token expirado, todos os cadastros falham culpando o usuário e ninguém é avisado.
- **Correção:** `Log::warning` com status e código do provedor (sem o CPF); `failed()`/5xx → `CpfApiUnavailableException` (503); manter 400 só para CPF realmente recusado.
- **Teste:** `Http::fake` com 401/429/500 e asserção do 503 + `error: cpf_api_unavailable`.

**QA-A09 — Modais sem armadilha de foco, sem retorno de foco e sem inerte no fundo** · [R]
- **Local:** `Front-end/src/components/Modal/ModalOverlay.jsx:7-23` (usado por login, cadastro, denúncia, exclusão, confirmação e 3D).
- **Reprodução:** em "Meus anúncios", clicar em "Excluir" e pressionar Tab; no detalhe, "Denunciar Anúncio".
- **Evidência:** ao abrir o diálogo de exclusão o foco **continua no botão atrás**; Tab vai para "Adicionar aos favoritos" e "Ver detalhes" (fora do diálogo); Esc fecha mas o foco **não volta** ao botão de origem; a denúncia abre com o foco no `<body>`.
- **Correção:** salvar `document.activeElement`, focar o primeiro focável, prender Tab, aplicar `inert`/`aria-hidden` no fundo e restaurar o foco ao fechar; guardar `onClose` em ref (ver M15).
- **Teste:** manual com teclado (sem biblioteca de teste de componentes).

### 6.3 MÉDIO

| ID | Descrição | Evidência | Local | Reprodução / evidência observada | Correção · teste |
|---|---|---|---|---|---|
| **QA-M01** | Troca de senha/e-mail sem a senha atual e sem revogar os outros tokens; tokens sem expiração | [R] | `UserController.php:147-179`, `UserUpdateRequest.php:47` | `PUT /users/1 {"password":…}` com um token: 200; **o token antigo continuou válido** | exigir `current_password`, revogar os demais, expirar tokens · teste de token antigo após troca |
| **QA-M02** | Oráculo de CPF/e-mail/telefone por usuário não dono | [R] | `UserUpdateRequest.php:41-62` (validação antes da autorização) | B → `PUT /users/1 {"cpf":"…"}`: palpite errado **422**, palpite certo **403** | autorizar antes de validar · não dono recebe 403 sempre |
| **QA-M03** | `GET /users/abc` responde 500 (`TypeError`) | [R] | `UserService.php:99` (`isAdminOrOwner(int $id)`) | 500 com mensagem do PHP | `whereNumber('user')`/cast · `GET /users/abc` → 404 |
| **QA-M04** | Sem `throttle` no cadastro, nas leituras públicas e nos envios; cadastro enumera CPF/e-mail/telefone | [R] | `routes/api.php`; `UserStoreRequest.php:35-39` | 20/20 `POST /users` → 422 "Este CPF já está cadastrado"; 60/60 `GET /advertisements/1` → 200 | `throttle:5,1` no cadastro, `60,1` nas leituras, limite nos uploads · 429 na excedente |
| **QA-M05** | `APP_DEBUG=true` expõe classe da exceção, caminho de arquivo, trace e SQL | [R] | `Backend/.env.example:4` (e ambiente efetivo) | 403/404/500 devolvem ~14 KB com `exception`, `file`, `trace`; ALTO se exposto publicamente | `APP_DEBUG=false` na apresentação/produção · teste de configuração |
| **QA-M06** | Edição de anúncio mostra ícone de foto quebrada (sem fallback) | [R] | `EditAdPage.jsx` (~338) | ver A03 | `onError` com placeholder · manual |
| **QA-M07** | Arquivos apagados **dentro** da transação (update/exclusão/conta): rollback deixa URLs quebradas | [E] | `AdvertisementService.php:218-221,359-361,373-376`; `UserService.php:75-83` | falha após `removeMedias` | coletar caminhos e apagar após o commit · teste com falha forçada |
| **QA-M08** | Gravação de arquivo sem checar retorno; arquivo antigo apagado antes | [E] | `UserService.php:46-55`; `AdvertisementService.php:166-204`; `UserController.php:163-171` | disco cheio/sem permissão → avatar `'/storage/'`, texto já salvo | gravar antes, lançar exceção, apagar depois · `Storage::fake` com falha |
| **QA-M09** | Falha no meio do create/update deixa arquivos órfãos | [E] | `AdvertisementService.php:67-73,263-273` | 3ª foto falha | compensar no `catch` · teste de órfão |
| **QA-M10** | IBGE fora do ar grava cidade digitada errada de forma permanente | [E] | `LocationService.php:96-105` | `city_name="Sampa"` com IBGE indisponível | normalizar/marcar não verificada · teste com `Http::fake` 503 |
| **QA-M11** | Chamadas externas síncronas (Nominatim ~até 20 s, CPF 60 s, IA, `.glb`) bloqueiam a API de processo único; exceção inesperada na geocodificação vira 500 depois de criar o anúncio (duplicação ao repetir) | [E/H] | `AdvertisementService.php:84,282`, `GeocodingService.php:44-54`, `iniciar.ps1` | Nominatim lento + `php -S` | `PHP_CLI_SERVER_WORKERS`, `catch Throwable` no ponto de chamada, reduzir timeouts |
| **QA-M12** | **Recuperação de senha inexistente** (RF017) | [R] | `routes/api.php` | `POST /password/forgot`, `/forgot-password`, `/password/email`, `/password/reset` → 404 | implementar ou registrar como limitação |
| **QA-M13** | LGPD: CPF e situação do documento no `localStorage` e na resposta; sem consentimento/termos; sem política de retenção/exportação | [R/E] | `authStorage.js`; `UserStoreRequest` | sessão guardada contém `cpf`, `document_status` | consentimento no cadastro, minimizar dados da sessão (RNF012) |
| **QA-M14** | Entrar/trocar o token refaz todas as buscas: a listagem volta à página 1 e o detalhe desmonta (perde foto, Street View, diálogo) | [E] | `ListingPage.jsx:79-114`, `AdDetailsPage.jsx:25-52` | login com 3 páginas carregadas | revalidar em segundo plano · manual |
| **QA-M15** | Clique no fundo do modal fecha no `mousedown` e descarta o formulário (cadastro, denúncia); `onClose` instável re-foca o campo | [E] | `ModalOverlay.jsx:23,26`, `RegisterModal.jsx:123`, `ReportDialog.jsx:108` | preencher o cadastro e clicar no fundo | ignorar quando sujo/enviando; ref para `onClose` |
| **QA-M16** | CLS alto: 0,84 no Lighthouse (0,10 no trace) | [R, variável] | cartões/lista ao carregar | auditoria `cumulative-layout-shift` | reservar `aspect-ratio`/altura nos cartões e no hero · Lighthouse |
| **QA-M17** | Cobertura de testes: `CrudControllersSmokeTest` loga sempre como admin (passaria sem o grupo `ability:admin_token`); sem teste de `places/nearby`, `email/verify`, 401/422/503/429 da IA, throttles de `reports`/`location/cep`/`map/points`, troca de senha sem senha atual, transições de status do dono | [E] | `Backend/tests` | agente de cobertura | casos 401/403/422 nas rotas admin; ver seção 8 |
| **QA-M18** | Busca com IA: limite de 20 imóveis vira 503 `ai_unavailable` (erro do usuário); `getMessage()` interno repassado; leitura sem limite em memória; "Gemini" na mensagem com outro provedor; `text` vazio responde em inglês | [E/R] | `PropertiesController.php:38-45`, `NaturalLanguagePropertySearchService.php` (~28,47,97) | `POST /properties/ai-search {"text":""}` → "The text field is required." | exceção própria (422), `limit` antes do filtro, textos em pt-BR |

### 6.4 BAIXO

| ID | Descrição | Ev. | Local / observação |
|---|---|---|---|
| QA-B01 | CORS `Access-Control-Allow-Origin: *`; nenhum cabeçalho de segurança; `X-Powered-By: PHP/8.4.26` exposto | [R] | sem `config/cors.php`; baixo risco com Bearer |
| QA-B02 | Imagem poliglota (PNG + `<?php`) aceita e gravada como `.png`; sem recompressão | [R] | `store()` pelo MIME; inerte em Apache/nginx; conferir `public/` sem execução |
| QA-B03 | Validação em inglês e FormRequest sem uso | [R] | `CitiesController::store` valida inline; `CitiesStoreRequest` morto |
| QA-B04 | SEO: sem `meta description`; `robots.txt` devolve o `index.html`; ordem de títulos (`h3` sem `h2`) | [R] | Lighthouse 83 |
| QA-B05 | "Ver detalhes" é `<a href="#">` com `preventDefault` (não abre em nova aba; leitor anuncia "#") | [R] | `PropertyCard.jsx` (~142) |
| QA-B06 | Cartões sem quartos/banheiros mostram " qts" / " ban" | [R] | `PropertyCard.jsx:116-123` |
| QA-B07 | Aviso "Revise os campos destacados" persiste depois de remover o arquivo inválido; excluir anúncio não mostra confirmação de sucesso | [R] | `CreateAdPage`, `MyAdsPage` |
| QA-B08 | Menu da conta com `role="menu"` sem setas/foco inicial | [E] | `UserMenu.jsx:84-137` |
| QA-B09 | Muitos alvos de toque <32 px em 375 px (Home 10, listagens 20, `/anunciar` 16; pode incluir campos ocultos) | [R] | medição por iframe |
| QA-B10 | Rodapé credita OpenStreetMap, mas o mapa é Google; `<article>` aninhado nos cartões | [R] | `Footer.jsx`, `PropertyCard` |
| QA-B11 | Código morto/duplicado: `src/data/properties.js`, `CitiesStoreRequest`, `ExampleTest`, `FavoriteControllerTest` vs `FavoritesControllerTest`, arquivos soltos na raiz do front | [E] | sem impacto funcional |
| QA-B12 | Admin altera senha, e-mail e telefone de terceiros e apaga contas sem trilha de auditoria (RNF020) | [E] | `UserController.php:150,186` |
| QA-B13 | Link de verificação de e-mail abre sem Bearer (401) e a rota não é `signed`; sem teste | [E] | `routes/api.php`; inócuo enquanto a verificação não é exigida |
| QA-B14 | `per_page` até 50 (RNF021 pede 20); `mine` e `favorites` sem paginação | [E] | já registrado no `CLAUDE.md` |
| QA-B15 | Corridas: favorito duplicado, denúncia aberta duplicada, cidade duplicada, ordem de fotos | [E] | `FavoritesController.php:74`, `ReportsController`, `LocationService`, `nextOrder` |
| QA-B16 | Hero com número fixo ("+48.000 imóveis") e imagens do Unsplash (dependência externa, branco offline) | [E] | `src/data/mock.js`, `Hero.jsx` |
| QA-B17 | Pint: 128 arquivos fora do padrão; sem PHPStan; sem `eslint-plugin-jsx-a11y` | [R] | tarefa separada de estilo |

---

## 7. Controles verificados e sem defeito

- **Autorização (20 casos, usuário B contra dados de A):** editar/excluir anúncio, `edit`, `users/{id}` (GET/PUT/DELETE), `summary`, lista de usuários, rotas `admin/*`, `admins`, `reports`, `contacts`, `medias`, `reviews`, `tags`, `user-preferences` → **403/401 corretos**; `mine` só devolve os do próprio token.
- **Mass assignment em `advertisements`:** `status`, `type` e `created_by` enviados no corpo foram **ignorados** (anúncio ficou `Active`, dono correto).
- **Upload:** PHP (`.php` e `.jpg` com código), SVG com script, texto como `.png`, foto de 6 MB e `.glb` falso → **422** com mensagem; modelo/foto por conteúdo.
- **Injeção/parâmetros hostis** em `/advertisements` (`' OR 1=1--`, `%`, `per_page=-1/100000`, `page=abc`, `min_price=abc`, `category[]`) → 200/422, sem erro SQL.
- **XSS:** sem `dangerouslySetInnerHTML`; título malicioso renderizado como texto.
- **Login:** erro 400, 429 com `Retry-After`, token revogado no logout (reuso → 401), cadastro com CPF inválido e senha curta → 422 sem chamar a API de CPF.
- **IA indisponível:** 503 com `error: ai_unavailable` (busca e descrição); 401 sem login.
- **Privacidade do detalhe público:** nenhum CPF, e-mail ou telefone; contato só para autenticados.
- **Sessão:** expiração tratada, logout offline sem exceção, listagem pública sempre disponível.
- **Acessibilidade geral:** Lighthouse 98; campos com `aria-invalid`/descrição; foco visível nos campos testados (a busca usa `:focus-within`).

---

## 8. Requisitos não atendidos e lacunas

**Funcionais:** RF003 (recomendações, ausente), RF005 (filtro de área), RF006/RF010 (vídeo), RF011 (até 3 contatos por anúncio), RF017 (**recuperação de senha**, confirmada ausente), RF018 (métricas de visualização), RF023 (foto e contato obrigatórios).
**Não funcionais:** RNF002 (busca filtrada, A04), RNF010 (parcial: A01–A02, M01–M05), RNF012 (LGPD, M13), RNF013 (imagem 5 MB, sem vídeo), RNF014 (backup), RNF016 (i18n), RNF020 (auditoria), RNF021 (paginação máx. 20).
**Não medidos:** RNF003–RNF005, RNF011, RNF018.

**Testes que faltam** (do agente de cobertura): casos 401/403/422 para as rotas admin; `places/nearby`; `email/verify`; IA 401/422/503/429; throttles de `reports`, `location/cep`, `map/points`; transições de status do dono (`Rejected → Active`); revogação de token ao remover admin via `/admins`; falha no meio de `updateFromRequest`; `DELETE` legado com arquivos; FK de `contacts`/`advertisement_tags`; `PUT /users/{id}` por não dono; `GET /users/abc`; troca de senha sem senha atual; `Http::preventStrayRequests()`.
**Sem teste de componente nem E2E no front:** `AuthContext`, modais, formulários de anúncio, mapa, galeria.

**Fluxos que ainda exigem teste manual:** mapa com pinos e agrupamento, filtro de coordenada inválida e Street View (autorizar a origem do mapa na chave do Google); modelo 3D (arquivo `.glb` válido); busca inteligente e descrição com o **provedor de IA real** (qualidade dos resultados, ressalva da Sprint 05); geocodificação real (Nominatim) e consulta real de CPF; envio de e-mail; Safari/Firefox/Edge; celular físico; leitor de tela; carga real e 100 mil anúncios.

---

## 9. Parecer de qualidade

### 9.1 Pontuação (63 / 100)

Critérios e pesos (julgamento meu, aplicado só ao que foi medido; o que não pôde ser medido não pontua nem penaliza):

| Dimensão | Peso | Nota | Base da nota |
|---|---|---|---|
| Funcionalidade | 30 | **21** | Fluxos centrais passam em navegador e API; faltam recuperação de senha, 500 na exclusão com FK, órfãos, imagens novas não servidas no ambiente |
| Segurança | 25 | **11** | Boa linha de base (IDOR, upload, SQLi, XSS, throttle de login); 1 crítico e 2 altos reproduzidos, mais seed fixo e debug |
| Desempenho | 15 | **9** | API rápida exceto filtros/busca (2,2 s), sem N+1, memória baixa, LCP bom; CLS e paginação do mapa |
| Experiência e acessibilidade | 15 | **11** | Lighthouse 98, sem overflow, formulários acessíveis; foco em modais, alvos de toque |
| Código e testes | 15 | **11** | 613 testes verdes, lint limpo, build ok; lacunas de cobertura, sem E2E/PHPStan, Pint divergente |

Confiança: **média**. Não medimos mapa real, 3D, IA real, carga, múltiplos navegadores nem produção.

### 9.2 Classificação: **APTO COM RESSALVAS**

**Justificativa:** para uma demonstração controlada (rede local, dados de teste), os fluxos que serão mostrados funcionam e foram exercitados em navegador. O que impede "APTO": uma falha **crítica reproduzida** de integridade entre usuários (C01), um bypass de moderação (A01), um acesso administrativo que sobrevive à revogação (A02), imagens novas que não aparecem neste ambiente (A03) e credenciais de administrador previsíveis (A07). **Sem corrigir esses cinco itens a classificação cai para NÃO APTO** para qualquer uso além da demonstração local.

### 9.3 Ordem sugerida de resolução

1. **Bloqueantes (pequenos e localizados):** C01, A01, A02, A03 (implantação), A07, e `APP_DEBUG=false` (M05).
2. **Estabilidade:** A05 (FK) e A06 (órfãos legados), A08 (CPF), M01–M04, M07–M09.
3. **Desempenho:** A04 (migration de índices, ganho medido de ~150×), M16.
4. **Acessibilidade/UX:** A09 + M15 (um ajuste no `ModalOverlay`), M06, M14, B05–B09.
5. **Requisitos e dívida:** M12, M13, M17 (testes), B-itens restantes; Pint em tarefa separada.

**Principais correções recomendadas:** remover `advertisement_id` do update legado; restringir status do dono; revogar token ao remover admin; `public/storage` como junction; índices (uma migration aditiva); `cascadeOnDelete` ou limpeza no service; seed sem senha fixa; `APP_DEBUG=false`; armadilha de foco nos modais; testes de regressão listados em cada achado.

---

## 10. Limitações da auditoria

- Ambiente local com um único processo PHP e SQLite; resultados de tempo são de laboratório (sem rede real nem concorrência).
- Chave do Google Maps recusa a origem de teste: mapa, agrupamento, Street View e filtro de coordenadas **não foram validados no navegador** (apenas por testes automatizados e leitura).
- Sem `.glb` válido: visualização 3D e otimização não exercitadas.
- Serviços externos (IA, CPF, Nominatim, Overpass, Mapbox, e-mail) **não foram chamados de verdade** (consulta mínima ao IBGE); a qualidade da busca inteligente continua em aberto.
- Sem `npm audit`/`composer audit` (rede), sem PHPStan, sem E2E automatizado, sem teste de carga, sem teste em Safari/Firefox/Edge ou dispositivo físico.
- Achados **[E]** vêm de leitura de código por agentes independentes e não foram executados; as linhas citadas podem variar em poucas posições.
- Os 3 usuários e as 5 mil linhas existem só no banco isolado do scratchpad (descartável); nenhum dado real foi lido além de contagens agregadas.
