# CLAUDE.md — HomeLink (TCC)

Referência operacional do Claude Code e dos agentes do ECC neste workspace. Liga duas fontes: o **TCC** (`Ximoveis-tcc-integrado/Docs/TCC-PROJETO_TECNICO-GRUPO-02-VS-07.docx`, referência acadêmica de requisitos, cronograma e relatórios de sprint) e o **código** (implementação real). **Em caso de conflito, vale o código**; o TCC é registrado como intenção e as divergências ficam na seção 12.

Código confirmado em 2026-10-25/26; o TCC foi lido integralmente em 2026-10-26. O que não foi confirmado está marcado como "não confirmado".

Legenda de situação usada nas tabelas: **Confirmado** (visto no código) · **Parcial** (existe, mas incompleto ou diferente do TCC) · **Ausente** (não encontrado no código) · **Não verificado** (depende de execução, medição ou ambiente) · **Planejado** (previsto, ainda não executado).

---

## 1. Identidade e objetivo do HomeLink

Marketplace imobiliário digital: publica e pesquisa anúncios de **imóveis** (compra ou aluguel) e de **serviços residenciais** (mudança, montagem, manutenção, limpeza). O sistema centraliza as informações e mostra os dados de contato do anunciante; **a negociação é feita fora da plataforma**. Não há pagamento, chat nem contato integrado.

Perfis: **visitante** (consulta e pesquisa sem cadastro), **usuário cadastrado** (anuncia, favorita, denuncia, usa IA) e **administrador** (modera). Equipe (TCC, Etec, Centro Paula Souza): Gabriel Martins de Lima Vieira (líder, Scrum Master), Luis Gabriel Santos de Oliveira (banco de dados), Marcela Almeida Rodrigues de Souza (desenvolvedora, Product Owner), Thiago Branchini Rodrigues e Thiago Henrique Bispo (documentação e apresentação). Orientador: Rubens Castaldelli Carlos. Metodologia: Scrum, seis sprints.

## 2. Estado atual do projeto

- Sprints 01 a 05: implementadas no código (detalhe na seção 6). A busca inteligente (Sprint 05) tem ressalva do próprio TCC: ver 6.5.
- **Sprint 06 (27/10/2026 a 09/11/2026): não executada.** O TCC já traz uma retrospectiva positiva para ela, mas isso é texto escrito antes do período; não é evidência. Em 2026-10-26 foi feita só a **auditoria** (sem alteração de código), registrada em `SPRINT06-PENDENCIAS.md` (raiz). Plano e critérios de aceite: seção 6.6.
- Linha de base medida em 2026-10-26, sem alterações de código: backend **374 passam, 3 ignorados** (≈67 s); frontend **175 passam, 0 falham**; `npm run lint` sem erros. `npm run build` e `pint --test` **não foram executados**.
- Calendário: pitch 09/11 a 13/11; prévia 16/11 e 17/11; entrega do escrito 17/11; empresários 25/11; geral da escola 03/12 (TCC, Quadro 4).
- Prioridade: concluir pendências, não quebrar o que funciona, **sem refatoração**.

## 3. Stack tecnológica confirmada

| Camada | Detalhe confirmado no código |
|---|---|
| Backend | PHP ^8.2 (runtime local 8.4.26), Laravel 12.68.0, Sanctum ^4, `laravel/ui`, tinker; Pest 3 + PHPUnit 11, Pint |
| Banco | **SQLite** (`DB_CONNECTION=sqlite`, `database/database.sqlite`); sessão/cache/fila em `database`; e-mail `MAIL_MAILER=log` |
| Frontend | React 18.3, react-router-dom 7, Vite 5, CSS Modules, ESLint 8; JavaScript (sem TypeScript); sem biblioteca de estado (só Context); `fetch` próprio, **sem Axios** |
| Mapas/3D (front) | `@googlemaps/js-api-loader` 2.1.3, `@googlemaps/markerclusterer` 2.6.2, `@google/model-viewer` 4.3.1. **Não há Leaflet nem OpenStreetMap no front** |
| Build do Backend | `package.json` do Backend (Vite 7, Tailwind 4, `@gltf-transform/cli` usado por `ModelOptimizer`) |
| IA | `TextGenerator` (interface) → `GeminiClient` (padrão, `AI_PROVIDER=gemini`, modelo `gemini-flash-latest`) ou `OpenAiCompatibleClient` (`AI_PROVIDER=openai`, p.ex. via `mimo-ai-proxy`) |
| Terceiros | API de CPF (cpfcnpj.com.br), IBGE e ViaCEP (`LocationService`/`LocationController`), Nominatim (geocodificação), Overpass/Mapbox/Google Places (proximidade; Mapbox atrás de `MAPBOX_NEARBY_ENABLED`) |
| Node local | v24.18.0 |

## 4. Arquitetura e organização dos módulos

```
HomeLink S5/                      <- raiz do workspace e do repositório Git (branch atual: mapas)
├── Ximoveis-tcc-integrado/       <- o produto (gitlink 160000 no repo externo, mas SEM .git próprio)
│   ├── Backend/                  <- API Laravel 12
│   ├── Front-end/                <- SPA React + Vite (pacote "imovelhub")
│   ├── Docs/                     <- TCC-PROJETO_TECNICO-GRUPO-02-VS-07.docx (não editar)
│   ├── scripts/                  <- instalar.ps1, iniciar.ps1, configurar-mimo.ps1
│   ├── .runtime/                 <- PHP 8.4 e Composer portáteis (ignorado pelo Git)
│   └── instalar.bat / iniciar.bat / configurar-mimo.bat / INSTALACAO.md
├── mimo-ai-proxy/                <- proxy Go (OpenAI-compatível para a Xiaomi MiMo); repo Git próprio
├── CLAUDE.md
└── SPRINT06-PENDENCIAS.md        <- auditoria da Sprint 06 (itens deixados de lado e causa provável)
```

