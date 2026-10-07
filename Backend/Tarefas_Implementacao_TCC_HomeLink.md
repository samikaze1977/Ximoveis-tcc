# Tarefas de implementação para o TCC HomeLink

Este documento organiza as tarefas que precisam ser implementadas no código com base no relatório de revisão técnico-funcional do projeto.

## Já implementado no código atual

- [x] Busca por linguagem natural em propriedades e serviços
- [x] Extração de filtros estruturados a partir de texto em linguagem natural
- [x] Integração com Gemini para interpretação do texto do usuário
- [x] Busca por POIs próximos usando HERE Geocoding & Search API
- [x] Geocodificação de endereço via HERE Geocoding & Search API
- [x] Testes automatizados para busca natural e geocodificação
- [x] Estrutura base de marketplace funcional com autenticação, anúncios, filtros e favoritos
- [x] Busca textual e filtros tradicionais por propriedades e serviços
- [x] Geração de descrição de anúncio com IA via endpoint protegido por autenticação Sanctum
- [x] Contatos por anúncio com até 3 contatos e validação mínima obrigatória
- [x] Mídia obrigatória em criação de anúncio com upload salvo no storage local da aplicação
- [x] Validação de tipo MIME e tamanho para imagens e vídeos antes do armazenamento

---

## Pendentes de implementação

## 1. Definição de escopo e requisitos

### 1.1 Ajustar escopo do projeto
- [ ] Definir claramente se o projeto será entregue como MVP com marketplace funcional ou como sistema completo com IA, mapa, Street View e 3D.
- [ ] Revisar o documento de requisitos para remover contradições e ambiguidades.
- [ ] Separar requisitos em:
  - entregues
  - parcialmente entregues
  - pendentes
  - futuros
- [ ] Definir o que será demonstrado na banca e o que será apontado como trabalho futuro.

### 1.2 Revisar requisitos críticos
- [ ] Formalizar a regra de autenticação para criação, edição e exclusão de anúncios.
- [ ] Definir claramente a regra de privacidade para endereço e contatos.
- [ ] Especificar se quartos, área e localização são iguais, mínimos, máximos ou intervalos.
- [ ] Ajustar requisitos de mídia e upload para refletir a realidade do sistema.
- [ ] Redefinir o escopo de contatos por anúncio e de região de atuação.

---

## 2. Segurança e autenticação

### 2.1 Melhorar autenticação e autorização
- [ ] Implementar validação mínima de senha no backend.
- [ ] Implementar política de senha com tamanho mínimo e máximo.
- [ ] Validar confirmação de senha em alteração de conta.
- [ ] Adicionar rate limit no login.
- [ ] Definir expiração de token.
- [ ] Implementar rotação de token ou revogação de sessão.
- [ ] Remover dependência de token em localStorage e preferir mecanismo mais seguro.
- [ ] Reforçar validação de autorização para ações do usuário e do administrador.

### 2.2 Revisar proteção e tratamento de dados
- [ ] Garantir que CPF e outros dados sensíveis não sejam expostos indevidamente.
- [ ] Revisar armazenamento e controle de sessão.
- [ ] Ajustar headers de segurança e políticas de acesso.
- [ ] Avaliar necessidade de CSP, HSTS e HTTPS em produção.
- [ ] Revisar processamento de uploads para evitar abuso.

---

## 3. Anúncios, imóveis e serviços

### 3.1 Regras de anúncio
- [x] Definir e validar obrigatoriedade de foto em anúncio.
- [x] Definir regra de contato por anúncio.
- [x] Implementar contatos por anúncio com até 3 contatos.
- [x] Garantir que o backend valide presença de contato e foto antes de publicar.
- [ ] Revisar regra de status: ativo, pausado e encerrado.
- [ ] Garantir diferenciação clara entre encerrar e remover anúncio.

### 3.2 Campos e filtros
- [ ] Implementar filtro por área para imóveis.
- [ ] Revisar filtro de quartos para considerar mínimo, máximo ou exato.
- [ ] Revisar a busca por localização e região de atuação.
- [ ] Padronizar nomes entre front e backend.
- [ ] Garantir consistência entre anúncio de imóvel e anúncio de serviço.

### 3.3 Entidades legadas
- [ ] Consolidar ou remover rotas e fluxos legados de propriedades duplicados.
- [ ] Revisar inconsistências em nomes, migrations e models antigos.
- [ ] Unificar responsabilidade entre anúncio, imóvel e serviço.

---

## 4. IA e busca inteligente

### 4.1 Geração de descrição assistida
- [x] Implementar geração de descrição com IA via endpoint dedicado e autenticado.
- [ ] Permitir edição da descrição antes da publicação.
- [ ] Validar fatos antes de publicar a descrição gerada.
- [ ] Adicionar proteção contra prompt injection e conteúdo inadequado.
- [ ] Registrar logs de geração para auditoria.

### 4.3 Recomendações
- [ ] Implementar recomendação personalizada para o usuário.
- [ ] Definir critério de relevância e explicabilidade.
- [ ] Criar endpoint para recomendação.
- [ ] Implementar testes de relevância e ranking.

---

## 5. Geolocalização e mapas

### 5.1 Street View
- [ ] Implementar integração real de Street View ou remover do escopo da apresentação.
- [ ] Definir fallback visual quando a API não responder.
- [ ] Tratar consentimento, chave, limites e falhas da API.

---

## 6. 3D e mídia

