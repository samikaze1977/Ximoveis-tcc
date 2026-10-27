# Review técnico do TCC HomeLink

Data da análise: 14 de setembro de 2026  
Escopo analisado: documento `RNF_RF (3).docx` e código-fonte do `HomeLink.zip`

## Conclusão executiva

O HomeLink já possui uma base funcional consistente para um marketplace: autenticação por e-mail ou CPF, cadastro e perfil, listagem pública, filtros, busca textual, criação e edição de anúncios de imóveis e serviços, estados de publicação, exclusão, favoritos, denúncias, galeria de imagens e armazenamento de modelo 3D. O front-end possui testes unitários úteis e organização razoável entre páginas, componentes, serviços e utilitários.

O sistema, porém, ainda não cumpre o conjunto de requisitos declarado no documento. As maiores lacunas estão justamente nos diferenciais apresentados no nome e no escopo do TCC: recomendação personalizada, busca por linguagem natural, geração de descrição com IA, mapa, Street View e visualização interativa de modelo 3D. Também faltam contatos configuráveis por anúncio, vídeos, métricas de visualização, recuperação de senha e fluxo administrativo de moderação.

Situação dos requisitos funcionais:

| Situação | Quantidade | Percentual |
|---|---:|---:|
| Atende | 7 | 30,4% |
| Atende parcialmente | 11 | 47,8% |
| Não atende | 5 | 21,7% |
| Total | 23 | 100% |

Situação dos requisitos não funcionais:

| Situação | Quantidade | Percentual |
|---|---:|---:|
| Atende | 1 | 4,8% |
| Atende parcialmente | 6 | 28,6% |
| Não atende | 9 | 42,9% |
| Não comprovado no material | 5 | 23,8% |
| Total | 21 | 100% |

Esses percentuais não são uma nota acadêmica. Eles representam aderência estrita ao texto atual dos requisitos. Um requisito parcial pode ter bastante código pronto, mas ainda falhar em uma condição obrigatória.

## Principais riscos para apresentação à banca

1. **O produto se apresenta como sistema com IA, mas as duas funções de IA estão ausentes.** `AISearchBox.jsx:8-11` contém apenas um `TODO`, sem chamada de API. Não há módulo de recomendação nem geração de descrição.
2. **Street View e 3D aparecem na interface como placeholders.** `StreetViewPlaceholder.jsx:29-39` informa que a integração estará disponível futuramente. `Model3DPlaceholder.jsx:4-14` sempre mostra indisponibilidade, mesmo que a API devolva `model_3d`.
3. **O RF023 não é garantido pelo servidor.** `AdvertisementStoreRequest.php:57-60` aceita descrição e imagens nulas. Não há validação nem persistência dos contatos exigidos. Assim, é possível publicar anúncio sem foto e sem contato.
4. **O requisito de mídia diverge do código.** RF010 e RNF013 exigem JPG, JPEG, PNG e MP4, com imagem até 10 MB e vídeo até 100 MB. O código aceita somente imagens, usa a regra genérica `image` e limita cada uma a 5 MB (`AdvertisementStoreRequest.php:59-60`).
5. **Os requisitos operacionais não têm evidência.** Não há configuração ou documentação de disponibilidade, HTTPS, backup, retenção de logs, monitoramento, teste de carga, navegadores ou recuperação de desastre.
6. **Há fragilidades de segurança incompatíveis com o RNF010.** O login não possui rate limit; o backend não impõe senha mínima; tokens não expiram (`config/sanctum.php:53`); e o token fica no `localStorage` (`authStorage.js:29-44`), ampliando o impacto de eventual XSS.
7. **O projeto não é reprodutível a partir do pacote recebido.** O ZIP inclui `vendor`, `node_modules`, banco SQLite, logs, cache, arquivos enviados e `.git`. Apesar disso, o build falhou porque faltou o binário nativo `@rollup/rollup-linux-x64-gnu`. Dependências geradas não devem ser distribuídas como fonte.

## Matriz de requisitos funcionais

### RF001 a RF023