- O repositório externo registra `Ximoveis-tcc-integrado` e `mimo-ai-proxy` só como gitlinks. O conteúdo de `Ximoveis-tcc-integrado` aparece como não rastreado/incerto: **confira o que o Git realmente enxerga antes de afirmar que algo foi (ou não) alterado** (`git status`, `git diff` e, para o proxy, `git -C mimo-ai-proxy status`).
- `mimo-ai-proxy` já aparece como modificado (`m`: `main.go`, além de `mimo.db` e `mimo-proxy.exe` não rastreados). Não o toque sem pedido explícito.

### 4.1 Backend (`Ximoveis-tcc-integrado/Backend`)

Camadas reais, sem Repository/Action: **Controller → FormRequest → Service (métodos estáticos) → Model**, com **Resources** na saída.

- `routes/api.php` concentra toda a API (prefixo `/api`). `routes/web.php` só serve `/api-docs`. `routes/console.php` define os comandos `imoveis:geocodificar` e `mapa:apagar-carga`.
- Controllers aplicam autenticação **no construtor** (`$this->middleware([...])->except([...])`), não só nas rotas. Ao adicionar uma rota, confira os dois lugares.
- Models: `Admin`, `Advertisement`, `Advertisement_tag`, `City`, `Contact`, `Favorite`, `Media`, `Property`, `Report`, `Review`, `Service`, `Tag`, `User`, `User_preference`. Nomes inconsistentes são herdados; enums em `app/Enum` (`DocumenStatus` é grafia histórica, não corrija).
- Serviços em `app/Services`: `AdvertisementService`, `AdvertisementDescriptionService`, `AdminService`, `UserService`, `LocationService`, `GeocodingService`, `GeminiClient`, `OpenAiCompatibleClient`, `TextGenerator`, `NaturalLanguagePropertySearchService`, `NaturalLanguageServiceSearchService`, `AiSearchResult`, `ModelOptimizer`, `MapboxPlacesService`, `GooglePlacesService`, `PropertyService`, `ServiceService`, `Proximity/*`.
- **Anúncio é o agregado central:** `advertisements` (tipo `Property`/`Service`) + detalhe em `properties` ou `services` + `medias`. Criação/edição/exclusão ficam em `AdvertisementService`, dentro de `DB::transaction`; geocodificação roda **depois** da transação. Arquivos no disco não são transacionais (conhecido).
- Enums guardam valores em inglês com maiúscula: `AdvertisementStatus` (`Sketch|Pending|Active|Paused|Rejected|Closed`), `AdvertisementType` (`Property|Service`), `BusinessType` (`Rent|Sale|Season`), `ReportStatus` (`Pending|Analysis|Appropriate|Unfounded|Closed`), `LocationPrecision` (`endereco|rua|cep|cidade`). Existem ainda `MediaType` (inclui `VIDEO`, sem uso no upload), `ContactType`, `PriceType`, `PropertyType`, `AmbientType`, `Amenities`.
- O formulário de anúncio fala `ad_type` = `sale|rent|service` (minúsculo); `AdvertisementService` traduz para os enums. Não misture os dois vocabulários.
- `status` e `type` do anúncio são decisão do servidor (`$guarded`); novos anúncios nascem `Active`.
- Resources por contexto: `AdvertisementListingResource` (card público), `AdvertisementDetailResource` (detalhe público), `AdvertisementOwnerResource` (dono/edição), `MapPointResource`. Eles controlam **privacidade**: o detalhe público omite CEP e endereço textual; telefone/e-mail do anunciante só vão para autenticados; coordenadas vão para todos (decisão do grupo; `MapPointResource` arredonda a 3 casas). Não exponha o model cru (CPF, senha).
- Erros tratados pela API que são legíveis ao usuário trazem o campo `error` (ex.: `ai_unavailable`, `cpf_api_unavailable`) com status 503. O frontend depende disso.
- Rotas legadas `properties` (`PropertiesController`, `PropertyService`) e `services` (`ServicesController`) coexistem com `advertisements`. O fluxo vigente do frontend usa `advertisements`; `properties/ai-search` e `services/ai-search` ainda são usados pela busca com IA. Não remova as legadas nesta sprint.
- Controllers/models stub: `ContactsController`, `ReviewsController`, `TagsController`, `UserPreferencesController`, `MediasController`, `AdvertisementTagsController` (CRUD genérico, só admin). Contatos por anúncio **não existem** de verdade.
- 34 migrations (3 padrão do Laravel + 31 de 2026-07-11 a 2026-10-09). Várias são "fix_*" sobre as anteriores; a ordem importa. Última: `2026_10_09_000000_split_properties_address`.

#### Autenticação e autorização

- Sanctum com **token Bearer** (sem cookie/SPA stateful, portanto sem CSRF de sessão). Login/cadastro emitem token com ability explícita: `auth_token` (usuário) ou `admin_token` (existe linha em `admins`). Sempre passe a ability em `createToken()`; o padrão `['*']` já causou escalada de privilégio.
- Middleware `ability` = `CheckForAnyAbility` (qualquer uma); `abilities` = todas. Alias em `bootstrap/app.php`.
- **Admin é decidido pelo nome do token** (`UserService::isAdmin` compara `currentAccessToken()->name == 'admin_token'`). Dono/admin: `UserService::isAdminOrOwner($created_by)`.
- Anúncio fora do ar (Paused/Closed/etc.) responde 404 a quem não é dono/admin (de propósito, não 403). `edit` responde 403 a quem não é dono.
- Painel admin: `AdminPanelController` (`ability:admin_token`), prefixo `/api/admin`: `overview`, `reports` (+ `PATCH` de status e do anúncio), `advertisements` (+ status), `users`, conceder/revogar admin. **Não há advertência nem suspensão de usuário** (ver Administração na seção 5).
- Rate limits existentes: IA/places `throttle:10,1`; CEP e `map/points` `30,1`; denúncia `10,1`; verificação de e-mail `6,1`. **Sem throttle:** `users/login` e `map/summaries`.

### 4.2 Frontend (`Ximoveis-tcc-integrado/Front-end`)

