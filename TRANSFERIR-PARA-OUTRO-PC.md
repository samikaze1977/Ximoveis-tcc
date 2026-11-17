# Levar as alterações para outro computador

Este pacote traz tudo o que foi feito na branch `feat/mapa-pin-etapas-google`
(repositório `samikaze1977/Ximoveis-tcc`, a partir do commit `dd07932`):

1. correção do geocodificador + **ponto no mapa** (pino arrastável) no cadastro;
2. cadastro e edição de anúncio **em etapas**;
3. **login e cadastro com o Google**, pronto para receber a chave.

Relatório da auditoria: `AUDITORIA-MAPA-STREETVIEW.md`. Guia das chaves do
Google: `Ximoveis-tcc-integrado/GOOGLE-CONFIGURACAO.md`.

## Arquivos do pacote

| Arquivo | O que é |
|---|---|
| `HomeLink-alteracoes.zip` | Só os arquivos novos e alterados, nas pastas certas. Descompacte por cima do projeto. |
| `HomeLink-alteracoes.patch` | As mesmas mudanças como patch do Git (`git apply`). |
| `TRANSFERIR-PARA-OUTRO-PC.md` | Este guia. |

Não vão no pacote: `node_modules`, `vendor`, `.env`, banco SQLite e `dist`
(são recriados abaixo). **Nenhuma chave ou senha vai junto.**

## No outro computador

Pré-requisitos: Git, PHP 8.2+ (o projeto usa 8.4) com as extensões `curl`,
`fileinfo`, `mbstring`, `openssl`, `pdo_sqlite`, `sqlite3`, `zip`; Composer; Node 20+.
No Windows, o `instalar.bat` do projeto baixa PHP, Composer e Node sozinho.

```bash
# 1. clonar (no Windows, com caminhos longos ligados)
git -c core.longpaths=true clone https://github.com/samikaze1977/Ximoveis-tcc.git
cd Ximoveis-tcc
git switch -c feat/mapa-pin-etapas-google dd07932
```

**Opção A – patch (recomendada, mantém o histórico limpo):**

```bash
git apply --whitespace=nowarn ../HomeLink-alteracoes.patch
```

**Opção B – zip:** descompacte `HomeLink-alteracoes.zip` dentro da pasta
`Ximoveis-tcc`, aceitando sobrescrever.

Depois:

```bash
# 2. dependências
cd Ximoveis-tcc-integrado/Backend
composer install
cp .env.example .env            # no Windows: copy .env.example .env
php artisan key:generate
touch database/database.sqlite  # no Windows: type nul > database\database.sqlite
php artisan migrate             # cria location_pinned e google_id (aditivas)

cd ../Front-end
npm ci
```

```bash
# 3. conferir
cd ../Backend && php vendor/pestphp/pest/bin/pest --compact   # 462 passam, 3 ignorados
cd ../Front-end && npm test && npm run lint && npm run build  # 256 testes passam
```

```bash
# 4. rodar: API e site (ou use o iniciar.bat no Windows)
cd Ximoveis-tcc-integrado/Backend/public
php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
# em outro terminal
cd Ximoveis-tcc-integrado/Front-end && npm run dev
```

O `vite.config.js` aponta o proxy para `https://api.homelinkbr.com.br`. Para
usar a API local, crie `Front-end/.env.local` com
`VITE_API_URL=http://127.0.0.1:8000/api` (arquivo ignorado pelo Git).

## Ligar o Google (as chaves são suas)

Rode `configurar-google.bat` (ou edite os `.env` à mão) e siga o
`GOOGLE-CONFIGURACAO.md`:

- `Backend/.env` → `GOOGLE_CLIENT_ID` (login com Google) e `HERE_API_KEY` (localizar o endereço);
- `Front-end/.env` → `VITE_GOOGLE_MAPS_API_KEY` e `VITE_GOOGLE_MAPS_MAP_ID` (mapa, ponto no mapa, Street View).

Sem uma chave, só o recurso dela fica desligado. No Google Cloud, lembre de
incluir o endereço do **novo computador/site** nas *Origens JavaScript
autorizadas* e na restrição por site da chave do Maps.

## Banco de dados e arquivos

O banco SQLite e as fotos enviadas (`storage/app/public`) **não** fazem parte
deste pacote. Para levar os anúncios já cadastrados, copie
`Backend/database/database.sqlite` e a pasta `Backend/storage/app/public`
do computador antigo e rode `php artisan migrate` no novo.

## Notas

- Nada foi commitado nem enviado ao GitHub; as mudanças estão só no disco.
- Não conferi o estilo com `pint --test` no projeto inteiro: o código antigo já
  usa um estilo diferente do padrão do Pint.
- Não testei com chaves reais (HERE, Google Maps, login Google).