### 6.1 Modelos 3D
- [ ] Validar arquivos 3D antes do upload.
- [ ] Implementar renderização real do modelo 3D.
- [ ] Definir fallback para arquivos inválidos ou ausentes.
- [ ] Implementar navegação em rotação, zoom e movimentação.
- [ ] Garantir desempenho e carregamento adequado.

### 6.2 Mídia de anúncios
- [x] Ajustar validação para JPG/JPEG/PNG até 10 MB.
- [x] Implementar suporte a MP4 até 100 MB, se o requisito exigir.
- [x] Definir regras de upload de vídeo e imagem de forma consistente.
- [x] Validar tipos mime e tamanho por arquivo.
- [ ] Garantir que o frontend use a URL correta do modelo 3D e da galeria.

---

## 7. Perfil do usuário, favoritos e preferências

- [ ] Implementar recuperação e redefinição de senha.
- [ ] Ajustar visualização de perfil com dados reais.
- [ ] Garantir paginação de favoritos.
- [ ] Garantir paginação de “meus anúncios”.
- [ ] Implementar preferências do usuário de forma funcional.
- [ ] Rastrear visualizações por anúncio.
- [ ] Criar dashboard de métricas do usuário.

---

## 8. Moderação de denúncias

- [ ] Implementar painel administrativo de denúncias.
- [ ] Definir estados e regras de moderação.
- [ ] Implementar triagem e análise das denúncias.
- [ ] Adicionar ações de fechamento, rejeição ou bloqueio.
- [ ] Registrar auditoria da decisão de moderação.
- [ ] Criar testes para todos os fluxos de denúncia.

---

## 9. Performance e banco de dados

### 9.1 Consultas e índices
- [ ] Criar índices para status, cidade, preço, tipo, dono e categoria.
- [ ] Revisar filtros com LIKE para otimizar consultas.
- [ ] Medir tempo de resposta das listagens e busca.
- [ ] Revisar uso de subconsultas e joins em consultas críticas.

### 9.2 Infraestrutura
- [ ] Migração do SQLite para banco mais adequado para produção.
- [ ] Definir solução para storage de arquivos.
- [ ] Definir sessão e cache centralizados.
- [ ] Definir backup e política de retenção.
- [ ] Criar rotina de restauração de dados.
- [ ] Medir escalabilidade com volume realista.

---

## 10. QA, testes e documentação

### 10.1 Testes automatizados
- [ ] Criar testes para fluxos de criação, edição e exclusão de anúncios.
- [ ] Criar testes para upload de mídia e modelos 3D.
- [ ] Criar testes para autenticação e autorização.
- [ ] Aumentar cobertura mínima para regras críticas.

### 10.2 Documentação
- [ ] Escrever README completo do projeto.
- [ ] Documentar arquitetura do backend e frontend.
- [ ] Documentar variáveis de ambiente.
- [ ] Descrever como rodar testes e build.
- [ ] Explicar decisões de infraestrutura e integrações.
- [ ] Documentar critérios de aceite dos principais requisitos.

### 10.3 CI/CD
- [ ] Criar pipeline de integração contínua.
- [ ] Configurar lint, testes e build.
- [ ] Garantir execução em ambiente limpo.
- [ ] Validar build do frontend e backend em CI.

---

## 11. Observabilidade e operação

- [ ] Definir health check da aplicação.
- [ ] Implementar monitoramento de erros.
- [ ] Registrar eventos de auditoria e ações sensíveis.
- [ ] Definir retenção mínima de logs.
- [ ] Criar métricas de tempo de resposta e uso de recursos.
- [ ] Definir alertas para falhas de integrações externas.
- [ ] Criar documentação de backup, restauração e manutenção.

---

## 12. Ajustes finais antes da banca

- [ ] Revisar todo o escopo que será apresentado.
- [ ] Garantir que cada requisito exibido na banca tenha evidência funcional.
- [ ] Remover placeholders e funcionalidades sem prova real.
- [ ] Preparar apresentação com foco no MVP real.
- [ ] Criar checklist final de entrega.
- [ ] Definir o que é entregue, o que é futuro e o que foi descartado.

---

## 13. Ordem recomendada de implementação

### Fase 1 — Core do projeto
- autenticação segura
- status e encerramento de anúncios
- paginação e perfil
- revisão de autorização e privacidade

### Fase 2 — Inteligência e geolocalização
- IA para recomendação personalizada
- proteção e auditoria de prompt e geração
- geolocalização avançada e filtros de região

### Fase 3 — Diferenciais visuais e multimídia
- Street View real
- 3D
- vídeo e galerias avançadas

### Fase 4 — Operação e apresentação
- monitoramento
- backup
- documentação
- testes finais
- revisão da banca

---

## Futuro / trabalho adicional

- [ ] Implementar recomendação personalizada
- [ ] Implementar Street View real
- [ ] Implementar visualização 3D real
- [ ] Avançar em dashboard e métricas de uso
- [ ] Completar painel administrativo e moderação
- [ ] Migrar infraestrutura para ambiente mais próximo da produção
- [ ] Melhorar monitoramento, logs e observabilidade
- [ ] Revisar documentação final e critérios de apresentação da banca

---

## Resumo executivo

O projeto já possui uma base funcional sólida para marketplace e já implementou parte do escopo de IA e geolocalização. Ainda assim, faltam consolidação de segurança, regras de anúncio, contatos, documentação e validação antes de ser considerado pronto para apresentação. As maiores lacunas de implementação continuam sendo a geração de descrição com IA, Street View e 3D, que precisam ser tratadas como escopo prioritário ou retiradas da narrativa da banca.