- `src/pages` (uma por rota em `App.jsx`), `src/components/<Nome>/<Nome>.jsx + .module.css`, `src/services/*` (uma função por endpoint, via `apiRequest`), `src/utils` (lógica pura, **é onde ficam os testes**), `src/context` (`AuthContext`, `FavoritesContext`).
- Rotas (`App.jsx`): `/`, `/busca-ia`, `/comprar`, `/alugar`, `/servicos`, `/mapa`, `/anunciar`, `/anuncio/:id`, `/anuncios`, `/favoritos`, `/perfil`, `/admin`, `/anuncios/:id/editar`. **Não há guard de rota** (a proteção está dentro de cada página, que chama `onAuthRequired` abrindo o modal de login), nem rota 404.
- `src/services/api.js`: único ponto de `fetch`. Base `VITE_API_URL || '/api'`; token vai por parâmetro; erros viram `ApiError {status, fieldErrors, code}`. 5xx sem `error` na resposta vira mensagem genérica; 413 e 429 têm mensagens próprias; 200 com corpo não-JSON é tratado como erro.
- Sessão: `localStorage` chave `imovelhub.session` (`{accessToken, user}`), revalidada em `GET /users/{id}` ao carregar; 401/403 encerram a sessão, falha de rede não.
- Em dev o Vite faz proxy de `/api` e `/storage` para `http://127.0.0.1:8000` (sem CORS). Imagens/avatares são salvos como caminho relativo `/storage/...`.
- Filtros e paginação vivem na **URL** (`utils/adFilters.js`); a faixa de preço viaja como `price=min-max` e é aberta em `min_price`/`max_price` ao chamar a API. As abas usam `type="Property"|"Service"` e `businessType="Sale"|"Rent"` (vocabulário dos enums).
- Edição de anúncio vai como `POST` + `_method=PUT` em `FormData` (PHP não lê multipart em PUT). Não troque por `PUT` direto.
- Variáveis: `VITE_API_URL`, `VITE_GOOGLE_MAPS_API_KEY` (chave só de navegador, pública), `VITE_GOOGLE_MAPS_MAP_ID`.

### 4.3 Mídia, mapas e IA (visão rápida)

- **Mídia:** fotos (até 8 por anúncio, `image`, 5 MB cada) e modelo 3D (`model_3d`, só imóvel; limite em `modelMaxMb()`; otimização opcional por `ModelOptimizer` com `@gltf-transform/cli`). Disco `public`, URL `/storage/...`. Vídeo não é aceito.
- **Mapas:** Google Maps JS (marcadores + clusterer) em `/mapa`; `GET /map/points` (lista leve) e `GET /map/summaries?ids=` (resumo no clique, máx. 50). Street View sob demanda na página do anúncio. Geocodificação por Nominatim (lock de 1 req/s via cache), exige `NOMINATIM_EMAIL`.
- **IA:** busca em linguagem natural (`/busca-ia`, exige login, `throttle:10,1`) interpreta o pedido em critérios e, quando há "perto de…", consulta Overpass/Mapbox/Google Places; geração de descrição do anúncio (`DescriptionAssistant`, editável antes de publicar).

## 5. Requisitos funcionais e não funcionais

Identificadores e prioridades vêm do TCC (Quadros 6 a 49); a coluna "Situação" é do código. Módulos seguem o diagrama hierárquico do TCC (Acesso, Pesquisa e Descoberta, Imóveis, Serviços, Conta, Administração).

### 5.1 Requisitos funcionais (RF001 a RF023)

| ID | Descrição resumida | Prior. | Módulo | Sprint | Situação no código |
|---|---|---|---|---|---|
| RF001 | Acesso e busca sem login; login só para criar/gerenciar anúncio | Alta | Acesso | 01 | **Confirmado**: listagem, detalhe, mapa e busca comum são públicos |
| RF002 | Login com CPF cadastrado para anunciar | Alta | Acesso | 01–02 | **Confirmado**: cadastro valida CPF na API externa; login por CPF ou e-mail. Back não valida dígito verificador (só o front) |
| RF003 | Recomendar anúncios na home por histórico/buscas | Alta | Pesquisa | 01 | **Ausente**: `HomePage.jsx` registra que o bloco "Recomendados" foi removido por prometer motor que não existe |
| RF004 | Street View no detalhe | Média | Imóveis | 05 | **Confirmado** (`StreetViewImovel`, sob demanda) |
| RF005 | Filtros tradicionais (negociação, quartos, área, preço) | Alta | Pesquisa | 02 | **Parcial**: tipo, negócio, `property_type`, quartos (mínimo), preço, categoria; **filtro por área não existe** na API |
| RF006 | Detalhe com mapa, contato, 3D, fotos e vídeos | Alta | Imóveis | 02/05 | **Parcial**: mapa, 3D, fotos e contato (só autenticado) ok; **sem vídeo** |
| RF007 | Imóveis em mapa interativo | Alta | Pesquisa | 05 | **Confirmado** com **tecnologia diferente do TCC** (Google Maps, não Leaflet) |
| RF008 | Visualização de modelo 3D | Baixa | Imóveis | 05 | **Confirmado** (`Model3DViewer`, `model-viewer`) |
| RF009 | Categoria Venda ou Aluguel | Alta | Imóveis | 02 | **Confirmado** (`BusinessType`: Sale, Rent e também Season) |
| RF010 | Upload de fotos (JPG/JPEG/PNG) e vídeos (MP4) | Alta | Imóveis | 02 | **Parcial**: fotos sim (regra `image`, aceita mais que JPG/PNG; 5 MB); **vídeo ausente** |
| RF011 | Até 3 contatos por anúncio (≥1 obrigatório), públicos | Alta | Imóveis | 02 | **Parcial/divergente**: contato exibido é o do cadastro do anunciante, visível só a autenticados; `Contact` é stub |
| RF012 | Editar anúncio | Alta | Imóveis | 02 | **Confirmado** (`/anuncios/:id/editar`, `POST`+`_method=PUT`) |
| RF013 | Pausar ou encerrar/remover anúncio | Alta | Imóveis | 02 | **Confirmado** (`Paused`/`Closed`, `DELETE`) |
| RF014 | Busca por texto livre | Alta | Pesquisa | 02 | **Confirmado** (`q`) |
| RF015 | Busca em linguagem natural com IA | Alta | Pesquisa | 04–05 | **Implementado; qualidade não verificada** (ver 6.5) |
| RF016 | Descrição do anúncio gerada por IA, editável | Média/Alta | Imóveis | 04 | **Confirmado** (`generate-description`, `DescriptionAssistant`) |
| RF017 | Cadastro, recuperação de senha, alteração de dados e exclusão de conta | Alta | Conta | 01 | **Parcial**: cadastro, edição e exclusão ok; **recuperação de senha ausente** |
| RF018 | Dashboard do anunciante: ativos/pausados/encerrados, métricas de visualização, preferências | Média | Conta | 02–03 | **Parcial**: `/anuncios` lista os anúncios do dono; **sem métricas de visualização**; preferências são stub |
| RF019 | Anúncio de serviço por prestador (CPF) | Média | Serviços | 03 | **Confirmado** (`Service`, `ad_type=service`) |
| RF020 | Diretório de prestadores por categoria e região | Média | Serviços | 03 | **Confirmado** (`/servicos`, `category`); filtro por região **não verificado** |
| RF021 | Favoritar e listar favoritos | Média | Imóveis | 03 | **Confirmado** (`/favorites`, `FavoritesContext`) |
| RF022 | Denunciar anúncio | Média | Imóveis | 04 | **Confirmado** (`POST /reports`, `ReportDialog`, `throttle:10,1`) |
| RF023 | Validar campos obrigatórios (título, tipo, local, preço, ≥1 foto, ≥1 contato) | Alta | Imóveis | 02 | **Parcial**: título, local, preço e tipo validados; **foto e contato não são obrigatórios** (`images` é `nullable`) |