| ID | Situação | Evidência encontrada | Falta ou melhoria necessária |
|---|---|---|---|
| RF001 | Atende | Home, listagens e detalhes usam endpoints públicos; `AdvertisementsController` libera `index` e `show` sem autenticação. | Ajustar o texto do RF001, pois favoritos e denúncias também exigem login, contradizendo a frase “login somente será exigido” para criar ou gerenciar anúncios. |
| RF002 | Atende | Criação, edição e exclusão exigem Sanctum; cadastro exige CPF e consulta seu status; login aceita CPF. | Reduzir o timeout da API de CPF, adicionar retry controlado e documentar indisponibilidade. Hoje o cadastro pode ficar aguardando até 60 segundos (`UserService.php:106-121`). |
| RF003 | Não atende | A página inicial lista anúncios mais recentes (`HomePage.jsx:51-57`). | Registrar eventos de busca/visualização, definir perfil do usuário, criar algoritmo de recomendação, endpoint e testes de relevância. |
| RF004 | Não atende | Há somente `StreetViewPlaceholder`, com texto “em breve”. | Geocodificar endereço, integrar a API escolhida, tratar consentimento/chave/limites/falhas e renderizar panorama real. |
| RF005 | Parcial | Existem filtros por venda/aluguel, tipo de imóvel, quartos, preço, texto e categoria. | Implementar filtro por área, exigido no documento. Definir também se quartos significa valor exato ou mínimo; o código usa mínimo. |
| RF006 | Parcial | A página de detalhes, galeria de fotos e contato do dono existem. | Faltam mapa, vídeos e viewer 3D. O endereço exato e os contatos são ocultados de visitantes, enquanto o requisito prevê exibição no detalhe. Alinhar regra de privacidade e produto. |
| RF007 | Não atende | Não existe mapa interativo nem serviço de geolocalização. A coluna `coordinates` não é preenchida. | Implementar geocodificação, persistir coordenadas, mapa, marcadores, limites geográficos e fallback. |
| RF008 | Parcial | Upload, armazenamento, substituição e remoção de `.glb`/`.gltf` existem no backend. | O front ignora a URL recebida e sempre renderiza um placeholder. Adicionar viewer com rotação, zoom e navegação e validar desempenho. |
| RF009 | Atende | `sale` e `rent` são persistidos como `BusinessType`, usados em criação, edição, busca e listagem. | Padronizar os vocabulários entre front e backend para reduzir traduções `sale/Sale/venda`. |
| RF010 | Parcial | Upload de fotos funciona e há limite de oito fotos. | Adicionar MP4. Restringir explicitamente imagens a JPG/JPEG/PNG. O requisito não cita modelo 3D neste item; documentá-lo separadamente. |
| RF011 | Parcial | A página usa nome, telefone e e-mail globais do proprietário. | Não existe cadastro de até três contatos por anúncio. A tabela e o controller de contatos estão incompletos e a FK original aponta para tabela singular inexistente. Os contatos também não são públicos para visitantes. |
| RF012 | Atende | O dono pode editar campos comuns, detalhes do imóvel/serviço, status, fotos e modelo 3D. Há verificação de propriedade e transação. | Adicionar edição de contatos e vídeos quando implementados. Revisar a promessa “qualquer campo”, pois a natureza imóvel/serviço não pode mudar. |
| RF013 | Atende | O status suporta ativo, pausado e encerrado; a edição altera status e a exclusão remove anúncio, detalhes e mídia. | Diferenciar claramente “encerrar” de “remover” na documentação e na interface. |
| RF014 | Atende | `scopeSearch` procura por palavras em título, descrição, cidade, estado, bairro, endereço e categoria. | Criar índices ou mecanismo de busca adequado para escala; limitar a seis palavras pode surpreender o usuário e precisa ser documentado. |
| RF015 | Não atende | O formulário de IA não executa ação e não há endpoint ou serviço de interpretação. | Implementar extração estruturada, validação da saída, confirmação dos filtros interpretados, fallback e testes de precisão. |
| RF016 | Não atende | Não há campo, endpoint ou integração para geração de descrição. | Implementar assistente, edição antes da publicação, proteção contra prompt injection, validação de fatos e política de conteúdo. |
| RF017 | Parcial | Cadastro, login, alteração de nome/e-mail/telefone/avatar e exclusão de conta existem. | Implementar recuperação e redefinição de senha. O backend também deve impor senha mínima e máxima, não apenas o front-end. |
| RF018 | Parcial | “Meus anúncios” mostra anúncios em todos os estados; o perfil mostra contagens de imóveis, serviços e favoritos. | Faltam visualizações por anúncio e gerenciamento de preferências. `UserPreferencesController` está vazio e não há rastreamento de visualizações. |
| RF019 | Parcial | O mesmo fluxo cria anúncio de serviço com categoria, descrição, cidade, preço/unidade e contato do dono; anunciar exige conta com CPF. | O requisito pede região de atuação e contatos do anúncio. O código usa somente cidade e contato global da conta. |
| RF020 | Parcial | `/servicos` lista serviços e filtra por categoria; a busca textual alcança cidade e categoria. | Tornar explícito o filtro de região de atuação e definir o que constitui o diretório. Hoje é uma listagem genérica de anúncios. |
| RF021 | Atende | Favoritar, desfavoritar e listar favoritos estão implementados com autenticação, vínculo único e testes. | Paginar favoritos se o volume puder crescer. Atualmente a consulta usa `get()`. |
| RF022 | Parcial | Formulário, validação, autenticação, limitação de frequência e persistência de denúncia funcionam. | Não existe listagem, atribuição, análise ou encerramento administrativo; o próprio controller registra que a moderação ainda não tem tela. |
| RF023 | Parcial | Título, tipo, cidade, preço e diversos campos do tipo são validados no servidor. | Exigir ao menos uma foto e um contato. Definir precisamente “localização”. Hoje endereço e CEP são opcionais e não há contatos por anúncio. |

