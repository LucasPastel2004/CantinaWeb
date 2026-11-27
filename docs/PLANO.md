# Plano de Construção Incremental — Cantina Web (Colégio Monteiro Lobato)

Este documento estabelece o roteiro de desenvolvimento em fases sequenciais, incrementais e auditáveis para a construção do sistema **Cantina Web — Colégio Monteiro Lobato**, rigorosamente estruturado a partir do `docs/FSD.md` e do `docs/DESIGN.md`.

---

## Visão Geral das Fases

```text
Fase 1  - Infraestrutura, Base do Projeto e Assets Locais
Fase 2  - Núcleo Arquitetural MVC e Mecanismo de Logs/Contingência
Fase 3  - Conexão de Banco de Dados e Migrações Estruturais/Cadastrais (001 a 012)
Fase 4  - Migrações Transacionais, Fiscais, Financeiras e Auditoria (013 a 026)
Fase 5  - Identidade Visual Institucional e Layouts Base (DESIGN.md)
Fase 6  - Autenticação, Sessão Segura e Controle de Acesso (RBAC)
Fase 7  - Configurações Globais e Cadastros Mestres com Soft Delete
Fase 8  - Importação Escolar em Lote e Gestão Ativa de Restrições Alimentares
Fase 9  - Carteira Digital Familiar e Gateway Pix Dinâmico
Fase 10 - Agendamento Semanal de Lanches e Regras Rígidas de Corte
Fase 11 - Operação de Encomendas e Gestão de Fornecedores
Fase 12 - Impressão e Gestão de Tickets Térmicos (Bobina 80mm)
Fase 13 - Ponto de Venda (PDV) e Operação de Balcão
Fase 14 - Gestão de Estoque, Importação de XML de NF-e e Registro de Perdas
Fase 15 - Controle Financeiro e Fechamento de Caixas por Turno
Fase 16 - Tratamento de Contestações Bancárias e Mecanismo Pix MED
Fase 17 - Relatórios Gerenciais, Exportações (A4/CSV), Revisão de Segurança e Entrega
Fase 18 - Carga e Saneamento de Dados Oficiais da Escola (Matrículas Reais)
Fase 19 - Módulo Completo (CRUD) de Estorno de Vendas e Invalidação
Fase 20 - Nova Arquitetura de PDF (HTML+CSS+Gotenberg) & Migração Completa de Relatórios + Fechamento de Caixa
Fase 21 - Painel de Filtros Avançados e Relatório Oficial de Vendas por Período / Alimento
Fase 22 - Extrato Analítico de Consumo do Aluno (Filtros, PDF A4 e Portal da Família)
Fase 23 - Relatório Gerencial de Movimentações de Estoque (Retrato e Paisagem)
Fase 24 - Módulo Financeiro de Despesas, DRE Gerencial Completo e Painel de Gráficos Interativos
Fase 25 - Remoção Completa do Mercado Pago / Webhooks Bancários e Consolidação do Pix Manual
Fase 26 - Blindagem de Segurança AppSec (Primeiro Acesso, OTP, TLS, RBAC, CSRF e Superfície Web)
Fase 27 - Integridade Financeira (Anti-Double Refund), Estoque Transacional e Alergia no PDV
Fase 28 - Saneamento Contábil do DRE Gerencial, Extrato Analítico do Aluno e Livro Caixa
Fase 29 - Adequação 100% Hostnet (Print to PDF Nativo), Gestão de Equipe, Importação e Configurações
Fase 30 - Correções de HUD, DOM, Acessibilidade e Responsividade Mobile
Fase 31 - Faxina de Código Morto, Arquivos Órfãos, CI/CD e Validação Final
```

---

## Fase 1 — Infraestrutura, Base do Projeto e Assets Locais

* **Objetivo:** Estabelecer a árvore oficial de diretórios, arquivo de entrada `index.php`, arquivos de configuração desacoplados sem `.env`, diretivas de proteção `.htaccess`, ambiente Docker local e assets estáticos (Bootstrap local, Design System e logotipo).
* **Checklist de Tarefas:**
  - [x] Criar estrutura de pastas (`config/`, `app/core/`, `app/controllers/`, `app/models/`, `app/views/`, `app/services/`, `database/migrations/`, `storage/logs/`, `storage/uploads/private/`, `storage/uploads/public/`, `assets/css/`, `assets/js/`, `assets/img/`).
  - [x] Criar `config/config.example.php` e `config/config.php` contendo parâmetros operacionais e de infraestrutura.
  - [x] Criar arquivos `.htaccess` com bloqueio absoluto nas pastas internas (`config/`, `app/`, `database/`, `storage/`) e regras de reescrita no `.htaccess` raiz.
  - [x] Configurar permissão restrita a imagens em `storage/uploads/public/.htaccess` com proibição de scripts.
  - [x] Copiar o logotipo oficial circular do colégio de `docs/logo-colegio.jpg` para `assets/img/logo-colegio.jpg`.
  - [x] Integrar Bootstrap compilado localmente em `assets/css/bootstrap.min.css` e `assets/js/bootstrap.bundle.min.js`.
  - [x] Criar folha de estilo customizada `assets/css/custom.css` com as diretrizes e variáveis do `docs/DESIGN.md`.
  - [x] Criar `assets/js/app.js` com funções base de interface e máscaras monetárias.
  - [x] Criar `docker-compose.yml` para orquestração de Apache, PHP 8.2 e MySQL 8.0.
  - [x] Criar `index.php` inicial com definição da constante `CANTINA_SISTEMA` e tela de verificação de ambiente.
  - [x] Configurar `.gitignore` para proteção de arquivos de log e uploads privados.
* **Critérios de Pronto:**
  - Aplicação executável localmente via `php -S` ou Docker.
  - Acesso direto via web a arquivos internos (`config/`, `app/`, etc.) categoricamente bloqueado por `.htaccess`.
  - Logotipo e Bootstrap servidos localmente sem dependência de internet/CDN.
* **Arquivos e Pastas Alterados:**
  - `index.php`, `config/*`, `assets/*`, `storage/*`, `database/runner.php`, `docker-compose.yml`, `.htaccess`, `.gitignore`.
* **Observações de Dependência:** Fase fundamental e pré-requisito para todo o restante do sistema.

---

## Fase 2 — Núcleo Arquitetural MVC e Mecanismo de Logs/Contingência

* **Objetivo:** Implementar o núcleo do framework interno do projeto em `app/core/`, com resolução de rotas, classes base de controllers, models com PDO e capturador global de erros com fallback em disco.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/core/Router.php` com suporte a verbos HTTP (GET, POST), rotas dinâmicas, middlewares e subpastas.
  - [ ] Implementar `app/core/Controller.php` com métodos auxiliares de renderização de Views (`render`), respostas JSON (`json`) e validação/sanitização de inputs.
  - [ ] Implementar `app/core/Model.php` fornecendo abstração para Prepared Statements via PDO, métodos de transação (`beginTransaction`, `commit`, `rollBack`) e helpers CRUD.
  - [ ] Implementar `app/core/Session.php` com controle de expiração por inatividade (timeout padrão de 60 min), regeneração de ID e geração/validação de tokens CSRF.
  - [ ] Implementar `app/core/ErrorHandler.php` capturando exceções e erros não tratados, com registro estruturado em banco e gravação obrigatória de contingência em `storage/logs/error.log`.
* **Critérios de Pronto:**
  - O roteador direciona requisições para controllers e views corretamente.
  - Sessão e tokens CSRF funcionais.
  - Falha intencional de conexão com o banco resulta em gravação auditável em `storage/logs/error.log`.
* **Arquivos e Pastas Alterados:**
  - `app/core/Router.php`, `app/core/Controller.php`, `app/core/Model.php`, `app/core/Session.php`, `app/core/ErrorHandler.php`, `storage/logs/error.log`.
* **Observações de Dependência:** Depende da Fase 1.

---

## Fase 3 — Conexão de Banco de Dados e Migrações Estruturais/Cadastrais (001 a 012)

* **Objetivo:** Estabelecer a fábrica singleton de conexão PDO em `config/database.php`, o controle de execução em `database/runner.php` e as 12 primeiras migrações com constraints e índices.
* **Checklist de Tarefas:**
  - [x] Implementar `config/database.php` (Singleton PDO com charset utf8mb4 e modo de exceção).
  - [x] Desenvolver `database/runner.php` para gerenciar a tabela `migrations_controle` e aplicar migrações de forma idempotente.
  - [x] Migration 001: Criação da tabela `migrations_controle`.
  - [x] Migration 002: Tabela `configuracoes_globais` (parâmetros da cantina e dados institucionais).
  - [x] Migration 003: Tabela `usuarios` (operadores e administradores da cantina com rastreabilidade).
  - [x] Migration 004: Tabela `responsaveis` (titulares das famílias, CPF, WhatsApp, bloqueio MED e termos).
  - [x] Migration 005: Tabela `turmas` (ano letivo, série, turma, turno com soft delete).
  - [x] Migration 006: Tabela `alunos` (matrícula, nome, turma_id, responsavel_id, turno com soft delete).
  - [x] Migration 007: Tabela `restricoes_alimentares` (catálogo oficial de alérgenos padronizados).
  - [x] Migration 008: Tabela associativa `aluno_restricoes` (relação N:N aluno e alérgeno).
  - [x] Migration 009: Tabela `colaboradores` (professores e funcionários para desconto em folha).
  - [x] Migration 010: Tabela `categorias` (classificação de alimentos com soft delete).
  - [x] Migration 011: Tabela `produtos` (código, nome, tipo salgado/industrializado, preço, estoque, pausa rápida).
  - [x] Migration 012: Tabela associativa `produto_alergenos` (alérgenos presentes nos alimentos).
* **Critérios de Pronto:**
  - Migrações 001 a 012 executadas com sucesso via `php database/runner.php`.
  - Chaves estrangeiras e índices cadastrais criados no MySQL.
* **Arquivos e Pastas Alterados:**
  - `config/database.php`, `database/runner.php`, `database/migrations/001_*.php` a `012_*.php`.
* **Observações de Dependência:** Depende das Fases 1 e 2.

---

## Fase 4 — Migrações Transacionais, Fiscais, Financeiras e Auditoria (013 a 026)

* **Objetivo:** Concluir o schema relacional criando as 14 migrações restantes para pedidos, tickets, caixas, vendas balcão, extrato da carteira, perdas, NF-e e logs.
* **Checklist de Tarefas:**
  - [ ] Migration 013: Tabela `notas_fiscais_xml` (cabeçalho de NF-e importadas).
  - [ ] Migration 014: Tabela `itens_nota_fiscal_xml` (itens da nota com memória de fator de conversão).
  - [ ] Migration 015: Tabela `estoque_movimentacoes` (entradas, saídas balcão e perdas com motivo).
  - [ ] Migration 016: Tabela `pedidos` (agendamentos de lanche, turno, valor, status com índices).
  - [ ] Migration 017: Tabela `itens_pedido` (produtos encomendados e valores unitários).
  - [ ] Migration 018: Tabela `tickets` (bobina térmica 80mm com tag de alérgeno e status ativo/impresso/estornado).
  - [ ] Migration 019: Tabela `sessoes_caixa` (abertura com troco, fechamentos 11:00/16:00 e quebra/sobra).
  - [ ] Migration 020: Tabela `vendas_balcao` (vendas avulsas e consumo de colaboradores).
  - [ ] Migration 021: Tabela `itens_venda_balcao` (detalhamento de itens vendidos no PDV).
  - [ ] Migration 022: Tabela `transacoes_carteira` (extrato financeiro familiar linha a linha com saldo).
  - [ ] Migration 023: Tabela `calendario_letivo` (dias úteis, recessos e cancelamentos em lote).
  - [ ] Migration 024: Tabela `logs_auditoria` (trilha de negócio para estornos, 2ª via e perdas).
  - [ ] Migration 025: Tabela `logs_erros` (registro estruturado de erros e exceções).
  - [ ] Migration 026: Tabela `logs_seguranca` (tentativas de login, bloqueios MED e acessos negados).
* **Critérios de Pronto:**
  - Todas as 26 migrações aplicadas no banco de dados sem erros.
  - Índices compostos de busca criados em `pedidos`, `tickets`, `sessoes_caixa`, `transacoes_carteira`.
* **Arquivos e Pastas Alterados:**
  - `database/migrations/013_*.php` a `026_*.php`.
* **Observações de Dependência:** Depende da Fase 3.

---

## Fase 5 — Identidade Visual Institucional e Layouts Base (DESIGN.md)

* **Objetivo:** Construir as estruturas visuais mestras do sistema em HTML5 e CSS/JS seguindo o Design System utilitário corporativo de alta densidade do Colégio Monteiro Lobato.
* **Checklist de Tarefas:**
  - [x] Criar layout mestre do Portal da Família (`app/views/layouts/portal.php`, `header.php`, `footer.php`).
  - [x] Criar layout mestre do Painel da Cantina com sidebar operacional (`app/views/layouts/admin.php`, `sidebar.php`).
  - [x] Desenvolver componentes parciais (`app/views/partials/alert.php`, `modal.php`, `empty_state.php`, `loading.php`, `stat_strip.php`).
  - [x] Garantir alinhamento de numerais e valores monetários com a classe `.font-tabular`.
  - [x] Implementar visualização da logo institucional circular (`assets/img/logo-colegio.jpg`) no topo e cabeçalhos.
* **Critérios de Pronto:**
  - Layouts responsivos e consistentes renderizados com o Bootstrap local e `custom.css`.
  - Conformidade visual com as cores institucional `#1d4ed8` (acento cobalto), `#15803d`, `#b91c1c`, `#92400e`.