Funcionalidades de **Administração** do TCC (sem RF próprio): analisar denúncias → **Confirmado**; advertir usuário → **Ausente**; suspender/excluir conta → **Parcial** (admin exclui via `DELETE /users/{id}`; não há suspensão); gerenciar administradores e anúncios → **Confirmado**.

### 5.2 Requisitos não funcionais (RNF001 a RNF021)

| ID | Descrição resumida | Prior. | Situação no código |
|---|---|---|---|
| RNF001 | Páginas principais em ≤3 s (p95) | Alta | **Não verificado** (sem medição) |
| RNF002 | Busca em ≤2 s (p95) com 100 mil anúncios | Alta | **Não verificado** |
| RNF003 | Disponibilidade 99,5% | Alta | **Não verificado** (sem ambiente de produção no workspace) |
| RNF004 | Escalabilidade horizontal, 1.000 usuários simultâneos | Alta | **Não verificado**; SQLite e `php -S` não sustentam isso |
| RNF005 | Compatível com Chrome, Firefox, Edge, Safari | Alta | **Não verificado** |
| RNF006 | Responsivo, mínimo 360 px | Alta | **Não verificado** (sem teste de componentes/E2E) |
| RNF007 | Usabilidade (publicar anúncio em ≤10 min) | Alta | **Não verificado** |
| RNF008 | Acessibilidade WCAG 2.1 AA | Baixa | **Não verificado** |
| RNF009 | Senhas com hash e salt | Alta | **Confirmado** (`Hash::make`, bcrypt do Laravel) |
| RNF010 | Proteção OWASP (SQLi, XSS, CSRF, auth) | Alta | **Parcial**: Eloquent, FormRequest, Resources, Bearer sem sessão; **login sem throttle**, senha sem regra no servidor, tokens sem expiração |
| RNF011 | HTTPS | Alta | **Não confirmado** (dev em HTTP; produção fora do workspace) |
| RNF012 | LGPD (consentimento, acesso, retificação, exclusão, incidentes) | Alta | **Parcial**: edição e exclusão de conta existem; **nenhum consentimento/termos/privacidade encontrado** em `Front-end/src` |
| RNF013 | Imagem ≤10 MB, vídeo ≤100 MB, formatos validados | Média | **Divergente**: imagem **5 MB**; vídeo não existe; formatos: ver RF010 |
| RNF014 | Backup diário, retenção 30 dias | Alta | **Ausente** no workspace |
| RNF015 | Padrões de código, ≥70% de cobertura nas regras críticas | Média | **Parcial**: 374 + 175 testes; **cobertura não medida**; sem teste de componentes |
| RNF016 | pt-BR, preparado para outros idiomas (arquivos de tradução) | Baixa | **Parcial**: textos em pt-BR; **sem `lang/` no backend nem i18n no front**; `APP_LOCALE=en` no `.env.example` |
| RNF017 | APIs de mapas/geo com tratamento de falha, limites e fallback | Média/Alta | **Parcial/Confirmado**: `gm_authFailure`, lock do Nominatim, falhas de IBGE/Overpass/Places logadas; ver `SPRINT06-PENDENCIAS.md` §4 |
| RNF018 | 3D em ≤5 s e ≥30 FPS | Média | **Não verificado** (`ModelOptimizer` ajuda) |
| RNF019 | IA validada e editável pelo usuário | Alta | **Parcial**: descrição é editável; filtro de conteúdo ofensivo **não verificado** |
| RNF020 | Logs de auditoria (login, anúncios, denúncias), retenção 6 meses | Média | **Ausente**: só `Log::warning` técnico, sem trilha de auditoria |
| RNF021 | Resultados paginados, no máximo 20 por página | Média | **Divergente**: padrão 20, mas `per_page` aceita até **50** (`AdvertisementsController`) |

## 6. Histórico detalhado das Sprints 01 a 06

Fonte dos períodos, metas e relatórios: TCC, Quadros 2 e 54–59 (SM: Gabriel; PO: Marcela). "Documentado" = o que o relatório do TCC afirma; "Código" = o que foi visto em 2026-10-26. Não há histórico de commits por sprint (um único commit, `mapas 1`).