## Matriz de requisitos não funcionais

### RNF001 a RNF021

| ID | Situação | Evidência encontrada | Falta ou melhoria necessária |
|---|---|---|---|
| RNF001 | Não comprovado | Não há teste de carregamento, RUM, Lighthouse ou telemetria P95. | Definir ambiente, dispositivo, cache e massa de dados; executar teste reproduzível e anexar resultados. |
| RNF002 | Não atende | A busca usa vários `LIKE '%termo%'` e subconsultas `whereHas`; não há índices relevantes para status, tipo, cidade, preço ou quartos. | Popular 100 mil anúncios e medir P95. Para a meta de 2 s, considerar PostgreSQL, índices compostos, full-text e plano de consulta. |
| RNF003 | Não comprovado | Não há ambiente publicado, monitoramento, SLI/SLO ou histórico de uptime. | Definir hospedagem, health check, monitoramento e regra de cálculo mensal. |
| RNF004 | Não atende | Banco SQLite, arquivos locais e sessão/cache em arquivo impedem múltiplas instâncias compartilhando estado com segurança. | Migrar para banco gerenciado, storage de objetos, sessão/cache centralizados e executar teste com 1.000 usuários simultâneos. |
| RNF005 | Não comprovado | Não há matriz de navegadores, BrowserStack, Playwright, Cypress ou testes manuais registrados. | Testar as duas versões mais recentes e documentar evidência por navegador. |
| RNF006 | Parcial | Existem vários breakpoints CSS e tratamentos para mobile e redução de movimento. | Executar testes visuais em 360 px, tablet e desktop; corrigir overflow, toque, menu e formulários; manter evidências. |
| RNF007 | Não comprovado | Não há estudo de usabilidade nem medição do tempo de publicação. | Criar roteiro de teste com usuários novos, critérios de sucesso, amostra e resultados. |
| RNF008 | Parcial | Há labels, roles, estados de erro, botões com nome acessível e suporte a `prefers-reduced-motion`. | Fazer auditoria WCAG 2.1 AA com axe/Lighthouse e teclado. O modal não implementa focus trap nem restaura foco; textos e imagens precisam de revisão completa. |
| RNF009 | Atende | O Laravel aplica hash de senha; `UserService` usa `Hash::make`; a configuração define bcrypt com 12 rounds. | Adicionar teste explícito garantindo que nunca haja senha em texto puro e política de rehash. |
| RNF010 | Parcial | Eloquent reduz SQL Injection, React escapa texto por padrão, Sanctum protege rotas e há checagens de propriedade. | Adicionar rate limit no login, senha mínima no servidor, expiração/rotação de token, headers de segurança, CSP, revisão de uploads e testes OWASP. Evitar token de longa duração em `localStorage`. |
| RNF011 | Não comprovado | Os exemplos usam `http://localhost`; não há configuração de proxy, TLS ou deploy. | Configurar HTTPS no ambiente publicado, redirecionamento HTTP, HSTS e teste de certificado. |
| RNF012 | Parcial | Usuário consegue consultar, corrigir e excluir parte dos dados de sua conta. | Implementar consentimento e registro de versão, aviso de privacidade, exportação/acesso completo, base legal, retenção, revogação e processo de incidentes. Revisar envio do CPF a serviço externo. |
| RNF013 | Não atende | O sistema limita fotos a 5 MB, aceita tipos definidos pela regra genérica `image`, não aceita MP4 e usa limites próprios para 3D. | Alinhar validação a JPG/JPEG/PNG até 10 MB e MP4 até 100 MB, ou alterar formalmente o requisito se 5 MB for decisão do projeto. |
| RNF014 | Não atende | Não há rotina, agenda, armazenamento, retenção ou procedimento de restauração. | Automatizar backup diário, retenção de 30 dias e teste de restore com RTO de até 4 horas. |
| RNF015 | Parcial | Há 137 testes de front-end aprovados nesta revisão e 23 arquivos de teste no backend. O lint do front passou. | Medir cobertura real das regras críticas e provar 70%. O README raiz é o texto padrão do Laravel e não documenta arquitetura, setup integrado, API, decisões ou deploy. |
| RNF016 | Não atende | Interface contém textos pt-BR, mas estão hardcoded; `APP_LOCALE` e fallback do exemplo estão em inglês e não existem arquivos de tradução da aplicação. | Extrair mensagens para catálogos de tradução no front e no Laravel; definir locale pt-BR e fallback. |
| RNF017 | Não atende | Não há integração real de mapa ou geocodificação. | Criar adaptador de provedor, timeouts, retry/backoff, circuit breaker, quota, cache e fallback visual. |
| RNF018 | Não atende | Não existe renderer 3D nem teste de FPS/carregamento. | Implementar carregamento progressivo, limites de arquivo/polígonos/texturas, fallback e medição em dispositivo intermediário. |
| RNF019 | Não atende | Não existem módulos de IA. | Definir conjunto de avaliação, métricas, moderação, validação de entidades, edição/descarte, logs seguros e limites de confiança. |
| RNF020 | Não atende | Existe somente logging padrão de aplicação, com canal `single` e opção diária de 14 dias; não há eventos de auditoria nem retenção de seis meses. | Criar log de auditoria estruturado e imutável para ações especificadas, retenção de 180 dias e controle de acesso. Não registrar CPF, token ou senha. |
| RNF021 | Parcial | O padrão é 20 itens e o front solicita 20. | O endpoint aceita `per_page` até 50 (`AdvertisementsController.php:47,96`), contrariando “no máximo 20”. Fixar teto em 20. Paginar também “Meus anúncios” e favoritos. |

