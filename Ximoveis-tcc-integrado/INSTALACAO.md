# Como instalar e ativar o HomeLink em outro PC

Três maneiras de ativar o sistema num computador Windows, **mesmo que ele não tenha nada instalado** (nem PHP, nem Node, nem Composer, nem Git):

| Maneira | Para quem | Tempo |
|---|---|---|
| [1. Script automático](#1-script-automático-recomendado) | Qualquer pessoa — dois cliques | ~1 a 5 min (depende da internet) |
| [2. Passo a passo manual](#2-passo-a-passo-manual) | Quem quer entender ou precisa ajustar algo | ~20 min |
| [3. Prompt para um assistente de IA](#3-prompt-para-um-assistente-de-ia) | Quem usa Claude Code, Cursor ou similar | ~5 min |

Depois de qualquer uma delas, veja [Acessar o sistema](#acessar-o-sistema).

---

## Antes de começar: obter o projeto

Escolha uma opção:

- **Com Git:** `git clone https://github.com/samikaze1977/Ximoveis-tcc.git` e depois `git checkout integracao/homelink-zip` (até esse branch ser mesclado no `main`).
- **Sem Git:** no GitHub, escolha o branch `integracao/homelink-zip`, botão verde **Code → Download ZIP**, e extraia numa pasta **sem acentos nem espaços** no caminho (ex.: `C:\HomeLink`).
- **Pen drive ou rede:** copie a pasta do projeto inteira. Não precisa copiar `.runtime`, `Backend\vendor` nem `Front-end\node_modules` — o script baixa de novo.

> O branch `integracao/homelink-zip` só aparece no GitHub depois de enviado (`git push -u origin integracao/homelink-zip`). Até lá, use a cópia por pen drive ou rede.

> Evite pastas sincronizadas (OneDrive, Google Drive): elas travam arquivos durante a instalação.

---

## 1. Script automático (recomendado)

1. Abra a pasta do projeto.
2. Dê **dois cliques em `instalar.bat`**.
3. Aguarde a mensagem **"Instalação concluída."** — o navegador abre sozinho em http://localhost:5173.

Nas próximas vezes, para ligar o sistema: **dois cliques em `iniciar.bat`**. Para desligar, feche as duas janelas "HomeLink - API" e "HomeLink - Site".

### O que o script faz

Tudo fica dentro da pasta do projeto, em `.runtime\`. Nada é instalado no Windows e não precisa de administrador (com uma exceção abaixo).

1. Baixa o **PHP 8.4** (windows.php.net), os **certificados HTTPS** (curl.se) e o **Composer** (getcomposer.org) — cada arquivo tem o checksum oficial conferido; se não bater, é descartado.
2. Usa o **Node.js** do PC se for versão 18 ou maior; se não houver, baixa o Node LTS portátil (nodejs.org), também conferido.
3. Instala as dependências (`composer install` e `npm ci`).
4. Cria o `Backend\.env`, a chave da aplicação e o banco SQLite; roda as migrações.
5. Cria o administrador e, com `-Demo` (o `instalar.bat` já usa), os dados de demonstração.

**Exceção:** se o Windows não tiver o *Visual C++ 2015–2022* (exigido pelo PHP), o script baixa o instalador oficial da Microsoft, confere a assinatura digital e pede permissão de administrador uma única vez.

### Rodar pelo PowerShell (opcional)

```powershell
powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1            # só instala
powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -Demo      # + dados de demonstração
powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -Demo -Iniciar
powershell -ExecutionPolicy Bypass -File scripts\iniciar.ps1             # só liga o sistema
```

O script pode ser rodado de novo quando quiser: o que já estiver pronto é pulado, e o `.env` e o banco existentes são preservados.

---

## 2. Passo a passo manual

### 2.1 Ferramentas

| Ferramenta | Versão | Onde |
|---|---|---|
| PHP | **8.4** (as dependências exigem 8.4.1+) | https://windows.php.net/download — pacote **VS17 x64 Non Thread Safe** (ZIP) |
| Visual C++ | 2015–2022 x64 | https://aka.ms/vs/17/release/vc_redist.x64.exe (se o PHP reclamar de `VCRUNTIME140.dll`) |
| Composer | atual | https://getcomposer.org/download |
| Node.js | 18 ou maior (LTS) | https://nodejs.org |

Extraia o PHP (ex.: `C:\php`), copie `php.ini-development` para `php.ini` e ajuste:

```ini
extension_dir = "ext"
extension=curl
extension=fileinfo
extension=gd
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
extension=zip
memory_limit = 512M
max_execution_time = 120
date.timezone = America/Sao_Paulo
; certificados: baixe https://curl.se/ca/cacert.pem para a pasta do PHP
curl.cainfo = "C:\php\cacert.pem"
openssl.cafile = "C:\php\cacert.pem"
```

> Sem o `cacert.pem`, toda chamada HTTPS do PHP falha (IA, mapa, consulta de CPF) — o erro aparece como "O assistente demorou para responder".

Confira: `php -v` deve mostrar 8.4.x, e `php -m` deve listar `pdo_sqlite`, `openssl` e `curl`.

### 2.2 Back-end (pasta `Backend`)

```powershell
cd Backend
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate
php artisan db:seed --class=DbSeeder        # administrador e cidade inicial
php artisan db:seed --class=DemoSeeder      # opcional: dados de demonstração
php artisan storage:link
```

### 2.3 Front-end (pasta `Front-end`)

```powershell
cd ..\Front-end
npm ci
```

### 2.4 Ligar o sistema (dois terminais)

Terminal 1 — API, **a partir de `Backend\public`**:

```powershell
cd Backend\public
php -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
```

> Por que não `php artisan serve`? Com o PHP portátil no Windows ele falha com "Failed to listen". O comando acima é o que o `artisan serve` faz por baixo.

Terminal 2 — site:

```powershell
cd Front-end
npm run dev
```

Abra http://localhost:5173. O site encaminha `/api` para a API na porta 8000 (configurado em `Front-end\vite.config.js`).

---

## 3. Prompt para um assistente de IA

Abra o assistente (Claude Code, Cursor, etc.) **na pasta do projeto** e cole o texto abaixo:

```text
Você está na raiz do projeto HomeLink (Laravel 12 em Backend/ + React/Vite em
Front-end/). Instale e ative o sistema neste Windows, que pode não ter nenhuma
ferramenta instalada. Siga o INSTALACAO.md deste repositório.

1. Rode: powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -Demo
   Ele baixa PHP 8.4, Composer e Node para .runtime\ (com checksum) e prepara
   .env, banco SQLite, migrações e dados de demonstração.
2. Se o script falhar, leia a mensagem, corrija a causa e rode de novo (ele é
   idempotente). Consulte a seção "Problemas comuns" do INSTALACAO.md. Se o
   script não servir, siga o "Passo a passo manual" do mesmo arquivo.
3. Rode: powershell -ExecutionPolicy Bypass -File scripts\iniciar.ps1
4. Confirme que está funcionando:
   - GET http://127.0.0.1:8000/up responde 200;
   - http://localhost:5173 abre;
   - POST http://localhost:5173/api/users/login com
     {"email":"admin@admin.com","password":"Admin/1977"} responde 200.
5. Me diga o resultado de cada verificação.

Regras: não instale nada no Windows fora da pasta do projeto sem me perguntar
(a única exceção prevista é o Visual C++, que pede administrador); não altere
código do projeto; não coloque chaves de API em arquivos versionados — elas só
vão no Backend\.env, e só se eu fornecer.
```

---

## Acessar o sistema

- **Site:** http://localhost:5173
- **API:** http://127.0.0.1:8000 (saúde: `/up`)

| Conta | E-mail | Senha |
|---|---|---|
| Administrador | `admin@admin.com` | `Admin/1977` |
| Usuária demo (com `-Demo`) | `demo@homelink.test` | `Demo@1234` |
| Anunciantes demo | `joao@homelink.test`, `ana@homelink.test` | `Demo@1234` |

Contas e senhas de demonstração são **só para ambiente local** — nunca use em produção.

### O que ver do Sprint 03

- **Painel administrativo:** entre como admin → menu do avatar → **Administração** (denúncias, anúncios, usuários).
- **Busca com IA:** caixa de busca da página inicial — "casa perto da praia", "casa a 300 metros de uma escola", "casa perto do Parque Ibirapuera". *Precisa da IA configurada (abaixo).*
- **Descrição com IA:** em **Anunciar**, preencha título, bairro e quartos e gere a descrição. *Precisa da IA configurada.*

Os dados de demonstração incluem casas perto de praias (Santos, Ubatuba, Florianópolis, Rio), perto de escolas (São Paulo, Campinas) e casas de controle longe de ambos.

---

## Configurar a IA (opcional)

Sem configurar, o sistema funciona normalmente; só a busca e a descrição com IA respondem "O assistente está indisponível no momento". Edite **`Backend\.env`** (o da pasta do projeto que está rodando) e escolha **uma** opção:

**Proxy local MiMo (assistente guiado):** deixe a pasta que contém
`mimo-proxy.exe` ao lado da pasta do HomeLink, com o nome `mimo-ai-proxy`, ou
informe seu caminho quando solicitado. O `instalar.bat` abre a página da MiMo e
orienta a cópia manual dos três cookies. Os valores ficam ocultos no terminal;
o assistente cria o `.env` do proxy, configura `Backend\.env` e o
`iniciar.bat` passa a ligar o proxy automaticamente.

Para renovar cookies vencidos sem reinstalar o projeto, execute
`configurar-mimo.bat`. O `SERVICE_TOKEN` dá acesso à conta Xiaomi: nunca envie
o `.env` do proxy para outra pessoa nem o inclua no Git.

**Gemini (padrão):** chave gratuita em https://aistudio.google.com/apikey

```ini
AI_PROVIDER=gemini
GOOGLE_GEMINI_API_KEY=sua_chave
```

**Qualquer API no formato da OpenAI** — por exemplo a Xiaomi MiMo oficial (chave criada no console da plataforma MiMo, com conta Xiaomi; passo a passo em https://mimo.mi.com/docs/en-US/quick-start/summary/first-api-call):

```ini
AI_PROVIDER=openai
AI_BASE_URL=https://api.xiaomimimo.com/v1
AI_API_KEY=sua_chave
AI_MODEL=mimo-v2-flash
```

**Servidor de IA local** (ex.: Ollama): aponte `AI_BASE_URL` para `http://127.0.0.1:<porta>/v1` e informe o executável — o `iniciar.bat` o liga junto com o sistema, numa janela "HomeLink - IA local":

```ini
AI_LOCAL_SERVER=C:\caminho\do\servidor.exe
AI_LOCAL_SERVER_ARGS=
```

Ao editar manualmente, prefira barras normais no caminho, por exemplo
`AI_LOCAL_SERVER="C:/HomeLink/mimo-ai-proxy/mimo-proxy.exe"`. O assistente
guiado já grava o caminho nesse formato.

Não precisa reiniciar: o `.env` é lido a cada requisição. Se aparecer "O limite de uso do assistente foi atingido", a cota gratuita da chave acabou — espere renovar ou use outra chave.

### Geolocalização e proximidade ("perto da praia", "perto de escola")

A geocodificação dos endereços e a busca de pontos de interesse (POIs) usam a
HERE Geocoding & Search API v7. Configure `HERE_API_KEY` no `.env` do Backend
com uma chave criada na HERE platform. `HERE_TIMEOUT` controla o tempo limite
das chamadas (padrão: 10 segundos). Sem a chave, endereços novos ficam sem
coordenadas e a proximidade pode ser conferida somente pelas descrições dos
anúncios. Cada resultado identifica quando a confirmação veio do mapa ou da
declaração do anunciante.

---

## Problemas comuns

| Sintoma | Causa e solução |
|---|---|
| `instalar.bat` fecha sem mensagem ou o antivírus bloqueia | Rode pelo PowerShell (seção 1) para ver o erro. Alguns antivírus bloqueiam `php.exe` baixado — libere a pasta `.runtime`. |
| "Checksum não confere" | Download corrompido ou interceptado (proxy/rede da faculdade). Rode de novo; se persistir, use outra rede. |
| Janela do Windows: "VCRUNTIME140.dll não foi encontrado" | Falta o Visual C++ 2015–2022 x64: https://aka.ms/vs/17/release/vc_redist.x64.exe |
| "A porta 8000 (ou 5173) já está em uso" | Outro programa usa a porta. Feche as janelas antigas do HomeLink ou reinicie o PC. |
| Site abre, mas nada carrega / erro de conexão | A API não está no ar. Veja a janela "HomeLink - API"; teste http://127.0.0.1:8000/up. |
| `php artisan serve` → "Failed to listen" | Use o comando da seção 2.4 (ou o `iniciar.bat`). |
| "O assistente demorou para responder" | PHP sem certificados HTTPS (veja `cacert.pem` na seção 2.1) ou sem internet. |
| "O limite de uso do assistente foi atingido" | Cota da chave de IA esgotada. Espere ou troque a chave. |
| O assistente MiMo diz que o proxy não foi encontrado | Extraia a pasta que contém `mimo-proxy.exe` ao lado do projeto ou informe o caminho completo quando solicitado. |
| O MiMo parou de responder depois de alguns dias | Os cookies da Xiaomi venceram. Execute `configurar-mimo.bat`, faça login e copie os três valores novamente. |
| "A HERE não respondeu" | A API de mapas da HERE está temporariamente indisponível. A busca usou a descrição; tente de novo em instantes. |
| Mudei o `.env` e nada mudou | Confira se editou o `.env` **desta** pasta do projeto (`...\Backend\.env`), não o de outra cópia. |

### Recomeçar do zero

Apague `Backend\database\database.sqlite` e `Backend\.env` e rode o `instalar.bat` de novo. Para baixar as ferramentas outra vez, apague também a pasta `.runtime`.