* **Arquivos e Pastas Alterados:**
  - `app/views/layouts/*`, `app/views/partials/*`, `assets/css/custom.css`, `assets/js/app.js`, `app/controllers/ShowcaseController.php`, `app/views/showcase/*`.
* **Observações de Dependência:** Depende das Fases 1 e 2. Concluída com 74 asserções aprovadas.

---

## Fase 6 — Autenticação, Sessão Segura e Controle de Acesso (RBAC)

* **Objetivo:** Construir a autenticação segregada por perfil (Responsável vs Equipe da Cantina), fluxo de primeiro acesso com WhatsApp, termos de uso e middleware RBAC.
* **Checklist de Tarefas:**
  - [x] Implementar `app/core/Auth.php` e `app/core/RBAC.php` com as 4 permissões do FSD (Responsável, Operador, Administrador, Colaborador).
  - [x] Criar `app/models/Usuario.php` e `app/models/Responsavel.php`.
  - [x] Desenvolver `app/controllers/AuthController.php`.
  - [x] Construir telas de login (`app/views/auth/login.php`) com seletor de perfil e logo centralizado.
  - [x] Construir fluxo de primeiro acesso (`app/views/auth/primeiro_acesso_*.php`) com código WhatsApp de 6 dígitos.
  - [x] Construir modal e tela de aceite dos Termos e Políticas da Cantina com registro da data/hora e IP.
  - [x] Implementar fluxo de recuperação de senha via código temporário no WhatsApp.
  - [x] Proteger rotas contra acessos não autorizados gravando infrações em `logs_seguranca`.
* **Critérios de Pronto:**
  - Responsáveis acessam exclusivamente o Portal da Família.
  - Operadores e Administradores acessam o Painel Interno conforme seu nível de acesso.
  - Bloqueio por excesso de tentativas de senha com registro em auditoria.
* **Arquivos e Pastas Alterados:**
  - `app/core/Auth.php`, `app/core/RBAC.php`, `app/core/Session.php`, `app/controllers/AuthController.php`, `app/controllers/PortalController.php`, `app/controllers/AdminController.php`, `app/views/auth/*`, `app/views/portal/*`, `app/views/admin/*`, `app/models/Usuario.php`, `app/models/Responsavel.php`, `app/services/WhatsAppService.php`, `tests/fase6_test.php`.
* **Observações de Dependência:** Depende das Fases 2, 4 e 5. Concluída com 87 asserções aprovadas.

---

## Fase 7 — Configurações Globais e Cadastros Mestres com Soft Delete

* **Objetivo:** Implementar o módulo de administração para edição de parâmetros globais da cantina e gestão dos cadastros mestres com exclusão lógica (`deleted_at`) e auditoria técnica.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/models/Configuracao.php`, `Categoria.php`, `Produto.php`, `Colaborador.php`, `Turma.php`.
  - [ ] Criar `app/controllers/AdminController.php`.
  - [ ] Criar tela de Configurações Globais (`app/views/admin/configuracoes.php`): recarga mínima, saldo baixo, upload de logo e dados da cantina.
  - [ ] Criar telas de CRUD para Categorias e Produtos com controle de estoque e botão "Ativo/Pausado" (`app/views/admin/produtos.php`).
  - [ ] Criar telas de CRUD para Turmas e Colaboradores (com upload de foto e cargo para conferência no balcão).
  - [ ] Implementar soft delete garantindo integridade de registros passados.
* **Critérios de Pronto:**
  - Parâmetros da cantina salvos e aplicados globalmente.
  - Exclusão lógica não apaga fisicamente os registros e impede quebra de histórico financeiro.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/AdminController.php`, `app/models/*`, `app/views/admin/*`.
* **Observações de Dependência:** Depende da Fase 6.

---

## Fase 8 — Importação Escolar em Lote e Gestão Ativa de Restrições Alimentares

* **Objetivo:** Desenvolver o serviço de leitura de planilhas escolares (CSV/XLSX) para carga inicial de turmas/alunos e a gestão de restrições alimentares com alertas visuais.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/services/SpreadsheetService.php` com leitor nativo CSV em streaming e suporte a `.xlsx`.
  - [ ] Criar tela de importação em lote (`app/views/admin/importacao_escolar.php`) com conferência prévia e validação de duplicidade por CPF/matrícula.
  - [ ] Implementar `app/models/Aluno.php` e `app/models/RestricaoAlimentar.php`.
  - [ ] Criar tela de gestão de alérgenos do aluno no Portal da Família (`app/views/portal/alergias.php`).
  - [ ] Associar alérgenos padronizados (glúten, lactose, soja, etc.) aos produtos no catálogo.
* **Critérios de Pronto:**
  - Importação de planilha de exemplo popula turmas, alunos e responsáveis com sucesso.
  - Alérgenos associados aos dependentes e refletidos no perfil.
* **Arquivos e Pastas Alterados:**
  - `app/services/SpreadsheetService.php`, `app/controllers/AdminController.php`, `app/views/admin/importacao_escolar.php`, `app/views/portal/alergias.php`.
* **Observações de Dependência:** Depende das Fases 6 e 7.

---

## Fase 9 — Carteira Digital Familiar e Gateway Pix Dinâmico

* **Objetivo:** Construir a carteira familiar compartilhada entre irmãos, geração de Pix dinâmico via adapter, processador de Webhooks e atualização de saldo em tempo real.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/services/PixService.php` (geração de QR Code dinâmico, código Copia e Cola e validação de Webhooks).
  - [ ] Implementar `app/models/TransacaoCarteira.php` com cálculo dinâmico de saldo e travas contra saldo negativo não autorizado.
  - [ ] Criar `app/controllers/CarteiraController.php` e `app/controllers/WebhookController.php`.
  - [ ] Criar tela da Carteira Familiar (`app/views/portal/carteira.php`) com saldo disponível, valor em reserva para agendamentos e extrato analítico.
  - [ ] Criar tela de Recarga Pix com validação de valor mínimo (R$ 10,00) e timer de expiração.
  - [ ] Processar confirmação de pagamento via Webhook creditando o saldo instantaneamente e disparando notificação no WhatsApp (`app/services/WhatsAppService.php`).
* **Critérios de Pronto:**
  - Simulação de recarga Pix gera QR Code e Copia e Cola válidos.
  - Webhook de teste liquida a recarga e atualiza o saldo sem necessidade de recarregar a página.
* **Arquivos e Pastas Alterados:**
  - `app/services/PixService.php`, `app/services/WhatsAppService.php`, `app/controllers/CarteiraController.php`, `app/controllers/WebhookController.php`, `app/views/portal/carteira.php`.
* **Observações de Dependência:** Depende das Fases 6 e 7.

---

## Fase 10 — Agendamento Semanal de Lanches e Regras Rígidas de Corte

* **Objetivo:** Construir o módulo de encomendas semanais pelos pais com trava de corte pontual (08:00 e 13:30), compensação financeira em edições/cancelamentos e modal de alerta para alérgenos.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/models/Pedido.php` e `app/models/ItemPedido.php`.
  - [ ] Criar tela de Agendamento Semanal (`app/views/portal/agendamento.php`) com liberação às sextas 18:00 e produtos filtrados por turno do aluno.
  - [ ] Implementar trava de itens com estoque zerado (opacidade 0.5 e clique bloqueado).
  - [ ] Implementar modal amarelo de advertência para produtos incompatíveis com alergias cadastradas do estudante.
  - [ ] Aplicar trava rígida de corte operacional: bloqueio de agendamento, edição e cancelamento às 08:00 (matutino) e 13:30 (vespertino).
  - [ ] Desenvolver cancelamento com estorno automático de 100% para a carteira familiar.
  - [ ] Desenvolver edição de pedidos com compensação de saldo (débito/crédito da diferença) e liberação de reservas no estoque.
* **Critérios de Pronto:**
  - Pedido efetuado debita o saldo da carteira e reserva o estoque de industrializados.
  - Tentativa de cancelamento após o corte é recusada pelo sistema.
  - Conflito de alérgenos exibe modal de advertência com confirmação consciente.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/PortalController.php`, `app/models/Pedido.php`, `app/models/ItemPedido.php`, `app/views/portal/agendamento.php`, `app/views/portal/meus_pedidos.php`.
* **Observações de Dependência:** Depende das Fases 8 e 9.

---

## Fase 11 — Operação de Encomendas e Gestão de Fornecedores

* **Objetivo:** Desenvolver o painel de corte da cantina, consolidação matemática de salgados do turno, exportação estruturada para WhatsApp/PDF e recebimento com liquidação de demanda.
* **Checklist de Tarefas:**
  - [ ] Criar `app/controllers/PedidosController.php`.
  - [ ] Construir Painel de Corte do Turno (`app/views/operacional/corte.php`) exibindo somatório por tipo de salgado.
  - [ ] Implementar ação "Copiar para WhatsApp" com mensagem formatada para fornecedores parceiros.
  - [ ] Gerar relatório consolidado de compras em PDF A4 timbrado via `app/services/PdfService.php`.
  - [ ] Criar tela de Conferência e Recebimento de Mercadorias (`app/views/operacional/recebimento.php`).
  - [ ] Ação de confirmação de entrega: entrada física no estoque e liquidação simultânea da demanda de tickets impressos.
* **Critérios de Pronto:**
  - Consolidação quantitativa exata das demandas de salgados pontualmente às 08:00 e 13:30.
  - Recebimento físico liquida as encomendas e adiciona eventuais sobras à venda avulsa.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/PedidosController.php`, `app/views/operacional/corte.php`, `app/views/operacional/recebimento.php`, `app/services/PdfService.php`.
* **Observações de Dependência:** Depende da Fase 10.

---

## Fase 12 — Impressão e Gestão de Tickets Térmicos (Bobina 80mm)

* **Objetivo:** Desenvolver o módulo de emissão contínua de tickets térmicos para bobina de 80mm, ordenados por turma/série, com tag indelével de alérgenos e controle de 2ª via com auditoria.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/models/Ticket.php`.
  - [ ] Criar `app/controllers/TicketsController.php`.
  - [ ] Criar layout específico de impressão contínua em bobina térmica de 80mm em HTML/CSS e PDF (`app/views/operacional/tickets_lote.php`).
  - [ ] Ordenar cupons sequencialmente por Série e Turma para entrega facilitada aos professores.
  - [ ] Incluir tag obrigatória `[ATENÇÃO: CONTÉM ...]` caso o aluno possua restrição alimentar incompatível.
  - [ ] Desenvolver tela de consulta e busca rápida por aluno/turma com emissão de 2ª via marcada com `[2ª VIA]` e registro obrigatório em `logs_auditoria` com justificativa.
* **Critérios de Pronto:**
  - Lotes de cupons formatados para impressão em bobina de 80mm sem corte indevido de linhas.
  - Reimpressão de cupom gera log obrigatório de auditoria associado ao operador logado.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/TicketsController.php`, `app/models/Ticket.php`, `app/views/operacional/tickets_*.php`.
* **Observações de Dependência:** Depende das Fases 10 e 11.

---

## Fase 13 — Ponto de Venda (PDV) e Operação de Balcão

* **Objetivo:** Construir o PDV ágil para comercialização de sobras e avulsos em dinheiro ou Pix balcão, lançamento de consumo de colaboradores sob desconto em folha e estornos manuais.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/models/VendaBalcao.php` e `app/models/ItemVendaBalcao.php`.
  - [ ] Criar `app/controllers/PdvController.php`.
  - [ ] Construir tela de PDV de Balcão (`app/views/operacional/pdv.php`) otimizada para teclado (atalhos Tab, Enter, Esc).
  - [ ] Implementar venda avulsa em dinheiro físico (com cálculo automático de troco) validando caixa aberto.
  - [ ] Implementar venda avulsa em Pix balcão com QR Code dinâmico.
  - [ ] Implementar busca de colaboradores por matrícula/nome, exibição de foto e cargo em tela e gravação com status de débito em folha.
  - [ ] Implementar estorno manual de tickets no balcão com crédito automático na carteira familiar e registro de motivo em `logs_auditoria`.
  - [ ] Implementar transferência de sobras de alunos ausentes para a venda avulsa ao término do intervalo.