## Problemas nos próprios requisitos

O documento precisa ser revisado, não apenas o código.

### Contradições e ambiguidades

- RF001 afirma que o login “somente” será exigido para criar ou gerenciar anúncios, mas RF021 exige usuário autenticado para favoritar. A denúncia também foi implementada somente para autenticados.
- RF006 e RF011 sugerem que endereço e contatos ficam públicos no detalhe. O código deliberadamente os oculta de visitantes. É necessário decidir entre publicidade, prevenção de scraping e privacidade.
- RF004 depende do endereço para Street View, mas o endereço é opcional no formulário e não aparece no detalhe público.
- RF012 afirma que qualquer campo pode ser alterado. O código não permite transformar imóvel em serviço, decisão tecnicamente sensata. O requisito deve excluir a categoria estrutural ou explicar que a troca exige novo anúncio.
- RF023 usa “localização” sem dizer se basta cidade, se bairro é obrigatório ou se endereço e coordenadas são exigidos.
- RF005 não define se número de quartos e área são valores exatos, mínimos, máximos ou intervalos.
- RNF001, RNF002, RNF004, RNF007 e RNF018 precisam de protocolo de teste com ambiente e massa de dados definidos. Sem isso, podem gerar discussão subjetiva na banca.
- RNF019 usa termos não mensuráveis como “evitando informações incorretas”. Definir métricas, conjunto de teste e limiar aceitável.