### 6.1 Sprint 01 — 04/08/2026 a 11/08/2026
- **Objetivo (TCC):** tela inicial para visitantes e usuários autenticados.
- **Requisitos:** RF001, RF002, RF017 (acesso e cadastro); RF003 (home recomendada).
- **Documentado:** concluída no prazo, sem pendências.
- **Código:** `HomePage`, `Header`, `UserMenu`, `LoginModal`, `RegisterModal`, `AuthContext`; visitante navega sem login. **Parcial:** RF003 foi retirado da home (`HomePage.jsx`).
- **Situação:** concluída, com a ressalva de RF003.
- **Dependências:** `AuthContext`/`authStorage`, `api.js`; contrato de login `{message, access_token, token_type, user}`.

### 6.2 Sprint 02 — 18/08/2026 a 01/09/2026
- **Objetivo:** detalhe, criação, edição e exclusão de anúncio; CRUD de anúncios.
- **Requisitos:** RF005, RF006, RF009–RF014, RF023.
- **Documentado:** transcorreu conforme o planejado, sem impedimentos.
- **Código:** `AdvertisementsController`, `AdvertisementService`, `Store/UpdateRequest`, Resources, `CreateAdPage`, `EditAdPage`, `AdDetailsPage`, `PropertyDetails`, `DeleteConfirmDialog`, migrations `2026_08_*`. **Parcial:** vídeo ausente (RF010), contatos por anúncio ausentes (RF011), foto/contato não obrigatórios (RF023), filtro de área ausente (RF005).
- **Situação:** CRUD confirmado; requisitos acima parciais.
- **Dependências:** `AdvertisementService` é área sensível; `POST`+`_method=PUT`; contratos 2, 3 e 5 (seção 7).

### 6.3 Sprint 03 — 15/09/2026 a 28/09/2026
- **Objetivo:** gerenciamento de serviços e tela de favoritos.
- **Requisitos:** RF019, RF020, RF021; permissões e regras de acesso.
- **Documentado:** concluída no prazo, sem pendências.
- **Código:** `Service`/`ServicesController`, `ServicesSection`, `/servicos`, `serviceCategories.js`, `FavoritesController`, `FavoritesContext`, `FavoritesPage`, migrations `2026_09_*`. Permissões por dono/admin confirmadas (seção 4.1).
- **Situação:** concluída. Região de atuação (RF019/RF020): não verificado.
- **Dependências:** rotas legadas `services` coexistem; `FavoritesContext` consome `/favorites`.

### 6.4 Sprint 04 — 29/09/2026 a 13/10/2026
- **Objetivo:** pesquisa com IA, gerador de descrição com IA e página do administrador.
- **Requisitos:** RF015, RF016, RF022, RNF019; Administração.
- **Documentado:** concluída no prazo; IA só para autenticados (incentivo ao cadastro); página de administração só para admin.
- **Código:** `TextGenerator`/`GeminiClient`/`OpenAiCompatibleClient`, `NaturalLanguage*SearchService`, `DescriptionAssistant`, `AISearchPage`, `AdminPanelController`, `AdminPage` + `components/Admin/*`, `ReportsController`, `ReportDialog`.
- **Situação:** funcionalidades confirmadas. **Ausentes:** advertir/suspender usuário; trilha de auditoria (RNF020).
- **Dependências:** `AI_PROVIDER`, `ai_unavailable` (503); `mimo-ai-proxy` quando `openai`; admin pelo nome do token.

### 6.5 Sprint 05 — 13/10/2026 a 26/10/2026
- **Objetivo:** Street View no anúncio, mapa interativo, modelos 3D, refinamento da busca inteligente.
- **Requisitos:** RF004, RF007, RF008, RF015, RNF017, RNF018.
- **Documentado (Retrospectiva, Quadro 58):** *"A pesquisa inteligente com inteligência artificial ainda não está retornando os resultados esperados. A equipe fará a correção dessa funcionalidade até a apresentação da sprint."* É a **única sprint com pendência declarada** no TCC.
- **Código:** `MapPage`, `MapPreview`, `StreetViewImovel`, `googleMaps.js`, `mapPoints.js`, `streetView.js`, `MapController`, `GeocodingService`, `Proximity/*`, `Model3DViewer`, `Tour3D`, `ModelOptimizer`, migrations `2026_10_*`; testes `MapTest`, `GeocodingServiceTest`, `AiProximitySearchTest`, `MapboxPlacesServiceTest`.
- **Situação da busca inteligente:** o código e os testes existem (com `Http::fake()`), mas **a qualidade real dos resultados não foi verificada**: depende do provedor de IA ativo, de `MAPBOX_NEARBY_ENABLED`, das chaves e de imóveis geocodificados. Tratar como **"implementada, qualidade em aberto"** até teste manual com o provedor real. Relatórios do TCC não substituem essa verificação.
- **Dependências:** `AiSearchResult`, `Proximity/*`; imóveis sem coordenadas ficam fora da busca por proximidade (a nota é exibida). Otimizar o mapa pode tocar a busca por localização (Sprint 06).

### 6.6 Sprint 06 — 27/10/2026 a 09/11/2026 (**Planejado, não executada**)
- **Meta (TCC):** correção das imagens, refinamento do login, otimização das funções de mapa.
- **Documentado:** Retrospectiva já escrita como "todas as tarefas concluídas, sem pendências" e Review prevendo imagens corretas, login refinado e mapa mais rápido. **Não aceitar como prova.**
- **Código:** nenhuma alteração da sprint aplicada. Auditoria de 2026-10-26 feita; achados em `SPRINT06-PENDENCIAS.md`.
- **Plano (resumo):**
  - *Onda 1 (baixo risco):* `onAuthRequired` estável em `AppShell` (modal reabre sozinho ao fechar em rota protegida); `catch` no `signOut`; validar tipo e tamanho (5 MB) da imagem no front; placeholder/`onError`/`loading="lazy"` nas imagens; `removeMedias` só remove imagens; descartar coordenadas inválidas (fora de faixa ou 0,0) em `/map/points`, `MapPage` e Street View; `throttle` em `/map/summaries`; deduplicar resumos em voo (`mapPoints.js`); `key` por coordenada no Street View.
  - *Onda 2 (exige aprovação):* `throttle` no login; senha `min:8`/`max:72` e CPF `digits:11` + dígito verificador no servidor; tratamento global de 401 em `api.js`/`AuthContext`; não apagar coordenadas por falha de rede em `GeocodingService`; reduzir `NOMINATIM_LOCK_WAIT`/`NOMINATIM_TIMEOUT` no `.env.example`.