* **Critérios de Pronto:**
  - Vendas avulsas registradas com baixa no estoque e no caixa do turno.
  - Consumo de colaborador exige confirmação visual de foto antes de registrar débito.
  - Estorno de balcão credita o saldo da família no mesmo instante.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/PdvController.php`, `app/models/VendaBalcao.php`, `app/views/operacional/pdv.php`.
* **Observações de Dependência:** Depende das Fases 7, 9 e 12.

---

## Fase 14 — Gestão de Estoque, Importação de XML de NF-e e Registro de Perdas

* **Objetivo:** Desenvolver o controle de saldos físicos de estoque, importação de notas fiscais XML com memória de cálculo de conversão de unidades e baixa manual de perdas com motivo.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/services/XmlParserService.php` utilizando `SimpleXML` / `DOMDocument`.
  - [ ] Implementar `app/models/Estoque.php`, `NotaFiscal.php` e `ItemNotaFiscal.php`.
  - [ ] Criar `app/controllers/EstoqueController.php`.
  - [ ] Construir Painel de Estoque (`app/views/estoque/index.php`) com saldos físicos, reservas online e alerta de estoque mínimo.
  - [ ] Criar tela de importação de XML de NF-e (`app/views/estoque/importar_xml.php`) com vinculação de produtos internos e fator de conversão de embalagens em unidades.
  - [ ] Salvar memória de cálculo de conversão na tabela `itens_nota_fiscal_xml`.
  - [ ] Criar tela de lançamento de perdas (`app/views/estoque/perdas.php`) exigindo seleção de motivo obrigatório (*Avaria*, *Vencimento*, *Sobra*, *Ajuste*) com auditoria.
* **Critérios de Pronto:**
  - Importação de NF-e XML converte caixas em unidades e incrementa o estoque físico.
  - Baixas de perda gravadas com justificativa e operador logado.
* **Arquivos e Pastas Alterados:**
  - `app/services/XmlParserService.php`, `app/controllers/EstoqueController.php`, `app/models/Estoque.php`, `app/views/estoque/*`.
* **Observações de Dependência:** Depende das Fases 7 e 13.

---

## Fase 15 — Controle Financeiro e Fechamento de Caixas por Turno

* **Objetivo:** Implementar o controle de sessões de caixa por turno (abertura com troco, fechamento matutino 11:00 e vespertino 16:00) e conciliação entre dinheiro e Pix.
* **Checklist de Tarefas:**
  - [ ] Implementar `app/models/SessaoCaixa.php`.
  - [ ] Criar `app/controllers/CaixaController.php`.
  - [ ] Criar tela de Abertura de Caixa (`app/views/operacional/abertura_caixa.php`) com registro do Fundo de Troco.
  - [ ] Bloquear operações financeiras em espécie se a sessão de caixa do turno estiver fechada.
  - [ ] Criar tela de Fechamento de Caixa (`app/views/operacional/fechamento_caixa.php`) com conferência cega/assistida dos valores contados.
  - [ ] Apuração e registro de sobras ou faltas de caixa (quebra de caixa).
  - [ ] Geração do espelho de fechamento de caixa em PDF A4 timbrado para assinatura do operador e gerente.
* **Critérios de Pronto:**
  - Caixas segregados por turno (matutino fecha às 11:00, vespertino fecha às 16:00).
  - Confronto correto entre valores contados e sistema (troco, recargas em dinheiro, vendas avulsas e Pix).
* **Arquivos e Pastas Alterados:**
  - `app/controllers/CaixaController.php`, `app/models/SessaoCaixa.php`, `app/views/operacional/caixa_*.php`.
* **Observações de Dependência:** Depende das Fases 9, 13 e 14.

---

## Fase 16 — Tratamento de Contestações Bancárias e Mecanismo Pix MED

* **Objetivo:** Implementar o tratamento contra contestações bancárias e fraudes de Pix (MED), com débito na carteira familiar, bloqueio automático de pedidos se saldo negativo e aviso via WhatsApp.
* **Checklist de Tarefas:**
  - [ ] Atualizar `app/controllers/WebhookController.php` para receber notificações de contestação bancária / devolução MED.
  - [ ] Desenvolver rotina de estorno: débito imediato na carteira familiar e registro de transação com tipo `estorno_med`.
  - [ ] Se o saldo da família ficar negativo: aplicar bloqueio automático de compras para todos os filhos vinculados.
  - [ ] Disparar mensagem automática de advertência via WhatsApp comunicando a suspensão preventiva da conta.
  - [ ] Criar interface no painel administrativo para registro e quitação manual de contestações pelo Gerente.
* **Critérios de Pronto:**
  - Simulação de evento MED debita o saldo da família e bloqueia agendamentos de todos os dependentes.
  - Notificação de advertência enviada via WhatsApp.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/WebhookController.php`, `app/models/TransacaoCarteira.php`, `app/models/Responsavel.php`, `app/views/admin/contestações.php`.
* **Observações de Dependência:** Depende das Fases 9, 10 e 15.

---

## Fase 17 — Relatórios Gerenciais, Exportações (A4/CSV), Revisão de Segurança e Entrega

* **Objetivo:** Implementar os relatórios analíticos, exportações em PDF timbrado A4 e planilhas CSV para o RH, revisão completa de conformidade com o FSD e DESIGN.md e validação de entrega.
* **Checklist de Tarefas:**
  - [ ] Criar `app/controllers/RelatoriosController.php`.
  - [ ] Desenvolver Relatório de Extrato de Consumo do Aluno em PDF A4 timbrado com logo oficial do colégio.
  - [ ] Desenvolver Relatório de Vendas por Alimento (filtros por período, turno e categoria).
  - [ ] Desenvolver Relatório Mensal de Consumo de Colaboradores (Desconto em Folha) em PDF e planilha CSV para o RH.
  - [ ] Desenvolver Relatório de Famílias com Saldo Devedor.
  - [ ] Auditoria de segurança final: verificação contra SQL Injection, XSS, CSRF, permissões RBAC e proteção de rotas.
  - [ ] Verificação visual completa de aderência ao `docs/DESIGN.md` (botões, densidade, fontes `tnum`, estados vazios e alertas).
* **Critérios de Pronto:**
  - Relatórios em PDF gerados com layout A4 timbrado e dados da instituição.
  - Planilha CSV de desconto em folha gerada e validada para importação contábil.
  - Todos os 26 critérios de aceitação do `docs/FSD.md` cumpridos integralmente.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/RelatoriosController.php`, `app/views/relatorios/*`, `app/services/PdfService.php`.
* **Observações de Dependência:** Depende de todas as fases anteriores (Fases 1 a 16).

---

## Fase 18 — Carga e Saneamento de Dados Oficiais da Escola (Matrículas Reais)

* **Objetivo:** Importar e sanear toda a base real de alunos, turmas e responsáveis do Colégio Monteiro Lobato a partir do documento oficial `docs/alterações sistema guideline/Matriculas.pdf` (23 páginas), substituindo os dados de teste/demonstração.
* **Checklist de Tarefas:**
  - [ ] Implementar script de extração/parser dos dados de `docs/alterações sistema guideline/Matriculas.pdf`.
  - [ ] Criar seeder oficial `database/seed_matriculas_reais.php` com suporte a idempotência e preservação de usuários administrativos.
  - [ ] Cadastrar as turmas escolares reais por turno (Maternal, Jardins, Ensino Fundamental I e II, Ensino Médio).
  - [ ] Cadastrar os ~197 responsáveis reais (financeiros e pedagógicos) com CPF limpo, telefones formatados e endereços.
  - [ ] Cadastrar os ~232 alunos reais com matrícula oficial, vínculo ao responsável e à turma correspondente.
  - [ ] Validar a integridade referencial, constraints e unicidade de matrícula e CPF.
* **Critérios de Pronto:**
  - Banco de dados de desenvolvimento populado com 100% dos alunos, turmas e responsáveis reais da escola.
  - Testes de integridade aprovados sem falhas de chaves estrangeiras.
* **Arquivos e Pastas Alterados:**
  - `database/seed_matriculas_reais.php`, `tests/fase18_test.php`.
* **Observações de Dependência:** Depende da Fase 3 e Fase 7.

---

## Fase 19 — Módulo Completo (CRUD) de Estorno de Vendas e Invalidação

* **Objetivo:** Construir a interface operacional completa de estorno de vendas da cantina conforme o modelo de `docs/alterações sistema guideline/extorno de vendas.pdf`, com reversão financeira (carteira/caixa), reintegração automática de estoque e invalidação de tickets térmicos.
* **Checklist de Tarefas:**
  - [ ] Criar rota `/operacional/estornos` e controller `app/controllers/EstornoVendasController.php`.
  - [ ] Construir view `app/views/operacional/estorno_vendas.php` com filtros: Venda avulsa (Sim/Não), busca por Pessoa (Aluno/Colaborador), período (De/Até) e campo obrigatório de Justificativa/Motivo do estorno.
  - [ ] Construir tabela de seleção múltipla com checkboxes (Data, Hora, Valor Total, Pessoa, Detalhes).
  - [ ] Implementar rotina transacional PDO atômica de gravação de estornos em lote:
    - Se venda debitada em saldo: devolução do crédito na carteira da família com registro em `transacoes_carteira`;
    - Se venda em dinheiro no balcão: registro de cancelamento/saída no caixa do turno atual;
    - Reintegração automática das quantidades de itens ao estoque físico em `estoque_movimentacoes`;
    - Invalidação/cancelamento de tickets térmicos impressos correspondentes;
    - Auditoria em `logs_auditoria` com operador logado, motivo, IP e data/hora.
