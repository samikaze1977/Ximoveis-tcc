# Respostas vazias do Mimo na busca por IA

## Sintoma

A Xiaomi responde `200 OK`, mas o proxy registra uma resposta final vazia. O cliente Laravel exige texto em `choices[0].message.content`; quando ele não existe, a busca retorna `503` com `ai_unavailable`.

## Causa

O proxy ativava thinking por padrão para modelos sem o sufixo `no-thinking`. Ao processar a resposta, o conteúdo dentro de `<think>...</think>` é separado em `reasoning_content`, enquanto somente o texto final é colocado em `content`. Se a resposta não trouxer texto final, o proxy pode responder `200` com `content` vazio, que o Laravel corretamente rejeita.

O log fornecido confirma o status `200` e a ausência de texto final, mas não permite concluir se a Xiaomi retornou somente reasoning ou nenhum conteúdo. A alteração evita o modo thinking no fluxo JSON da busca; não mascara respostas vazias.

## Solução implementada

- O Laravel envia `enable_thinking: false` somente quando faz uma chamada JSON para um proxy local (`localhost`, `127.0.0.1` ou `::1`).
- O proxy aceita esse campo opcional e o aplica ao `ModelConfig.EnableThinking`, sem alterar o identificador do modelo enviado à Xiaomi.
- Chamadas sem esse campo preservam o comportamento anterior. O sufixo de modelo `no-thinking` continua funcionando.
- Provedores remotos não recebem esse campo específico do proxy.

## Importante: atualizar o executável

Alterar `internal/routes/chat.go` não atualiza automaticamente `mimo-proxy.exe`. A investigação em 2026-11-09 confirmou que o processo na porta 3000 estava executando `mimo-proxy.exe`, datado de 2026-09-28, anterior à mudança. Por isso, ele ignorava `enable_thinking`, apesar de o Laravel enviar a opção.

Depois de compilar a versão atualizada, é necessário iniciar esse novo executável e encerrar o processo antigo que ocupa a porta 3000. No diretório do proxy:

```powershell
go build -o mimo-proxy.exe .
```

Esse comando substitui o executável existente. Preserve uma cópia antes de executá-lo, se precisar manter a versão anterior.

## Diagnóstico adicional

Se a resposta continuar vazia com o executável atualizado, os logs do proxy agora registram, sem conteúdo da conversa ou credenciais:

- se `enableThinking` chegou ao payload Xiaomi e o tamanho da consulta;
- bytes totais da resposta, quantidade de eventos `message`, bytes do campo `content`, mensagens sem `content` ou malformadas;
- bytes classificados como reasoning e se o parser terminou dentro de um bloco de thinking ou tool call.

Interpretação: `Thinking: false` confirma que o proxy recebeu a opção; `response_bytes=0` aponta para resultado vazio vindo da Xiaomi; bytes de resposta com zero eventos `message` sugerem mudança no formato do stream; `reasoning_bytes>0` sem texto final indica que o upstream enviou apenas reasoning ou um bloco incompleto. Compartilhe apenas essas linhas de metadados, nunca o corpo da resposta nem cookies/chaves.

## Validação

Executar no Backend:

```powershell
..\.runtime\php\php.exe artisan test --filter=OpenAiCompatibleClientTest
```

Executar no proxy:

```powershell
go test ./internal/routes
```

Após reiniciar o proxy e o backend, repetir uma busca em linguagem natural. Se persistir resposta vazia, verificar de forma segura se a resposta da Xiaomi contém `reasoning_content` sem `content` ou se ambos vieram vazios; não registrar chaves, cookies, tokens nem o texto privado da busca.
