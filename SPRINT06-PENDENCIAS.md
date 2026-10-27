# Sprint 06 — Itens deixados de lado e causa provável

Data da auditoria: 2026-10-26. Origem: leitura de código por três agentes somente-leitura (imagens, login, mapa). **Nada foi reproduzido no navegador** e os agentes não leram o conteúdo dos testes existentes; "causa provável" é hipótese a partir do código, não diagnóstico confirmado. Caminhos relativos a `Ximoveis-tcc-integrado/`.

Legenda de confiança: **Confirmado** = visto no código; **Suspeita** = depende de execução ou de ambiente.

## 1. Decisão de produto (não corrigir sem pedido)

| Item | Causa provável | Impacto | Se for corrigir |
|---|---|---|---|
| Troca de senha sem exigir a senha atual (Confirmado) | `UserController.php:147-163`: `PUT /users/{id}` aceita `password` apenas com token válido; não há `current_password`. Os outros tokens também não são revogados. | Quem obtiver o token (guardado em `localStorage`) toma a conta de forma permanente. | `current_password` obrigatório quando `password` vier; apagar os outros tokens do usuário. |
| Admin redefine senha ou apaga conta de qualquer usuário, inclusive outro admin (Confirmado) | `isAdminOrOwner` libera `update`/`destroy` para admin. | Risco aceito de projeto, mas não documentado como regra. | Registrar como regra ou bloquear admin→admin. |
| Sem recuperação de senha (Confirmado) | Não existe rota nem tela; já listado no CLAUDE.md §10. | Usuário que esquece a senha não consegue voltar. | Funcionalidade nova (rota, e-mail, tela): fora de uma sprint de estabilização. |
| Sem retorno automático à página de origem após login (Confirmado) | Login é modal (`LoginModal.jsx:69-70`), não há rota `/login`; a proteção está dentro de cada página, sem guard de rota nem catch-all/404 em `App.jsx`. | Usuário continua na mesma URL; funciona, mas sem "voltar para onde estava". | Só faria sentido junto de guard de rota; mudança de arquitetura. |

## 2. Imagens

| Item | Causa provável | Impacto |
|---|---|---|
| Arquivo apagado antes do commit no update (Suspeita) | `AdvertisementService.php:261`, `removeMedias` (347-357) e `deleteFile` (381-388) apagam o arquivo dentro de `DB::transaction`. Se uma etapa posterior falhar e houver rollback, o registro volta e o arquivo não. Arquivos em disco não são transacionais (já conhecido). | Registro apontando para arquivo inexistente (imagem quebrada). Raro: exige falha após a remoção. |
| Sem reordenar fotos nem escolher a capa (Confirmado) | Ordem = max+1 (`AdvertisementService.php:166-183`); a capa é a primeira (`AdvertisementListingResource.php:91`, `DetailResource.php:124-128`). | Para trocar a capa é preciso remover fotos. Recurso novo, não bug. |
| Dica diz "JPG ou PNG", servidor aceita gif/webp/bmp/avif (Confirmado) | Texto em `CreateAdPage.jsx:235` e `EditAdPage.jsx:370`; regra `image` do Laravel é mais ampla. | Inconsistência de mensagem. Alinhar exige decidir os formatos (`mimes:`), que é contrato de validação. |
| `key={image + index}` na galeria (Confirmado, cosmético) | `ImageGallery.jsx:47`. | Sem efeito visível hoje. |
| Lógica de prévia/limite duplicada entre Create e Edit; validação duplicada entre Store e Update Request (Confirmado) | Evolução separada das duas telas. | Risco de divergência futura. Refatorar viola a regra da sprint. |
| Limite de 55M por arquivo do modelo 3D não confirmado (Suspeita) | Só `scripts/instalar.ps1:137-138` foi lido (upload 55M, post 100M). | Modelo 3D grande pode falhar com 413. Conferir com arquivo real. |
| Produção exige mesmo domínio ou proxy para `/storage` (Confirmado) | URLs são salvas como `/storage/...` relativas (decisão de projeto); em dev o Vite faz proxy (`vite.config.js:19`). | Imagens quebram se front e API ficarem em domínios diferentes sem proxy. |

## 3. Login e sessão