- **Critérios de aceite:**
  1. Imagens: foto de anúncio aparece em card, galeria, mapa e edição; arquivo ausente mostra placeholder; arquivo >5 MB ou não imagem é recusado no front com aviso; excluir/substituir foto remove registro e arquivo; modelo 3D não é apagado por `remove_media_ids` de imagem.
  2. Login: fechar o modal de login numa rota protegida não o reabre; erros de login/cadastro (400, 422, 429, 503 `cpf_api_unavailable`) aparecem com mensagem em pt-BR; visitante continua navegando, pesquisando e vendo mapa sem login; publicar, gerenciar e administrar continuam exigindo login/admin; sessão expirada encerra a sessão.
  3. Mapa: pino só com coordenada válida; sem requisições duplicadas de resumo; Street View só carrega sob demanda; falha de API/chave mostra estado de erro; a busca inteligente por localização não regride.
  4. Suíte do backend e do frontend verdes, `npm run lint` e `npm run build` sem erro, `pint --test` conferido, `git diff` revisado.
- **Verificações manuais obrigatórias** (não há teste de componente): modal de login em `/perfil`; imagem quebrada; mapa e `MapPreview` no celular (`100vh` vs `100dvh`); Street View sem chave.
- **Dependências:** contratos 1, 3, 4, 6, 7 e 8 (seção 7); `api.js`; `AdvertisementService`; `GeocodingService`.

## 7. Integrações e contratos frontend/backend

Frontend e backend foram ajustados juntos; mudar um lado sem o outro quebra a tela. Antes de alterar qualquer um destes, ache os consumidores (`Grep` em `Front-end/src` e `Backend/tests`) e ajuste testes dos dois lados:

1. Formato de login/cadastro: `{message, access_token, token_type: "Bearer", user}`.
2. Paginação padrão do Laravel (`data`, `links`, `meta`) nas listagens de anúncio; `per_page` aceita até 50 (`index`), padrão 20.
3. Campos de `AdvertisementListingResource`/`DetailResource`/`OwnerResource` (inclui `kind`, `images`, `model_3d`, `model_3d_size`, `owner`, `is_favorited`, `bedrooms`, `latitude/longitude/location_precision`).
4. Erros de validação 422 com `errors{campo:[msg]}`; mensagens da API são em pt-BR.
5. Parâmetros de filtro de `GET /advertisements`: `type, business_type, q, property_type, rooms (mínimo), min_price, max_price, category, per_page`.
6. Códigos de erro estáveis no campo `error` (`ai_unavailable`, `cpf_api_unavailable`).
7. `GET /map/points` e `GET /map/summaries?ids=1,2` (máx. 50 ids).
8. Visibilidade condicional de contato/endereço (seção 4.1, Resources).

Integrações externas (todas com falha tratada e log; **nunca** chamar o serviço real em teste, usar `Http::fake()`): API de CPF (cadastro, `timeout(60)`), IBGE e ViaCEP, Nominatim (`NOMINATIM_EMAIL` obrigatório), Overpass, Mapbox, Google Places, Gemini ou provedor OpenAI-compatível. Chaves ficam no `.env` do Backend (não lido) ou, no front, só a chave pública de navegador do Google Maps.

## 8. Decisões técnicas e limitações conhecidas

Decisões do grupo: coordenadas públicas (privacidade só no endereço textual e CEP); token Bearer em `localStorage`; Street View e mapa atrás de chave de navegador; IA só para autenticados; rotas legadas mantidas; `status`/`type` do anúncio decididos pelo servidor.

Inconsistências conhecidas (documentadas, **não corrigir sem pedido**):

- Senha sem mínimo/máximo no servidor (`UserStoreRequest`: apenas `required|confirmed|string`); o front exige 8 a 72.
- CPF sem dígito verificador no backend (só no front); `UserLoginRequest` não exige dígitos.
- Login sem `throttle`; credenciais inválidas respondem **400** (não 401).
- Tokens sem expiração (`config/sanctum.php`: `expiration => null`); token em `localStorage`; `PUT /users/{id}` troca a senha sem exigir a atual.
- Cadastro depende da API externa de CPF com `timeout(60)`; sem cache nem circuit breaker.
- `GET /advertisements/mine` retorna tudo com `get()` (sem paginação); `per_page` público chega a 50.
- Contatos por anúncio não implementados (`ContactsController`/`Contact` são stubs); sem recuperação de senha.
- `User` não implementa `MustVerifyEmail`; a notificação de verificação é enviada no cadastro mas não é exigida.
- Rotas legadas `properties`/`services` duplicam o domínio de anúncios.
- Geocodificação síncrona na criação/edição; falha de rede apaga coordenadas existentes (`GeocodingService`).
- Grafias históricas em migrations/enums/models; `AdvertisementsController` mistura `use` e nomes totalmente qualificados.
- `bootstrap/cache/*.php` e `database/database.sqlite` existem no disco (SQLite ignorado pelo `.gitignore` do `database/`).
- Lógica de prévia/limite de imagem duplicada entre `CreateAdPage` e `EditAdPage`.

## 9. Pendências e riscos

