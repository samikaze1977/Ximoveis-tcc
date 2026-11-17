# Configurar o Google no HomeLink

Todo o código já está pronto. O que falta são as chaves, que só você pode criar
na sua conta do Google. **Sem uma chave, só o recurso dela fica desligado**; o
site e o login por e-mail ou CPF continuam funcionando.

O jeito mais fácil: depois de criar as chaves abaixo, dê dois cliques em
`configurar-google.bat` e cole cada uma. Ou edite os arquivos à mão (colunas
"Onde colocar").

| Recurso | Chave | Onde colocar |
|---|---|---|
| Continuar com o Google (login e cadastro) | ID do cliente OAuth | `Backend/.env` → `GOOGLE_CLIENT_ID` |
| Mapa, ponto no mapa e Street View | Chave de API (Maps JavaScript API) | `Front-end/.env` → `VITE_GOOGLE_MAPS_API_KEY` |
| Mapa de anúncios | Map ID | `Front-end/.env` → `VITE_GOOGLE_MAPS_MAP_ID` (em desenvolvimento pode ficar vazio) |
| Localizar o endereço (ponto de partida do mapa) | Chave HERE | `Backend/.env` → `HERE_API_KEY` |

O ID do cliente do Google fica **só no back-end**: o site pergunta à API se o
login com o Google está ligado (`GET /api/users/google/config`) e mostra o botão
sozinho. Não é preciso repetir o valor no Front-end.

## 1. Login com o Google

1. Acesse https://console.cloud.google.com e crie (ou escolha) um projeto.
2. **APIs e serviços → Tela de permissão OAuth**: tipo *Externo*, preencha o nome
   do app e o e-mail de suporte, e publique (ou adicione seu e-mail como usuário de teste).
3. **APIs e serviços → Credenciais → Criar credenciais → ID do cliente OAuth →
   Aplicativo da Web**.
4. Em **Origens JavaScript autorizadas** adicione `http://localhost:5173` e, em
   produção, o endereço do site (por exemplo `https://homelinkbr.com.br`).
   *Não* é preciso preencher URIs de redirecionamento.
5. Copie o **ID do cliente** (termina em `.apps.googleusercontent.com`) para
   `GOOGLE_CLIENT_ID` no `Backend/.env`. Ele não é segredo.
6. Reinicie a API (`iniciar.bat`). Abra o login: o botão aparece abaixo do "Entrar".

Como funciona: o Google entrega ao navegador um token; a API o confere com o
Google (inclusive para qual site ele foi emitido) antes de abrir a sessão. Quem
entra pela primeira vez informa só o **CPF e o telefone**, que o Google não
fornece; não há senha.

## 2. Mapa, ponto no mapa e Street View

1. No mesmo projeto: **Credenciais → Criar credenciais → Chave de API**.
2. **Ative** em *APIs e serviços → Biblioteca*: **Maps JavaScript API** (e, para
   o Street View, ela já basta).
3. Restrinja a chave por **site (referrer)**: `http://localhost:5173/*` e o
   endereço de produção, limitada à Maps JavaScript API. Essa chave aparece no
   navegador, então a restrição é a proteção dela.
4. Cole em `VITE_GOOGLE_MAPS_API_KEY` no `Front-end/.env`.
5. Mapa de anúncios: **Google Maps Platform → Gerenciamento de mapas → Criar ID
   do mapa** (tipo JavaScript, vetorial) e cole em `VITE_GOOGLE_MAPS_MAP_ID`.
6. Reinicie o site (o Vite só lê o `.env` ao iniciar).

A conta Google Cloud precisa de uma forma de pagamento ativa para o Maps
funcionar, mas há cota gratuita mensal.

## 3. Localizar o endereço (HERE)

Já é usado para posicionar os imóveis. Crie uma chave em https://platform.here.com
(*Access Manager → Apps → API keys*) e cole em `HERE_API_KEY` no `Backend/.env`.
Sem ela, o passo "Ponto no mapa" abre no país inteiro e o anunciante posiciona o
pino à mão; imóveis já cadastrados sem coordenadas ganham ponto com
`php artisan imoveis:geocodificar`.

## Como conferir que funcionou

- Modal de login → aparece **Continuar com o Google**.
- `/anunciar` → etapa **Mapa** abre perto do endereço digitado, com o pino no centro.
- Página de um imóvel → seção **Conheça a rua** mostra o Street View.

Se o botão do Google não aparecer, confira `GOOGLE_CLIENT_ID` e se a origem do
site está nas *Origens JavaScript autorizadas*. Se o mapa disser "não pôde ser
carregado", confira a chave, a ativação da Maps JavaScript API e a restrição de site.