| Item | Causa provável | Impacto |
|---|---|---|
| Credenciais inválidas respondem 400 e não 401 (Confirmado) | `AuthController.php:29-33`. Já listado no CLAUDE.md §10. | Semântica HTTP; o front depende de `data.message`. Mudar exige ajustar testes dos dois lados. |
| Enumeração leve de usuário por tempo de resposta (Confirmado, baixa) | `AuthController.php:29`: usuário inexistente não passa por `Hash::check`. | Diferença de tempo revela se o CPF/e-mail existe. |
| Tokens sem expiração (Confirmado) | `config/sanctum.php`: `expiration => null`; já em CLAUDE.md §10. | Token vazado vale para sempre. |
| Cadastro depende da API de CPF com timeout de 60 s, sem cache nem circuit breaker; front sem timeout no `fetch` (Confirmado) | `UserService.php:114`; `RegisterModal` só mostra "Cadastrando...". | Cadastro pode ficar até 1 min travado se a API externa estiver lenta. |
| CPF cancelado/suspenso devolve o mesmo 400 genérico (Confirmado) | `UserController.php:71-75`; erro cai no `FormAlert`, não no campo CPF. | Mensagem pouco específica. |
| Conta criada mas cliente recebe 500 se o envio de e-mail falhar (Suspeita) | `UserController.php:77-80`: `save()`, `createToken` e `sendEmailVerificationNotification()` sem transação. Com driver `log` não falha; com SMTP real, sim. | Conta existe e o usuário acha que o cadastro falhou. |
| Resposta de login/cadastro inclui o CPF do próprio usuário (Confirmado) | `$user` serializado inteiro; vai para o `localStorage`. | Aceitável (só o dono vê), mas amplia o que um XSS vazaria. |
| Admin concedido só vale no próximo login (Confirmado) | Admin é decidido pelo nome do token (`UserService.php:18`). | Comportamento esperado; avisar quem testa. |
| Mapeamento de erro por campo incompleto (Confirmado) | Falta `password` no login e `cpf` no cadastro quando o 400 não traz `errors`. | Erro aparece só no alerta geral. |

## 4. Mapa

| Item | Causa provável | Impacto |
|---|---|---|
| Geocodificação síncrona na criação/edição (Confirmado) | `AdvertisementService.php:84,282` e `PropertiesController.php:68,122`: até 4 tentativas, cada uma com lock (5 s), intervalo (1 s) e timeout (5 s). | Com Nominatim lento, resposta de 20 s ou mais; com `php -S` (processo único) isso trava a API inteira. Mitigação em G2 da Onda 2. |
| Falha de rede apaga coordenadas existentes (Confirmado) | `GeocodingService.php:41-47`: o `catch` chama `save($property, null)`. O comando `imoveis:geocodificar` só pega `whereNull('latitude')` (`routes/console.php:29`) e não há agendamento. | Ao editar o endereço com o Nominatim fora do ar, o imóvel some do mapa até alguém rodar o comando. Em G1 da Onda 2. |
| Sem `NOMINATIM_EMAIL` a geocodificação desliga em silêncio (Confirmado) | `GeocodingService.php:33`: só registra no log. | Imóveis sem pin sem aviso visível. |
| Sem cache por endereço no Nominatim (Confirmado) | Cada imóvel consulta de novo. | Aceitável pela política do Nominatim; só custo de tempo. |
| Busca com IA por proximidade: até 20 chamadas Mapbox sequenciais, sem cache (Confirmado) | `NaturalLanguagePropertySearchService.php:32-50`: `searchNearby` dentro de `filter`, por candidato. `throttle:10,1` limita o abuso. | Busca lenta e consumo da cota. Está no limite do que a sprint permite mexer na IA. |
| `request('page')` dentro do service de busca (Confirmado) | Acoplamento do service ao request. | Só manutenção. |
| Mapa sempre abre no Brasil inteiro (Confirmado) | `MapPage.jsx:83`: `fitBounds(BRAZIL_BOUNDS)` e nenhum `fitBounds` nos pontos. | Decisão de produto. |
| Listeners e objeto `map` não destruídos no unmount; `setVisible(false)` ausente no Street View (Suspeita, baixa) | `MapPage.jsx:99,138-139`, `StreetViewImovel.jsx`. Vão embora com o GC. | Nenhum vazamento observado na leitura. |
| `gm_authFailure` atribuído direto (Confirmado, baixa) | `googleMaps.js:72`. | Outra biblioteca com o mesmo hook seria sobrescrita; sem impacto hoje. |
| "Tentar de novo" descarta o cleanup (Suspeita) | `MapPreview.jsx:71`. | Resposta atrasada de clique antigo pode sobrescrever o estado. |
| Altura do mapa e do `MapPreview` no celular (Não verificado) | `100vh` vs `100dvh` e a barra de endereços; CSS não lido. | Possível corte do mapa no mobile. **Requer teste manual.** |

## 5. Lacunas de teste e verificação

- Sem teste de componentes React nem E2E (CLAUDE.md §7): `App`, `AuthContext`, `LoginModal`, `PropertyCard`, `ImageGallery`, `MapPage`, `MapPreview`, `StreetViewImovel`, `googleMaps.js`. Toda correção nesses arquivos exige verificação manual no navegador.
- Backend sem teste conhecido para: comando `imoveis:geocodificar` (não localizado, busca não exaustiva), throttle de `/map/summaries`, `/map/points` com coordenadas (0,0) ou fora de faixa, regras de senha/CPF no servidor, throttle de login.
- `npm run build` e `pint --test` ainda não foram executados.