- **Sprint 06** inteira (seção 6.6) e os itens deixados de lado em `SPRINT06-PENDENCIAS.md` (decisões de produto, imagens, login, mapa, lacunas de teste).
- **Busca inteligente:** qualidade real em aberto (6.5); validar com o provedor ativo antes da apresentação.
- **Requisitos do TCC sem implementação:** RF003, vídeo (RF010/RF006), contatos por anúncio (RF011), filtro de área (RF005), métricas de visualização (RF018), recuperação de senha (RF017), advertência/suspensão de usuário, consentimento LGPD (RNF012), backup (RNF014), auditoria (RNF020), i18n (RNF016). Antes de implementar qualquer um, decidir com o grupo se entra ou se é registrado como limitação no TCC.
- **Riscos de regressão:** `AdvertisementService`, autenticação, privacidade nos Resources, IA/proximidade, mapa/geocodificação, exclusão de conta, migrations.
- **Sem teste de componente React nem E2E:** mudanças em páginas/componentes exigem verificação manual no navegador.
- Produção, HTTPS, CI/CD e backup: não confirmados no workspace.

## 10. Instruções operacionais para Claude Code e ECC

### 10.1 Para o ECC e o Claude Code

1. **Consulte este arquivo antes de implementar** qualquer funcionalidade.
2. **Respeite o histórico das sprints** (seção 6): não reimplemente o que já existe; procure primeiro no código (`Grep`/`Glob`) e nas tabelas de requisitos.
3. **Preserve os contratos** entre Laravel e React (seção 7).
4. Na última sprint, **priorize correção e estabilidade**, não funcionalidade nova.
5. **Planeje antes de alterações relevantes** e espere confirmação quando for pedido (regra 11 abaixo).
6. Use agentes e skills do ECC **só se existirem na sessão e forem necessários** (ex.: `ecc:code-reviewer`, `ecc:security-reviewer`, `ecc:php-reviewer` para PHP, `ecc:react-reviewer` para React). Confirme na lista da sessão antes de invocar; não há reviewer específico de Laravel. Evite que agentes paralelos editem os mesmos arquivos.
7. Execute testes e revisões **com as ferramentas reais do projeto** (seção 11).
8. **Sem refatorações abrangentes.**
9. **Não declare uma funcionalidade concluída sem evidência** (código lido, teste executado com resultado). Retrospectiva do TCC não é evidência.
10. Não reinstale nem reconfigure o ECC; não edite `.claude/` sem pedido.

### 10.2 Regras operacionais (preservadas)

1. **Ler antes de editar.** Leia o arquivo e seus consumidores (controller, request, service, resource, teste e a chamada em `Front-end/src/services`).
2. **Preservar** funcionalidades, contratos e comportamento existente. Siga o padrão real do código, mesmo que difira do "jeito Laravel".
3. **Sem novas camadas, bibliotecas ou abstrações** sem justificativa explícita. Nada de Repository/Action/DTO novo.
4. **Mudanças pequenas, localizadas e reversíveis.** Sem renomear grafias históricas (`DocumenStatus`, `Advertisement_tag`…) nem limpar código legado.
5. **Banco:** nada destrutivo. Proibido `migrate:fresh`, `migrate:rollback`, `db:wipe`, `db:seed` sobre o banco de desenvolvimento, apagar `database.sqlite` ou rodar `mapa:apagar-carga` sem aprovação. Migrations novas: só aditivas e reversíveis, com nome datado depois da última (`2026_10_09_000000_split_properties_address`).
6. **Não ler, editar nem imprimir** `.env`, `mimo-ai-proxy/.env`, `mimo.db`, `auth.json`, chaves ou tokens. Usar `.env.example` como referência. Nunca registrar segredos, CPF, tokens ou senhas em logs, testes ou respostas.
7. **Sem instalar ou atualizar dependências** (composer/npm/go) sem aprovação.
8. **Sem commit, push, deploy ou `git reset/checkout --` automáticos.** Entregar o diff para o usuário decidir.
9. **Frontend ↔ backend:** ao mudar um contrato, liste os dois lados no plano e atualize os testes de ambos (`Backend/tests/Feature`, `Front-end/tests`).
10. **Testes:** toda alteração de comportamento ganha ou atualiza teste. Nunca afirmar que testes passaram sem executá-los e mostrar o resultado; se não rodou, dizer que não rodou.
11. **Tarefas complexas** (mais de ~3 arquivos, contrato, banco, auth): apresentar plano e esperar confirmação antes de editar. Tarefas de baixo risco e bem definidas podem seguir sem confirmar cada alteração.
12. **Segurança:** validação sempre no servidor (FormRequest), autorização por dono/admin, nunca confiar em `status`/`type`/`created_by` vindos do cliente, respeitar a privacidade dos Resources.
13. Ao abrir arquivo grande ou fazer varredura ampla, prefira Grep/Glob a ler tudo. Use caminhos absolutos; este workspace tem espaço no nome (`HomeLink S5`), então **sempre aspas**.
14. Documentos acadêmicos (`Docs/*.docx`) e `SPRINT06-PENDENCIAS.md`: não editar sem pedido.

## 11. Procedimentos de testes, validação e entrega

Todos a partir de `Ximoveis-tcc-integrado/`. Se `php` não estiver no PATH, use o portátil `.runtime/php/php.exe`.

```bash
# Backend (em Backend/)
../.runtime/php/php.exe artisan test --compact      # ou: composer test (roda config:clear antes)
../.runtime/php/php.exe artisan test --filter=NomeDoTeste
../.runtime/php/php.exe vendor/bin/pint --test       # estilo; sem --test ele REESCREVE arquivos
../.runtime/php/php.exe artisan route:list --path=api

# Frontend (em Front-end/)
npm test          # node:test; roda tests/*.test.mjs
npm run lint
npm run build

# Subir tudo (Windows): iniciar.bat  -> API em 127.0.0.1:8000 (php -S, não artisan serve), site em localhost:5173
```

