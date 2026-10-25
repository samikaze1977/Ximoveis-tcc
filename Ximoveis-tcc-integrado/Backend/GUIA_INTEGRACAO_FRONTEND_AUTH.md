# Guia de integração do frontend: autenticação

Este documento descreve como integrar no frontend os fluxos de login com Google e recuperação de senha disponibilizados pelo backend. Os endpoints abaixo são relativos à URL base da API; neste projeto, por exemplo, a rota `POST /api/users/google` pode ser chamada como `https://seu-backend/api/users/google`.

Todas as requisições e respostas usam JSON. Envie `Accept: application/json` e, quando houver corpo, `Content-Type: application/json`.

## Login com Google

### 1. Obter um ID token no cliente

Implemente o botão/fluxo oficial de autenticação do Google no frontend. Solicite os escopos `openid`, `email` e `profile` e obtenha a credencial **ID token** (`credential`), não um access token do Google.

O ID de cliente OAuth Web usado no cliente precisa corresponder ao `GOOGLE_CLIENT_ID` configurado no backend. A API valida a credencial com o Google; não decodifique o token no frontend como forma de autenticação.

### 2. Enviar a credencial à API

```http
POST /api/users/google
Content-Type: application/json
Accept: application/json
```

```json
{
  "id_token": "<ID token emitido pelo Google>"
}
```

Em caso de sucesso (`200`), a resposta é compatível com o login tradicional:

```json
{
  "message": "Usuário logado com sucesso",
  "access_token": "<token Sanctum da aplicação>",
  "token_type": "Bearer",
  "user": {
    "id": 42,
    "name": "Nome da Pessoa",
    "email": "pessoa@example.com",
    "given_name": "Nome",
    "family_name": "Da Pessoa",
    "locale": "pt-BR",
    "avatar_url": "https://...",
    "is_admin": false
  }
}
```

Guarde `access_token` como sessão autenticada da **aplicação** e use-o nas rotas protegidas:

```http
Authorization: Bearer <access_token>
```

Não use o ID token do Google como token da API. O objeto `user` pode conter outros campos do perfil; CPF e telefone não são fornecidos pelo Google e podem estar vazios. O perfil do Google inclui apenas os dados permitidos pelos escopos concedidos.

### Respostas de erro relevantes

- `401`: ID token inválido, expirado, email não verificado ou credencial de outro cliente.
- `409`: email já associado a outra conta Google.
- `422`: campo `id_token` ausente ou inválido.
- `503`: login Google não configurado no backend ou Google temporariamente indisponível.

Mostre uma mensagem apropriada e permita que a pessoa tente novamente. Em caso de `409`, não tente vincular a conta automaticamente pelo frontend.

## Recuperação de senha

### 1. Solicitar o email de redefinição

Na tela “Esqueci minha senha”, peça o email e envie:

```http
POST /api/users/forgot-password
Content-Type: application/json
Accept: application/json
```

```json
{
  "email": "pessoa@example.com"
}
```

Quando o formato do email é válido, a API responde `200` com:

```json
{
  "message": "Se o email estiver cadastrado, você receberá um link para redefinir sua senha."
}
```

Use uma confirmação neutra, como “Se o email estiver cadastrado, enviaremos as instruções”. A resposta é intencionalmente igual para endereços cadastrados e não cadastrados.

### 2. Exibir a tela de nova senha

O link no email aponta para a URL configurada pelo backend em `PASSWORD_RESET_URL` e inclui estes parâmetros de query:

- `token`: token temporário de redefinição;
- `email`: endereço que solicitou a redefinição.

Leia ambos da URL e apresente campos para nova senha e confirmação. Mantenha o token e o email para enviar com o formulário. O token expira em 60 minutos.

### 3. Enviar a nova senha

```http
POST /api/users/reset-password
Content-Type: application/json
Accept: application/json
```

```json
{
  "email": "pessoa@example.com",
  "token": "<token da URL>",
  "password": "<nova senha>",
  "password_confirmation": "<mesma nova senha>"
}
```

Em caso de sucesso (`200`):

```json
{
  "message": "Senha redefinida com sucesso."
}
```

A senha precisa ter no mínimo 8 caracteres e a confirmação deve ser idêntica. A API revoga as sessões existentes após a redefinição; peça que a pessoa faça login novamente.

Se receber `422`, mostre os erros de validação ou informe que o link é inválido/expirou e ofereça a opção de solicitar outro. O endpoint também pode devolver erros de validação no formato Laravel, com uma propriedade `errors` por campo.

## Contas criadas com Google

Uma conta criada pelo Google pode não ter senha local. A pessoa pode continuar usando o Google ou solicitar a redefinição pelo email verificado para definir uma senha e também entrar pelo login tradicional.

## Configurações e segurança

- O backend deve ter `GOOGLE_CLIENT_ID` configurado com o mesmo cliente OAuth usado no frontend.
- O backend deve ter `PASSWORD_RESET_URL` apontando para a página de nova senha no frontend.
- Configure `MAIL_MAILER` e as credenciais `MAIL_*` no ambiente do backend para que os emails sejam entregues.
- Use HTTPS em produção e não registre ID tokens, tokens Sanctum ou tokens de redefinição em logs.
- Não armazene a senha no frontend; mantenha a sessão de acordo com as práticas seguras da aplicação.
- Os endpoints de login e recuperação têm limitação de requisições. Se a API responder `429`, informe que houve muitas tentativas e peça para aguardar antes de tentar novamente.
