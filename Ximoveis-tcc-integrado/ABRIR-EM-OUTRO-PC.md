# HomeLink: abrir em outro computador (Windows)

Passo a passo para rodar o site num PC novo a partir do GitHub.

## 1. Baixar o código

```bash
git -c core.longpaths=true clone https://github.com/samikaze1977/Ximoveis-tcc
cd Ximoveis-tcc
git switch feat/mapa-pin-etapas-google-testado
```

> `core.longpaths=true` evita o erro de "nome de arquivo muito longo" no Windows.

## 2. Colocar as chaves (os `.env`)

Os `.env` **não vão para o GitHub** (são as suas chaves). Copie-os do pendrive
ou do zip de transferência:

| Arquivo | Vai para |
|---|---|
| `Backend.env` | `Ximoveis-tcc-integrado/Backend/.env` |
| `Front-end.env` | `Ximoveis-tcc-integrado/Front-end/.env` |

Sem eles, o `instalar.bat` cria um `.env` a partir do `.env.example`, e o site
abre, mas sem IA, sem mapa e sem cadastro por CPF.

O que cada chave liga (só os nomes; os valores ficam no seu `.env`):

| Variável (Backend/.env) | Para quê | Se ficar vazia |
|---|---|---|
| `AI_PROVIDER=openai`, `AI_BASE_URL`, `AI_API_KEY`, `AI_MODEL` | IA externa (busca com IA e descrição) | busca com IA responde "IA indisponível" |
| `AI_LOCAL_SERVER` | IA local (MiMo) | **deixe vazia**: o projeto usa a IA externa |
| `CPF_API_TOKEN` | validar o CPF no cadastro (cpfcnpj.com.br) | cadastro mostra "Não foi possível validar o CPF no momento" |
| `GOOGLE_CLIENT_ID` | botão "Continuar com o Google" | o botão some (o resto funciona) |
| `HERE_API_KEY`, `MAPS_API_KEY` | localizar o endereço no mapa | imóvel fica sem ponto no mapa |

| Variável (Front-end/.env) | Para quê |
|---|---|
| `VITE_GOOGLE_MAPS_API_KEY`, `VITE_GOOGLE_MAPS_MAP_ID` | mapa, Street View e passo "Ponto no mapa" |
| `VITE_API_URL` | **deixe vazia** em desenvolvimento (o Vite repassa `/api` e `/storage` para a API local) |

## 3. Instalar

Dê dois cliques em `Ximoveis-tcc-integrado/instalar.bat`. Ele baixa o PHP 8.4,
o Composer e o Node (se faltarem), instala as dependências, cria o banco SQLite
e roda as migrations. Leva alguns minutos na primeira vez.

## 4. Abrir o site

Dê dois cliques em `Ximoveis-tcc-integrado/iniciar.bat` e abra
<http://localhost:5173>.

Conta de administrador criada pelo instalador: veja a mensagem final do
`instalar.bat` (vem do `DbSeeder`).

## 5. Configurar no Google Cloud (uma vez por PC/endereço)

- **Chave do Maps:** em *Credenciais → sua chave → Restrições de sites*,
  adicione `http://localhost:5173/*`. Sem isso o mapa mostra
  "Não foi possível carregar o mapa agora".
- **Login com Google:** crie um ID de cliente OAuth (tipo "Aplicativo da Web"),
  com origem `http://localhost:5173`, e cole em `GOOGLE_CLIENT_ID`. Guia
  completo: `GOOGLE-CONFIGURACAO.md`. Também dá para rodar `configurar-google.bat`.

## 6. Conferir (opcional)

Em `Ximoveis-tcc-integrado/Backend`:

```bash
..\.runtime\php\php.exe vendor\pestphp\pest\bin\pest --compact
```

Em `Ximoveis-tcc-integrado/Front-end`:

```bash
npm test
```

Esperado nesta branch: backend 468 passam (3 ignorados), front-end 264 passam.

## Problemas comuns

| Sintoma | Causa provável |
|---|---|
| Fotos dos anúncios não aparecem | API não está rodando em `127.0.0.1:8000` (abra pelo `iniciar.bat`) |
| "Não foi possível validar o CPF no momento" | `CPF_API_TOKEN` vazio ou API de CPF fora do ar |
| Mapa/Street View com erro | chave do Maps sem `http://localhost:5173/*` nas restrições |
| Busca com IA indisponível | `AI_API_KEY` vazia ou sem crédito |