### Requisitos que deveriam ser adicionados

- Autorização: somente dono ou administrador pode alterar/remover anúncio.
- Moderação: estados e ações da denúncia, responsáveis e prazo de tratamento.
- Privacidade do endereço e dos contatos, incluindo quem pode visualizar cada campo.
- Expiração e revogação de sessão/token.
- Política de senha e proteção contra força bruta.
- Regras de ordenação, consistência e exclusão de mídia.
- Critérios de recomendação e explicabilidade mínima.
- Observabilidade: health check, métricas, alertas e correlação de erros.
- Critérios de aceite por requisito e vínculo requisito → caso de teste → evidência.

## Análise da arquitetura e do código

### Pontos positivos

- Separação do front em páginas, componentes, serviços e utilitários.
- Separação do backend em controllers, requests, resources, models e services.
- Uso de `FormRequest` para boa parte da validação.
- Uso de transação para criação e edição de anúncio.
- Resources diferentes para listagem pública, detalhe e edição do dono, reduzindo exposição de dados.
- Checagem de dono/admin nas operações sensíveis.
- Favoritos idempotentes e protegidos por índice único.
- Denúncia impede autorrelato, duplicidade aberta e flooding básico.
- Busca e filtros mantêm estado na URL e paginação no front.
- Testes de front cobrem serialização, filtros, máscaras, validações, sessão, serviços e formatação.

### Problemas de alta prioridade

1. **Senha fraca pode ser enviada diretamente à API.** `UserStoreRequest.php:28` e `UserUpdateRequest.php:38` não impõem mínimo, máximo nem confirmação de senha atual para troca.
2. **Login sem throttling.** `routes/api.php` aplica throttle apenas a verificação de e-mail e denúncia.
3. **Tokens sem expiração e armazenados em localStorage.** Comprometimento via XSS teria duração indefinida até revogação manual.
4. **Fluxo de contatos não existe.** `ContactsController.php` e `Contact.php` são stubs; a FK em `create_contacts_table.php:24` aponta para `advertisement`, no singular, sem migration corretiva encontrada.
5. **Upload por extensão para 3D é insuficiente.** Aceitar `.glb`/`.gltf` apenas pelo nome não comprova conteúdo seguro. Arquivos precisam de validação estrutural, armazenamento isolado, headers corretos e limite de complexidade.
6. **A exclusão de arquivo não é transacional.** O banco pode sofrer rollback depois que um arquivo já foi apagado do storage (`AdvertisementService.php:249-284`). A documentação do código afirma atomicidade maior do que a tecnologia realmente garante.
7. **SQLite e storage local não suportam a escala declarada.** Além de impedir escalabilidade horizontal, tornam backup e concorrência mais frágeis.
8. **Faltam índices para as consultas centrais.** Status, tipo, cidade, dono, preço, quartos e categoria aparecem em filtros sem estratégia explícita de índice.
9. **Rotas `properties` duplicam o domínio de anúncios.** Há um fluxo legado separado, com controller e service diferentes, aumentando risco de criar propriedade/anúncio fora das regras atuais. Consolidar tudo em `advertisements` ou remover as rotas legadas.
10. **O cadastro depende integralmente de uma API externa de CPF.** Além do timeout de 60 segundos, não há cache, circuit breaker nem política de tratamento de dados definida.

### Problemas de manutenção e organização

- O README raiz é o README padrão do Laravel, sem instruções do HomeLink.
- O pacote contém dependências, caches, logs, banco local, mídia enviada e build. Isso aumenta tamanho, risco de vazamento e diferenças entre ambientes.
- Há vários controllers/models vazios herdados de scaffolding, o que dificulta distinguir código vigente de código abandonado.
- Há inconsistências de nomenclatura e erros históricos preservados em migrations: `DocumenStatus`, `propertys`, `citys`, `advertisement` e `minimun`.
- O front usa dados promocionais mockados, como “+48.000 imóveis”, sem vínculo com o banco (`data/mock.js:8`). Para um TCC, métricas fictícias devem ser removidas ou identificadas como protótipo.
- O sistema envia notificação de verificação de e-mail, mas `User` não implementa `MustVerifyEmail` e a verificação não é exigida para anunciar.
- A API retorna código 400 para credenciais inválidas; o convencional é 401. Isso melhora interoperabilidade e tratamento do cliente.