- Os testes do backend usam SQLite `:memory:`, fila `sync`, cache `array` e desligam rede externa (`phpunit.xml`). Testes novos devem usar `Http::fake()` e `RefreshDatabase`; nunca chame serviço externo real. Os 3 ignorados dependem de `RUN_GEMINI_INTEGRATION_TESTS`.
- Os testes do frontend cobrem `services/` e `utils/`; **não há teste de componentes React nem E2E**.
- Testes por área: `Backend/tests/Feature` (`AuthControllerTest`, `UserRegistrationTest`, `UserController*Test`, `Advertisement*Test` incl. `AdvertisementImagesTest`, `Model3D*`, `MapTest`, `GeocodingServiceTest`, `AiProximitySearchTest`, `MapboxPlacesServiceTest`, `AdminPanelControllerTest`, `AccountDeletionTest`), `Backend/tests/Unit` (`UserServiceIsAdminTest`, `ProximityTest`); `Front-end/tests/*.test.mjs` (`api`, `authService`, `authStorage`, `validators`, `masks`, `adForm`, `mapPoints`, `streetView`, `userService`, `adminService`).

**Fluxo obrigatório por tarefa:**

1. **Entender:** comportamento atual, arquivos afetados e contratos tocados.
2. **Plano resumido** (arquivos, risco, testes). Esperar confirmação se for complexo.
3. **Implementar** isolado, uma tarefa por vez.
4. **Testar:** rodar o teste mais específico, depois a suíte do lado afetado (`artisan test` e/ou `npm test` + `npm run lint`); `npm run build` e `pint --test` ao final de cada conjunto.
5. **Revisar o diff** (`git diff`, `git status`) procurando mudanças inesperadas, arquivos fora do escopo e segredos.
6. **Relatório:** o que mudou, o que foi executado (com resultado real), o que não foi verificado e os riscos restantes.

Linha de base atual: backend 374 passam/3 ignorados; frontend 175 passam; lint limpo (2026-10-26). Qualquer falha nova precisa ser investigada antes de seguir.

## 12. Fontes de referência e divergências documentais

### 12.1 Fontes

- **Código** (fonte de verdade).
- **TCC** `Ximoveis-tcc-integrado/Docs/TCC-PROJETO_TECNICO-GRUPO-02-VS-07.docx` (53 páginas): Quadros 1–5 (cronograma, sprints, equipe), 6–49 (RF001–RF023 e RNF001–RNF021), 50–53 (hospedagem), 54–59 (relatórios das sprints). O Diagrama de Caso de Uso, o Hierárquico, o DER conceitual e lógico, o Dicionário de Dados, o print da tela principal e as Considerações Finais são **imagens ou campos vazios** no arquivo ("Print do Diagrama", "Texto"): não foram lidos.
- `SPRINT06-PENDENCIAS.md` (auditoria de 2026-10-26).
- `INSTALACAO.md` e `README.md` (topo): válidos para instalação em Windows.
- **Desatualizados (não usar como fonte):** `Backend/Relatorio_Review_TCC_HomeLink.md` (14/09/2026) e `Backend/Tarefas_Implementacao_TCC_HomeLink.md` (úteis só para o histórico de RF/RNF, anteriores à IA, mapa, geocodificação, 3D, Street View e painel admin); `Front-end/MUDANCAS-AUTENTICACAO.md` e `Front-end/docs/autenticacao.md` (citam `Ximoveis-tcc-main/` e `AuthTokenService`, que não existem); `Backend/README.md` e o texto do `README.md` raiz após a seção HomeLink (README padrão do Laravel).

### 12.2 Divergências entre o TCC e o código

| Tema | TCC afirma | Código mostra |
|---|---|---|
| Banco | PostgreSQL + PostGIS (buscas por raio) | **SQLite**; proximidade via Overpass/Mapbox/Google Places |
| Mapa principal | OpenStreetMap com **Leaflet** (gratuito, 39 KB) | **Google Maps JS** + markerclusterer; sem Leaflet |
| Street View | Google, sob demanda | Igual (confirmado) |
| IA | Gemini API (free tier) | Gemini por padrão, **ou** provedor OpenAI-compatível via `AI_PROVIDER` e `mimo-ai-proxy` |
| Cliente HTTP | Axios ou Fetch | `fetch` próprio (`api.js`) |
| Ambiente local | XAMPP (Apache + MariaDB) | PHP portátil + `php -S` (`iniciar.bat`) |
| Mídia | Fotos JPG/JPEG/PNG até 10 MB; vídeo MP4 até 100 MB; conversão WebP | Fotos `image` até **5 MB**; **sem vídeo**; sem conversão WebP vista |
| Contatos | Até 3 por anúncio, públicos | Contato do cadastro do anunciante, **só para autenticados** |
| Recomendações na home | RF003 | Removido do código |
| Paginação | Máx. 20 por página | Padrão 20, `per_page` até **50** |
| Validação de anúncio | Foto e contato obrigatórios | Opcionais |
| Recuperação de senha | RF017 | Ausente |
| Administração | Analisar denúncias, advertir, suspender/excluir conta | Sem advertência nem suspensão |
| Sprint 06 | Retrospectiva já concluída | Não executada |
| Texto de Materiais e Métodos | Cita "móveis", "carrinho de compras", "mobiliária", gateways de pagamento, frete, SSR/SEO de produtos | **Resíduo de outro projeto**: o HomeLink é marketplace de imóveis, sem carrinho nem pagamento. Corrigir no TCC, não no código |
| Login | "Exigir login com CPF" | Login aceita CPF **ou** e-mail |

### 12.3 Não confirmado

- Conteúdo e valores dos `.env` (propositalmente não lidos). Provedor de IA realmente ativo (`gemini` é o padrão; o `.env` pode usar `openai` via `mimo-ai-proxy`).
- Existência de CI/CD, ambiente de produção, HTTPS, banco/armazenamento de produção, backup.
- Relação real com o remoto GitHub (`INSTALACAO.md` cita `samikaze1977/Ximoveis-tcc`, branch `integracao/homelink-zip`); `Ximoveis-tcc-integrado` não tem `.git` próprio aqui.
- Comportamento de `npm run build` e `pint --test` na base atual.
- Qualidade real dos resultados da busca inteligente (6.5); desempenho (RNF001, RNF002, RNF018), responsividade, acessibilidade e compatibilidade de navegadores (RNF005–RNF008).
- Detalhes internos de `mimo-ai-proxy` (Go) além do README; é infraestrutura de apoio, não parte da API Laravel.