* **Critérios de Pronto:**
  - O operador consegue pesquisar vendas por aluno/data, selecionar múltiplos itens e confirmar estorno com 1 clique.
  - Saldo, caixa, estoque e tickets são atualizados atomicamente com registro de auditoria.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/EstornoVendasController.php`, `app/views/operacional/estorno_vendas.php`, `app/models/VendaBalcao.php`, `app/models/Ticket.php`, `app/models/Estoque.php`, `tests/fase19_test.php`.
* **Observações de Dependência:** Depende das Fases 12, 13, 14 e 15.

---

## Fase 20 — Nova Arquitetura de PDF (HTML+CSS+Gotenberg) & Migração Completa de Relatórios + Fechamento de Caixa

* **Objetivo:** Migrar 100% da geração de PDFs do sistema (relatórios antigos e novos) para a arquitetura limpa de Views HTML + CSS com motor Chromium via Gotenberg (Docker/API) e fallback para `@media print` no navegador, implementando o novo espelho A4 oficial de Fechamento de Caixa conforme `docs/alterações sistema guideline/28 setembro matutino.pdf` e `28 setembro vespertino.pdf`.
* **Checklist de Tarefas:**
  - [ ] Adicionar container do Gotenberg (`gotenberg/gotenberg:8`) em `docker-compose.yml` (porta 3000).
  - [ ] Adicionar parâmetros de configuração de PDF e Gotenberg em `config/config.php` e `config/config.example.php`.
  - [ ] Refatorar radicalmente `app/services/PdfService.php` para eliminar as ~6.000 linhas de bytecode de baixo nível, transformando-o em um cliente enxuto e robusto:
    - Renderizador de views HTML com dados injetados;
    - Cliente cURL para a API do Gotenberg (`/forms/chromium/convert/html`);
    - Fallback automático para modo impressão no navegador (`window.print()`).
  - [ ] Migrar todos os relatórios e documentos existentes para views HTML limpas em `app/views/relatorios/` e `app/views/tickets/`:
    - Relatório de Corte do Turno (A4);
    - Cupom Térmico de Balcão (80mm);
    - Tickets de Lanche de Alunos com Alérgenos (80mm);
    - Extrato de Carteira e Desconto em Folha para RH.
  - [ ] Construir a view HTML do novo espelho oficial A4 de Fechamento de Caixa (`app/views/relatorios/fechamento_caixa_pdf.php`) com as 4 seções escolares:
    1. Duplicatas / Recargas (Aluno, Matrícula, Vencimento, Valor, Meio de Pagamento);
    2. Vendas (Itens consumidos com segregação explícita entre Vendas Online vs Vendas Balcão, e funcionários unificados);
    3. Recebimento Pix de conferência bancária;
    4. Resumo Contábil do Caixa (Fundo de Troco, Entradas por espécie, Saídas e Saldo de Caixa).
* **Critérios de Pronto:**
  - `PdfService.php` reduzido a um serviço enxuto e desacoplado.
  - Todos os documentos gerados em alta fidelidade via Gotenberg e via tela de impressão.
  - Espelho de fechamento de caixa A4 emitido com as 4 seções exatas das referências reais.
* **Arquivos e Pastas Alterados:**
  - `docker-compose.yml`, `config/config.php`, `config/config.example.php`, `app/services/PdfService.php`, `app/views/relatorios/*`, `app/views/tickets/*`, `tests/fase20_test.php`.
* **Observações de Dependência:** Depende das Fases 11, 12, 13 e 15.

---

## Fase 21 — Painel de Filtros Avançados e Relatório Oficial de Vendas por Período / Alimento

* **Objetivo:** Implementar o painel interativo de parametrização dinâmica de vendas e o gerador de PDF oficial de vendas por produto consolidando pedidos online e presenciais conforme `docs/alterações sistema guideline/Filtros de vendas.pdf` e `relatorio de vendas por período.pdf`.
* **Checklist de Tarefas:**
  - [ ] Construir interface de filtros de vendas em `app/views/relatorios/vendas_filtros.php` com toggles corporativos (Sim/Não):
    - Emitir observação / forma de pagamento / incluir estorno;
    - Agrupar por tipo de pessoa (Aluno, Funcionário);
    - Agrupar por período / emitir horário da venda;
    - Emitir vendas por alimento (agrupamento e ordenação por mais/menos vendidos);
    - Emitir vendas por aluno (agrupamento e quebra de página por série/turma e ordenação por consumo);
  - [ ] Implementar no `app/controllers/RelatoriosController.php` o processamento dos filtros dinâmicos.
  - [ ] Criar view HTML `app/views/relatorios/vendas_alimento_pdf.php` seguindo fielmente o layout de `relatorio de vendas por período.pdf` (cabeçalho institucional, período, Data, Alimento, Quantidade, Preço Unitário, Valor Total e totalizadores).
  - [ ] Suporte à exportação dos dados filtrados para planilha CSV.
* **Critérios de Pronto:**
  - A cantina consegue aplicar qualquer combinação de filtros e emitir o PDF oficial de vendas consolidado ou baixar a planilha CSV.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/RelatoriosController.php`, `app/views/relatorios/vendas_filtros.php`, `app/views/relatorios/vendas_alimento_pdf.php`, `tests/fase21_test.php`.
* **Observações de Dependência:** Depende da Fase 20.

---

## Fase 22 — Extrato Analítico de Consumo do Aluno (Filtros, PDF A4 e Portal da Família)

* **Objetivo:** Implementar a tela de filtro de extrato e a geração do PDF oficial com saldo progressivo para a administração e para o Portal da Família, conforme `docs/alterações sistema guideline/filtro Extrato Consumo Aluno.pdf` e `Relatório Extrato Consumo Aluno.pdf`.
* **Checklist de Tarefas:**
  - [ ] Criar tela de filtro `app/views/relatorios/extrato_aluno_filtro.php` com as opções:
    - "Emitir apenas saldo do Aluno" (Sim/Não);
    - "Considerar saldo apenas no período" (Sim/Não).
  - [ ] Desenvolver view HTML do extrato A4 `app/views/relatorios/extrato_aluno_pdf.php`:
    - Cabeçalho: Matrícula, Aluno, Série/Turma, Saldo Atual;
    - Saldo inicial anterior ao período;
    - Linha a linha com Data, Descrição (alimento ou recarga Pix), Quantidade, Valor Unitário, Valor Total, Forma de Pagamento e coluna de Saldo progressivo;
    - Rodapé com "Total gasto no período".
  - [ ] Adicionar botão direto de "Baixar Extrato Oficial (PDF)" no Portal da Família (`app/views/portal/extrato.php`).
* **Critérios de Pronto:**
  - PDF emitido com saldo progressivo idêntico à referência escolar.
  - Pais conseguem baixar o extrato em PDF diretamente pelo portal do responsável.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/RelatoriosController.php`, `app/controllers/PortalController.php`, `app/views/relatorios/extrato_aluno_*.php`, `app/views/portal/extrato.php`, `tests/fase22_test.php`.
* **Observações de Dependência:** Depende das Fases 9 e 20.

---

## Fase 23 — Relatório Gerencial de Movimentações de Estoque (Retrato e Paisagem)

* **Objetivo:** Desenvolver o gerador de relatórios de estoque com parâmetros de leiaute (Retrato/Paisagem) e agrupamentos conforme `docs/alterações sistema guideline/filtro movimentação estoque.pdf`, operando com centro de custo único ("Cantina Geral").
* **Checklist de Tarefas:**
  - [ ] Construir tela de opções de leiaute `app/views/relatorios/estoque_filtros.php`:
    - Formato do leiaute: Paisagem / Retrato;
    - Agrupamento por grupo de produtos (Mostrar/Ocultar);
    - Agrupamento por produto (Mostrar/Ocultar);
    - Quebra de página (Mostrar/Ocultar).
  - [ ] Criar view HTML `app/views/relatorios/estoque_movimentacoes_pdf.php` com suporte a orientações Retrato e Paisagem.
  - [ ] Demonstrar analiticamente todas as entradas (fornecedores/XML), saídas (pedidos online e balcão) e baixas de perdas justificadas com posição de saldo físico.
* **Critérios de Pronto:**
  - Relatório gerado com perfeição nas orientações Paisagem e Retrato com agrupamentos dinâmicos.
* **Arquivos e Pastas Alterados:**
  - `app/controllers/RelatoriosController.php`, `app/views/relatorios/estoque_filtros.php`, `app/views/relatorios/estoque_movimentacoes_pdf.php`, `tests/fase23_test.php`.
* **Observações de Dependência:** Depende das Fases 14 e 20.

---

## Fase 24 — Módulo Financeiro de Despesas, DRE Gerencial Completo e Painel de Gráficos Interativos

* **Objetivo:** Implementar o módulo financeiro de despesas operacionais, motor de apuração de DRE comparativo mês a mês e painel com gráficos visuais no dashboard e no relatório, conforme `docs/alterações sistema guideline/Estrutura de uma DRE.pdf` e `Planilha_DRE_Modelo_Aethos_Sistemas.pdf`.
* **Checklist de Tarefas:**
  - [ ] Migration 027: Criação da tabela `despesas_operacionais` (categoria: administrativa, pessoal, financeira, manutenção; descrição; valor; competência_mes_ano; data_vencimento; data_pagamento; status; soft delete).
  - [ ] Criar CRUD administrativo de Despesas Operacionais (`app/controllers/DespesasController.php` e views associadas).
  - [ ] Implementar motor de DRE gerencial em `app/models/Dre.php`:
    - (+) Receita Bruta de Vendas (Vendas Online + Vendas Balcão);
    - (-) Deduções e Abatimentos (Estornos e taxas de meios de pagamento);
    - (=) Receita Líquida;
    - (-) Custo das Mercadorias Vendidas (CMV) / Insumos;
    - (=) Lucro Bruto;
    - (-) Despesas Operacionais (Administrativas, Financeiras, Manutenção, etc.);
    - (=) Resultado Líquido do Exercício (Lucro Líquido Real).
  - [ ] Construir tela comparativa de DRE mês a mês no estilo da planilha modelo Aethos (`app/views/financeiro/dre.php`) com exportação para PDF e CSV.
  - [ ] Integrar biblioteca de gráficos servida estritamente de arquivo local (`assets/js/chart.min.js` ou SVG nativo de alta densidade sem dependências de rede):
    - Gráfico de linha de evolução mensal (Receitas vs Despesas vs Lucro Líquido);
    - Gráfico de pizza/barra destacando a proporção de Vendas Online (foco principal) vs Presenciais;
    - Gráfico de curva de produtos mais lucrativos.
* **Critérios de Pronto:**
  - Gestor consegue lançar contas/despesas e visualizar o DRE consolidado mês a mês com apuração automática de CMV e lucro líquido real.
  - Dashboard gerencial enriquecido com gráficos interativos locais de alta fidelidade visual.
* **Arquivos e Pastas Alterados:**
  - `database/migrations/027_create_despesas_operacionais_table.php`, `app/models/DespesaOperacional.php`, `app/models/Dre.php`, `app/controllers/DespesasController.php`, `app/controllers/DreController.php`, `app/views/financeiro/*`, `assets/js/chart.min.js`, `tests/fase24_test.php`.
* **Observações de Dependência:** Depende de todas as fases anteriores (Fases 1 a 23).

---

## Fase 25 — Remoção Completa do Mercado Pago / Webhooks Bancários e Consolidação do Pix Manual

* **Objetivo:** Remover 100% da integração obsoleta com Mercado Pago, Efí e endpoints públicos de webhook bancário (a cantina optou por não contratar API bancária paga e opera exclusivamente com **Pix Manual**: QR Code EMVCo estático gerado no Portal/PDV + fila de espera em `/operacional/recargas-pix`, onde o operador confere a conta bancária e aprova manualmente o crédito na carteira, além de registro manual de MED no painel administrativo).
* **Checklist de Tarefas:**
  - [x] Remover integralmente os arquivos obsoletos `app/services/MercadoPagoService.php`, `app/controllers/WebhookController.php` e `tests/mercadopago_pix_integration_test.php`.
  - [x] Remover as 4 rotas públicas de webhook em `index.php` (Linhas 97–100: `POST /webhook/pix`, `GET /webhook/pix`, `POST /webhook/pix/devolucao`, `POST /webhook/pix/med`).
  - [x] Limpar completamente `app/services/PixService.php`: remover `require_once` e chamadas a `MercadoPagoService` (Linhas 34–35, 54, 237–247, 389–390, 635–637 e 894–896), remover menções e ramificações de `'mercado_pago'` / `'efi'` (Linhas 95 e 117) e remover os métodos exclusivos de webhook (`validarWebhook()`, `parseWebhookPayload()`, `isPayloadDevolucao()`, `parseWebhookDevolucaoPayload()`, Linhas 968–977 e blocos associados), preservando integralmente a geração de QR Code EMVCo estático e o fluxo da fila manual.
  - [x] Remover condicionais `provedor === 'mercado_pago'` em `app/controllers/PdvController.php` (Linha 208) e no JavaScript de `app/views/operacional/pdv.php` (Linhas 2117 e 2139), mantendo apenas o fluxo manual de confirmação no balcão.
  - [x] Limpar parâmetros obsoletos (`webhook_secret` e opções/comentários `'mercado_pago'`, `'efi'`) em `config/config.example.php` (Linhas 54–56) e `config/config.php` (Linhas 56–58), mantendo `'provedor' => 'manual'`.
  - [x] Atualizar os testes dependentes: em `tests/fase16_test.php` (Linhas 83, 163–221 e 296–326), remover testes de payload/webhook MED e validar exclusivamente o registro administrativo manual de contestação MED; em `tests/fase9_test.php`, remover/ajustar referências a `validarWebhook()` e `parseWebhookPayload()`.
  - [x] Atualizar `docs/FSD.md`, `docs/MANUTENCAO.md` e `docs/STATUS.md` registrando o encerramento definitivo da integração com gateway/webhook bancário.
* **Critérios de Pronto:**
  - Zero ocorrências de `MercadoPago`, `WebhookController`, `/webhook/pix` ou `webhook_secret` em `app/`, `index.php`, `config/` e `tests/`.
  - Fluxo completo de Pix Manual (gerar QR Code no Portal -> entrar na fila `/operacional/recargas-pix` -> conferência bancária e aprovação manual pelo operador -> crédito atômico na carteira) e fluxo Pix balcão no PDV 100% operacionais e cobertos por testes.
* **Arquivos e Pastas Alterados:**
  - `index.php`, `app/services/MercadoPagoService.php` (remover), `app/controllers/WebhookController.php` (remover), `app/services/PixService.php`, `app/controllers/PdvController.php`, `app/views/operacional/pdv.php`, `config/config.example.php`, `config/config.php`, `tests/mercadopago_pix_integration_test.php` (remover), `tests/fase16_test.php`, `tests/fase9_test.php`, `docs/FSD.md`, `docs/MANUTENCAO.md`, `docs/STATUS.md`.
* **Observações de Dependência:** Independente; recomendada como primeira etapa da bateria de auditoria para eliminar toda a superfície de webhook antes do hardening da Fase 26.

---

## Fase 26 — Blindagem de Segurança AppSec (Primeiro Acesso, OTP, TLS, RBAC, CSRF e Superfície Web)

* **Objetivo:** Corrigir todas as vulnerabilidades críticas, altas e médias de segurança de aplicação identificadas na auditoria (SEC-01 a SEC-04, SEC-06 a SEC-10 e SEC-12 — o antigo SEC-05 foi absorvido pela remoção completa na Fase 25).
* **Checklist de Tarefas:**
  - [x] **[SEC-01 — Crítico] Bloquear Account Takeover no Primeiro Acesso e Enumeração de CPF:**
    - *Causa raiz:* Em `app/controllers/AuthController.php` (Linhas 187–217), `POST /primeiro-acesso/solicitar` grava `Session::set('_pa_nome', $resp['nome'])` (Linha 206) apenas com o CPF e `GET /primeiro-acesso/email` (Linhas 236–242) exibe o nome completo da vítima sem autenticação (vazamento LGPD). Em seguida, `POST /primeiro-acesso/enviar-codigo` (Linhas 264–298) aceita qualquer e-mail digitado, sobrescreve `responsaveis.email` no banco via `$respModel->updateEmail($respId, $email)` (Linha 292) e envia o OTP para o e-mail do atacante (Linha 297), permitindo definir senha em `/primeiro-acesso/concluir`. Além disso, `AuthController.php` (Linhas 191, 198, 616 e 622) e `app/core/Auth.php` (Linhas 111 e 120) revelam se um CPF existe ou está pendente.
    - *Correção:* Nunca exibir nome completo sem autenticação; quando o responsável já possuir e-mail válido pré-cadastrado pela escola, enviar o OTP exclusivamente para esse e-mail exibindo-o mascarado (ex: `jo***@dominio.com`) sem permitir alteração anônima; caso não exista e-mail pré-cadastrado na matrícula, exigir confirmação de dados restritos à família (matrícula escolar + primeiro nome do aluno vinculado) antes de aceitar e-mail provisório (gravado no banco apenas após validação do OTP); padronizar mensagens de erro neutras sem enumeração de CPF.
  - [x] **[SEC-02 — Alto] Rate Limiting e Tentativas de OTP Persistentes no Banco + `hash_equals()`:**
    - *Causa raiz:* Em `app/controllers/AuthController.php` (Linhas 274–285, 378–425, 631–642 e 744–798), o cooldown de 60s de reenvio (`_pa_ultimo_envio`, `_rec_ultimo_envio`) e o limite de 5 tentativas (`_pa_tentativas`, `_rec_tentativas`) ficam apenas em `$_SESSION` (burlável descartando ou rotacionando o cookie `PHPSESSID`, permitindo email bombing SMTP e brute force distribuído de OTP); as Linhas 403 e 774 comparam OTP usando `!==` (não-constante).
    - *Correção:* Persistir cooldown e contagem de falhas de OTP no banco de dados (`otp_verificacoes` via Migration `044` e `app/models/OtpVerificacao.php`) indexados por `cpf` + `ip`, armazenar `hash('sha256', $otp)` no servidor e comparar usando `hash_equals()`.
  - [x] **[SEC-03 — Alto] TLS Estrito no SMTP e Remoção de OTP em Texto Puro nos Logs:**
    - *Causa raiz:* Em `app/services/EmailService.php`, `enviarViaSmtpSocket()` (Linhas 399–405) desativa validação TLS (`'verify_peer' => false`, `'verify_peer_name' => false`, `'allow_self_signed' => true`), expondo credenciais `AUTH LOGIN` e OTPs a interceptação MITM; além disso, a Linha 315 chama `$this->logEmailContingencia(...)` incondicionalmente antes da verificação de ambiente, gravando todos os códigos OTP em texto puro em `storage/logs/email.log` mesmo em produção (Linhas 613–626).
    - *Correção:* Habilitar `'verify_peer' => true`, `'verify_peer_name' => true` e `'allow_self_signed' => false` quando `environment !== 'development'`; restringir `logEmailContingencia()` estritamente ao ambiente `development` e mascarar códigos OTP em qualquer log gravado em disco.
  - [x] **[SEC-04 — Alto] Blindagem HTTP de `database/`, Exclusões de Deploy e Correção dos Scripts Destrutivos:**
    - *Causa raiz:* `database/.htaccess` (Linha 10) libera acesso HTTP para `runner.php`, `reset_dados_teste.php` e `corrigir_encoding.php`; `deploy-exclude.txt` (Linhas 56–61) exclui `database/seed_*.php`, mas envia `reset_dados_teste.php` e `corrigir_encoding.php` para produção; `database/corrigir_encoding.php` aceita confirmação via `GET` (`$_POST['confirmar'] ?? $_GET['confirmar']` na Linha 61), ignora `sistema_inaugurado`, não valida CSRF, executa `UPDATE categorias SET nome = 'Lanches & Sanduíches' WHERE id = 3 OR nome LIKE '%Sandu%' OR nome LIKE '%Lanches%'` (Linha 84 — corrompendo outras categorias) e tem chave duplicada `'Ã '` (Linhas 100–101); `database/runner.php` aceita `GET ?token=...&action=rollback` (Linhas 76 e 126); `database/reset_dados_teste.php` (Linha 138) processa `POST` sem CSRF.
    - *Correção:* Bloquear 100% do diretório `database/` via `.htaccess` (`Require all denied`), incluir `database/reset_dados_teste.php` e `database/corrigir_encoding.php` no `deploy-exclude.txt`, restringir esses scripts exclusivamente a `PHP_SAPI === 'cli'` (já que o workflow SSH da Hostnet usa CLI) e corrigir a query e o mapa duplicado de `corrigir_encoding.php`.
  - [x] **[SEC-06 — Alto] Corrigir Open Redirect no Fallback de CSRF:**
    - *Causa raiz:* Em `app/core/Controller.php` (Linhas 188–194), quando o CSRF falha, `if (!empty($referer) && (empty($refererHost) || $refererHost === $currentHost))` emite `header('Location: ' . $referer)` direto quando `parse_url($referer, PHP_URL_HOST)` retorna vazio (aceitando strings com barras invertidas/múltiplas).
    - *Correção:* Substituir o redirecionamento direto por `$this->redirect($this->sanitizarDestinoInterno($referer, '/login'))`.
  - [x] **[SEC-07 — Alto] Isolar PDFs de Comprovantes Privados com CSP Sandbox:**
    - *Causa raiz:* `Controller::servirArquivoComprovantePrivado()` (`app/core/Controller.php` Linhas 441–449, usado em `app/controllers/RecargasPixController.php` Linha 179) envia PDFs submetidos por responsáveis externos com `Content-Disposition: inline` na mesma origem do painel administrativo sem `Content-Security-Policy`.
    - *Correção:* Emitir `header("Content-Security-Policy: default-src 'none'; sandbox");` e `header('X-Content-Type-Options: nosniff');` (e forçar `Content-Disposition: attachment` para arquivos `.pdf`).
  - [x] **[SEC-08 — Alto] Corrigir Segregação RBAC Financeira (Princípio do Menor Privilégio):**
    - *Causa raiz:* Em `index.php` (Linhas 593–636) e `app/views/layouts/sidebar.php` (Linhas 276–287), as rotas `/relatorios/arrecadacao*`, `/financeiro/entradas*` e `/financeiro/livro-caixa*` permitem `RBAC::ROLE_OPERADOR`, expondo faturamento global, recibos de fornecedores e despesas administrativas ao atendente de balcão, em desacordo com o `docs/FSD.md` (Seção 8).
    - *Correção:* Restringir essas rotas e seus respectivos links no menu lateral exclusivamente a `RBAC::ROLE_ADMINISTRADOR`.
  - [x] **[SEC-09 — Médio] Proteger `/api/status`, Suprimir `X-Powered-By` e Não Vazar `$e->getMessage()` em Produção:**
    - *Causa raiz:* `GET /api/status` (`app/controllers/HomeController.php` Linhas 55–82) é público e permite que qualquer visitante resete o OPcache a cada 30s (`opcache_reset()`), além de expor versão do PHP e classes internas; PHP expõe header `X-Powered-By: PHP/8.2.33`; e múltiplos `catch (\Throwable $e)` retornam `$e->getMessage()` ao cliente mesmo com `debug = false`.
    - *Correção:* Exigir cabeçalho secreto `X-Deploy-Token` em `/api/status` para acionar `opcache_reset()` (atualizando `.github/workflows/deploy-hostnet.yml` Linha 180) e ocultar detalhes internos para anônimos; executar `header_remove('X-Powered-By')` no bootstrap; registrar `$e->getMessage()` apenas em log/ErrorHandler e devolver mensagem genérica quando `debug === false` (preservando mensagens de validação de negócio controladas).
  - [x] **[SEC-10 — Médio] Tornar Logout Protegido Contra CSRF em Todas as Telas:**
    - *Causa raiz:* `index.php` (Linha 76) mantém `GET /logout` sem CSRF; `AuthController::logout()` (Linhas 134–142) só valida o token quando `isset($dados['csrf_token'])`; e `app/views/layouts/sidebar.php` (Linha 160) e `app/views/layouts/portal.php` (Linha 106) usam `<?php if (!empty($csrf_field)) echo $csrf_field; ?>` (variável não passada pela maioria dos controllers), renderizando `<form action="/logout" method="POST">` sem input CSRF.
    - *Correção:* Remover a rota `GET /logout`, chamar `\App\Core\Session::csrfField()` diretamente em `sidebar.php` e `portal.php` e exigir validação CSRF incondicionalmente em `AuthController::logout()`.
  - [x] **[SEC-12 — Médio] Whitelist em `Model::all()` e Escape HTML nas 4 Saídas Pendentes:**
    - *Causa raiz:* `Model::all(?string $orderBy = null)` (`app/core/Model.php` Linhas 304–314) interpola `ORDER BY {$orderBy}` sem whitelist; e 4 saídas de view não passam por `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`: `app/views/admin/colaboradores.php` (Linha 91: `mb_substr($c['nome'], 0, 1)`), `app/views/portal/agendamento.php` (Linha 76: `mb_substr($alunoSelecionado['nome'], 0, 1)` e Linha 254: `$pedidoExistente['codigo_pedido']`) e `app/views/admin/configuracoes.php` (Linha 93: `$configuracoes['logo_path']`).
    - *Correção:* Validar `$orderBy` em `Model::all()` contra regex estrita `/^[a-zA-Z0-9_]+(\s+(ASC|DESC))?(,\s*[a-zA-Z0-9_]+(\s+(ASC|DESC))?)*$/i` e envolver as 4 expressões com `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
* **Critérios de Pronto:**
  - Testes automatizados de primeiro acesso, OTP, CSRF, RBAC e bloqueio de `database/` passando.
  - Nenhuma rota financeira de administração acessível por `operador` e nenhum `$e->getMessage()` técnico exposto com `debug = false`.
* **Arquivos e Pastas Alterados:**
  - `index.php`, `app/core/Auth.php`, `app/core/Controller.php`, `app/core/Model.php`, `app/controllers/AuthController.php`, `app/controllers/HomeController.php`, `app/controllers/RecargasPixController.php`, `app/controllers/AdminController.php`, `app/controllers/CaixaController.php`, `app/controllers/CarteiraController.php`, `app/controllers/DespesasController.php`, `app/controllers/EstoqueController.php`, `app/controllers/PdvController.php`, `app/controllers/PedidosController.php`, `app/controllers/TicketsController.php`, `app/services/EmailService.php`, `app/views/layouts/sidebar.php`, `app/views/layouts/portal.php`, `app/views/admin/colaboradores.php`, `app/views/portal/agendamento.php`, `app/views/admin/configuracoes.php`, `database/.htaccess`, `database/runner.php`, `database/reset_dados_teste.php`, `database/corrigir_encoding.php`, `deploy-exclude.txt`, `.github/workflows/deploy-hostnet.yml`.
* **Observações de Dependência:** Recomenda-se executar logo após a Fase 25.

---

## Fase 27 — Integridade Financeira (Anti-Double Refund), Estoque Transacional e Alergia no PDV

* **Objetivo:** Eliminar os 3 vetores de duplo estorno na carteira familiar, corrigir corrupção de estoque físico/reservado e condições de corrida (TOCTOU) e implementar cruzamento real de alérgenos no PDV (LOG-01, LOG-05 e LOG-06).
* **Checklist de Tarefas:**
  - [x] **[LOG-01 — Crítico | Vetor A] Bloquear Cancelamento/Edição no Portal para Pedidos Já Estornados:**
    - *Causa raiz:* `Pedido::cancelarPedido()` (`app/models/Pedido.php` Linhas 584–590), `Pedido::editarPedido()` (`app/models/Pedido.php` Linhas 729–735) e `PortalController` (`app/controllers/PortalController.php` Linha 596) validam apenas `STATUS_CANCELADO` e `STATUS_ENTREGUE`, esquecendo `STATUS_ESTORNADO`. Se a cantina estornar um pedido antes do horário de corte (`status = 'estornado'`), o pai consegue cancelá-lo no Portal e receber um segundo reembolso de 100% + segunda baixa em `estoque_reservado`.
    - *Correção:* Permitir cancelamento/edição somente quando `in_array($pedido['status'], [self::STATUS_AGENDADO, self::STATUS_EDITADO], true)` dentro da transação com `SELECT ... FOR UPDATE`.
  - [x] **[LOG-01 — Crítico | Vetor B] Conciliar Estorno de Ticket no Balcão (`Ticket::estornarNoBalcao`) com Estorno de Pedido (`Pedido::estornarPedido`):**
    - *Causa raiz:* `Ticket::estornarNoBalcao()` (`app/models/Ticket.php` Linhas 654–769) lê o ticket fora da transação sem `FOR UPDATE` (permitindo TOCTOU em cliques simultâneos) e devolve o valor à carteira sem atualizar `pedidos.status` nem abater `pedidos.valor_total`. Se depois o operador estornar o pedido em `/operacional/estornos` (`app/models/Pedido.php` Linha 1770), o sistema reembolsa `pedidos.valor_total` inteiro pela segunda vez.
    - *Correção:* Mover leitura e validação do ticket/pedido para dentro da transação com `FOR UPDATE`; ao executar `Pedido::estornarPedido()`, consultar quanto já foi estornado via tickets (`status = 'estornado'`) daquele pedido e creditar apenas o saldo líquido remanescente, marcando eventuais tickets pendentes como inválidos/cancelados.
  - [x] **[LOG-01 — Crítico | Vetor C] Filtrar Corretamente `CalendarioEscolar::cancelamentoEmergencial()`:**
    - *Causa raiz:* Em `app/models/CalendarioEscolar.php` (Linha 405), a query busca `WHERE data_consumo = :data AND status != 'cancelado'`, deixando passar pedidos com `status = 'estornado'` ou `'entregue'` e gerando segundo estorno em lote naquela data.
    - *Correção:* Restringir estritamente a `status IN ('agendado', 'editado')` com lock `FOR UPDATE` dentro da transação.
  - [x] **[LOG-05 — Alto | Estoque no Estorno] Corrigir Inflação de `estoque_atual` e Duplicidade de `saida_perda`:**
    - *Causa raiz:* Em `app/models/Pedido.php` (Linhas 1823–1845), ao estornar pedido online do dia com `$produtoConsumido === false`, o código reduz `estoque_reservado` e ainda soma `+$qtd` em `estoque_atual` (que nunca havia sido decrementado na reserva online!), criando unidades fantasmas; e com `$produtoConsumido === true` (ou em `app/models/VendaBalcao.php` Linhas 629–655), registra `saida_perda` sem estornar a saída anterior, duplicando perdas nos relatórios de estoque.
    - *Correção:* No estorno online de item ainda não consumido/entregue, decrementar apenas `estoque_reservado` (`GREATEST(0, estoque_reservado - qtd)`) sem somar em `estoque_atual`; quando já consumido/baixado, evitar dupla contabilização da saída física nos relatórios de perda.
  - [x] **[LOG-05 — Alto | PDV / Baixas / CRUD] Respeitar Estoque Livre `(estoque_atual - estoque_reservado)` com `FOR UPDATE` e Proibir Sobrescrita de Estoque no CRUD:**
    - *Causa raiz:* `VendaBalcao::criarVenda()` (`app/models/VendaBalcao.php` Linhas 110–167 e 191) valida estoque e saldo de carteira fora da transação sem `FOR UPDATE` (TOCTOU) e testa apenas `estoque_atual < $qtd`, ignorando `estoque_reservado` (o mesmo ocorre em `Produto.php` Linhas 608–609 e `Estoque.php` Linhas 243–248), permitindo vender no balcão ou baixar como perda unidades já reservadas pelos pais no Portal. Além disso, `Produto::atualizar()` (`app/models/Produto.php` Linha 356) sobrescreve `estoque_atual` diretamente via edição cadastral sem `FOR UPDATE`, sem transação e sem registrar em `estoque_movimentacoes` ou `logs_auditoria`.
    - *Correção:* Lockar linhas de `produtos` e `responsaveis` com `SELECT ... FOR UPDATE` dentro da transação em `VendaBalcao::criarVenda()` e `Estoque`; validar `(estoque_atual - estoque_reservado) >= $qtd`; e remover alteração direta de `estoque_atual` de `Produto::atualizar()` (direcionando ajustes manuais ao módulo de Estoque auditado).
  - [x] **[LOG-06 — Alto] Implementar Cruzamento Real de Alérgenos no PDV:**
    - *Causa raiz:* Em `app/controllers/PdvController.php` (Linhas 402–415), `buscarAlunos()` retorna apenas nomes concatenados de restrições sem IDs estruturados; em `app/views/operacional/pdv.php` (Linhas 1798–1815), `verificarAlergenosComAluno()` checa apenas `if (prodAlerg.length > 0)`, disparando falso positivo crítico sempre que o aluno tem *qualquer* alergia e o produto tem *qualquer* alérgeno (mesmo distintos), causando fadiga de alerta no caixa.
    - *Correção:* Retornar `restricao_ids` estruturados em `PdvController::buscarAlunos()`, expor `alergeno_ids` nos itens do catálogo no PDV e disparar alerta crítico apenas quando houver interseção real (`restricao_ids ∩ alergeno_ids !== ∅`), exibindo aviso informativo secundário apenas se existir restrição textual livre sem vínculo estruturado.
* **Critérios de Pronto:**
  - Suíte `tests/fase27_auditoria_integridade_test.php` comprovando impossibilidade de duplo estorno nos 3 vetores.
  - Saldos `estoque_atual` e `estoque_reservado` íntegros após estorno online, venda simultânea no PDV e edição cadastral de produto; alerta de alergia no PDV disparando somente em conflito real.
* **Arquivos e Pastas Alterados:**
  - `app/models/Pedido.php`, `app/models/Ticket.php`, `app/models/CalendarioEscolar.php`, `app/models/VendaBalcao.php`, `app/models/Estoque.php`, `app/models/Produto.php`, `app/controllers/PortalController.php`, `app/controllers/PdvController.php`, `app/views/operacional/pdv.php`, `tests/fase27_auditoria_integridade_test.php`.
* **Observações de Dependência:** Independente da Fase 26, mas recomendada em seguida por criticidade financeira e segurança alimentar.

---

## Fase 28 — Saneamento Contábil do DRE Gerencial, Extrato Analítico do Aluno e Livro Caixa

* **Objetivo:** Corrigir todas as 5 falhas matemáticas no DRE Gerencial (`app/models/Dre.php`) e as distorções de saldo progressivo e omissão de MED no Extrato Analítico do Aluno e no Livro Caixa Diário (`app/controllers/RelatoriosController.php`) (LOG-02 e LOG-03).
* **Checklist de Tarefas:**
  - [x] **[LOG-02 — Crítico | DRE 1] Eliminar Dupla Subtração de Estornos:**
    - *Causa raiz:* Em `app/models/Dre.php`, `$vendasOnline` e `$vendasBalcaoTotal` (Linhas 73–96 em `calcularCompetencia()` e Linhas 345–368 em `calcularPeriodo()`) já filtram `status NOT IN ('cancelado', 'estornado')` / `status != 'estornada'` (trazendo receita já líquida de estornos), mas logo abaixo `$totalDeducoes` (Linhas 183–211 e 454–478) subtrai `$estornosOnline + $estornosBalcao` novamente da Receita Bruta.
    - *Correção:* Apurar na Receita Bruta o faturamento total bruto emitido (incluindo as vendas que depois foram estornadas) para então deduzir estornos uma única vez (ou partir do líquido sem abater novamente, mantendo o valor de estornos apenas como linha analítica consistente).
  - [x] **[LOG-02 — Crítico | DRE 2] Incluir Deduções de Contestação Pix MED:**
    - *Causa raiz:* Em `app/models/Dre.php` (Linhas 134–166), o cálculo de arrecadação/caixa não abate transações `debito_contestacao_med` / `estorno_med`.
    - *Correção:* Deduzir lançamentos `debito_contestacao_med` / `estorno_med` no resultado de caixa e nas deduções correspondentes.
  - [x] **[LOG-02 — Crítico | DRE 3] Corrigir Filtro `OR` Quebrado em `calcularPeriodo()`:**
    - *Causa raiz:* Em `app/models/Dre.php` (Linhas 493–498), a consulta de despesas usa `(data_vencimento BETWEEN :ini AND :fim OR competencia_mes_ano BETWEEN :comp_ini AND :comp_fim)`, trazendo o mês inteiro de despesas ao filtrar um único dia.
    - *Correção:* Remover o `OR competencia_mes_ano` na apuração por intervalo exato de datas (`calcularPeriodo()`).
  - [x] **[LOG-02 — Crítico | DRE 4] Eliminar Dupla Contagem de Fornecedores:**
    - *Causa raiz:* Em `app/models/Dre.php` (Linhas 215 vs 234–247), o DRE soma `fornecedor_recibos` no CMV e também soma `despesas_operacionais` da categoria `pagamento_fornecedores` nas Despesas Operacionais.
    - *Correção:* Excluir `pagamento_fornecedores` das despesas operacionais quando os recibos de fornecedores já compõem o CMV (ou vincular/segregar explicitamente sem dupla contagem).
  - [x] **[LOG-02 — Crítico | DRE 5] Corrigir Lucro Fictício de 100% (`preco_custo`):**
    - *Causa raiz:* A coluna `produtos.preco_custo` é `NOT NULL DEFAULT 0.00` (Migration `029`) e o CRUD (`app/models/Produto.php` Linhas 292 e 348 + view de produtos) não possui campo para informar `preco_custo`; como `0.00` não é `NULL`, `COALESCE(pr.preco_custo, pr.preco_venda * 0.45)` em `Dre.php` (Linhas 797 e 828) nunca aciona o fallback, gerando margem fictícia de 100%.
    - *Correção:* Alterar para `COALESCE(NULLIF(pr.preco_custo, 0), pr.preco_venda * 0.45)` no `Dre.php` e adicionar o campo `preco_custo` no cadastro/edição de produtos em `Produto.php`, `AdminController.php` e `app/views/admin/produtos.php`.
  - [x] **[LOG-03 — Crítico | Extrato do Aluno] Reconstruir Saldo Progressivo Consistente:**
    - *Causa raiz:* Em `app/controllers/RelatoriosController.php` (Linhas 885–1081): (1) a Linha 903 exclui pedidos cancelados/estornados (`status IN ('agendado', 'editado', 'entregue')`), mas a Linha 976 inclui créditos `estorno_cancelamento`/`estorno_balcao` em `$recargas`, somando em `$saldoProg` e `$totalRecargas` (Linhas 1057–1058) — cada pedido cancelado infla falsamente o extrato; (2) em famílias com 2+ filhos (Carteira Familiar Compartilhada — RN-02), `$recargas` busca toda a família (`responsavel_id` na Linha 975) enquanto débitos filtram apenas 1 `aluno_id`; (3) omite `debito_contestacao_med` (Linha 976); (4) trata todo `ajuste_manual` como crédito positivo (Linha 1054).
    - *Correção:* Basear a trilha financeira no ledger canônico `transacoes_carteira` (pareando débitos e estornos quando houver cancelamento/estorno, identificando claramente lançamentos da carteira compartilhada quando aplicável, incluindo `debito_contestacao_med` e respeitando o sinal real de `ajuste_manual`).
  - [x] **[LOG-03 — Crítico | Livro Caixa] Incluir Contestações MED e Evitar Duplicidade de Fornecedor:**
    - *Causa raiz:* Em `app/controllers/RelatoriosController.php` (Linhas 2971–3265), o Livro Caixa Diário omite `debito_contestacao_med` / `estorno_med` tanto no saldo anterior quanto nas saídas diárias (divergindo de `obterDadosArrecadacao()` na Linha 2401), além de poder duplicar saídas caso coexistam recibo em `fornecedor_recibos` e despesa `pagamento_fornecedores`.
    - *Correção:* Deduzir `debito_contestacao_med` / `estorno_med` no saldo anterior e nas saídas diárias do Livro Caixa e alinhar a regra de fornecedores com o DRE.
* **Critérios de Pronto:**
  - Suíte `tests/fase28_auditoria_contabil_test.php` validando fechamento centavo por centavo do DRE (estornos, MED, filtro de 1 dia, fornecedores e `preco_custo`), Extrato do Aluno (pedido cancelado + 2 irmãos na mesma carteira + MED + `ajuste_manual`) e Livro Caixa em paridade com `obterDadosArrecadacao()`.
* **Arquivos e Pastas Alterados:**
  - `app/models/Dre.php`, `app/models/Produto.php`, `app/controllers/AdminController.php`, `app/controllers/RelatoriosController.php`, `app/views/admin/produtos.php`, `app/views/relatorios/extrato_aluno*.php`, `tests/fase28_auditoria_contabil_test.php`.
* **Observações de Dependência:** Recomenda-se executar após a Fase 27 (para contar com estornos e estoque íntegros).

---

## [x] Fase 29 — Adequação 100% Hostnet (Print to PDF Nativo), Gestão de Equipe, Importação Escolar e Configurações

* **Objetivo:** Remover os últimos resquícios de compilação binária de PDF incompatíveis com a Hostnet, criar a gestão de usuários da equipe, corrigir a importação escolar, remover truncamento cadastral e conectar parâmetros globais ignorados (LOG-04, LOG-07, LOG-08, LOG-09, LOG-10, LOG-11 e LOG-12).
* **Checklist de Tarefas:**
  - [x] **[LOG-04 — Alto] Migrar Últimas Rotas Binárias `/pdf` para Print to PDF Nativo e Remover Gotenberg:**
    - *Causa raiz:* `AGENTS.md` (Seção 7) proíbe compilação binária de PDF no backend e exige exclusivamente espelhos HTML com `window.print()`. Contudo, `PdfService::htmlToPdf()` (`app/services/PdfService.php` Linhas 182–186) retorna sempre `null`, fazendo cair em stubs `gerarPdfMinimoFallback()` (Linhas 696–720, 735–751 e 1008–1032) que entregam PDFs com apenas o título e zero linhas de dados em `/relatorios/vendas-alimento/pdf` e `/relatorios/vendas-filtros/pdf` (`app/controllers/RelatoriosController.php` Linhas 342–369 e 400–418) e recibos de 2 linhas sem itens em `/operacional/pdv/comprovante/{id}/pdf` (`app/controllers/PdvController.php` Linhas 533–550) e `/operacional/caixa/comprovante-recarga/{id}/pdf` (`app/controllers/CaixaController.php` Linhas 369 e 496–518). Além disso, há container órfão `cantina_gotenberg` ativo na porta 3000.
    - *Correção:* Substituir essas 4 rotas/ações por espelhos HTML timbrados (A4 ou cupom 80mm) com `@media print` e botão `Imprimir / Salvar PDF`, remover `htmlToPdf()`/`gerarPdfMinimoFallback()` de `PdfService.php` e parar/remover o container `cantina_gotenberg`.
  - [x] **[LOG-07 — Alto] Neutralizar Seed de Teste da Migration `038` e Completar `database/reset_dados_teste.php`:**
    - *Causa raiz:* `database/migrations/038_seed_pedidos_teste_tickets_2026_11_23.php` (Linhas 15–26) só aborta se `sistema_inaugurado === true` ou `environment === 'production'`; como `config/config.example.php` vem com `sistema_inaugurado => false`, rodar `runner.php` na implantação inicial injeta recargas Pix falsas (`PIX-20261123-TK`) e até 16 pedidos/tickets fictícios em alunos reais. Já `database/reset_dados_teste.php` (Linhas 138–187 e 253) esquece de limpar `cobrancas_pix` e `fornecedor_recibos`, não reseta `responsaveis.bloqueado_med = 0`, não apaga arquivos de `storage/uploads/private/comprovantes_pix/` nem `storage/cache/pix/`, usa `confirm()` nativo proibido e links `/login` sem `$baseUrl`.
    - *Correção:* Tornar a Migration `038` um no-op seguro em novas implantações e completar o script de limpeza (em modo CLI) para incluir `cobrancas_pix`, `fornecedor_recibos`, `bloqueado_med = 0` e diretórios de comprovantes/cache Pix.
  - [x] **[LOG-08 — Alto] Corrigir Vínculo de Co-Responsável, Validação de CPF e Documentação `.xlsx` na Importação:**
    - *Causa raiz:* (1) `Aluno::localizarOuCriarPorMatricula()` (`app/models/Aluno.php` Linhas 371–385) sobrescreve `alunos.responsavel_id = $respId` e retorna o registro atualizado, tornando `$titularOriginalId !== $respId` em `app/services/SpreadsheetService.php` (Linhas 503–524, especialmente 517–518) código morto (o 1º responsável perde o filho e nenhum `co_responsavel` é criado); (2) `SpreadsheetService.php` (Linhas 268–272) valida apenas `strlen === 11` sem `Responsavel::validarCpf()`, importando CPFs inválidos (inclusive `gerarModeloCsv()` nas Linhas 600–605 gera CPFs matematicamente inválidos); (3) `AdminController.php` (Linha 1169) rejeita `.xlsx` e `deploy-exclude.txt` (Linha 81) exclui `vendor/`, divergindo da promessa documental de `PhpSpreadsheet`.
    - *Correção:* Capturar o titular original antes de atualizar o aluno para preservar `alunos.responsavel_id` e gravar `co_responsavel` em `responsaveis` (`titular_id`); exigir `Responsavel::validarCpf()` na importação e corrigir os CPFs do modelo CSV; alinhar documentação/interface para CSV nativo (`fgetcsv`).
  - [x] **[LOG-09 — Alto] Implementar Gestão de Usuários da Equipe (`/admin/equipe`) e Troca de Senha:**
    - *Causa raiz:* `RBAC.php` (Linha 53) declara `'gestao_usuarios_equipe'` e `app/models/Usuario.php` (Linhas 81–195) já implementa `listarTodos()`, `findByPerfil()`, `createUsuario()` e `updatePassword()`, mas não existe nenhuma rota em `index.php`, action ou view para cadastrar/inativar operadores ou trocar a senha padrão `Admin@123`.
    - *Correção:* Criar rotas `/admin/equipe*` (restritas a `ROLE_ADMINISTRADOR`), actions em `AdminController.php`, link na `sidebar.php` e view `app/views/admin/equipe.php` com criação/edição/inativação de equipe e troca segura de senha validando a senha atual e gravando `logs_auditoria`.
  - [x] **[LOG-10 — Alto] Remover Truncamento `LIMIT 50` em `/admin/alunos` e Suportar `HTTP HEAD` no Roteador:**
    - *Causa raiz:* `AdminController.php` (Linha 1329) chama `$respModel->listarComContagem('', 50, 0)` (`app/models/Responsavel.php` Linha 319), limitando o `<select>` de responsáveis apenas aos 50 primeiros em ordem alfabética; e `Router::dispatch()` (`app/core/Router.php` Linhas 120–160) não mapeia `HEAD` para rotas `GET` (`HEAD /login` retorna `404`).
    - *Correção:* Substituir o `<select>` truncado por autocomplete/busca AJAX (`/admin/alunos/buscar-responsaveis`) e listagem completa de responsáveis sem `LIMIT 50`; e em `Router::dispatch()`, tratar método `HEAD` fazendo match contra rotas `GET` sem emitir corpo de resposta.
  - [x] **[LOG-11 — Médio] Conectar os 4 Parâmetros Ignorados de `/admin/configuracoes`:**
    - *Causa raiz:* `app/views/admin/configuracoes.php` (Linha 160) afirma efeito imediato, mas: `Session.php` (Linha 53) lê `$config['app']['session_timeout'] ?? 60` (chave inexistente) ignorando `timeout_sessao_minutos`; `Auth.php` (Linhas 21 e 346) usa `MAX_LOGIN_ATTEMPTS = 5` fixo ignorando `limite_tentativas_login`; `CarteiraController.php` (Linhas 146–150) aceita `>= 0.01` ignorando `recarga_minima_pix`; e `TransacaoCarteira.php` (Linha 348) aplica `min(5.00, ...)` bloqueando alertas acima de R\$ 5,00.
    - *Correção:* Ler e aplicar efetivamente os 4 parâmetros de `configuracoes_globais` nas respectivas classes, removendo o limitador arbitrário `min(5.00, ...)`.
  - [x] **[LOG-12 — Médio] Corrigir Transações de Sessão de Caixa, `referencia_id` Único, Auditoria de Recibo e Status `devolvido_med`:**
    - *Causa raiz:* `SessaoCaixa::abrir()` e `fechar()` (`app/models/SessaoCaixa.php` Linhas 115 e 277) operam sem transação/`FOR UPDATE` e `registrarRecargaBalcao()` (Linha 571) grava `referencia_id = (string)$sessaoId` igual para todas as recargas Pix da sessão; `FornecedorRecibo::excluir()` (`app/models/FornecedorRecibo.php` Linhas 213–223) não grava `updated_by` nem `logs_auditoria`; `RecargasPixController::normalizarStatusRetorno()` (Linha 204) omite `'devolvido_med'`.
    - *Correção:* Envolver `abrir()`/`fechar()` em transação com `FOR UPDATE`, gerar `referencia_id` único por recarga de balcão, gravar `updated_by` (Migration `045`) + auditoria em `FornecedorRecibo::excluir()` e adicionar `'devolvido_med'` à whitelist de status.
* **Critérios de Pronto:**
  - Todos os relatórios e comprovantes imprimindo via espelho HTML `@media print` sem PDF em branco e sem `cantina_gotenberg`.
  - `/admin/equipe` funcional, importação CSV vinculando co-responsável e rejeitando CPF inválido, `HEAD /login` retornando `200 OK` e parâmetros de `/admin/configuracoes` efetivos em runtime.
* **Arquivos e Pastas Alterados:**
  - `index.php`, `app/core/Router.php`, `app/core/Session.php`, `app/core/Auth.php`, `app/controllers/AdminController.php`, `app/controllers/CaixaController.php`, `app/controllers/CarteiraController.php`, `app/controllers/PdvController.php`, `app/controllers/RecargasPixController.php`, `app/controllers/RelatoriosController.php`, `app/models/Aluno.php`, `app/models/FornecedorRecibo.php`, `app/models/Responsavel.php`, `app/models/SessaoCaixa.php`, `app/models/TransacaoCarteira.php`, `app/services/PdfService.php`, `app/services/SpreadsheetService.php`, `app/views/admin/equipe.php`, `app/views/admin/alunos.php`, `app/views/layouts/sidebar.php`, `database/migrations/038_seed_pedidos_teste_tickets_2026_11_23.php`, `database/reset_dados_teste.php`.
* **Observações de Dependência:** Recomenda-se executar após a Fase 28.

---

## [x] Fase 30 — Correções de HUD, DOM, Acessibilidade e Responsividade Mobile

* **Objetivo:** Corrigir todos os bugs visuais, assets 404, IDs duplicados, tags HTML literais, conflitos de cascata CSS e inconsistências da HUD administrativa/mobile (HUD-01 a HUD-08).
* **Checklist de Tarefas:**
  - [x] **[HUD-01 — Médio] Eliminar `404 Not Found` de `avatar-placeholder.png` e Vazamento de Foto Entre Colaboradores no PDV:**
    - *Causa raiz:* Em `app/views/operacional/pdv.php` (Linha 840), `<img id="colabSelFoto" src=".../assets/img/avatar-placeholder.png">` dispara erro `404` em toda carga do PDV porque o arquivo não existe em `assets/img/`. Além disso, `limparSelecaoColaborador()` (Linhas 1663–1682, especificamente 1671) não limpa `elFoto.src`: ao trocar de um colaborador com foto para outro sem foto, a foto do anterior permanece exibida.
    - *Correção:* Substituir o `src` inicial por data-URI SVG/GIF transparente ou placeholder CSS com iniciais neutras e resetar `elFoto.src = ''` em `limparSelecaoColaborador()`.
  - [x] **[HUD-02 — Médio] Remover IDs DOM Duplicados (`pdv.php` e `estoque/entrada.php`):**
    - *Causa raiz:* Em `app/views/operacional/pdv.php`, o bloco inteiro da barra mobile (`id="mobilePdvCartBar"`, `id="mobilePdvCount"`, `id="mobilePdvTotal"`) foi duplicado nas Linhas 930–943 e 1069–1082; e em `app/views/estoque/entrada.php`, `id="linhaVaziaLote"` existe estaticamente na Linha 406 e é reinserido dinamicamente na Linha 736 (`renderizarTabelaLote()`).
    - *Correção:* Remover o bloco duplicado das Linhas 1069–1082 em `pdv.php` e unificar a renderização de `#linhaVaziaLote` em `estoque/entrada.php`.
  - [x] **[HUD-03 — Médio] Eliminar Tags HTML Literais (`<strong>` e `<br>`) Exibidas em Modais e Alertas:**
    - *Causa raiz:* `app/views/estoque/entrada.php` (Linhas 705–711) passa `'... <strong>' + loteItens.length + ' produto(s)</strong> ...'` para `window.confirmarAcao()` sem `html: true` (em `assets/js/app.js` Linha 839 é usado `textContent`); e `app/controllers/AdminController.php` (Linha 1195) usa `implode('<br>', $previa['erros_estruturais'])` em `Session::setFlash()`, sendo escapado por `htmlspecialchars()` em `app/views/partials/alert.php` (Linha 65).
    - *Correção:* Remover `<strong>` da string em `estoque/entrada.php` e formatar mensagens compostas no `alert.php` sem exibir `<br>` literal (ex: lista controlada após escape ou separador textual limpo).
  - [x] **[HUD-04 — Médio] Corrigir Seletores Mobile do Flyout e Altura `100dvh`:**
    - *Causa raiz:* No `@media (max-width: 991.98px)` de `assets/css/custom.css` (Linhas 3437–3448), os seletores `.sidebar-flyout .flyout-body` e `.sidebar-flyout .flyout-link` não existem no HTML real (`app/views/layouts/sidebar.php` Linhas 181–314 usa `.flyout-list` e `.nav-link`), mantendo `max-height: calc(100vh - 74px)` (Linha 1300) e cortando os últimos itens do flyout `Financeiro` (10 links) em navegadores móveis.
    - *Correção:* Trocar os seletores mobile para `.sidebar-flyout .flyout-list` e `.sidebar-flyout .nav-link`, aplicar `max-height: calc(100dvh - 74px)` com fallback `100vh` e `padding-bottom: env(safe-area-inset-bottom, 16px)`.
  - [x] **[HUD-05 — Baixo] Corrigir Cascata de `.sidebar-nav` no Dock de `60px` e Consolidar Regras CSS Duplicadas:**
    - *Causa raiz:* Em `assets/css/custom.css`, `.dock-nav.sidebar-nav` recebe `padding: 12px 0; scrollbar-width: none` (Linha 1075), mas a regra legada `.sidebar-nav` (Linhas 1391–1414) sobrescreve para `padding: 12px 10px; scrollbar-width: thin`, reduzindo a largura útil de `60px` para `39px` (menor que os `.dock-btn` de `44px` na Linha 1090). Há também definições repetidas e conflitantes de `.tag-alergeno` (Linhas 750, 923, 2617 e inline em `pdv.php` Linha 290), `.auth-card-container`/`.auth-card` (Linhas 2079–2110 vs 2332–2356), `.input-qtd` (Linhas 2437 vs 3053) e `.portal-nav-bar` morto com risco de contraste branco-sobre-branco (Linhas 3194–3216 vs `portal.php` Linha 117).
    - *Correção:* Remover a sobrescrita legada de `.sidebar-nav` na Linha 1391 e consolidar as classes duplicadas em fonte única de verdade em `assets/css/custom.css`.
  - [x] **[HUD-06 — Baixo] Corrigir Indicador de Status Invisível (`0x0px`) em Fornecedores:**
    - *Causa raiz:* `app/views/admin/fornecedores.php` (Linhas 1177–1178) usa `<span class="status-bullet"></span>` vazio, enquanto `assets/css/custom.css` (Linha 694) estiliza `.status-indicator .bullet`.
    - *Correção:* Alterar para `<span class="bullet">●</span>` em `app/views/admin/fornecedores.php`.
  - [x] **[HUD-07 — Médio] Exibir Menu `Relatórios` Filtrado para `operador` na Sidebar:**
    - *Causa raiz:* `app/views/layouts/sidebar.php` (Linhas 103 e 365–396) oculta todo o grupo `Relatórios` quando `$perfil !== 'administrador'`, deixando o operador sem acesso visual na HUD a `/relatorios/extrato-aluno` e `/relatorios/corte`, apesar de permitidos em `index.php` (Linhas 525–562).
    - *Correção:* Exibir o botão `Relatórios` para `operador` e `administrador`, filtrando individualmente no interior do flyout apenas as rotas autorizadas ao perfil logado.
  - [x] **[HUD-08 — Baixo] Adequar Botões Neutros Anti-Slop (`AGENTS.md` Seção 7) e Incrementar Cache-Busting:**
    - *Causa raiz:* Em `app/views/operacional/pdv.php`, os atalhos informativos da Stat-Strip (`Caixa F7`, `Estorno F8`, `Sobras F9` nas Linhas 646–654) e `#btnConfirmarPixBalcao` (`btn-success` na Linha 1031), bem como o fundo verde `#f0fdf4` nas linhas de recarga de `app/views/portal/extrato.php` (Linha 212), fogem ao padrão neutro corporativo (`.btn.btn-enterprise.btn-secondary` / acento único `#1d4ed8`).
    - *Correção:* Padronizar atalhos informativos com `.btn.btn-enterprise.btn-secondary`, usar `.btn-primary` institucional no modal Pix, manter linhas neutras no extrato e incrementar `?v=` de `custom.css` e `app.js` nos layouts (`admin.php`, `portal.php`, `auth.php`).
* **Critérios de Pronto:**
  - Console do navegador limpo (zero `404` no PDV) e zero IDs duplicados no DOM.
  - Menu mobile sem corte de itens em 375px/390px, dock de `60px` centralizado e zero HTML literal visível em modais/alertas.
* **Arquivos e Pastas Alterados:**
  - `assets/css/custom.css`, `app/views/layouts/admin.php`, `app/views/layouts/portal.php`, `app/views/layouts/auth.php`, `app/views/layouts/sidebar.php`, `app/views/partials/alert.php`, `app/views/operacional/pdv.php`, `app/views/estoque/entrada.php`, `app/views/admin/fornecedores.php`, `app/views/portal/extrato.php`, `app/controllers/AdminController.php`.
* **Observações de Dependência:** Independente, pode ser executada em paralelo lógico ou logo após a Fase 29.

---

## [x] Fase 31 — Faxina de Código Morto, Arquivos Órfãos, CI/CD e Validação Final

* **Objetivo:** Remover todos os arquivos, rotas, métodos PHP, scripts JS e seletores CSS mortos mapeados na auditoria, endurecer o workflow CI/CD e corrigir a portabilidade de `.htaccess` e `.gitignore` (Seção 5 da auditoria + SEC-11 + LOG-12).
* **Checklist de Tarefas:**
  - [x] Remover o serviço inteiro órfão `app/services/WhatsAppService.php` (0 instâncias/chamadas no sistema).
  - [x] Remover os 9 templates órfãos: `app/views/layouts/header.php`, `app/views/layouts/footer.php`, `app/views/partials/loading.php`, `app/views/partials/modal.php`, `app/views/relatorios/baixas_mercadorias.php`, `app/views/relatorios/baixas_mercadorias_pdf.php`, `app/views/relatorios/desconto_folha.php`, `app/views/relatorios/desconto_folha_pdf.php` e `app/views/relatorios/desconto_folha_individual_pdf.php`. *(Nota técnica: `app/views/relatorios/med_negativados_pdf.php` foi preservada por estar em uso ativo em `AdminController::contestacoesImprimir()` / rotas `/admin/contestacoes/imprimir` e `/admin/contestacoes/pdf`).*
  - [x] Remover as 7 rotas e 7 actions descontinuadas `descontoFolha*` (`index.php`; `app/controllers/RelatoriosController.php`) e o método órfão `RelatoriosController::obterDadosBaixasMercadorias()`, ajustando as suítes de testes impactadas.
  - [x] Remover os 11 métodos mortos do Core: `Auth::isOperador()`, `Auth::isAdmin()`, `Controller::getValidationErrors()`, `Controller::hasValidationErrors()`, `Model::setConnection()`, `Model::update()`, `RBAC::can()` (e `PERMISSIONS_MATRIX`), `RBAC::requireGuest()`, `Router::put()`, `Session::flash()` e `Session::hasFlash()`. *(Preservados `ErrorHandler::handleError()`, `handleException()` e `handleShutdown()`).*
  - [x] Remover os 12 métodos mortos de Models: `Auditoria::listarPorRegistro()`, `CobrancaPix::resetarCacheTabela()`, `Estoque::darEntradaManual()`, `FornecedorRecibo::gerarNumeroRecibo()`, `ItemPedido::criarItem()`, `Produto::sincronizarAlergenos()`, `Produto::contarAlertaEstoqueMinimo()`, `Responsavel::buscarPorCpf()`, `RestricaoAlimentar::listarPorProduto()`, `RestricaoAlimentar::alunoTemRestricao()`, `SessaoCaixa::isCaixaAberto()` e `SessaoCaixa::registrarRecargaDinheiro()`. *(Preservados `Usuario::findByPerfil()` e `createUsuario()`).*
  - [x] Remover os métodos mortos de Services: `PdfService::gerarEspelhoComprovanteRecargaDinheiroHtml()`, `gerarHtmlRelatorioFechamentoCaixa()`, `gerarEspelhoDescontoFolhaIndividualHtml()`, `PixService::consultarStatusCobranca()` e `QrCodeService::encodeToMatrix()` (somando-se aos métodos binários `*Pdf()` já removidos na Fase 29). *(Preservados `QrCodeEngine::createSvgFormatted()` e `getEncodedMatrix()`).*
  - [x] Remover código JS legado da sidebar antiga de `240px` em `assets/js/app.js`: `initSidebarAutoHide()`, loop `.nav-section-box`, `abrirSidebarPeek()`, `fecharSidebarPeekComDelay()`, `fecharSidebarPeek()`, `toggleSidebarCollapse()`, `handleSidebarToggle()` e `toggleNavSection()` (preservando `toggleSidebar()` mobile), além de elementos legados em `app/views/layouts/sidebar.php`.
  - [x] Remover blocos CSS legados em `assets/css/custom.css`: `.app-sidebar-legacy`, `.app-admin-wrapper-legacy`, `.nav-section-box`, `.app-topbar`/`.topbar-*`, `.sidebar-collapsed`/`.sidebar-peek-open`/`.sidebar-edge-trigger` (preservando `.nav-list`/`.nav-link`, `.btn-sidebar-toggle` mobile e `.portal-nav-bar` desktop), atualizando `?v=7.8.0` em `Controller::ASSET_VERSION` e nos layouts.
  - [x] Avaliada a permanência das tabelas `notas_fiscais_xml` (77 registros) e `itens_nota_fiscal_xml` (78 registros): **preservadas sem `DROP TABLE`** devido a 12 vínculos referenciais ativos em `estoque_movimentacoes.nota_fiscal_id` (`fk_mov_nf`) e consultas históricas em `Estoque.php` e `RelatoriosController.php`.
  - [x] **[SEC-11] Endurecer Pipeline CI/CD:** Em `.github/workflows/deploy-hostnet.yml`, substituído `ssh-keyscan` dinâmico por secret pinado `HOSTNET_KNOWN_HOSTS` com `StrictHostKeyChecking=yes` e ativado `rsync --delete` seguro com `--filter='P config/config.php'`, `--filter='P storage/uploads/**'`, `--filter='P storage/logs/**'` e `--filter='P storage/cache/**'`, reforçando `deploy-exclude.txt`.
  - [x] **[LOG-12] Corrigir Portabilidade de `.htaccess` e `.gitignore`:** Em `.htaccess`, removido `RewriteBase /` fixo para suportar subdiretórios (ex: `/cantina/`); e em `.gitignore`, liberado o versionamento dos documentos oficiais em `docs/` mantendo `docs/alterações sistema guideline/` (dados reais / LGPD) ignorado.
  - [x] Executar a suíte completa de testes (`docker compose exec app php tests/...`) e atualizar `docs/STATUS.md` e `docs/ERROS.md`.
* **Critérios de Pronto:**
  - Zero arquivos, rotas, métodos, scripts JS ou seletores CSS mortos listados remanescentes.
  - Suíte completa de testes passando 100%, `git status` limpo e documentação viva sincronizada.
* **Arquivos e Pastas Alterados:**
  - `index.php`, `.htaccess`, `.gitignore`, `.github/workflows/deploy-hostnet.yml`, `app/core/*`, `app/controllers/RelatoriosController.php`, `app/models/*`, `app/services/*`, `app/views/*`, `assets/js/app.js`, `assets/css/custom.css`, `docs/STATUS.md`, `docs/ERROS.md`.
* **Observações de Dependência:** Última etapa; depende da conclusão das Fases 25 a 30.