## Validações executadas nesta revisão

| Verificação | Resultado |
|---|---|
| Extração e inspeção visual do DOCX | 9 páginas renderizadas e legíveis; algumas tabelas são divididas entre páginas. |
| Testes do front-end | 137 aprovados, 0 falhas. |
| Lint do front-end | Aprovado, 0 erros. |
| Build do front-end | Não reproduzido: `node_modules` do ZIP não contém o binário nativo do Rollup para este ambiente. |
| Testes do backend | Não executados neste ambiente por ausência do interpretador PHP. Existem 23 arquivos de teste e 237 métodos/casos detectados estaticamente; isso não substitui uma execução atual. |
| Busca por marcadores de conflito | Nenhum `<<<<<<<`, `=======` ou `>>>>>>>` encontrado no código extraído. |

## Plano de ação recomendado

### Etapa 1 antes da próxima entrega

1. Decidir o escopo real do TCC: implementar IA, mapas e 3D ou rebaixar/remover esses requisitos do MVP.
2. Corrigir RF023 e RF011: modelar contatos por anúncio, exigir ao menos um contato e uma foto e garantir no backend.
3. Corrigir segurança básica: senha de 8 a 72 bytes no backend, confirmação da senha atual para troca, throttle no login e expiração de token.
4. Alinhar RF010/RNF013: vídeo e limites corretos, ou atualizar formalmente o documento.
5. Implementar recuperação de senha.
6. Limitar paginação pública a 20 e paginar favoritos e anúncios do dono.
7. Remover rotas/código legado de `properties` ou consolidar o fluxo.
8. Criar README completo e limpar o repositório.

### Etapa 2 para cumprir os diferenciais

1. Implementar busca em linguagem natural com saída estruturada e confirmação dos filtros.
2. Implementar geração assistida de descrição com edição obrigatória antes de publicar.
3. Implementar recomendação ou alterar RF003 para “anúncios recentes/destaques” se personalização não fizer parte do protótipo.
4. Implementar geocodificação, mapa e Street View com fallback.
5. Conectar a URL `model_3d` a um viewer real.
6. Adicionar rastreamento de visualizações e dashboard de métricas.
7. Criar painel de moderação de denúncias.

### Etapa 3 para comprovação dos RNFs

1. Migrar SQLite e storage local para componentes compatíveis com produção.
2. Criar pipeline de CI com instalação limpa, lint, testes, cobertura e build.
3. Executar testes de carga com 100 mil anúncios e concorrência definida.
4. Executar auditoria de acessibilidade, responsividade e navegadores.
5. Documentar deploy HTTPS, monitoramento, backup, restauração e retenção de logs.
6. Criar matriz de rastreabilidade com uma evidência verificável para cada RF/RNF.

## Escopo mínimo realista para uma banca

Se o prazo for curto, o caminho mais defensável é apresentar um MVP de marketplace imobiliário e declarar como trabalho futuro o que ainda é placeholder. O MVP deve conter, sem exceção: autenticação segura; anúncio de imóvel e serviço; foto obrigatória; contato por anúncio; filtros completos, incluindo área; busca textual; detalhe; edição, pausa e exclusão; favoritos; denúncia persistida; paginação; recuperação de senha; documentação; testes e deploy HTTPS.

Não é recomendável demonstrar IA, Street View ou 3D como funcionalidades concluídas enquanto o código não as executa. Para a banca, uma limitação assumida e bem documentada é menos grave do que um requisito marcado como entregue sem evidência.

## Definição de pronto sugerida

Um requisito só deve ser marcado como concluído quando possuir:

1. código no backend e no front, quando aplicável;
2. validação e autorização no servidor;
3. teste automatizado do caminho principal e dos erros relevantes;
4. evidência manual ou métrica para requisitos de interface e desempenho;
5. documentação da decisão e do critério de aceite;
6. execução em ambiente limpo por meio do README ou pipeline de CI.
