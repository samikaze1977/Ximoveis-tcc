# Auditoria: coordenadas do imóvel, mapa e Street View

Data: 17/11/2026. Escopo: por que o Street View da página de detalhes não cai no
endereço cadastrado, e o que mudou para corrigir.

## Como o ponto era calculado

No cadastro, o endereço (rua, número, CEP, bairro, cidade) era enviado à API da
HERE em `GeocodingService`, uma vez, depois de salvar o anúncio. O primeiro
resultado com coordenada válida era gravado em `properties.latitude/longitude`
junto com uma "precisão" (`endereco`, `rua`, `cep`, `cidade`). O Street View
usa esse ponto e procura o panorama mais próximo (50 m, depois 150 m).

## Defeitos encontrados

| # | Problema | Efeito | Gravidade |
|---|---|---|---|
| 1 | A busca parava no primeiro resultado com coordenada, mesmo quando o HERE só devolvia o **centro da cidade** (rua desconhecida). O CEP, tentado depois, nunca era usado. | Imóvel plantado no centro da cidade e Street View num lugar qualquer | Alta |
| 2 | O **bairro não entrava na busca** e o CEP é opcional. | Rua de mesmo nome em outro bairro da cidade era aceita | Alta |
| 3 | O resultado **não era conferido**: um ponto em outra cidade (rua homônima em município vizinho) era aceito. | Imóvel em outra cidade | Alta |
| 4 | Resultado `houseNumber` era tratado como "endereço exato" mesmo quando o HERE devolvia **outro número** (o vizinho mais próximo). | Street View a quarteirões do imóvel, apresentado como exato | Média |
| 5 | Precisão `rua` (ponto no meio da rua) era exibida como se fosse o imóvel. | Imagem da rua sem aviso | Média |
| 6 | **Nenhum modo de o anunciante corrigir** o ponto. | Erros 1 a 4 não tinham saída | Alta |
| 7 | Mudar só o bairro não refazia a localização. | Ponto desatualizado | Baixa |

Não há troca de latitude/longitude no código atual: a ordem é conferida na
gravação (`validPoint`) e na migração antiga.

## O que foi feito

- `GeocodingService::locate()`: guarda o melhor resultado e **continua a
  procurar** até uma busca devolver algo tão exato quanto ela pedia; inclui o
  bairro na busca; descarta resultados de outra cidade; só aceita "endereço
  exato" se o número devolvido for o do anúncio.
- **Passo "Ponto no mapa"** no cadastro e na edição (como no iFood): o mapa abre
  onde o endereço caiu, o pino fica no centro, o anunciante arrasta o mapa e
  confirma. O ponto confirmado é gravado como `endereco` com
  `location_pinned = true`, vale mais que a geocodificação e só é desfeito se o
  endereço mudar. O passo é opcional.
- `POST /api/location/geocode`: prévia do endereço (nada é gravado), só para
  logados, com limite de 20 por minuto.
- Street View: aviso quando a precisão é `rua`.
- Migrations: `properties.location_pinned`; `users.google_id`.

## Limites desta auditoria

- Não foi possível chamar a HERE nem o Google com chave real: o comportamento do
  geocodificador foi verificado com respostas simuladas, e o mapa interativo só
  foi visto no estado "indisponível". **Teste manual com as chaves é necessário.**
- Imóveis **já cadastrados** com ponto ruim não são corrigidos automaticamente:
  o dono pode abrir a edição, ir à etapa "Mapa" e confirmar o ponto; ou rodar
  `php artisan imoveis:geocodificar` para quem está sem coordenadas.
- O resultado do HERE pode ser impreciso para loteamentos novos; por isso o
  ponto à mão existe.
