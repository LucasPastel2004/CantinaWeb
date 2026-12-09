# Status do Projeto — Cantina Web (Colégio Monteiro Lobato)

Este documento reflete o estado em tempo real da implementação do sistema **Cantina Web — Colégio Monteiro Lobato**, registrando o progresso fase a fase conforme o `docs/PLANO.md`.

---

## Resumo Geral

* **Fase Atual:** Fase 31 — Faxina de Código Morto, Arquivos Órfãos, CI/CD e Validação Final
* **Status da Documentação:** Concluída [x] (100% Homologada)
* **Status Geral do Projeto:** Fases 1 a 31 Concluídas (100% do Plano Executado) + Auditoria de Segurança + Documentação Final + Deploy na Hostnet Ativo + Blindagem Universal de Encoding UTF-8 + Ajuste Responsivo da Barra do PDV + Nova Aba de Entrada Manual de Estoque (sem NF-e) + Opção de Zoom com Ícone de Lupa em Alto Contraste em Relatórios de Impressão/PDF + Correção de Largura da Coluna Quantidade + Paginação Limpa e Anti-Fatiamento de Tabelas na Impressão A4 + Nova Barra Lateral Dock de Ícones com Menus em Suspensão (Flyout Popover Estilo Escolar Manager) + Divisores de Grade Estilo Tabela Excel nos Menus Flutuantes do Dock, Correção de Menu Ativo na Home /admin, Sincronização Dinâmica Global do Status de Caixa na Topbar, Unificação Monolítica da Barra Lateral em Azul Marinho Corporativo (#0f172a), Desduplicação Estrita de Rotas entre Categorias do Dock, Cabeçalhos dos Flyouts em Azul Marinho Integrado (#0f172a com Título Branco), Remoção da Barra Superior Branca com Fundo Cinza Contínuo (#edf2f7), Reformulação dos Filtros de Movimentações de Estoque, Remoção dos 3 Botões de Cabeçalho em /estoque, Exclusão Definitiva da Rota/View /estoque/movimentacoes, Correção da Coluna Entrada no Relatório de Estoque, Remoção da Seção 'Discriminação das Vendas do Turno' da Tela Operacional de Caixa, Abreviação de Cabeçalhos e Expansão da Coluna Operador, Quebra Estruturada em Duas Linhas para 'Total de Páginas' com Respiro Dedicado da Lupa de Zoom, Refinamento Visual de /estoque/entrada, Reestruturação de Ações Rápidas do PDV, Remoção Definitiva da Opção e Tela de Entrada XML NF-e com Foco Integral em Entrada de Estoque, Reformulação da Tela e Fluxo de Estorno de Vendas Alinhada ao Sistema Legado Nutre (Escolar Manager), Botão de Informações Vendas Dedicado por Linha na Tabela de Estorno, Proteção Contábil de Estoque com Registro Automático de Perdas em Vendas Retroativas, Controle 'Produto Consumido? (Sim/Não)' Confinado Estritamente ao Modal de Confirmação para Vendas do Dia, Correção do Payload de Vendas Selecionadas, Correção do Redirecionamento Pós-Gravação, Rodapé com Fundo Cinza Contínuo (--surface-bg), Otimização da Faixa de Métricas de Estoque, Remoção de Atalhos Redundantes no Cabeçalho Financeiro (DRE e Despesas), Despoluição Visual da Tela de Arrecadação Financeira, Respiro Tipográfico Tabular contra Vazamento de Dígitos Negativos no DRE, Padronização Cromática Neutra de Contestações, Emissão Direta sob Demanda de Histórico MED em PDF A4 com Botão na Barra de Filtros, Carga Sob Demanda em Controle de Estoque (/estoque) e Despesas Operacionais (/financeiro/despesas) com 'Todas as Competências' como Padrão, Emissão Direta de Extrato de Aluno em PDF A4, Emissão Direta sob Demanda de Arrecadação Financeira & Fluxo de Entradas com Botão no Formulário de Período e Tabela Própria de Síntese de Indicadores no Relatório A4, Padronização Cromática Corporativa Neutra e Preto Sólido (#0f172a) em Todos os Numerais e Valores Monetários do PDV Frente de Caixa, Padronização Visual Corporativa do Relatório de Emissão de Vendas da Cantina (vendas_alimento_pdf.php), Carga Sob Demanda com Lista Vazia Inicial e Botão Limpar Dinâmico no Demonstrativo de Fechamento de Caixa (/relatorios/fechamento-caixa), Carga Sob Demanda em Cadastros Administrativos, Remoção Definitiva da Central de Relatórios com Acesso Direto aos 7 Relatórios no Flyout do Dock, Desacoplamento de Cardápio & Categorias com Indexação Direta em Duas Linhas no Flyout do Dock, Módulo CRUD de Fornecedores Parceiros com Padrão de Ouro Institucional de Carga Sob Demanda, Padronização Universal de Design e Cores Corporativas em Todos os Relatórios e Documentos de Impressão A4, Erradicação Universal de Alertas Nativos do Navegador (alert) com Sistema Corporativo de Modais de Alerta e Aviso (window.alertaAcao), Calibragem Universal de Larguras de Colunas e Anti-Truncamento em Relatórios/PDFs A4, Correção do Destaque Ativo com Contorno Azul no Dock Lateral nos Relatórios, Migração de Movimentações de Estoque e Fornecedores para o Flyout de Estoque, Reorganização do Flyout Financeiro no Dock Lateral (com Caixa do Turno, Estorno de Vendas, PDV Balcão, Fechamento de Caixa e Entradas), Remoção da Seção 4 do Demonstrativo de Entradas, Implementação do Novo Relatório 'Livro Caixa Diário' com 13 Colunas e Cálculo de Saldo Progressivo, Módulo Completo de Emissão de Recibo de Pagamento a Fornecedores com Valor por Extenso e Impressão Nativa A4, Padronização Visual Completa do Espelho A4 do Livro Caixa Diário com Barra Flutuante no Topo, Fundo Azul Ardósia (#cbd5e1), Banner de Seção e Mecânica de Zoom com Suporte a Ctrl + Scroll do Mouse, Ajuste do Título da Aba e Cabeçalho da Tela /estoque/entrada para 'Entrada de Mercadorias', Padronização Universal em Todos os Relatórios/PDFs do Sistema com Alinhamento Centralizado de Colunas e Números, Ampliação do Espaço para Assinatura (50px), Correção da Consolidação de Pedidos Entregues no Corte do Turno e Conferência de Fornecedor com Preservação Estrita do Bloqueio de Recebimento Retroativo, Erradicação Universal de Placeholders e Subtítulos Explicativos em Todas as Views do Sistema com Reversão do Autocomplete em Tickets, Unificação Visual e Estrutural do Painel de Filtros de Vendas (/relatorios/vendas-filtros) ao Padrão de Abas 'Filtro' e 'Layout' do Escolar Manager, Remoção Definitiva da Caixa de Seeder do Workflow de Deploy na Hostnet, Polimento Executivo da Tela Inicial (/admin) com Action Tiles Corporativos de Atalho, Migração Completa de Mensageria e Ativação por E-mail Institucional (Hostnet Ultramail), Blindagem Estrita do Formulário de Primeiro Acesso, Reformulação Visual Completa do Portal da Família (/portal) com Padrão Executivo Anti-Slop de Alta Densidade, Blindagem Defensiva Universal do Portal contra Chaves Ausentes e Tratamento de Itens de Pedidos, Correção do Vazamento Visual nos Cards de Ação com Caixa Modular Dinâmica de Dependentes e Remoção de Quadros Redundantes, Padronização de Carga Sob Demanda com Lista Vazia Inicial e Limite de 20 Itens por Página em Meus Pedidos e Extrato da Carteira no Portal da Família, Inicialização Prioritária no Dia Atual no Agendamento Semanal de Lanches do Portal, Reformulação do Extrato Analítico do Aluno (/portal/extrato) com Carga Sob Demanda, Remoção da Stat-Strip, Lista Geral por Padrão e Botão Único Nativo Print to PDF, Polimento de Design no Portal da Família com Remoção de Badges e Botões Redundantes, Padronização de Botões de Ação no Azul Corporativo, Padronização da Barra Superior do Portal da Família no Azul Marinho Corporativo (#0f172a / rgb(15, 23, 42)) do Dock Administrativo, Novo Ícone de Bolsa de Moedas com Cifrão para Recarga Pix, Botões da Topbar do Portal (Saldo e Menu do Usuário) Padronizados em Azul Marinho Corporativo (#1e293b / Slate 800) com Texto 100% Visível e Nitidez Óptica, Unificação do Catálogo de Agendamento Semanal de Lanches (/portal/agendamento) em Grade Única Contínua com Barra de Categorias Superior no Estilo Balcão PDV e Pesquisa em Tempo Real, Reversão dos Cabeçalhos de Meus Dados (/portal/perfil) para o Padrão Neutro Corporativo Original, Remoção dos Atalhos Redundantes ('Extrato Financeiro' e 'Extrato do Aluno') do Menu Dropdown do Usuário na Topbar, Remoção do Botão Redundante de Recarga no Cabeçalho de /portal/carteira e Padronização do Botão Extrato do Aluno no Azul Corporativo, Calibragem do Alerta de Saldo Baixo para R$ 5,00, Remoção de Trava de Valor Mínimo de Recarga Pix, Campo de Valor Vazio por Padrão e Novos Atalhos Sugeridos (5, 10, 20, 50), Transferência Universal da Navegação Superior do Portal da Família para Barra Fixa Inferior Mobile de 6 Abas Simétricas (3 à Esquerda: Início, Carteira e Agendar; 3 à Direita: Pedidos, Extrato e Alergias) com Descentralização Padronizada do Botão Agendar, Ocultação da Barra Superior no Mobile (d-none d-md-block), Inicialização dos Campos de Data do Extrato do Aluno Limpos por Padrão (Portal e Relatórios) com Busca de Todo o Histórico Geral sob Demanda Remoção do Quadro de Aviso Redundante de Segurança Alimentar da Tela de Restrições (/portal/alergias), Rolagem Horizontal Fluida dos Dias da Semana com Snap e Auto-Scroll no Agendamento Mobile (/portal/agendamento), Módulo CRUD Completo de Contatos (Telefone/WhatsApp e E-mail) no Perfil com Blindagem do CPF, Botão de Edição Dinâmica, Remoção de Texto Restritivo de Secretaria e Unificação da Alteração de Senha no Primeiro Painel, Implementação da Conta Familiar Compartilhada (Pai e Mãe) com Logins Independentes, Carteira Única e Trava Atômica Antiduplicidade no Agendamento de Pedidos, Fixação Estrita da Identidade do Usuário Ativo na Topbar do Portal em Todas as Telas com Diferenciação de Papel (Titular / Co-responsável), Erradicação Universal de Rodapés Redundantes nas Views com Preservação Estrita do Rodapé Mestre Único nos Layouts Oficiais, Reconstrução Canônica do Motor de QR Code (ISO/IEC 18004) com Conformidade Estrita ao Padrão de Iniciação do Pix do Banco Central (Tag 01=11 e txid <= 25 chars), Vínculo Cadastral Bidirecional Fornecedores x Produtos na Entrada de Mercadorias (Migration 040), Emissão de Recibo a Fornecedores com Seleção Múltipla de Produtos Vinculados e Impressão em Nova Aba (Migration 041), Seletor Unificado de Impressão de Tickets (Padrão DRE) com Corte Parcial por Ficha na Bobina 80mm, Atualização das Categorias Reais de Despesas Operacionais (Migration 042), Fluxo 100% Manual de Recarga Pix (Migration 043), Adaptação do Módulo de Contestações & Estornos Pix (MED) ao Fluxo Manual, Fase 25 (Remoção do Mercado Pago/Webhooks), Fase 26 (Blindagem de Segurança AppSec SEC-01 a SEC-12), Fase 27 (Integridade Financeira Anti-Double Refund, Estoque Transacional e Alergia no PDV), Fase 28 (Saneamento Contábil do DRE Gerencial, Extrato Analítico do Aluno e Livro Caixa), Fase 29 (Adequação 100% Hostnet, Gestão de Equipe, Importação Escolar e Configurações), Fase 30 (Correções de HUD, DOM, Acessibilidade e Responsividade Mobile), **Fase 31 — Faxina de Código Morto, Arquivos Órfãos, CI/CD e Validação Final** e **Revisão Total do Frontend V3 (Apple Enterprise Craft)**!
* **Última Atualização:** 2026-12-09 (Atualização da imagem base Docker de `cantina_app` para PHP 8.2.36 / Debian 13.8 com `apt-get upgrade -y`, criação de `Dockerfile`/`.dockerignore` e varreduras Docker Scout em `cantina_app:latest` e `mysql:8.0`.)




---

## Acompanhamento das Fases

### [x] Fase 1 — Infraestrutura, Base do Projeto e Assets Locais
* [x] Árvore oficial de diretórios criada conforme `docs/FSD.md`.
* [x] Configuração centralizada em PHP nativo (`config/config.example.php` e `config/config.php`) sem uso de `.env`.
* [x] Proteção rigorosa de diretórios internos via `.htaccess` (`config/`, `app/`, `database/`, `storage/`).
* [x] Permissão restrita a imagens estáticas e bloqueio de scripts em `storage/uploads/public/.htaccess`.
* [x] Regras de reescrita no `.htaccess` da raiz direcionando requisições ao `index.php`.
* [x] Cópia e validação do logotipo oficial circular do Colégio Monteiro Lobato (`assets/img/logo-colegio.jpg`).
* [x] Download e inclusão local dos arquivos compilados do Bootstrap 5.3.3 (`assets/css/bootstrap.min.css` e `assets/js/bootstrap.bundle.min.js`).
* [x] Criação da folha de estilo corporativa de alta densidade `assets/css/custom.css` com as especificações do `docs/DESIGN.md`.
* [x] Criação de `assets/js/app.js` com utilitários Vanilla JS e máscara monetária.
* [x] Configuração do `docker-compose.yml` (Apache, PHP 8.2 e MySQL 8.0).
* [x] Criação do Front Controller inicial `index.php` com constante de proteção `CANTINA_SISTEMA` e tela de verificação.
* [x] Criação de `database/runner.php` inicial para execução segura de migrações.
* [x] Inicialização de arquivos de contingência `storage/logs/error.log` e `storage/logs/security.log`.
* [x] Criação e reforço do `.gitignore` protegendo credenciais reais (`config/config.php`), logs, uploads privados (LGPD), backups e arquivos sensíveis.
* [x] Criação do `.gitattributes` para padronização de quebras de linha (LF/CRLF) e tratamento correto de mídias/binários.
* [x] Adição de arquivos `.gitkeep` em todos os diretórios vazios da arquitetura MVC para preservação no versionamento.
* [x] Inicialização do repositório Git local com branch padrão `main`.
* [x] Auditoria de segurança pré-commit confirmando que nenhum dado sensível ou segredo será rastreado.
* [x] Execução do primeiro commit do projeto ("Estrutura inicial do projeto").
* [x] Repositório remoto privado criado no GitHub (https://github.com/LucasPastel2004/cantina) e primeiro push realizado com sucesso para origin/main.

---

### [x] Fase 2 — Núcleo Arquitetural MVC e Mecanismo de Logs/Contingência
* [x] Implementação de `app/core/Router.php` com suporte a verbos HTTP (`GET`, `POST`, `PUT`, `DELETE`), rotas dinâmicas `{param}`, middlewares e resolução transparente de subpastas.
* [x] Implementação de `app/core/Controller.php` com métodos de renderização de views com injeção de dados (`render`), respostas estruturadas em JSON (`json`), redirecionamentos seguros (`redirect`), e sanitização/validação com CSRF (`validate`).
* [x] Implementação de `app/core/Model.php` com Prepared Statements estritos nativos PDO, transações atômicas (`beginTransaction`, `commit`, `rollBack`), proteção contra SQL Injection e suporte a soft delete (`deleted_at`).
* [x] Implementação de `app/core/Session.php` com cookies seguros (`HttpOnly`, `SameSite=Lax`, `Secure` em HTTPS), timeout por inatividade (60 min conforme FSD), regeneração de ID, mensagens Flash e tokens CSRF criptográficos (`generateCsrfToken`, `validateCsrfToken`, `csrfField`).
* [x] Implementação de `app/core/ErrorHandler.php` com captura global (`set_exception_handler`, `set_error_handler`, `register_shutdown_function`), tela de erro segura com UUID rastreável e contingência formatada em `storage/logs/error.log` com rotação automática em 5 MB.
* [x] Criação das views de erro institucionais `app/views/errors/404.php` e `app/views/errors/500.php` alinhadas ao `docs/DESIGN.md`.
* [x] Criação de `app/controllers/HomeController.php` e `app/views/home/index.php` demonstrando o ciclo completo do MVC e tela interativa de testes.
* [x] Atualização do Front Controller `index.php` integrando Autoloader PSR-4 nativo, inicialização de ErrorHandler, Session e despacho pelo Router.
* [x] Bateria de testes unitários/integração (`tests/fase2_test.php`) com 23 asserções executadas e aprovadas com 100% de sucesso no PHP 8.2.
* [x] Bateria de simulações de requisições web (`tests/web_simulation_test.php`) validando rotas estáticas, dinâmicas, API JSON, 404 e tela de contingência 500 com código UUID.
* [x] Integração da skill `design-taste-frontend` e elaboração do novo `docs/DESIGN.md` (V2 — Anti-Slop Enterprise Edition): cabeçalhos de tabela neutros claros (`#f8fafc`), eliminação de badges estilo semáforo, indicadores tipográficos com bullet pontual (`.status-indicator`), tags de código sóbrias (`.code-tag`) e acento único no azul cobalto (`#1d4ed8`). Refatoração das views `app/views/home/index.php`, `app/views/errors/404.php` e `app/views/errors/500.php`.

---

### [x] Fase 3 — Conexão de Banco de Dados e Migrações Estruturais/Cadastrais (001 a 012)
* [x] Implementação de `config/database.php` (Singleton PDO com Prepared Statements estritos nativos `ATTR_EMULATE_PREPARES => false`, charset `utf8mb4` e contingência automática em `storage/logs/error.log`).
* [x] Implementação do runner robusto e idempotente em `database/runner.php` com suporte a CLI (`--status`, `--rollback`) e HTTP seguro protegido por token (`?token=...`).
* [x] Criação e execução com 100% de sucesso das migrações estruturais e cadastrais 001 a 012:
  * `001_create_migrations_table.php`: Tabela `migrations_controle`.
  * `002_create_configuracoes_globais_table.php`: Tabela `configuracoes_globais` e carga com parâmetros oficiais da instituição.
  * `003_create_usuarios_table.php`: Tabela `usuarios` (operadores e administradores) com soft delete e inserção de admin inicial para testes.
  * `004_create_responsaveis_table.php`: Tabela `responsaveis` (titulares familiares, CPF único e travas MED).
  * `005_create_turmas_table.php`: Tabela `turmas` (série, nome e ordenação por turno com soft delete).
  * `006_create_alunos_table.php`: Tabela `alunos` (matrícula única, vínculo a responsável e turma com soft delete).
  * `007_create_restricoes_alimentares_table.php`: Catálogo oficial dos 8 alérgenos do FSD (Glúten, Lactose, Amendoim, etc.).
  * `008_create_aluno_restricoes_table.php`: Pivot N:N entre alunos e alérgenos com `CASCADE` e `RESTRICT`.
  * `009_create_colaboradores_table.php`: Tabela `colaboradores` (desconto em folha com foto e soft delete).
  * `010_create_categorias_table.php`: Tabela `categorias` e carga das 4 categorias padrão do FSD.
  * `011_create_produtos_table.php`: Tabela `produtos` (salgados diários e industrializados com pausa rápida e soft delete).
  * `012_create_produto_alergenos_table.php`: Pivot N:N entre produtos e alérgenos.
* [x] Proteção granular de acesso web no `.htaccess` de `database/` liberando `runner.php` (com autenticação mandatória por token) e blindagem absoluta de `database/migrations/.htaccess`.
* [x] Criação e aprovação da suíte de testes `tests/fase3_test.php` (41 asserções cobrindo conexão, dados mestres, chaves estrangeiras, constraints e soft delete do `Model`).

---

### [x] Fase 4 — Migrações Transacionais, Fiscais, Financeiras e Auditoria (013 a 026)
* [x] Criação e execução das 14 migrações transacionais restantes (013 a 026), completando o schema relacional oficial de 26 tabelas do `docs/FSD.md`:
  * `013_create_notas_fiscais_xml_table.php`: Tabela `notas_fiscais_xml` (cabeçalhos de NF-e importadas com chave de 44 dígitos, emitente e valores).
  * `014_create_itens_nota_fiscal_xml_table.php`: Tabela `itens_nota_fiscal_xml` (itens da nota com memória de fator de conversão de embalagens em unidades e CASCADE na NF-e).
  * `015_create_estoque_movimentacoes_table.php`: Tabela `estoque_movimentacoes` (entradas por fornecedor/XML/sobra, saídas de venda/encomenda e perdas com motivo padronizado 'avaria', 'vencimento', 'sobra_producao', 'ajuste_contagem').
  * `016_create_pedidos_table.php`: Tabela `pedidos` (agendamentos com travas de corte matutino 08:00 e vespertino 13:30, status e índice composto de busca de corte).
  * `017_create_itens_pedido_table.php`: Tabela `itens_pedido` (produtos solicitados, quantidade, preço unitário, subtotal e CASCADE no pedido).
  * `018_create_tickets_table.php`: Tabela `tickets` (bobina térmica contínua de 80mm com tag de alérgenos, controle de 2ª via e status ativo/impresso/estornado/cancelado).
  * `019_create_sessoes_caixa_table.php`: Tabela `sessoes_caixa` (abertura com Fundo de Troco, fechamentos matutino 11:00 e vespertino 16:00, apuração de sobras/faltas).
  * `020_create_vendas_balcao_table.php`: Tabela `vendas_balcao` (vendas avulsas no PDV com troco e vendas para colaboradores sob Desconto em Folha).
  * `021_create_itens_venda_balcao_table.php`: Tabela `itens_venda_balcao` (detalhamento dos itens comercializados no balcão).
  * `022_create_transacoes_carteira_table.php`: Tabela `transacoes_carteira` (livro-razão contábil e extrato analítico da família com saldo linha a linha, recargas, débitos, estornos e MED).
  * `023_create_calendario_letivo_table.php`: Tabela `calendario_letivo` (dias letivos, feriados, recessos e rotina de cancelamento emergencial em lote).
  * `024_create_logs_auditoria_table.php`: Tabela `logs_auditoria` (trilha de negócio para estornos, 2ª via de tickets, baixas de perda e ajustes manuais com justificativa e IP).
  * `025_create_logs_erros_table.php`: Tabela `logs_erros` (repositório centralizado de exceções com rastreabilidade técnica e contingência).
  * `026_create_logs_seguranca_table.php`: Tabela `logs_seguranca` (trilha de eventos de segurança, falhas de login, bloqueios MED e acessos negados por RBAC).
* [x] Criação e validação de chaves estrangeiras com regras estritas (`RESTRICT` para proteção contábil/histórica, `CASCADE` para itens/tickets filhos e `SET NULL` para trilhas opcionais).
* [x] Criação de índices de alta performance para cortes operacionais, busca de tickets, sessões de caixa por turno e extrato familiar.
* [x] Criação e aprovação com 100% de sucesso da suíte de testes `tests/fase4_test.php` (60 asserções cobrindo todas as 14 tabelas, ciclos de vida transacionais, deleções em cascata e restrições referenciais).

---

### [x] Fase 5 — Identidade Visual Institucional e Layouts Base (DESIGN.md)
* [x] Criação dos templates mestres em `app/views/layouts/`:
  * `header.php`: Topo base HTML5 com metadados responsivos, favicon institucional e injeção de assets locais (sem CDN externa).
  * `footer.php`: Rodapé institucional com scripts locais e lema "Valores para o Futuro!".
  * `sidebar.php`: Barra lateral operacional de alta densidade (240px fixa em desktop) com seções Operacional, Estoque e Administração, badge do operador e logout seguro.
  * `portal.php`: Layout mestre completo para o Portal da Família com widget de saldo familiar em destaque com tipografia tabular (`font-variant-numeric: tabular-nums`) e navegação limpa.
  * `admin.php`: Layout mestre completo para o Painel da Cantina com duas colunas (Sidebar + Topbar operacional com chips de turno/caixa e área dinâmica `$content`).
  * `auth.php`: Layout minimalista centralizado para telas de autenticação e primeiro acesso com logotipo circular oficial ampliado para 84px com micro-aro sutil.
* [x] Desenvolvimento de componentes parciais reutilizáveis em `app/views/partials/`:
  * `alert.php`: Alertas corporativos com alto contraste WCAG AA, ícones SVG semáforo-free e integração automática com mensagens flash da `Session`.
  * `modal.php`: Modais acessíveis com foco visível nítido (`:focus-visible`) e botões com feedback tátil físico.
  * `empty_state.php`: Estado vazio padronizado com a frase obrigatória *"Não há nada para mostrar aqui"*.
  * `loading.php`: Estado de carregamento com spinner azul cobalto institucional (`#1d4ed8`) e skeletons com efeito shimmer.
  * `stat_strip.php`: Faixa contínua de métricas executivas com divisores finos verticais e números tabulares.
* [x] Refinamento do Design System em `assets/css/custom.css` e `assets/js/app.js`:
  * Acento único no azul cobalto institucional `#1d4ed8` (hover `#1e40af`, foco `#2563eb`).
  * Numerais tabulares obrigatórios (`.font-tabular`).
  * Microinteração tátil de clique físico nos botões (`:active { transform: translateY(1px) scale(0.985); }`).
  * Funções utilitárias JavaScript para toggle da sidebar no mobile (`toggleSidebar()`) e controle de modais (`abrirModal()`, `fecharModal()`).
* [x] Criação do controlador de vitrine `app/controllers/ShowcaseController.php` e views de homologação visual (`app/views/showcase/portal.php`, `admin.php` e `components.php`).
* [x] Registro das rotas `/design/portal`, `/design/admin` e `/design/components` no Front Controller `index.php`.
* [x] Suíte de testes automatizados `tests/fase5_test.php` criada e aprovada com 74 asserções (100% de sucesso).
* [x] Testes de regressão das fases 2, 3 e 4 executados e aprovados com 100% de sucesso.
* [x] **Ajustes Pós-Validação Visual da Fase 5:**
  * Correção de escala da logo circular institucional no Portal da Família (`portal.php`), aplicando atributos defensivos `width="38" height="38"` e `style="width: 38px; height: 38px; ..."` em todos os layouts.
  * Implementação de query de versão (`?v=5.0.1`) nos links de `custom.css` para invalidar caches antigos do navegador.
  * Atualização da métrica executiva de infraestrutura na tela Home (`/`) e na API (`/api/status`) sincronizando o indicador para "Fase 5 Concluída".
  * Teste `tests/web_simulation_test.php` atualizado e aprovado com 5/5 requisições simuladas com sucesso.
  * **Refinamento de UX & Despoluição Visual (Feedback do Usuário):**
    * Remoção do botão redundante `+ Recarregar` da barra superior no Portal da Família, transformando o widget de saldo em um componente informativo discreto com link para o extrato.
    * Centralização da ação de recarga dentro do contexto do card "Carteira Familiar" com o botão sóbrio `Recarregar Saldo`.
    * Remoção dos colchetes e caixas pesadas da indicação de alérgenos (`[LACTOSE]`), substituindo por destaque limpo em negrito (`Lactose`) com cor âmbar corporativa.
    * Padronização de botões de texto/widgets informativos no padrão corporativo neutro sem cores (`.btn.btn-enterprise.btn-secondary`), alinhando o botão de saldo exatamente ao design do botão de menu do usuário. Regra formalizada em `AGENTS.md` e `docs/DESIGN.md`.

---

### [x] Fase 6 — Autenticação, Sessão Segura e Controle de Acesso (RBAC)
* [x] Implementação de `app/core/Auth.php`:
  * Autenticação segregada: Responsáveis familiares via CPF e senha; Equipe interna via usuário e senha.
  * Hashing seguro de senhas com algoritmo Bcrypt (`password_hash` / `password_verify`).
  * Regeneração de identificador de sessão (`Session::regenerate(true)`) no login para neutralizar ataques de Session Fixation.
  * Mecanismo de bloqueio automático por força bruta (rate limiting) após 5 tentativas incorretas na janela de 15 minutos com auditoria.
  * Encerramento seguro de sessão com limpeza de chaves e trilha de logout.
* [x] Implementação de `app/core/RBAC.php`:
  * Matriz completa de permissões funcionais baseada na Seção 8 do `docs/FSD.md` cobrindo os 4 perfis (`responsavel`, `operador`, `administrador`, `colaborador`).
  * Middlewares de rota: `requireAuth`, `requireGuest` e `requireRole` com redirecionamento amigável e resposta JSON 403 para requisições assíncronas.
  * Trilha de auditoria automática em `logs_seguranca` para infrações de acesso negado.
* [x] Implementação dos Modelos de Domínio em `app/models/`:
  * `Usuario.php`: Gestão de operadores e administradores com suporte a soft delete (`deleted_at`).
  * `Responsavel.php`: Gestão de titulares familiares, higienização de CPF, verificação de pendência de primeiro acesso, consulta de dependentes e formalização de termos.
* [x] Implementação do Adaptador `app/services/WhatsAppService.php`:
  * Geração de códigos criptográficos de 6 dígitos (`random_int(100000, 999999)`).
  * Envio transacional de códigos de primeiro acesso e recuperação com suporte a modo mock/local gravando em `storage/logs/security.log` e integração via API REST.
* [x] Desenvolvimento do Controlador `app/controllers/AuthController.php`:
  * `login` e `loginPost`: Tela unificada em abas com validação CSRF, máscara de CPF e redirecionamento dinâmico.
  * `logout`: Encerramento seguro com limpeza de sessão.
  * `primeiroAcesso`, `primeiroAcessoSolicitar`, `primeiroAcessoCodigo`, `primeiroAcessoValidarCodigo`, `primeiroAcessoSenha` e `primeiroAcessoConcluir`: Fluxo de ativação em 3 etapas com validação de código WhatsApp, criação de senha e gravação de timestamp de aceite dos termos.
  * `recuperarSenha`, `recuperarSenhaSolicitar`, `recuperarSenhaCodigo` e `recuperarSenhaRedefinir`: Fluxo de redefinição de senha com código temporário.
  * `termos`: Visualização dos Termos e Políticas da Cantina.
* [x] Desenvolvimento dos Controladores e Telas de Destino:
  * `PortalController.php` & `app/views/portal/index.php`: Dashboard familiar com saldo em destaque, alerta MED (se houver) e lista de alunos vinculados.
  * `AdminController.php` & `app/views/admin/index.php`: Dashboard operacional com stat-strip executivo e atalhos para corte, tickets, PDV e caixa.
* [x] Construção das Telas em `app/views/auth/` alinhadas ao `docs/DESIGN.md`:
  * `login.php`: Alternador sóbrio entre Portal da Família e Equipe da Cantina.
  * `primeiro_acesso_cpf.php`: Inserção de CPF com máscara.
  * `primeiro_acesso_codigo.php`: Campo centralizado de 6 dígitos com fonte tabular e dica de código em ambiente local.
  * `primeiro_acesso_senha.php`: Definição de senha com confirmação e checkbox obrigatório de termos.
  * `recuperar_senha.php` & `recuperar_senha_codigo.php`: Telas de recuperação de credenciais.
  * `termos.php`: Termos de uso e políticas nutricionais/operacionais oficiais da escola.
* [x] Registro das rotas públicas de autenticação e rotas protegidas por middleware RBAC no Front Controller `index.php`.
* [x] Bateria de testes automatizados `tests/fase6_test.php` executada e homologada com 87 asserções aprovadas com 100% de sucesso.
* [x] Suítes de testes de regressão (Fases 2, 3, 4, 5 e simulação web) reexecutadas e 100% aprovadas.
* [x] **Ajustes de Usabilidade e Design na Autenticação (Feedback do Usuário):**
  * Remoção do atributo `autofocus` nos campos de entrada de login (CPF e usuário), impedindo o foco automático indesejado ao carregar a página ou alternar abas.
  * Suavização do foco acessível em campos de texto (`assets/css/custom.css`), removendo o contorno agressivo com offset (`outline: none !important; box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.14)`) para um visual corporativo refinado.
  * Substituição das abas de texto por um alternador segmentado com botões encapsulados (`.auth-toggle-group` e `.auth-toggle-btn`), destacando visualmente as opções de login ("Portal da Família" e "Equipe da Cantina") dentro do padrão corporativo sóbrio.
  * Remoção do exemplo de nomes de usuário (`ex: operador-maria ou admin`) no campo de identificador, prevenindo vazamento de padrões de login e tentativas de enumeração de contas.
  * Correção do componente `app/views/partials/alert.php` para desempacotar arrays de mensagens flash de `Session::getFlash()`, eliminando o `TypeError` em `htmlspecialchars()` nas rotas `/portal` e `/login`.
  * Suporte a logout seguro via GET e POST com validação flexível de CSRF em `app/controllers/AuthController.php` e registro de rota em `index.php`.
  * Criação da suíte `tests/auth_flow_test.php` aprovada com 7/7 testes de renderização de alertas, login, logout e código mock.
  * Resolução de persistência de código mock entre requisições HTTP e adição de limpeza automática (teardown) em `tests/fase6_test.php`.
  * **Refinamentos Visuais e Controles Interativos da Barra Superior e Lateral:**
    * Restauração da barra superior (`.app-topbar`) para fundo branco puro (`#ffffff`) com linha divisória sutil e micro-sombra corporativa.
    * Calibração dos chips de turno, caixa e data para fundo suave `#f8fafc` com borda neutra sobre a topbar branca.
    * Implementação de acordeão retrátil com setas de rotação suave (`.nav-section-arrow`) para os blocos de categorias do menu (`Operacional`, `Estoque`, `Administração`) com memorização no `localStorage`.
    * Implementação de botão com seta (`◀`, `.btn-sidebar-collapse`) no cabeçalho da sidebar e botão inteligente com seta (`▶`, `.btn-sidebar-toggle`) na topbar para recolher e expandir a barra lateral inteira no desktop, com transição CSS suave e persistência no navegador.
    * Atualização da versão dos assets nos layouts para `?v=5.0.5` para invalidação imediata de cache no cliente.

---

### [x] Fase 7 — Configurações Globais e Cadastros Mestres com Soft Delete
* [x] Implementação de `app/models/Configuracao.php`:
  * Modelo singleton para obtenção e persistência de parâmetros institucionais em `configuracoes_globais`.
  * Validações de recarga mínima Pix (>= R$ 1,00), alerta de saldo baixo, timeout de sessão e limite de tentativas de login.
* [x] Implementação de `app/models/Categoria.php`:
  * CRUD com soft delete (`deleted_at`), rastreabilidade de auditoria (`created_by`, `updated_by`) e ordenação visual de exibição.
  * Validação de integridade referencial impedindo exclusão de categorias com produtos vinculados.
* [x] Implementação de `app/models/Produto.php`:
  * CRUD completo com suporte a tipo (`salgado_diario`, `industrializado_continuo`), turnos (`matutino`, `vespertino`, `ambos`), preços em reais e controle de estoque mínimo.
  * Botão e método de pausa rápida instantânea `togglePausa()` ("ativo" <-> "pausado") com resposta assíncrona para operação no balcão.
  * Relacionamento N:N com alérgenos (`produto_alergenos`) e sincronização atômica (`syncAlergenos`).
  * Soft delete preservando o histórico contábil de pedidos e caixas anteriores.
* [x] Implementação de `app/models/RestricaoAlimentar.php`:
  * Consulta aos 8 alérgenos oficiais do FSD para vinculação declaratória nos alimentos.
* [x] Implementação de `app/models/Colaborador.php`:
  * Gestão de professores e funcionários para desconto em folha com matrícula funcional única, cargo, status ativo e upload de foto de identificação para conferência presencial no PDV.
* [x] Implementação de `app/models/Turma.php`:
  * Gestão de turmas escolares por turno (`matutino`, `vespertino`), série e ordem de impressão sequencial na bobina térmica de 80mm com soft delete.
* [x] Atualização de `app/controllers/AdminController.php`:
  * Ações de leitura, formulários, gravação com CSRF, soft delete e alternância de pausa de produtos para todos os cadastros mestres.
  * Manipulador seguro de uploads de imagem com validação de extensão, MIME type, limite de 10 MB e renomeação aleatória (hash/UUID) em `storage/uploads/public/`.
* [x] Construção das Telas em `app/views/admin/` alinhadas ao `docs/DESIGN.md` (Anti-Slop Enterprise Edition):
  * `configuracoes.php`: Formulário institucional com prévia de logotipo e dados da cantina.
  * `categorias.php`: Tabela corporativa com ordenação de exibição, status pontual e modal de cadastro/edição.
  * `produtos.php`: Catálogo em alta densidade com miniaturas, badges de alérgenos discretos, valores com fonte tabular, filtros rápidos e botão de pausa instantânea.
  * `colaboradores.php`: Tabela com fotos circulares de identificação para o PDV e matrícula funcional.
  * `turmas.php`: Tabela com série, turno e ordem de impressão contínua.
* [x] Registro e proteção de rotas RBAC em `index.php` e sincronização dos links em `app/views/layouts/sidebar.php`.
* [x] Correção e garantia de visibilidade permanente da opção "Configurações Globais" na seção Administração da sidebar, compatibilizando chaves `role` e `perfil` em `Auth.php`, injetando `$user` automaticamente no `Controller::render()` e adicionando atalhos diretos na página inicial (`app/views/home/index.php`).
* [x] Refinamento visual em `app/views/admin/configuracoes.php` e `assets/css/custom.css` alinhando os campos numéricos à esquerda e eliminando a colisão de numerais com as setas de incremento (spin buttons) nativas do navegador.
* [x] Redesign visual completo e contemporâneo das interfaces de **Cardápio & Produtos** (`app/views/admin/produtos.php`) e **Categorias de Alimentos** (`app/views/admin/categorias.php`):
  * **Unificação e Padronização de Tabelas no CSS (`assets/css/custom.css`):**
    * Equiparação de `.table-enterprise` com `.table-data-grid` (cabeçalhos suaves em `#f8fafc` com texto em caixa alta discreto `#475569`, padding `10px 14px`, linhas de `40px` e hover sutil).
    * Eliminação da quebra feia de código de produtos (`PROD-TEST-F4`) com `white-space: nowrap;` e fonte mono tabular na classe `.code-tag`.
  * **Erradicação de Botões Vermelhos Berrantes ("Anti-Slop"):**
    * Criação do componente `.btn-action`: botões compactos (`28px`), neutros, de fundo branco com borda sutil cinza. O botão de exclusão só ganha leve realce avermelhado no hover (`#fef2f2`, texto `#dc2626`), mantendo a tabela limpa e profissional.
    * Criação do botão pílula interativo `.btn-status-toggle` para alternância rápida de pausa no balcão com bullet pontual verde (`● Ativo`) ou âmbar (`● Pausado`).
  * **Miniatura Elegante de Produto (`.product-thumb`):**
    * Substituição da caixa tosca com traço cinza solto (`&mdash;`) pelo componente `.product-thumb` (`38x38px` com cantos suaves e ícone SVG minimalista de alimento quando não houver foto).
  * **Eliminação de Tabela Esticada em Categorias:**
    * Reestruturação da tela de Categorias em layout de grid corporativo equilibrado de duas colunas (coluna principal com tabela data-grid, cabeçalho de card e contagem; coluna lateral com resumo de métricas da grade, sincronização com PDV e diretrizes de integridade de dados).
  * **Cache Busting:**
    * Atualização da versão dos assets nos layouts para `?v=5.0.7`.
* [x] Correção de compatibilidade de Prepared Statements PDO com MySQL nativo (`ATTR_EMULATE_PREPARES => false`) na busca com filtros de texto de produtos (`Produto.php`), colaboradores (`Colaborador.php`) e turmas (`Turma.php`), eliminando a exceção `SQLSTATE[HY093]: Invalid parameter number` por placeholders duplicados.
* [x] Implementação de **Auto-Dismiss de Alertas de Notificação em 5 Segundos**:
  * Fechamento automático suave com animação CSS (`opacity 0.35s`, `transform: translateY(-8px)`, `max-height 0`, `margin 0`) após 5 segundos em `assets/js/app.js` e `assets/css/custom.css`.
  * Recurso de **Pause on Hover**: o temporizador pausa automaticamente se o usuário passar o cursor do mouse por cima do alerta para leitura, reiniciando apenas quando o cursor sai do elemento.
  * Fechamento manual com botão `x` aprimorado para também disparar a transição suave com `fecharAlerta()`.
  * Atualização da versão de cache dos assets em todos os layouts (`admin.php`, `auth.php`, `portal.php`) para `?v=5.0.8`.
  * Criação da suíte de testes automatizados `tests/alert_auto_dismiss_test.php` com 8/8 asserções aprovadas com 100% de sucesso.
* [x] Bateria de testes automatizados `tests/fase7_test.php` executada com 68 asserções aprovadas com 100% de sucesso.
* [x] Suíte de testes de rotas web HTTP `tests/admin_web_test.php` aprovada com 10/10 requisições validadas (incluindo filtro via query string).
* [x] Suíte de testes de visibilidade da sidebar `tests/sidebar_visibility_test.php` aprovada com 7/7 asserções com 100% de sucesso.
* [x] Suíte de testes de máscaras automáticas `tests/mask_test.php` aprovada com 14/14 asserções com 100% de sucesso.
* [x] Suítes de regressão (Fases 2, 3, 4, 5, 6 e simulação web) reexecutadas e 100% aprovadas.
* [x] **Paginação Institucional Integrada em Turmas e Colaboradores:**
  * Métodos `Turma::listarTodas` e `Colaborador::listarTodos` com suporte a `$limit` e `$offset` e métodos de contagem `Turma::contarTodas` e `Colaborador::contarTodos`;
  * Integração com `Configuracao::getItensPorPagina()` (padrão 20) nos controladores `turmas()` e `colaboradores()`;
  * Componente `app/views/partials/pagination.php` integrado nas views `admin/turmas.php` e `admin/colaboradores.php`;
  * Suíte `tests/turmas_pagination_test.php` criada e homologada com 10/10 asserções aprovadas.


---

### [x] Fase 8 — Importação Escolar em Lote e Gestão Ativa de Restrições Alimentares
* [x] Implementação de `app/services/SpreadsheetService.php` com suporte a streaming CSV (`fgetcsv`), detecção automática de delimitadores (`;` ou `,`), sanitização de BOM UTF-8 e conversão transparente ISO-8859-1 para UTF-8.
* [x] Mapeamento flexível e tolerante de cabeçalhos escolares para identificar colunas mesmo com variações de nomenclatura (`nome_responsavel`, `cpf`, `whatsapp`, `matricula`, `nome_aluno`, `turma`, `turno`, `alergias`).
* [x] Mecanismo de auditoria e conferência prévia (*dry-run*) com validação linha a linha de CPFs (11 dígitos), matrículas duplicadas, colunas faltantes e cálculo prévio de novos cadastros e atualizações.
* [x] Processamento atômico de importação com transação PDO (`beginTransaction`, `commit`, `rollBack`):
  * Criação automática de turmas inexistentes com inferência de turno e ordem.
  * Localização ou criação de responsáveis por CPF único com **preservação absoluta de saldo financeiro (`saldo_atual`), senha criptografada (`senha_hash`) e termos aceitos**.
  * Associação de múltiplos alunos/irmãos ao mesmo responsável (carteira compartilhada).
  * Criação ou atualização de alunos por matrícula única escolar.
  * Sincronização automática de restrições alimentares declaradas na planilha vinculando aos IDs da tabela `restricoes_alimentares`.
* [x] Armazenamento seguro e segregado da cópia física das planilhas importadas em `storage/uploads/private/` com nome ofuscado por timestamp e hash para proteção de dados (LGPD).
* [x] Geração e download de planilha modelo em formato CSV com BOM UTF-8 (`gerarModeloCsv`) para preenchimento escolar padronizado.
* [x] Implementação do modelo `app/models/Aluno.php` com CRUD completo, busca textual, filtros por turma, turno e status, soft delete (`inativar`, `reativar`, `deleted_at`) e métodos de vinculação de alérgenos.
* [x] Extensão do modelo `app/models/Responsavel.php` com métodos `localizarOuCriarPorCpf()` (com salvaguardas de integridade) e `listarParaSelecao()`.
* [x] Extensão do modelo `app/models/Turma.php` com método `localizarOuCriar()`.
* [x] Extensão do modelo `app/models/RestricaoAlimentar.php` com `listarPorAluno()`, `sincronizarAluno()` e `alunoTemRestricao()`.
* [x] Implementação dos métodos do `app/controllers/AdminController.php`:
  * `importacaoEscolar()`: visualização da tela com formulário de upload e orientações.
  * `importacaoEscolarAnalisar()`: processamento do upload, análise prévia e geração do painel de conferência com contadores.
  * `importacaoEscolarProcessar()`: confirmação e processamento atômico definitivo da planilha analisada.
  * `importacaoEscolarCancelar()`: cancelamento do dry-run e expurgo do arquivo temporário.
  * `importacaoEscolarModelo()`: download do modelo CSV oficial.
  * `alunos()`: data-grid completo com filtros de busca, paginação, badges de turno e alérgenos vinculados.
  * `alunosSalvar()`, `alunosInativar()`, `alunosReativar()`: mutações seguras com token CSRF e auditoria.
* [x] Implementação dos métodos do `app/controllers/PortalController.php`:
  * `alergias()`: tela para responsáveis gerenciarem ativamente as restrições alimentares dos seus filhos.
  * `alergiasSalvar()`: validação estrita de titularidade LGPD (impede que uma família altere dados de dependentes de terceiros) e sincronização atômica de alérgenos.
* [x] Criação das views com Design System Enterprise Anti-Slop:
  * `app/views/admin/importacao_escolar.php`: upload com drag-and-drop, orientações claras, botão de download do modelo e tabela de auditoria prévia (*dry-run*).
  * `app/views/admin/alunos.php`: data-grid de alunos de alta densidade, filtros dinâmicos, modal corporativo de cadastro/edição e botões de ação neutros.
  * `app/views/portal/alergias.php`: seletor de dependente, cards de alérgenos oficiais com checkboxes e salvamento ágil.
* [x] Atualização da navegação lateral em `app/views/layouts/sidebar.php` com links "Importação Escolar" e "Alunos & Matrículas" na seção Administração.
* [x] Registro e blindagem RBAC de todas as novas rotas no Front Controller `index.php`.
* [x] Bateria de testes automatizados `tests/fase8_test.php` criada com 57 asserções cobrindo todos os fluxos com 100% de sucesso.
* [x] Baterias de testes de regressão (Fases 2, 3, 4, 5, 6, 7 e rotas web) executadas com 100% de aprovação.

---

### [x] Fase 9 — Carteira Digital Familiar e Gateway Pix Dinâmico
* [x] Implementação de `app/services/QrCodeService.php`:
  * Gerador nativo e autônomo de QR Code Modelo 2 em PHP puro sem dependências externas.
  * Codificação numérica/alfanumérica/byte com correção de erros Reed-Solomon oficial ISO/IEC 18004.
  * Renderização direta de vetor SVG nítido e geração de Data URI em Base64 para exibição imediata no navegador.
* [x] Implementação de `app/services/PixService.php`:
  * Montagem estrita do padrão BR Code / EMVCo oficial do Banco Central do Brasil com formatação TLV (Tag-Length-Value) e cálculo polinomial CRC16-CCITT (0x1021).
  * Geração de Pix dinâmico com identificador único (`txid`) institucional, nome da instituição recebedora, cidade, valor formatado e chave Pix institucional.
  * Gestão de validade temporária da cobrança (15 minutos / 900 segundos) e armazenamento em cache protegido `storage/cache/pix/`.
  * Consulta em tempo real de status da cobrança (`pendente`, `pago`, `expirado`) e mecanismo de simulação em ambiente local.
* [x] Implementação do Modelo `app/models/TransacaoCarteira.php`:
  * Gestão do livro-razão contábil e financeiro sobre a tabela `transacoes_carteira` (Migration 022).
  * Métodos transacionais atômicos com bloqueio pessimista (`FOR UPDATE`) para `creditar()` e `debitar()`.
  * Rastreabilidade financeira completa linha a linha: `saldo_anterior`, `valor` e `saldo_resultante`.
  * Trava rigorosa do modelo pré-pago contra saldo negativo com disparo de `DomainException`.
  * Consulta do resumo da carteira familiar (`saldo_atual`, `saldo_reservado`, `saldo_disponivel`, alertas de saldo baixo e alertas de bloqueio MED).
  * Extrato analítico paginado com filtros por tipo de lançamento (`recarga_pix`, `debito_pedido`, `estorno_pedido`, `ajuste_manual`, `estorno_med`), badges semânticos e formatação brasileira.
  * Validador de unicidade contábil (`buscarPorReferencia`) para garantia mandatória de idempotência contra repetições de webhook ou chamadas duplicadas.
* [x] Extensão de modelos e serviços auxiliares:
  * Em `app/models/Responsavel.php`: adição dos métodos `consultarSaldo()`, `isBloqueadoMed()`, `definirBloqueioMed()`.
  * Em `app/services/WhatsAppService.php`: adição dos métodos `sendRecargaConfirmada()` e `sendAlertaSaldoBaixo()`.
* [x] Implementação de `app/controllers/WebhookController.php`:
  * Endpoint público seguro `/webhook/pix` para recepção de notificações transacionais de gateways Pix (Mercado Pago, Efí/Gerencianet, etc.).
  * Validação de token de webhook configurado, normalização de payload e conferência de `txid` e valor.
  * Garantia estrita de idempotência: verificação de duplicidade antes do processamento, retornando HTTP 200 `ja_processado` sem duplicar saldo financeiro.
  * Liquidação contábil automática na carteira familiar e disparo imediato de WhatsApp confirmando a recarga.
* [x] Implementação de `app/controllers/CarteiraController.php`:
  * Controle de acesso familiar (RBAC para responsável titular).
  * Action `index()`: painel financeiro consolidado com bento grid de saldos, cards de alerta (saldo baixo / bloqueio MED) e extrato analítico paginado.
  * Action `gerarPix()`: validação de valor mínimo (R$ 1,00), geração do BR Code Pix e QR Code SVG, com retorno JSON estruturado.
  * Action `statusPix()`: endpoint de polling assíncrono para atualização do status em tempo real na interface da família.
  * Action `simularPagamento()`: facilitador seguro de desenvolvimento/testes para liquidação imediata da cobrança Pix via interface web.
* [x] Criação da view `app/views/portal/carteira.php` com Design System Enterprise Anti-Slop:
  * Bento grid de alta densidade com métricas de Saldo Total, Saldo Reservado em Pedidos e Saldo Disponível Livre (`.font-tabular`).
  * Botões de atalho rápido de valor (+R$ 20, +R$ 50, +R$ 100, +R$ 200) e input monetário com máscara de centavos.
  * Visualização de QR Code vetorial SVG nítido centralizado e área de código Copia e Cola com botão ágil de cópia via Clipboard API.
  * Cronômetro regressivo visual em tempo real (15:00) com aviso de expiração da cobrança.
  * Polling assíncrono transparente a cada 2,5 segundos que detecta a liquidação e recarrega a página automaticamente com mensagem de sucesso.
  * Botão corporativo discreto de simulação de pagamento ("Simular Pagamento no Ambiente de Teste") para validação local imediata.
  * Tabela data-grid de extrato analítico com status indicators pontuais, tipo de movimentação, valor formatado e paginação.
* [x] Registro e blindagem de rotas no `index.php`:
  * `/portal/carteira` (GET, RBAC: responsavel)
  * `/portal/recarga/gerar` (POST, CSRF, RBAC: responsavel)
  * `/portal/recarga/status/{txid}` (GET, RBAC: responsavel)
  * `/portal/recarga/simular/{txid}` (POST, CSRF, RBAC: responsavel)
  * `/webhook/pix` (POST, rota pública para gateways bancários)
* [x] Criação da suíte de testes automatizados `tests/fase9_test.php` com 62 asserções cobrindo QrCode, BR Code, CRC16, Transacoes, Trava de Saldo Negativo, Extrato, Idempotência, Webhook e WhatsApp com 100% de sucesso.
* [x] Execução e homologação de 100% das suítes de regressão (Fases 2, 3, 4, 5, 6, 7, 8, testes web, máscaras e visibilidade).

---

---

### [x] Fase 10 — Agendamento Semanal de Lanches e Regras Rígidas de Corte
* [x] Implementação do modelo `app/models/CalendarioEscolar.php`:
  * Determinação precisa de dias letivos, feriados e recessos escolares com consulta integrada à tabela `calendario_letivo`.
  * Regra RN-01: liberação pontual da semana seguinte toda sexta-feira às 18:00 (`isSemanaSeguinteLiberada`).
  * Utilitário `obterDiasSemanaLetiva` retornando a estrutura dos 5 dias úteis (Segunda a Sexta) com metadados de status (passado, hoje, letivo).
* [x] Implementação do modelo `app/models/ItemPedido.php`:
  * Gestão de itens detalhados associados a pedidos (`itens_pedido`) com relacionamentos a produtos e categorias.
* [x] Implementação do modelo central `app/models/Pedido.php`:
  * Trava rígida de corte operacional (RN-02): encerramento pontual às 08:00 para o turno matutino e às 13:30 para o vespertino (`podeSerAlteradoOuCancelado` e `obterStatusCorte`).
  * Criação atômica de pedido (`criarPedido`) com validação de titularidade familiar, verificação de saldo livre na carteira (modelo pré-pago), reserva física de estoque para industrializados (`estoque_reservado`), débito financeiro imediato via `TransacaoCarteira` e geração de tickets térmicos individuais para bobina de 80mm.
  * Cancelamento autônomo (`cancelarPedido`, RN-03) com estorno integral de 100% creditado na carteira familiar no mesmo instante, liberação da reserva de estoque e cancelamento dos tickets.
  * Edição autônoma com compensação contábil imediata (`editarPedido`, RN-04): recálculo financeiro com cobrança adicional se mais caro ou estorno automático se mais barato, e reajuste preciso das reservas de estoque.
  * Detecção preventiva de alérgenos (RN-16 e RN-17): verificação cruzada entre as restrições alimentares do aluno e a composição dos lanches, gravando tag indelével de alerta nos tickets térmicos (`tag_alergenos`).
  * Consultas estruturadas `listarPorResponsavel` e `buscarDetalhado` com enriquecimento de metadados operacionais e status de corte.
* [x] Harmonização contábil em `app/models/TransacaoCarteira.php`:
  * Ajuste na consolidação de saldos da carteira familiar (`obterResumoCarteira`), separando claramente `saldo_atual` (já deduzido do pedido), `saldo_reservado` (total de pedidos futuros agendados) e `saldo_total` em custódia institucional, evitando dupla dedução contábil.
* [x] Expansão do catálogo de produtos em `app/models/Produto.php`:
  * Adição do método `listarParaCardapio(string $turno)` com apuração do estoque disponível (`estoque_atual - estoque_reservado`), flag `esgotado` (RN-13) e agregação de IDs de alérgenos por produto.
  * Adição de alias idiomático `sincronizarAlergenos()`.
* [x] Implementação dos fluxos operacionais no controller `app/controllers/PortalController.php`:
  * `agendamento()`: exibição do catálogo semanal de lanches por dia letivo e dependente familiar.
  * `agendamentoSalvar()`: processamento seguro de agendamento com validação CSRF, checagem de corte e feedback visual.
  * `pedidos()`: listagem de pedidos com filtros por aluno e período, exibição de status tipográfico e ações contextuais.
  * `pedidoCancelar()`: ação de cancelamento autônomo com validação prévia de horário de corte.
  * `pedidoEditar()` e `pedidoEditarSalvar()`: interface e ação de alteração de pedido com demonstrativo de compensação financeira.
* [x] Criação das views com Design System Enterprise Anti-Slop (`docs/DESIGN.md`):
  * `app/views/portal/agendamento.php`: abas de dias da semana com indicador de status e dia atual, seletor de dependentes, grade de produtos com itens esgotados desabilitados (opacidade atenuada 0.5), modal corporativo de advertência em amarelo/âmbar (`#eab308`) para alérgenos com confirmação consciente obrigatória, e resumo lateral flutuante com totalizador tabular.
  * `app/views/portal/meus_pedidos.php`: data-grid de pedidos com indicadores de corte e status tipográficos, botões de ação neutros discretos (`.btn-enterprise`), modal de cancelamento com informação explícita de estorno integral imediato de 100%.
  * `app/views/portal/pedido_editar.php`: tela de edição com comparativo de valores em tempo real, calculando a diferença a pagar ou estorno a receber na carteira familiar.
* [x] Registro e blindagem de 6 novas rotas no `index.php` com RBAC `ROLE_RESPONSAVEL`:
  * `GET /portal/agendamento`
  * `POST /portal/agendamento/salvar`
  * `GET /portal/pedidos`
  * `POST /portal/pedidos/{id}/cancelar`
  * `GET /portal/pedidos/{id}/editar`
  * `POST /portal/pedidos/{id}/editar`
* [x] Criação da suíte automatizada `tests/fase10_test.php` com 71 asserções cobrindo todos os fluxos e regras da Fase 10 (100% de sucesso).
* [x] **Blindagem de Estoque e Limites na Edição de Pedidos (`/portal/pedidos/{id}/editar`):**
  * Correção da falha que permitia selecionar quantidades infinitas no frontend ao clicar no botão `+` (removido `max="20"` estático e introduzida trava dinâmica baseada no estoque real disponível);
  * Enriquecimento do catálogo de produtos no `PortalController::pedidoEditar` calculando o estoque máximo para a edição considerando as unidades que já pertenciam ao pedido (`max(0, estoque_atual - estoque_reservado) + qtd_atual_no_pedido`);
  * Exibição visual de produtos esgotados (cards atenuados com opacidade 0.5, badge "Esgotado", remoção de controles de quantidade e desabilitação automática do botão `+` ao atingir o limite físico);
  * Validação atômica e rígida no backend em `Pedido::editarPedido()` e `Pedido::criarPedido()` rejeitando produtos esgotados ou quantidades superiores ao estoque real disponível com `DomainException`;
  * Suítes de testes `tests/edicao_pedido_estoque_test.php` e `tests/fase10_test.php` executadas e 100% aprovadas.
* [x] Execução e homologação de 100% dos testes de regressão das fases anteriores (Fases 7, 8 e 9).

---

### [x] Fase 11 — Operação de Encomendas e Gestão de Fornecedores
* [x] Painel de corte do turno com consolidação matemática de salgados (`app/views/operacional/corte.php` e `PedidosController::corte`).
* [x] Formatação de mensagem estruturada e botão "Copiar para WhatsApp" com feedback tátil de área de transferência.
* [x] Geração de relatório formal A4 timbrado em PDF 1.4 binário puro (`app/services/PdfService.php`) e espelho HTML para impressão `@media print` via navegador.
* [x] Travas rígidas de horário de corte por turno (08:00 matutino e 13:30 vespertino) com status em tempo real e minutos restantes.
* [x] Métodos de negócio especializados em `app/models/Pedido.php`:
  * `consolidarCorte(string $dataConsumo, string $turnoConsumo, ...)`: agregação de pedidos, alunos beneficiados e demanda por produto.
  * `obterTextoWhatsAppCorte(...)`: texto institucional formatado com itens e total de peças.
  * `verificarStatusRecebimento(...)`: checagem de remessa conferida via movimentações de estoque.
  * `confirmarRecebimentoFornecedor(...)`: conferência física atômica, prevenção contra recebimento duplicado, gravação de `entrada_fornecedor`, liquidação de demanda com `saida_encomenda`, atualização automática de excedentes/sobras no estoque para venda avulsa no PDV e trilha em `logs_auditoria`.
* [x] Tela de conferência física de recebimento (`app/views/operacional/recebimento.php` e `PedidosController::recebimento` / `recebimentoConfirmar`):
  * Cálculo dinâmico de diferenças e sobras via Vanilla JS;
  * Botão de atalho para preenchimento rápido com os quantitativos encomendados;
  * Bloqueio contra reenvio de remessas já conferidas;
  * Exibição analítica de quantidades entregues reais, sobras e faltas por item quando a remessa já foi conferida (`statusRecebimento['itens_entregues']`);
  * Atualização reativa instantânea dos painéis operacionais (`corte.php` e `recebimento.php`) via `onchange="this.form.submit()"` nos seletores de data e turno.
* [x] Registro e blindagem de rotas operacionais no `index.php` com RBAC `ROLE_OPERADOR` e `ROLE_ADMINISTRADOR`:
  * `GET /operacional/corte`
  * `GET /operacional/corte/pdf`
  * `GET /operacional/corte/imprimir`
  * `GET /operacional/recebimento`
  * `POST /operacional/recebimento/confirmar`
* [x] Criação da suíte automatizada `tests/fase11_test.php` com 72 asserções cobrindo todos os fluxos e regras da Fase 11 (100% de sucesso).
* [x] Execução e homologação de 100% dos testes de regressão das fases anteriores (Fases 7, 8, 9, 10 e 11).

---

### [x] Fase 12 — Impressão e Gestão de Tickets Térmicos (Bobina 80mm) & Folha A4
* [x] Implementação do modelo `app/models/Ticket.php` para consultas detalhadas, busca rápida por matrícula/aluno/código, agrupamento de turmas e marcação de impressão.
* [x] Implementação do modelo oficial `app/models/Auditoria.php` para persistência compulsória de eventos operacionais e reemissões na tabela `logs_auditoria`.
* [x] Suporte técnico de impressão térmica contínua de 80mm (226.77 pt) implementado em `app/services/PdfService.php` (`gerarTicketsLotePdf`, `gerarTicketIndividualPdf`, `gerarEspelhoTicketsLoteHtml`, `gerarEspelhoTicketIndividualHtml`).
* [x] **Otimização Contínua da Bobina 80mm:** Substituição da quebra de página incondicional por `page-break-inside: avoid; break-inside: avoid;`, eliminando o desperdício de espaço em branco e agrupando os tickets sequencialmente de forma compacta (redução de 14 para 4 páginas no lote).
* [x] **Novo Formato Folha A4 em Grade de Fichas (`ticket_a4.php`):** Grade balanceada de 8 tickets por folha A4 (2 colunas x 4 linhas, ~94mm x 66mm) com linhas pontilhadas de recorte (`✂`), reduzindo 14 tickets a apenas 2 folhas A4, ideal para impressoras convencionais de escritório.
* [x] Métodos `gerarEspelhoTicketsLoteA4Html` e `gerarTicketsLoteA4Pdf` em `PdfService.php` e suporte universal ao parâmetro `?formato=a4` e `?formato=80mm` nos endpoints `/operacional/tickets/lote`, `/lote/pdf`, `/turma/{id}` e `/turma/{id}/pdf`.
* [x] Ordenação sequencial estrita por `Turno > turmas.ordem_impressao ASC > turmas.nome_turma ASC > alunos.nome ASC > tickets.id ASC` para entrega organizada aos professores antes do recreio.
* [x] Destaque visual indelével e moldura obrigatória de alérgenos (`[ATENÇÃO: CONTÉM ...]`) nos tickets com restrições alimentares conflitantes (RN-16 e RN-17).
* [x] Emissão de 2ª via com trava de justificativa obrigatória (mínimo 5 caracteres), incremento do `numero_via`, marcação indelével `[2ª VIA]` e registro compulsório em `logs_auditoria`.
* [x] Criação do `app/controllers/TicketsController.php` e registro das 8 rotas operacionais protegidas por RBAC (`/operacional/tickets*`) em `index.php`.
* [x] Telas operacionais construídas seguindo o Design System corporativo Anti-Slop (`app/views/operacional/tickets.php`, `tickets_lote.php` e `ticket_individual.php`).
* [x] Correção de chamada de método flash na sessão: adicionado alias `Session::flash()` em `app/core/Session.php` e padronizado `Session::setFlash()` no `TicketsController` e `CarteiraController`.
* [x] Aprimoramento da redação do modal de 2ª via tornando o termo "indelével" compreensível e autoexplicativo ("registro permanente e obrigatório, que não pode ser apagado").
* [x] Criação e execução com 100% de aprovação da suíte de testes `tests/fase12_test.php` expandida para 65 asserções (65/65 aprovadas).
* [x] Execução e homologação de 100% dos testes de regressão das fases anteriores (Fases 7, 8, 9, 10, 11 e 12).

---

### [x] Fase 13 — Ponto de Venda (PDV) e Operação de Balcão
* [x] Implementação de `app/models/SessaoCaixa.php` gerenciando o ciclo de vida do caixa escolar por turno (abertura com Fundo de Troco, validação de caixa aberto, cálculo de turno e incremento atômico de totais).
* [x] Implementação de `app/models/ItemVendaBalcao.php` e `app/models/VendaBalcao.php` com transações financeiras atômicas, gravação de itens, cálculo de troco sugerido e baixa física imediata em `estoque_movimentacoes` (`saida_venda_avulsa`).
* [x] Trava operacional de caixa fechado: vendas e movimentações em espécie/Pix são bloqueadas se não houver sessão de caixa aberta para o turno correspondente.
* [x] Suporte à identificação de alunos no balcão com alerta visual imediato e bloqueio de venda para produtos com alérgenos cadastrados do aluno.
* [x] Suporte a Consumo de Colaboradores (Desconto em Folha) com busca dinâmica por matrícula ou nome, confirmação visual de foto institucional e cargo funcional, e totalizador segregado.
* [x] Integração com Pix Dinâmico no balcão (QR Code em modal interativo, cópia de Pix Copia e Cola e verificação de status).
* [x] Estorno de Balcão (RN-18) em `app/models/Ticket.php` e `PdvController::estornoBalcao()`: cancelamento de ticket por avaria, falta de produto ou recusa, com devolução imediata de 100% do saldo na carteira digital da família (`transacoes_carteira` do tipo `estorno_balcao`) e trilha compulsória em `logs_auditoria`.
* [x] Aproveitamento de Sobras do Recreio em `Ticket::transferirSobrasNaoRetiradasParaBalcao()`: listagem de tickets não retirados do turno e transferência física das unidades não consumidas para o estoque do PDV (`aproveitamento_sobra`), mantendo a cobrança do aluno ausente.
* [x] Emissão de Comprovante de Venda do Balcão contínuo de 80mm em HTML e PDF nativo 1.4 (`PdfService::gerarComprovanteVendaBalcaoPdf()` e `PdfService::gerarEspelhoComprovanteVendaBalcaoHtml()`).
* [x] Interface operacional utilitária de alta densidade criada em `app/views/operacional/pdv.php` com catálogo visual por categorias, pesquisa em tempo real, teclado de atalhos rápidos (`F2`, `F4`, `F8`, `F9`, `Esc`), cupom de venda lateral com tipografia tabular e modais integrados.
* [x] Registro e blindagem RBAC de 12 rotas operacionais sob `/operacional/pdv*` no Front Controller `index.php`.
* [x] Suíte de testes da Fase 13 em `tests/fase13_test.php` aprovada com 100% de sucesso (52/52 asserções).
* [x] Suíte de testes de rotas web, controllers e RBAC em `tests/pdv_web_test.php` aprovada com 100% de sucesso (30/30 asserções).
* [x] Implementação de `app/controllers/CaixaController.php`, view `app/views/operacional/caixa.php` e rotas `/operacional/caixa*`, resolvendo o erro 404 ao clicar em "Caixa do Turno" no menu lateral, com suporte completo a abertura com fundo de troco, apuração financeira da sessão, fechamento com contagem física de gaveta, cálculo dinâmico de quebra/sobra, histórico e emissão de espelho A4 (HTML/PDF). Suíte `tests/caixa_test.php` com 38/38 asserções aprovadas (100%).
* [x] **Refatoração e Blindagem Visual do PDV (`app/views/operacional/pdv.php` e `assets/css/custom.css`):**
  * Injeção de folha de estilo autônoma e resiliente em `app/views/operacional/pdv.php`, imune a bloqueios de cache prévio do cliente.
  * Atualização e aperfeiçoamento dos estilos em `assets/css/custom.css`: layout de 2 colunas mantido a partir de 960px (ideal para laptops de 1366x768 e terminais POS), cards com miniatura e elevação sutil no hover, botões de categoria com reset de aparência, cupom de venda fixo e estilização completa de todos os modais customizados (`.modal-backdrop-custom`, `.modal-card-custom`).
  * Atualização da versão de cache dos assets para `?v=5.2.0` nos layouts mestre (`admin.php` e `header.php`).
  * Adição de atalhos rápidos `F3` (foco na busca de produtos) e `F10` (conclusão de venda).
* [x] **Harmonização e Paridade Estrita do Espelho de Fechamento de Caixa (`PdfService.php`):**
  * Equalização completa entre a renderização HTML do navegador (`/operacional/caixa/espelho/{id}`) e o arquivo PDF binário baixado (`/operacional/caixa/espelho/{id}/pdf`).
* [x] **Inclusão do Logotipo Oficial em Todos os PDFs e Documentos de Impressão (`PdfService.php`):**
  * Implementação de suporte nativo a imagens XObject JPEG com compressão `/DCTDecode` no gerador autônomo de PDF 1.4 (`montarPdfEstruturado()`), com recálculo automático da tabela `xref` e `trailer`.
  * Criação dos métodos `PdfService::getLogoPath()` e `PdfService::getLogoDataUri()` (codificação base64 Data-URI para suporte total offline e em qualquer impressora/navegador).
  * Inclusão do logotipo oficial circular (`assets/img/logo-colegio.jpg`) em todos os PDFs binários:
    - Relatório Consolidado de Corte Operacional A4 (`gerarRelatorioCortePdf`) com brasão de 42x42 pt no cabeçalho institucional;
    - Prestação de Contas e Fechamento de Caixa A4 (`gerarEspelhoFechamentoCaixaPdf`) com brasão de 42x42 pt ao lado do título e turno;
    - Comprovante de Venda do Balcão PDV 80mm (`gerarComprovanteVendaBalcaoPdf`) com logotipo de 34x34 pt centralizado no topo;
    - Tickets de Recreio em Lote e Individual 80mm (`gerarTicketsLotePdf` e `gerarTicketIndividualPdf`) com brasão de 18x18 pt no cabeçalho de cada ticket individual.
  * Inclusão do logotipo oficial em todos os espelhos HTML de impressão: Relatório de Corte A4, Fechamento de Caixa A4, Comprovante de Balcão 80mm e Bobina de Tickets 80mm.
  * Suíte de testes dedicada `tests/logo_pdf_test.php` criada e aprovada com 100% de sucesso (29/29 asserções).
* [x] **Correção de Resolução de Turnos no PDV e Sincronização de Fuso Horário:**
  * Sincronização de timezone oficial (`America/Sao_Paulo`, UTC-3) entre PHP e MySQL via `\PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES ..., time_zone = '-03:00'"`.
  * Eliminação de fallback permissivo no `PdvController.php`: o PDV respeita estritamente o turno inferido pelo relógio (`< 12:00` matutino, `>= 12:00` vespertino) ou selecionado pelo usuário via `?turno=...`.
  * Stat-strip e topbar do PDV devidamente alinhados, exibindo `● Caixa Fechado (Turno Vespertino)` e botão de abertura quando o caixa da tarde ainda não foi aberto.
  * Alerta visual caso o caixa do outro turno (ex: matutino) tenha ficado aberto sem fechamento, com atalho direto para prestação de contas.
  * Seletor rápido de turno (Manhã / Tarde) e atalho `F7` para ir ao Caixa.
  * Limpeza compulsória de sessões de teste na suíte automatizada `tests/fase13_test.php`.
* [x] Homologação das suítes de regressão (Fases 11 e 12) com 100% de aprovação.

---

### [x] Fase 14 — Gestão de Estoque, Importação de XML de NF-e e Registro de Perdas
* [x] Serviço de parsing e leitura segura de NF-e em `app/services/XmlParserService.php` com proteção contra ataques XXE (`LIBXML_NONET`, bloqueio de DTD e entidades externas), extração de chave de acesso de 44 dígitos, número, série, dados completos do emitente/fornecedor, valor total e itens faturados (`cProd`, `xProd`, `uCom`, `qCom`, `vUnCom`, `vProd`).
* [x] Normalização inteligente e sugestão de correspondência automática entre produtos da nota fiscal e produtos cadastrados no sistema por código interno ou similaridade semântica de descrição.
* [x] Modelos de dados fiscais: `app/models/NotaFiscal.php` (persistência em `notas_fiscais_xml`, verificação contra duplicidade de chave de 44 dígitos, filtros analíticos e métricas fiscais) e `app/models/ItemNotaFiscal.php` (persistência em `itens_nota_fiscal_xml`, memória do histórico de fator multiplicador por fornecedor via `buscarUltimoFatorConversao`).
* [x] Modelo de dados e operações atômicas de estoque em `app/models/Estoque.php`:
  * `darEntradaXml`: entrada transacional por lote com conversão matemática de embalagens/fardos em unidades físicas individuais (`quantidade_convertida = quantidade_comercial * fator_multiplicador`), registro em `estoque_movimentacoes` do tipo `entrada_xml` com vínculo ao ID da NF-e, armazenamento físico blindado do arquivo em `storage/uploads/private/` e memória de conversão para próximas compras.
  * `registrarPerda`: baixa imediata do estoque com movimentação `saida_perda`, validação compulsória de saldo físico disponível, validação estrita dos 4 motivos oficiais padronizados pelo FSD (`avaria`, `vencimento`, `sobra_producao`, `ajuste_contagem`) e registro compulsório de trilha de negócio em `logs_auditoria` com operador, justificativa e IP de origem (RN-15).
  * `listarSaldos`: painel analítico com estoque físico, estoque reservado para pedidos online, estoque disponível para venda imediata, status operacional, flag de alerta de reposição (`estoque_atual <= estoque_minimo`) e métricas consolidadas de inventário e valor monetário em venda.
  * `listarMovimentacoes`: extrato cronológico com suporte a múltiplos filtros (produto, tipo de movimentação, motivo de perda, período de datas e busca textual).
  * `listarPerdas`: listagem analítica e histórico recente de descartes e avarias.
  * `atualizarEstoqueMinimo`: ajuste individual de ponto de reposição por produto.
* [x] Controlador completo em `app/controllers/EstoqueController.php` com 12 actions operacionais e fiscais:
  * `index`: painel de saldos com stat-strip, filtros, alertas e alternador rápido de pausa do produto ("Ativo/Pausado");
  * `movimentacoes`: extrato cronológico auditável de entradas, saídas e perdas;
  * `perdas`: tela de lançamento de baixa de mercadoria com validação em tempo real de saldo físico;
  * `perdasSalvar`: processamento do registro de perda com token CSRF, transação e auditoria;
  * `atualizarEstoqueMinimo`: ajuste via AJAX/POST do ponto de reposição;
  * `importarXml`: formulário para upload de arquivo `.xml` de NF-e;
  * `importarXmlAnalisar`: processamento inicial, extração segura via `XmlParserService`, validação de duplicidade e armazenamento temporário em sessão;
  * `importarXmlProcessar`: conferência final de fatores de conversão, vínculo de produtos, gravação atômica da nota e movimentação de estoque;
  * `importarXmlCancelar`: descarte de importação em andamento e limpeza de arquivos temporários;
  * `notasFiscais`: histórico fiscal completo com stat-strip acumulado e filtros por fornecedor, número e período;
  * `notaFiscalDetalhes`: detalhamento visual dos itens faturados, unidades abastecidas e fatores multiplicadores aplicados;
  * `downloadXml`: download seguro do arquivo XML original a partir de `storage/uploads/private/` com headers de anexo (`Content-Disposition: attachment`).
* [x] Criação de 7 visões corporativas de alta densidade no padrão Anti-Slop (`docs/DESIGN.md`):
  * `app/views/estoque/index.php`: Painel Geral de Saldos Físicos & Inventário;
  * `app/views/estoque/movimentacoes.php`: Extrato Cronológico de Movimentações;
  * `app/views/estoque/perdas.php`: Registro Operacional de Perdas & Descarte;
  * `app/views/estoque/importar_xml.php`: Upload da Nota Fiscal Eletrônica (NF-e);
  * `app/views/estoque/conferir_xml.php`: Conferência de Itens e Fatores de Conversão com recálculo reativo em JS;
  * `app/views/estoque/notas_fiscais.php`: Histórico de Documentos Fiscais Armazenados;
  * `app/views/estoque/nota_fiscal_detalhes.php`: Detalhamento e Auditoria dos Itens da NF-e.
* [x] Roteamento e blindagem RBAC de 12 rotas sob `/estoque*` no Front Controller `index.php`:
  * Perfis `operador` e `administrador` autorizados para consulta de saldos, extrato de movimentações e registro de perdas;
  * Apenas o perfil `administrador` autorizado para importação de XML de NF-e, configuração de estoque mínimo e gestão de notas fiscais;
  * Perfil `responsavel` terminantemente bloqueado com registro em `logs_seguranca`.
* [x] Suíte de testes da Fase 14 em `tests/fase14_test.php` aprovada com 100% de sucesso (45/45 asserções).
* [x] Suíte de testes de rotas web, controllers e RBAC em `tests/estoque_web_test.php` aprovada com 100% de sucesso (53/53 asserções).
* [x] Validação e aprovação de todas as suítes de regressão anteriores:
  * `tests/fase13_test.php` (PDV e Operação de Balcão) — 52/52 asserções (100%);
  * `tests/pdv_modal_test.php` (Modais do PDV e Prevenção do erro querySelector) — 18/18 asserções (100%);
  * `tests/fase12_test.php` (Tickets Térmicos 80mm) — 65/65 asserções (100%);
  * `tests/fase11_test.php` (Corte Operacional e Encomendas) — 72/72 asserções (100%);
  * `tests/caixa_test.php` (Gestão de Caixa de Turno) — 38/38 asserções (100%);
  * `tests/fase10_test.php` (Agendamento Semanal e Travas de Corte) — 71/71 asserções (100%).

---

### [x] Fase 15 — Controle Financeiro e Fechamento de Caixas por Turno
* [x] **Ciclo de Vida das Sessões de Caixa por Turno (FSD Áreas 4, 6 e Módulo 7):**
  * Abertura de sessão com Fundo de Troco inicial em espécie na gaveta;
  * Travas de turno: Matutino (expediente encerra às 11:00) e Vespertino (expediente encerra às 16:00) com detecção automática de atraso de fechamento e alerta visual;
  * Prevenção de duplicidade: bloqueio rigoroso contra abertura simultânea de mais de uma sessão no mesmo turno;
  * Alerta preventivo se o caixa do outro turno permaneceu aberto sem encerramento.
* [x] **Bloqueio Estrito de Operações Financeiras em Espécie:**
  * Bloqueio contra qualquer venda em dinheiro ou recarga presencial caso a sessão do turno não tenha sido formalmente aberta.
* [x] **Recarga Presencial em Dinheiro no Balcão da Cantina (Tela 5.4 do FSD):**
  * Modal corporativo de alta densidade no padrão Anti-Slop integrado à tela de Caixa (`app/views/operacional/caixa.php`);
  * Mecanismo de busca rápida com debounce de 250ms por nome ou CPF do responsável, ou matrícula/nome do aluno dependente;
  * Card com dados consolidados da família: titular, CPF formatado, alunos dependentes matriculados e Saldo Atual da Carteira;
  * Entrada monetária com máscara em reais e botões de atalho rápido (+R$ 20, +R$ 50, +R$ 100, +R$ 200);
  * Crédito financeiro atômico na carteira familiar via `TransacaoCarteira::creditar` (`tipo_transacao = 'recarga_dinheiro'`);
  * Incremento automático e em tempo real do acumulador `total_dinheiro_recargas` na sessão de caixa aberta;
  * Trilha de auditoria compulsória em `logs_auditoria` com ação `recarga_dinheiro_balcao`, ID do operador, justificativa e IP de origem.
* [x] **Emissão de Comprovante Térmico de Recarga em Bobina de 80mm:**
  * Geração de espelho HTML para impressão térmica rápida (`/operacional/caixa/comprovante-recarga/{id}`) com folha de 80mm, `@media print` e logotipo circular oficial em Data-URI;
  * Geração de PDF 1.4 binário puro (`/operacional/caixa/comprovante-recarga/{id}/pdf`) dimensionado estritamente na largura de bobina térmica (226.77 pt) com logotipo oficial circular vetorial desenhado via clipping path (`desenharLogoCircular`), protocolo, titular, dependentes, valor recebido e novo saldo familiar.
* [x] **Conferência Física de Gaveta e Fechamento Assistido:**
  * Tela dedicada de fechamento (`app/views/operacional/fechamento_caixa.php`) e formulário inline na tela de caixa;
  * Apuração do total de dinheiro em espécie esperado na gaveta: `Fundo Inicial + Vendas Dinheiro Balcão + Recargas em Dinheiro`;
  * Confronto dinâmico com o montante contado fisicamente, com cálculo reativo em tempo real de Quebra / Falta ou Sobra de caixa;
  * Campo obrigatório para justificativa operacional de divergências para a gerência;
  * Encerramento formal da sessão com timestamp de fechamento e gravação de `diferenca_quebra_sobra`.
* [x] **Emissão de Espelho Oficial A4 Timbrado de Fechamento de Caixa:**
  * Espelho A4 em HTML (`/operacional/caixa/espelho/{id}`) formatado para impressão;
  * Documento PDF 1.4 binário puro timbrado em A4 (`/operacional/caixa/espelho/{id}/pdf`) com logotipo oficial circular vetorial, discriminação contábil detalhada e linhas formais para assinatura física do operador de caixa e do gerente/coordenação.
* [x] **Extrato Analítico Detalhado da Sessão de Caixa:**
  * Tela de extrato analítico da sessão (`app/views/operacional/caixa_detalhes.php` e `/operacional/caixa/detalhes/{id}`);
  * Discriminação linha a linha de todas as vendas avulsas no balcão com itens e horários;
  * Discriminação de todas as recargas presenciais em dinheiro com dados dos responsáveis e operadores;
  * Totalizadores de entradas digitais em Pix balcão creditadas na conta bancária.
* [x] **Histórico de Caixas com Filtros Multi-critério e Paginação Dinâmica:**
  * Formulário de filtros por turno (`matutino`, `vespertino`), data de início e data de término;
  * Paginação de banco de dados (`LIMIT`/`OFFSET`) respeitando estritamente o valor configurado em `configuracoes_globais.itens_por_pagina` através de `Configuracao::getItensPorPagina()`;
  * Data-grid corporativo com ações rápidas para visualização de extrato analítico, espelho de impressão e download em PDF.
* [x] **Paginação Dinâmica Universal e Calibragem de Alta Densidade (1366x768):**
  * Criação do componente visual unificado `app/views/partials/pagination.php` com contador analítico (*"Mostrando X a Y de Z registros"*), botões de navegação (*"Anterior"*, números com raio dinâmico, *"Próxima"*), botões corporativos neutros sem cores berrantes (`.btn-enterprise.btn-secondary`), tipografia tabular e suporte transparente a filtros `$_GET`;
  * Implementação de paginação real com contadores SQL em Estoque (`/estoque`, `/estoque/movimentacoes`, `/estoque/notas-fiscais`), Caixa (`/operacional/caixa`), Produtos (`/admin/produtos`) e Alunos (`/admin/alunos`);
  * Otimização da tabela do histórico de caixa para caber perfeitamente em telas de laptop e cantina (1366x768) com a barra lateral aberta (largura reduzida de >1250px para ~920px através de cabeçalhos concisos, datas compactadas, `.btn-group.btn-group-sm` de ações e classe `.table-dense` com padding calibrado);
  * Otimização da tela de PDV (`app/views/operacional/pdv.php`) com `flex-wrap` na `stat-strip` e ajuste no grid para prevenir qualquer corte lateral em resoluções de 1366px.
* [x] **Roteamento e Permissões RBAC:**
  * 12 rotas protegidas sob `/operacional/caixa*` no Front Controller `index.php` autorizadas exclusivamente para `ROLE_OPERADOR` e `ROLE_ADMINISTRADOR`.
* [x] **Homologação Automatizada:**
  * Suíte de testes `tests/fase15_test.php` executada e homologada com 100% de sucesso (67/67 asserções aprovadas);
  * Suítes de regressão (Fases 13 e 14) reexecutadas e 100% aprovadas.

---

### [x] Fase 16 — Tratamento de Contestações Bancárias e Mecanismo Pix MED
* [x] **Tratamento de Webhooks de Devolução MED (Bacen / Efí / REST):**
  * `PixService::isPayloadDevolucao` e `PixService::parseWebhookDevolucaoPayload` com suporte inteligente ao padrão BACEN com array `devolucoes` em `pix[0]`, chave aninhada `devolucao` e payloads em formato plano REST;
  * Extração precisa de `txid`, `endToEndId`, `rtrId` (ID da devolução), valor, status, data/hora e justificativa bancária.
* [x] **Débito Atômico e Permissão Excepcional de Saldo Negativo na Carteira:**
  * Implementação de `TransacaoCarteira::processarEstornoMed` com bloqueio pessimista `FOR UPDATE` na carteira do responsável;
  * Execução do débito com tipo contábil `debito_contestacao_med`, permitindo saldo negativo excepcional conforme determinação regulamentar do BACEN (Resolução BCB nº 103);
  * Idempotência estrita baseada no identificador único de devolução (`referencia_id = rtrId`), impedindo qualquer débito duplicado em caso de reenvio de webhooks.
* [x] **Bloqueio Cautelar Compulsório de Agendamentos e Compras (`bloqueado_med = 1`):**
  * Se o saldo resultante da família for menor que zero (`saldoResultante < 0`), a conta é compulsoriamente marcada como `bloqueado_med = 1`;
  * Bloqueio preventivo automático no modelo `TransacaoCarteira::debitar` e nos métodos `agendamento()` e `agendamentoSalvar()` de `PortalController`, impedindo novos agendamentos para todos os dependentes enquanto perdurar o débito;
  * Mensagem clara de orientação e banner informativo de advertência no Portal da Família.
* [x] **Disparo de Mensagens Transacionais Emergenciais via WhatsApp:**
  * `WhatsAppService::sendNotificacaoMed` com notificação urgente da contestação bancária, saldo devedor atual e orientação para regularização junto à administração;
  * `WhatsAppService::sendNotificacaoDesbloqueioMed` confirmando a quitação do débito e liberação imediata da conta familiar;
  * Trilha de contingência e registro seguro em `storage/logs/security.log`.
* [x] **Painel Administrativo Corporativo de Contestações MED (`/admin/contestacoes`):**
  * Interface de alta densidade no padrão Anti-Slop (`app/views/admin/contestacoes.php`) exclusiva para administradores (`ROLE_ADMINISTRADOR`);
  * Stat-strip com 4 métricas em tempo real: Famílias Bloqueadas MED, Saldo Devedor Total, Estornos MED Processados e Contas Regularizadas;
  * Barra de filtros combinados por busca (nome, e-mail, WhatsApp, alunos dependentes) e status (todos, bloqueados, saldo negativo);
  * Tabela data-grid de inadimplentes com titular, relação de dependentes vinculados com turma, saldo devedor destacado em tipografia tabular (`.font-tabular`), status MED e ações administrativas;
  * Tabela de histórico analítico com trilha de auditoria de estornos bancários e baixas de quitação.
* [x] **Lançamento Manual de Contestações e Quitação de Débitos com Desbloqueio:**
  * Modal corporativo `#modalContestacaoManual` para lançamento de estornos com seleção de responsável, valor, protocolo bancário e justificativa com auditoria;
  * Modal corporativo `#modalQuitacaoMed` para baixa de débito com valor pré-preenchido, forma de pagamento, justificativa e opção de desbloqueio automático se o saldo resultante for >= 0;
  * Ação de desbloqueio manual direto com confirmação e justificativa administrativa (`AdminController::desbloquearContaMed`);
  * Registro de auditoria compulsório em `logs_auditoria` e `logs_seguranca`.
* [x] **Emissão de Relatório Oficial A4 em PDF Timbrado (`/admin/contestacoes/pdf`):**
  * `PdfService::gerarRelatorioNegativadosMedPdf` gerando documento PDF 1.4 binário puro timbrado em papel A4 (595.28 x 841.89 pt);
  * Cabeçalho oficial institucional com brasão circular vetorial oficial (`desenharLogoCircular`), identificação da unidade escolar e data de emissão;
  * Resumo executivo com métricas globais e tabela data-grid de famílias inadimplentes com CPF, titular, WhatsApp, dependentes vinculados e montante devedor alinhado à direita.
* [x] **Navegação e Roteamento:**
  * Registro de item "Contestações MED" na barra lateral de navegação (`app/views/layouts/sidebar.php`);
  * Rotas `/webhook/pix/devolucao` e `/webhook/pix/med` registradas no Front Controller `index.php`;
  * Rotas administrativas `/admin/contestacoes*` protegidas estritamente por RBAC para administradores.
* [x] **Homologação Automatizada e Correção de Layout/Modais:**
  * Suíte de testes dedicada `tests/fase16_test.php` executada e aprovada com 100% de sucesso (60/60 asserções);
  * Suítes de regressão (Fases 9, 10, 13, 14 e 15) reexecutadas e 100% aprovadas;
  * Correção de acesso defensivo a colunas (`saldo_atual` e `whatsapp`) no modal de lançamento manual em `app/views/admin/contestacoes.php`, eliminando interrupção de renderização por erro 500;
  * Integração nativa de data-attributes Bootstrap 5 (`data-bs-toggle="modal"`) e funções globais para os modais de contestação e quitação;
  * Estabilização da barra lateral de navegação: remoção de auto-colapso forçado em notebooks/1366px, sidebar expandida e visível por padrão (240px) e botão `.btn-sidebar-toggle` da topbar permanentemente visível;
  * Resolução do corte de fundo da barra lateral ao rolar a página verticalmente: aplicação de `position: fixed; top: 0; bottom: 0; left: 0; height: 100vh;` no desktop, transição suave sincronizada com `.app-main-area` (`margin-left: 240px`), scrollbar fina corporativa no menu e substituição de `overflow-x: hidden` por `overflow-x: clip` no wrapper. Asset version atualizado para `5.7.2`;
  * Implementação do modal corporativo `#modalDesbloqueioMed` com validação de justificativa formal obrigatória, exibição contextual de saldo devedor, disparo opcional de notificação via WhatsApp e correção dos placeholders de auditoria em `logs_auditoria`. Suíte `tests/desbloqueio_med_modal_test.php` criada e homologada (11/11);
  * Implementação de autocomplete assíncrono com sugestões dinâmicas de responsáveis e dependentes (`/admin/contestacoes/sugestoes`), suporte a navegação por teclado (setas/Enter/Escape), botão rápido de limpeza, filtragem instantânea client-side nas linhas da tabela durante a digitação e correção rigorosa dos filtros por status e busca textual no backend (`Responsavel::listarNegativadosMed`). Suíte `tests/contestacoes_busca_sugestoes_test.php` criada e aprovada (27/27);
  * Resolução do truncamento do dropdown de sugestões por overflow da card de busca (`.card-overflow-visible` com `overflow: visible !important;` e `top: calc(100% + 4px)`); ajuste do layout responsivo da barra lateral para o breakpoint universal de 768px (notebooks e desktops), garantindo que ao expandir a barra lateral a parte principal se contraia (`margin-left: 240px; width: calc(100% - 240px);`) sem cobrir o conteúdo, e ao colapsar ela se estique para 100% (`margin-left: 0; width: 100%;`), eliminando gaveta flutuante por hover. Suíte `tests/sidebar_responsive_test.php` criada e aprovada (10/10). Asset version atualizado para `5.7.3`;
  * Correção milimétrica no PDF do Relatório de Negativados MED (`PdfService::gerarRelatorioNegativadosMedPdf`): recalibragem dos offsets do box de métricas superiores (`col2 = $left + 195.0`, `col3 = $left + 375.0`), eliminando o transbordo da frase `Res. BCB no 103 - MED Pix` sobre a borda lateral direita com 38 pt de margem interna segura; ampliação do respiro entre as colunas `ESTORNO` e `SALDO DEVEDOR` (vão de 21 pt); inclusão do símbolo de grau `'°' => 'o'` em `removerAcentos()` e `escapeText()`; e uso de `mb_substr` UTF-8 de 26 caracteres eliminando quebra e corrupção de turmas de dependentes (`Mariana Ribeiro (5o A)`);
* [x] **Auditoria Global ECC, Hardening e Otimização da Base de Código:**
  * Execução dos protocolos das skills do ECC (`production-audit`, `verification-loop`, `click-path-audit` e `error-handling`);
  * Criação do script de auditoria e verificação `tests/verification_audit.php` validando sintaxe em 181 arquivos PHP, proteção `CANTINA_SISTEMA`, integridade de todas as 128 rotas no `Router` e ausência de SQL injection;
  * Criação do script de auditoria comportamental `tests/click_path_audit.php` inspecionando 181 links internos e 51 formulários nas views;
  * Correção de rota inexistente (`/portal/recarga` -> `/portal/carteira`) e alinhamento de botão neutro em `app/views/showcase/portal.php` conforme `docs/DESIGN.md`;
  * Implementação da persistência estruturada de exceções não tratadas em `logs_erros` (Migration 025) no `ErrorHandler::tryLogToDatabase`, mantendo fallback silencioso para `error.log` em disco caso o banco esteja indisponível;
  * Implementação de desbloqueio automático de responsável com restrição MED em `TransacaoCarteira::creditar` quando uma recarga (Pix ou balcão) regulariza o saldo da família para `>= R$ 0,00`, com auditoria e notificação WhatsApp;
  * Correção de testes de regressão em `tests/mask_test.php` e `tests/tickets_web_test.php`;
  * Criação da suíte `tests/enhancements_audit_test.php` (10/10 asserções aprovadas);
  * 100% de aprovação em todas as 39 suítes de testes automatizados do projeto.

---

### [x] Fase 17 — Relatórios Gerenciais, Exportações (A4/CSV), Revisão de Segurança e Entrega
* [x] **Controlador Oficial de Relatórios (`app/controllers/RelatoriosController.php`):**
  * `index()`: Central / Hub de Relatórios Gerenciais com Stat-Strip de indicadores em tempo real (Faturamento Bruto do Mês, Peças Comercializadas, Desconto em Folha RH e Famílias Inadimplentes/MED) e diretório em cards navegáveis;
  * `extratoAluno()`: Extrato analítico do aluno com busca inteligente com autocomplete, filtro por período de datas, banner de identificação e alérgenos, tabela de recargas da família e tabela de consumo individual linha a linha;
  * `extratoAlunoPdf()`: Download do extrato do aluno em PDF A4 timbrado oficial;
  * `extratoAlunoImprimir()`: Espelho HTML limpo para impressão direta rápida (`window.print()`);
  * `buscarAlunosAjax()`: Endpoint JSON assíncrono para autocomplete com nome, matrícula, turma e saldo;
  * `vendasAlimento()`: Relatório analítico de vendas com agrupamento de itens, ticket médio ponderado, filtros combinados (período, turno, categoria e tipo) e classificação Curva ABC (A: até 70%, B: 70-90%, C: 90-100%);
  * `vendasAlimentoPdf()`: Emissão do relatório de vendas e Curva ABC em PDF A4 timbrado com suporte a múltiplas páginas;
  * `descontoFolha()`: Relatório mensal de consumo de professores e colaboradores por competência (mês/ano), stat-strip financeira e tabela com total a descontar;
  * `descontoFolhaCsv()`: Exportação oficial em CSV delimitado por ponto-e-vírgula (`;`), Byte Order Mark UTF-8 (`\xEF\xBB\xBF`) e vírgula decimal para folha de pagamento do RH / Excel;
  * `descontoFolhaPdf()`: Emissão do relatório de desconto em folha em PDF A4 timbrado com campos formais de assinatura/visto da diretoria da cantina e do departamento de RH;
  * `descontoFolhaDetalhesAjax()`: Endpoint JSON assíncrono com detalhamento linha a linha de todas as compras de um colaborador no mês para o modal corporativo;
  * `fechamentoCaixa()`: Demonstrativo consolidado de fechamento de caixa e prestação de contas por turno com apuração de gaveta, dinheiro, Pix balcão e quebras/sobras;
  * `devedores()`: Relatório nominal executivo de contas a receber e inadimplência familiar.
* [x] **Motor de PDF A4 Multi-páginas e Templates Oficiais (`app/services/PdfService.php`):**
  * `montarPdfMultiPaginas`: Construtor nativo PDF 1.4 multi-páginas calculando offsets, tabelas `/XRef`, objetos `/Page` e paginação dinâmica (`Página X de Y`);
  * `gerarExtratoConsumoAlunoPdf`: Layout timbrado A4 com dados da instituição, alérgenos, saldo atual, tabela de recargas e consumo com totalizadores;
  * `gerarEspelhoExtratoConsumoAlunoHtml`: Template HTML responsivo limpo para visualização e impressão imediata em navegadores;
  * `gerarRelatorioVendasAlimentoPdf`: Layout A4 em grade de alta densidade com totalizadores consolidados, filtros aplicados e badges de Curva ABC;
  * `gerarRelatorioDescontoFolhaPdf`: Layout contábil A4 com relação nominal de colaboradores, matrícula funcional, lanches e campos de assinatura formal.
* [x] **Views Corporativas de Alta Densidade (`app/views/relatorios/*`):**
  * `index.php`: Hub oficial de relatórios com Stat-Strip e cartões de acesso rápido;
  * `extrato_aluno.php`: Interface de consulta de aluno com busca interativa com debounce, seleção de período, perfil com alérgenos, tabelas e botões de exportação;
  * `vendas_alimento.php`: Data-grid analítico com filtros avançados, stat-strip, legenda e badges da Curva ABC e totalizadores em `<tfoot>`;
  * `desconto_folha.php`: Interface de prestação de contas com seletor de mês de competência, botões de exportação CSV e PDF, e modal `#modalDetalhesColaborador` para conferência item a item;
  * `fechamento_caixa.php`: Listagem auditada de sessões de caixa por turno com stat-strip e links diretos para espelho A4;
  * `devedores.php`: Painel de monitoramento de inadimplência e bloqueios preventivos MED.
* [x] **Matriz de Permissões RBAC e Navegação:**
  * Atualização da barra lateral (`app/views/layouts/sidebar.php`) incluindo "Extrato do Aluno" no menu Operacional;
  * Registro de 16 rotas no Front Controller `index.php` com RBAC estrito (`ROLE_OPERADOR` e `ROLE_ADMINISTRADOR` para extrato do aluno; `ROLE_ADMINISTRADOR` para relatórios gerenciais e financeiros).
* [x] **Suíte de Testes Automatizados, Auditoria Global e Hotfix de Colunas:**
  * Criação da suíte `tests/fase17_test.php` com 47 asserções aprovadas com 100% de sucesso (PDFs, espelho HTML, CSV UTF-8 BOM, Curva ABC matemática, consultas e RBAC);
  * Correção pontual de colunas em `app/controllers/RelatoriosController.php`:
    * Remoção de referências inexistentes a `status = 'concluida'` na tabela `vendas_balcao` (que não possui coluna `status`);
    * Correção de projeções da tabela `produtos` para `codigo_interno` e `descricao` (e não `codigo` e `nome`);
    * Correção de referência da tabela `pedidos` para `turno_consumo` (e não `turno`);
    * Testes HTTP ponta a ponta com sessão autenticada confirmando retorno HTTP 200 OK sem exceções em todas as rotas e exportações de relatórios.
  * Execução do script de auditoria `tests/verification_audit.php`:
    * Sintaxe PHP válida em 192 arquivos (100%);
    * Proteção `CANTINA_SISTEMA` em 100% dos arquivos internos;
    * 143 rotas no `Router` verificadas e vinculadas a métodos válidos;
    * Prepared Statements estritos em 100% das consultas SQL;
    * 40 de 40 suítes de testes automatizados aprovadas com 100% de sucesso.
* [x] **Refatoração Taste Design & Eliminação de Badges Coloridos (Hub e Telas de Relatórios):**
  * Envolvimento de todas as 6 views de relatórios (`index.php`, `vendas_alimento.php`, `extrato_aluno.php`, `devedores.php`, `desconto_folha.php`, `fechamento_caixa.php`) em contêineres responsivos com contenção equilibrada (`max-width: 1400px; margin: 0 auto;`), eliminando estiramento visual de ponta a ponta em monitores widescreen com a barra lateral recolhida;
  * Ampliação do espaçamento e respiro visual em `assets/css/custom.css` (`.app-page-content` para padding `24px 32px`, `.app-topbar` para `0 32px`, `.app-admin-footer` para `12px 32px` e `.stat-strip .stat-item` para `14px 20px`);
  * Eliminação completa de badges coloridos (vermelho, verde e azul) em todas as telas de relatórios, substituindo-os pelo componente corporativo neutro `.code-tag font-tabular` (fundo cinza `#f1f5f9`, borda `#cbd5e1` e texto `#334155`);
  * Conversão de botões de ação e filtros para o padrão corporativo neutro `.btn.btn-enterprise.btn-secondary`, em conformidade com as diretrizes do `AGENTS.md` e do Design System;
  * Invalidação de cache nos navegadores através da atualização da versão de assets para `5.8.0`.
* [x] **Ajuste de Tipografia, Botões Institucionais Azuis e Espaçamento dos Cards de Relatórios:**
  * Resolução do texto colado às bordas nos cartões do diretório de relatórios (`app/views/relatorios/index.php`): substituição da classe inexistente `p-3.5` por padding explícito e classe `.card-report` (`padding: 22px 24px;`);
  * Aplicação de destaque tipográfico evidente com negrito real nos títulos dos cards (`font-weight: 700 !important; font-size: 16px;`), corrigindo a perda de peso causada pela depreciação do Bootstrap 4 `font-weight-bold` em favor do Bootstrap 5 `fw-bold`;
  * Conversão dos botões de ação dos cards e dos botões primários de exportação para azul royal institucional (`.btn.btn-enterprise.btn-primary`), alinhados à paleta da marca e logotipo do colégio, mantendo todos os badges e chips de status em cinza neutro soberbo (`.code-tag font-tabular`);
  * Aplicação de respiro inferior amplo nos contêineres de relatórios (`pb-5` / 48px) evitando proximidade ou colisão com o rodapé da página;
  * Incremento da versão de cache dos assets para `5.8.5` em `app/core/Controller.php` e `app/views/layouts/admin.php`;
* [x] **Correção Global de Relatórios PDF (Unidade Escolar, Paginação e Totais):**
  * Remoção definitiva do texto `Unidade Escolar Única` / `Unidade Escolar Unica` de todos os cabeçalhos de relatórios PDF e espelhos HTML do sistema (`gerarRelatorioNegativadosMedPdf`, `gerarExtratoConsumoAlunoPdf`, `gerarEspelhoExtratoConsumoAlunoHtml`, `gerarRelatorioVendasAlimentoPdf`);
  * Correção definitiva da numeração de páginas em relatórios multi-páginas através do uso de marcadores neutros `__PAG_NUM__` e `__PAG_TOT__` imunes ao escape de `sprintf` e substituição com suporte a variantes no `PdfService`, eliminando o defeito visual de texto truncado `Pagina %PAGE_NUM% de %PA` e exibindo perfeitamente `Pagina X de Y`;
  * Ajuste de espaçamento visual na linha de totais consolidados no relatório de Vendas por Alimento, com Preço Médio ancorado em $X = 415.0$ e Faturamento Total em $X = 496.0$, garantindo mais de 23 pontos de respiro entre os números e impedindo qualquer colisão;
  * Alinhamento estrito e respiro mínimo de 35 pontos nas colunas do relatório contábil de Desconto em Folha para RH;
* [x] **Harmonização Global de Botões de Ação, Filtros e Controles no Azul Institucional Oficial:**
  * Conversão integral de todos os botões de ação, submissão/filtro, confirmação, cabeçalhos de ação e controles de alternância das telas operacionais, de estoque, administrativas, portal da família e relatórios para a classe primária `.btn.btn-enterprise.btn-primary` e `.btn-outline-primary` (azul royal `#1d4ed8` oficial da marca e do logotipo do Colégio Monteiro Lobato):
    * **Administração:**
      * `app/views/admin/produtos.php`: botão "Gerenciar Categorias", "Filtrar" e "Limpar";
      * `app/views/admin/turmas.php`: botões "Filtrar" e "Limpar";
      * `app/views/admin/alunos.php`: botão "Importação em Lote", "Filtrar" e "&times;" (Limpar);
      * `app/views/admin/categorias.php`: botão de navegação "&larr; Cardápio";
      * `app/views/admin/colaboradores.php`: botões "Buscar" e "Limpar";
      * `app/views/admin/contestacoes.php`: botão de ação "Exportar PDF", "Filtrar Registros", "Limpar" e botão inline de limpar busca rápida;
      * `app/views/admin/importacao_escolar.php`: botões "Baixar Planilha Modelo (.csv)" e "Ver Lista de Alunos";
      * `app/views/admin/index.php`: botões de atalho dos cards executivos ("Acessar Corte", "Imprimir Tickets", "Abrir PDV", "Gerenciar Caixa");
      * `app/views/admin/relatorios.php`: botões de atalho dos relatórios gerenciais ("Painel", "Ver Movimentações", "Inventário");
    * **Estoque:**
      * `app/views/estoque/index.php`: botões "Extrato de Movimentações", "Lançar Perda", "Filtrar" e "&times;" (Limpar);
      * `app/views/estoque/movimentacoes.php`: botões "Lançar Perda", "Ver Saldos Atuais", "Limpar Filtros" e "Filtrar Movimentações";
      * `app/views/estoque/notas_fiscais.php`: botão "Grade de Saldos" e "&times;" (Limpar);
      * `app/views/estoque/nota_fiscal_detalhes.php`: botões "Visualizar XML", "Baixar XML Original", "&larr; Grade de Saldos" e "Copiar Chave";
      * `app/views/estoque/perdas.php`: botões "Histórico Completo de Perdas" e "Grade de Saldos";
      * `app/views/estoque/importar_xml.php`: botões "Ver Notas Importadas" e "Grade de Saldos";
      * `app/views/estoque/conferir_xml.php`: botão de confirmação "Confirmar Entrada de Mercadorias e Abastecer Estoque";
    * **Operacional:**
      * `app/views/operacional/corte.php`: botões "Exportar PDF (A4)", "Imprimir A4", "Conferir Recebimento &rarr;", "Atualizar Painel" e "Copiar Texto" (WhatsApp);
      * `app/views/operacional/recebimento.php`: botões "&larr; Painel de Corte", "Preencher com Valores Esperados" e "Confirmar Recebimento e Dar Entrada";
      * `app/views/operacional/tickets.php`: botões "Imprimir Bobina do Turno (80mm)", "Baixar Lote em PDF" e "Buscar";
      * `app/views/operacional/pdv.php`: seletores de turno "Manhã" e "Tarde", abas de cliente "Anônimo", "Aluno" e "Colaborador", atalhos de topo "Caixa [F7]", "Estorno [F8]", "Sobras [F9]", botão "Conferir Caixa outro turno", botão principal "Concluir Venda (F4)" e botão de impressão "Imprimir Comprovante Térmico (80mm)";
      * `app/views/operacional/caixa.php`: alternador de turno "Matutino" / "Vespertino", botão "Extrato da Sessão", "&larr; Voltar ao PDV", botão "Limpar" e ações dos modais de recarga ("Baixar Comprovante em PDF", "Concluir e Atualizar Caixa", "Confirmar Recarga em Dinheiro");
      * `app/views/operacional/caixa_detalhes.php`: botões "Visualizar Espelho A4", "Baixar PDF A4" e "&larr; Voltar ao Caixa";
      * `app/views/operacional/abertura_caixa.php`: botões "&larr; Voltar à Gestão de Caixa" e "Confirmar Abertura de Caixa";
      * `app/views/operacional/fechamento_caixa.php`: botão "&larr; Voltar à Gestão de Caixa";
    * **Portal da Família:**
      * `app/views/portal/index.php`: botões dos cards "Recarregar Saldo" e "Ver Extrato";
      * `app/views/portal/carteira.php`: botões "Agendar Lanches", "Copiar" (código Pix), "Nova Recarga", "Filtrar" e "&times;" (Limpar);
      * `app/views/portal/meus_pedidos.php`: botões "+ Novo Agendamento", "Extrato Financeiro", "Filtrar" e "&times;" (Limpar);
      * `app/views/portal/perfil.php`: botão "&larr; Voltar ao Início";
      * `app/views/portal/alergias.php`: botão "&larr; Voltar ao Início";
      * `app/views/portal/agendamento.php`: botão "Meus Pedidos", seletores de semana "Semana Corrente" / "Próxima Semana" e botões dos cards de estado vazio/dia não letivo ("Selecionar Outro Dia Letivo", "Ver Outras Datas", "Ver em Meus Pedidos");
    * **Relatórios:**
      * `app/views/relatorios/vendas_alimento.php`: botão "Filtrar";
      * `app/views/relatorios/desconto_folha.php`: botões "Exportar CSV para Folha" e "Carregar Mês";
      * `app/views/relatorios/fechamento_caixa.php`: botões "Operação de Caixa Hoje", "Filtrar" e "Limpar";
      * `app/views/relatorios/devedores.php`: botões "Filtrar" e "Limpar";
      * `app/views/relatorios/extrato_aluno.php`: botões "Imprimir Extrato" e "Filtrar";
  * **Regras de Preservação Mantidas Rigorosamente:**
    * Botões utilitários de linhas de tabelas/listas internas (`<td>...</td>`, ex: "Ver", "Editar", "Excluir", "Perda", "Mín", "Quitar Débito", "Desbloquear", "Reimprimir 2ª Via") foram mantidos intocados no padrão neutro/secundário discreto, atendendo estritamente ao pedido do usuário ("não converta os botões dentro das lista");
    * Botões de cancelamento/fechamento de modais (`data-bs-dismiss="modal"`, "Cancelar", "Fechar", "Voltar") mantidos em padrão neutro;
  * **Eliminação de Duplicidade em Espelhos HTML:**
    * Removida a barra de ações/botões redundante que aparecia no rodapé após as assinaturas no espelho de fechamento de caixa (`/operacional/caixa/espelho/{id}`), centralizando os botões de retorno, download de PDF e impressão exclusivamente na barra de ferramentas do topo;
  * **Correção e Calibração de Espaçamento em Campos de Busca com Ícone Interno (`.search-input-wrapper`):**
    * Criada e calibrada a classe `.search-input-wrapper` em `assets/css/custom.css` com ícone absoluto (`left: 14px`, `pointer-events: none`) e `padding-left: 46px !important` no input (com inline style complementar), garantindo respiro visual amplo e confortável de 18px entre a lupa e o texto digitado no Extrato do Aluno (`/operacional/extrato-aluno`), Devedores/MED, Cardápio/Produtos e PDV;
  * **Desbloqueio de Overflow do Autocomplete Flutuante no Extrato do Aluno:**
    * Adicionada a classe `card-overflow-visible` e `overflow: visible !important;` no card de filtros, card-body e form de `app/views/relatorios/extrato_aluno.php`, eliminando o corte físico do dropdown de sugestões;
    * Posicionado `#autocompleteDropdown` de forma flutuante (`top: calc(100% + 4px); z-index: 1080;`) sobre a página com sombra e bordas arredondadas, exibindo a lista completa de alunos com nome, turma, matrícula e saldo;
    * Adicionada navegação por teclado (`ArrowDown`, `ArrowUp`, `Enter`, `Escape`), feedback de busca imediato e teste automatizado de regressão em `tests/enhancements_audit_test.php`;
  * **Padronização Global de Paginação com 20 Itens por Página no Extrato do Aluno:**
    * Atualizado o componente parcial `app/views/partials/pagination.php` para suportar nome de parâmetro customizado (`$paramNome`, ex: `pagina_recargas`, `pagina_consumo`) e âncora de rolagem direta (`$anchor`, ex: `#secao-recargas`, `#secao-consumo`), preservando 100% dos filtros da query string;
    * Implementada a paginação no controller `RelatoriosController::extratoAluno()` e `obterDadosExtratoAluno()` com fatiamento de 20 itens por página para ambas as seções, mantendo o cálculo consolidado dos totais gerais (R$ total recarregado, R$ total consumido e total de atendimentos) sobre todo o período filtrado;
    * Garantido que as rotas de emissão de PDF A4 timbrado (`extratoAlunoPdf`) e espelho de impressão contínua/A4 (`extratoAlunoImprimir`) recebam `$paginar = false`, preservando a impressão e exportação com a totalidade dos registros;
    * Adicionados os blocos de paginação e badges dinâmicos de contagem total em `app/views/relatorios/extrato_aluno.php`;
    * Criada a suíte de testes automatizados `tests/extrato_aluno_pagination_test.php` com 21 asserções cobrindo integridade estática e funcional;
  * **Correção de Codificação de Caracteres Especiais no PDF do Extrato do Aluno:**
    * Mapeamento expandido em `PdfService::removerAcentos()` para pontuações tipográficas e símbolos (`•`, `—`, `–`, `“`, `”`, `‘`, `’`, `º`, `ª`);
    * Sanitização estrita em `PdfService::escapeText()` para ASCII imprimível (`\x20-\x7E`) com transliteração `iconv`;
    * Padronização de todos os cabeçalhos, rótulos e seções de `gerarExtratoConsumoAlunoPdf()` em ASCII limpo (`BENEFICIARIO:`, `RESPONSAVEL FINANCEIRO:`, `Matricula: ... | ...`, `RECARGAS NO PERIODO`, `CONSUMO NO PERIODO`, `PERIODO CONSULTADO`, `COLEGIO MONTEIRO LOBATO - EXTRATO DE CONSUMO - CONTINUACAO`, `HISTORICO...`, `UNITARIO`, etc.), eliminando 100% dos caracteres corrompidos (*mojibake*);
    * Correção em `gerarComprovanteVendaBalcaoPdf()` substituindo `Sessão Caixa:`, `Matrícula:` e `Venda Balcão` por versões ASCII puras;
  * **Remoção de Botão Inútil 'Voltar' no Espelho de Impressão:**
    * Removido o botão `← Voltar ao Sistema` com `window.history.back()` em `PdfService::gerarEspelhoExtratoConsumoAlunoHtml()`, eliminando um botão inoperante e mantendo exclusivamente a ação de destaque `🖨️ Imprimir Extrato` quando aberto em nova aba (`target="_blank"`);
  * **Otimização de Alta Performance da Visão Prévia de Impressão (Chromium):**
    * Substituição da imagem original em Base64 (65.5 KB) pela miniatura otimizada de 2.3 KB em `PdfService::gerarEspelhoExtratoConsumoAlunoHtml()` (`self::getLogoDataUri(true)`), reduzindo o payload de imagem em > 63 KB;
    * Eliminação de `display: grid` nos blocos `.student-box` e `.stat-strip`, substituindo por Flexbox (`display: flex;`) com `break-inside: avoid; page-break-inside: avoid;`, sanando o bug de paginação do motor Blink;
    * Aplicação de `table-layout: fixed !important;` e `thead { display: table-header-group !important; }` na tabela `.table-relatorio`, em conjunto com `break-inside: avoid !important; page-break-inside: avoid !important;` nas linhas `<tr>`, permitindo cálculo O(1) de largura e paginação instantânea;
    * Despacho assíncrono de `window.print()` via `setTimeout(..., 50)` com feedback no botão ("Preparando..."), liberando o event loop do navegador;
    * Inclusão do botão "📄 Baixar PDF Direto" na barra de ações para download imediato do extrato em PDF A4 oficial;
  * **Padronização Corporativa da Barra de Paginação em Relatórios (FSD & DESIGN.md):**
    * Substituição da paginação simples anterior de `fechamento_caixa.php` pelo componente corporativo unificado `partials/pagination.php`, exibindo contador analítico com numerais tabulares ("Mostrando 1 a 20 de X registros (20 por pág.)"), botão "‹ Anterior" (com desabilitação semântica quando na primeira página), botões numéricos compactos com microinteração tátil, botão "Próxima ›", reticências e salto direto para a última página;
    * Padronização idêntica aplicada em `app/views/relatorios/devedores.php` e `app/views/admin/contestacoes.php`;
    * Defesa contra inconsistências com fallbacks em `pagination.php` para `$pagina` e `$totalHistorico`;
    * Criação da suíte `tests/fechamento_caixa_pagination_test.php` com 10 asserções automatizadas cobrindo a renderização do novo layout;
  * **Implementação de Relatórios Individuais de Desconto em Folha por Professor/Colaborador (FSD & Pedido do Usuário):**
    * Evolução da tela de Desconto em Folha para RH (`/relatorios/desconto-folha`) atendendo ao requisito operacional de individualização de conferência e entrega aos professores e colaboradores;
    * Criação do método `PdfService::obterStreamsPaginasIndividualColaborador()` gerando folhas multipáginas com cabeçalho oficial timbrado, miniatura circular do logotipo, box de identificação do colaborador (matrícula, nome, cargo, foto), Stat-Strip de totais, tabela discriminada de itens (Data/Hora, Turno, Venda #, Produto/Lanche, Qtd, Preço Unitário e Subtotal), linha totalizadora, termo formal de ciência do colaborador e campos de assinatura para o Professor e Visto da Cantina / Diretoria;
    * Criação do método `PdfService::gerarRelatorioDescontoFolhaIndividualPdf()` gerando PDF 1.4 binário puro para cada colaborador com numeração de páginas dinâmica resolvida;
    * Criação do método `PdfService::gerarRelatorioDescontoFolhaIndividualLotePdf()` gerando lote único consolidado contendo as folhas individuais de todos os professores/colaboradores do mês selecionado em páginas segregadas;
    * Criação do método `PdfService::gerarEspelhoDescontoFolhaIndividualHtml()` gerando espelho responsivo limpo para visualização em navegador com barra de ferramentas flutuante, botão de impressão direta `@media print`, botão para download de PDF e regras de estilo corporativas;
    * Implementação dos endpoints e rotas protegidas sob `ROLE_ADMINISTRADOR`:
      * `GET /relatorios/desconto-folha/individual-pdf` (`RelatoriosController::descontoFolhaIndividualPdf`);
      * `GET /relatorios/desconto-folha/individual-imprimir` (`RelatoriosController::descontoFolhaIndividualImprimir`);
      * `GET /relatorios/desconto-folha/lote-pdf` (`RelatoriosController::descontoFolhaLotePdf`);
    * Atualização da view `app/views/relatorios/desconto_folha.php`:
      * Adicionado campo de busca instantânea `#filtroProfessor` com filtragem ao vivo por nome ou matrícula funcional sem recarregar a tela;
      * Adicionado botão de topo "Baixar Todos os Individuais (Lote PDF)";
      * Expansão da coluna de ações da tabela ("Relatório & Ações") com 3 botões dedicados e discretos por colaborador: "Ver Itens" (abre modal AJAX), "PDF Individual" (baixa PDF A4 timbrado) e "Imprimir" (abre espelho HTML em nova aba);
      * Inclusão dos botões "Baixar PDF Individual" e "Imprimir" dentro do rodapé do modal `#modalDetalhesColaborador`;
  * **Implementação de Salgados Fracionados de Salgado Grande (1 Grande = 2 Pequenos para Fornecedor):**
    * Atendimento ao requisito de negócio onde salgados pequenos são comprados e preparados pela cantina cortando um salgado grande ao meio;
    * **Migração 027:** Criada e executada `database/migrations/027_add_fracionado_grande_to_produtos.php` adicionando `fracionado_salgado_grande TINYINT(1) NOT NULL DEFAULT 0` na tabela `produtos`;
    * **Model Produto & AdminController:** Atualizados métodos `criar()` e `atualizar()` em `Produto.php` e `produtosSalvar()` em `AdminController.php` para captura e persistência do campo;
    * **Interface Administrativa de Produtos (`app/views/admin/produtos.php`):**
      * Adicionado switch/checkbox corporativo `#prod_fracionado_grande` com texto explicativo e microcopy contextual ("Fracionar de Salgado Grande para Fornecedor (1 Grande = 2 Pequenos)");
      * Adicionado badge sutil `½ Salgado Grande` na listagem de produtos para conferência visual imediata pelo administrador;
      * Sincronização nos manipuladores JavaScript `abrirModalProduto()` e `editarProduto(prod)`;
    * **Consolidação do Corte do Turno (`app/models/Pedido.php`):**
      * Método `consolidarCorte()` atualizado para identificar produtos marcados com a flag;
      * Se quantidade for 15 pequenos pedidos: divide em 7 salgados grandes (`intdiv(15, 2) = 7`) com sufixo `-G` e descrição semântica ("Grande") com preço unitário proporcional dobrado, e 1 salgado pequeno restante (`15 % 2 = 1`) com sufixo `-P` e descrição semântica ("Pequeno");
      * Se a quantidade for par (ex: 14 pequenos): gera exatamente 7 salgados grandes e 0 pequenos;
      * Se a quantidade for ímpar unitária (ex: 1 pequeno): gera 0 grandes e 1 pequeno;
      * Recálculo exato de `total_pecas` (peças físicas a encomendar) e `total_demanda_unidades` (lanches a servir aos alunos);
    * **Comunicação e Exportações Operacionais:**
      * Formatação de mensagem para WhatsApp (`Pedido::obterTextoWhatsAppCorte`) totalizando peças reais do fornecedor;
      * Geração de PDF A4 timbrado e espelho HTML (`PdfService`) exibindo as linhas discriminadas de Grandes e Pequenos com seus respectivos códigos e quantitativos;
    * **Conferência Física e Baixa de Estoque (`confirmarRecebimentoFornecedor` e `app/views/operacional/recebimento.php`):**
      * Inputs ocultos `fator_conversao` (fator 2 para grande e fator 1 para pequeno) enviados na conferência física;
      * `confirmarRecebimentoFornecedor()` agrupa itens por `produto_id` e multiplica as peças recebidas pelo fator de conversão;
      * `estoque_movimentacoes` registra a entrada física equivalente e a liquidação exata da demanda dos alunos em unidades de consumo;
    * **Testes e Validação:**
      * Criação da suíte `tests/salgados_fracionados_test.php` com 36 asserções aprovadas com 100% de sucesso;
      * Regressão da Fase 11 (`tests/fase11_test.php`) com 72/72 asserções aprovadas;
      * Regressão da Fase 7 (`tests/fase7_test.php`) com 68/68 asserções aprovadas.
  * **Saneamento do Catálogo de Produtos e Pedidos Reais de Teste para Hoje (28/09/2026):**
    * Arquivamento via soft delete de 618 produtos acumulados de baterias de testes (como `Item Teste Bloq`, `Lanche Teste Edição`, múltiplos registros idênticos de Coxinhas e Pães de Queijo), eliminando toda duplicidade e deixando exatamente 1 registro limpo de cada item;
    * Em **Salgados Assados**, preservados exclusivamente o Salgado Grande (`Coxinha de Frango Grande` #252 - R$ 8,00) e seu correspondente pequeno (`Coxinha de Frango pequena` #666 - R$ 4,00 com flag fracionada ativa);
    * Criação de 2 pedidos agendados para a data de hoje (28/09/2026 - Turno Matutino) para os alunos Lucas Alcantara Santos (10 un) e Lucas Silva (5 un), totalizando 15 unidades de lanches pequenos;
    * Validação em tempo real do Corte do Turno matutino de hoje exibindo exclusivamente 7 Salgados Grandes e 1 Salgado Pequeno, totalizando 8 peças a encomendar do fornecedor;
  * **Blindagem e Ocultação Absoluta dos Módulos Administrativos para o Perfil Operador (RBAC na Interface):**
    * Identificada a causa raiz: a barra lateral (`app/views/layouts/sidebar.php`) renderizava o bloco `navSectionAdmin` ("ADMINISTRAÇÃO") e a opção "Entrada XML NF-e" sem condicional de perfil, confiando apenas no bloqueio RBAC do backend ao clicar;
    * Implementada verificação `$isAdmin = ($userRole === 'administrador');` envolvendo a opção "Entrada XML NF-e" em `navSectionEstoque` e a seção completa `navSectionAdmin` em `app/views/layouts/sidebar.php`;
    * Quando o usuário logado possui perfil `operador` (ex.: Maria Atendente / Operador do Caixa), a seção inteira "ADMINISTRAÇÃO" e o link "Entrada XML NF-e" são 100% omitidos do DOM/HTML, exibindo exclusivamente os módulos autorizados: **Operacional** (Corte do Turno, Conferência Fornecedor, Tickets Térmicos, PDV Balcão, Caixa do Turno, Extrato do Aluno) e **Estoque** (Saldos & Pausa, Lançamento de Perdas);
    * Restrita a rota `GET /admin/produtos` no `index.php` exclusivamente a administradores (`ROLE_ADMINISTRADOR`), mantendo o endpoint `POST /admin/produtos/toggle-pausa` para alternâncias de pausa rápida acionadas a partir de `/estoque`;
    * Atualizadas as suítes de testes automatizados `tests/sidebar_visibility_test.php` (14/14 asserções) e `tests/admin_web_test.php` (10/10 asserções), e criada a suíte E2E `tests/operator_ui_sanitization_test.php` com 16/16 asserções aprovadas com 100% de sucesso.
  * Incremento do assetVersion para `5.9.9` em `app/core/Controller.php` e `app/views/layouts/admin.php` para invalidação imediata de cache nos navegadores.
  * **Evolução do Módulo de Calendário Escolar Interativo (`/admin/calendario`):**
    * **Diagnóstico Inicial:** A aba "Calendário Escolar" era estática, exibindo apenas a semana fixa de segunda a sexta como dias letivos sem controles de edição ou navegação;
    * **Navegação Semanal Dinâmica (`CalendarioEscolar::obterDiasSemanaLetiva`):**
      * Suporte ao parâmetro opcional `$dataBase` (formato YYYY-MM-DD), permitindo transitar por qualquer semana do ano civil;
      * Controles de navegação na view: botão `‹ Anterior`, botão neutro `Hoje`, botão `Próxima ›`, e seletor rápido de semanas com datepicker (`?semana=YYYY-MM-DD`);
    * **Gestão de Exceções de Calendário (Feriados, Recessos e Férias):**
      * Métodos `salvarExcecao(string $data, string $tipo, string $descricao, ?int $usuarioId = null)` e `removerExcecao(string $data)` com UPSERT idempotente em `calendario_letivo`;
      * Método `listarExcecoes(?int $ano = null)` e `contarMetricasAno(?int $ano = null)` com agregação de feriados, recessos e suspensões;
      * Tabela anual com badges sóbrios, motivo/descrição, usuário responsável pelo cadastro e ação de exclusão/restauração do dia letivo;
    * **Rotina Atômica de Suspensão Emergencial com Estorno Automático em Lote:**
      * Método `CalendarioEscolar::cancelamentoEmergencial(string $data, string $motivo, int $usuarioId, string $ipOrigem)`;
      * Execução dentro de transação PDO atômica com locks pessimistas:
        1. Localiza todos os pedidos com status `agendado` ou `editado` para a data da suspensão;
        2. Altera os pedidos para `cancelado` e cancela todos os tickets térmicos associados;
        3. Libera o estoque reservado de produtos industrializados;
        4. Realiza o estorno de 100% dos valores pagos para as carteiras digitais dos responsáveis via `TransacaoCarteira::creditar(tipo: 'estorno_cancelamento')`;
        5. Cadastra a data em `calendario_letivo` como `cancelado_emergencial`;
        6. Grava trilha de auditoria imutável em `logs_auditoria` com detalhes do cancelamento em lote;
    * **Integração Automática com o Portal da Família (`/portal/agendamento`):**
      * O método `CalendarioEscolar::isDiaLetivo($data)` retorna `false` para qualquer data marcada como feriado, recesso ou suspensão emergencial;
      * O Portal da Família bloqueia imediatamente a seleção de lanches e agendamento para essas datas de forma nativa e automática;
    * **Interface Alinhada ao Design System Anti-Slop:**
      * Stat-Strip institucional no topo com 4 cartões de indicadores (Dias Letivos Semana, Feriados Ano, Recessos Escolares, Suspensões Ativas);
      * Tabela da semana com cards limpos, badges sóbrios (`● Dia Letivo Regular`, `● Feriado`, `● Recesso`, `● Suspensão Emergencial`) e botão de ação rápida por dia;
      * Modais Bootstrap 5 nativos e responsivos: `#modalExcecao` (para feriado/recesso) e `#modalEmergencial` (com alerta de cancelamento e estorno em lote);
    * **Testes e Validação:**
      * Criação da suíte `tests/calendario_escolar_test.php` com 31 asserções aprovadas com 100% de sucesso cobrindo navegação, persistência, métricas, remoção, cancelamento emergencial em lote com estorno e renderização da view;
      * Regressão da sanitização da UI do operador (`tests/operator_ui_sanitization_test.php`) com 16/16 asserções aprovadas;
      * Regressão da Fase 10 (`tests/fase10_test.php`) com 71/71 asserções aprovadas.

---

### [x] Fase 18 — Carga e Saneamento de Dados Oficiais da Escola (Matrículas Reais)
* [x] **Script de Extração e Parsing Oficial (`database/parse_matriculas.py`):**
  * Extração e parsing completo do documento oficial `docs/alterações sistema guideline/Matriculas.pdf` (23 páginas);
  * Identificação de todas as 19 turmas escolares oficiais por turno (67 alunos matutinos e 165 alunos vespertinos);
  * Reconhecimento exato de turmas especiais e núcleos inclusivos (ex.: `Núcleo de Apoio Infantil A - MAT`);
  * Agrupamento de responsáveis financeiros por CPF, tratando casos de múltiplos dependentes com carteira compartilhada;
  * Geração do arquivo estruturado `database/matriculas_reais.json` com integridade 100% validada.
* [x] **Seeder Idempotente de Alta Confiabilidade (`database/seed_matriculas_reais.php`):**
  * Inserção/atualização idempotente usando transações PDO;
  * Sincronização de 19 turmas escolares oficiais com séries, nomes de turma e turnos padronizados;
  * Sincronização de 195 responsáveis financeiros únicos (197 agrupamentos), garantindo unicidade de CPF (11 dígitos), e-mail de contingência e senha temporária segura;
  * Sincronização de 232 alunos reais com matrículas oficiais únicas de 8 dígitos, vínculos relacionais completos e zero órfãos;
  * Reconciliação harmônica de turmas e alunos legados preservando suítes de testes anteriores;
  * Preservação integral e intocada dos operadores, administradores e produtos existentes da cantina.
* [x] **Evolução de Models do Sistema:**
  * `App\Models\Turma`: criação de métodos `localizarOuCriar` e `buscarPorNomeETurno`;
  * `App\Models\Responsavel`: criação de métodos `localizarOuCriarPorCpf` e alias `buscarPorCpf`;
  * `App\Models\Aluno`: criação de métodos `localizarOuCriarPorMatricula` e `buscarPorMatricula`;
  * `App\Models\Usuario`: criação do método `listarTodos`.
* [x] **Testes Automatizados e Auditoria Global:**
  * Criação da suíte oficial `tests/fase18_test.php` com 44 asserções executadas e 100% aprovadas;
  * Execução da auditoria global de verificação (`tests/verification_audit.php`): 47/47 suítes aprovadas com 100% de sucesso.

---

### [x] Fase 19 — Módulo Completo (CRUD) de Estorno de Vendas e Invalidação
* [x] **Migration 028 (`database/migrations/028_add_estorno_fields_to_vendas_balcao.php`):**
  * Adição das colunas `status` ENUM('concluida', 'estornada'), `estornado_em`, `estornado_por` (FK para `usuarios`) e `motivo_estorno` na tabela `vendas_balcao`;
  * Expansão do ENUM `status` de `pedidos` para incluir `'estornado'`, e adição das colunas `estornado_em`, `estornado_por` e `motivo_estorno`;
  * Expansão do ENUM `tipo_movimentacao` de `estoque_movimentacoes` para incluir `'entrada_estorno'`.
* [x] **Modelos de Dados Atualizados:**
  * `app/models/VendaBalcao.php`: métodos `listarParaEstorno(array $filtros)` e `estornarVenda(int $vendaId, int $operadorId, string $motivo, string $ipOrigem)` com transação atômica PDO, devolução física de estoque via `entrada_estorno`, ajuste da gaveta do caixa corrente e auditoria imutável;
  * `app/models/Pedido.php`: métodos `listarParaEstorno(array $filtros)` e `estornarPedido(int $pedidoId, int $operadorId, string $motivo, string $ipOrigem)` com reembolso integral na carteira familiar (`TransacaoCarteira::creditar`), cancelamento de tickets térmicos associados e liberação de reservas;
  * `app/models/Aluno.php`: método `listarParaSelecao()` para dropdowns operacionais rápidos;
  * `app/models/Colaborador.php`: método `listarParaSelecao()` para dropdowns operacionais rápidos.
* [x] **Controlador (`app/controllers/EstornoVendasController.php`):**
  * Ação `index`: processamento de filtros (Venda avulsa Sim/Não, Filtrar por Aluno/Colaborador, Pessoa, Período De/Até e Motivo) e renderização da tela;
  * Ação `detalhesAjax`: endpoint JSON assíncrono para exibição dos produtos e histórico da venda no modal informativo;
  * Ação `gravar`: validação de CSRF, motivo obrigatório (mínimo 5 caracteres), execução de estornos em lote e feedback tátil corporativo.
* [x] **View Operacional (`app/views/operacional/estorno_vendas.php`):**
  * Layout no padrão visual corporativo do sistema com botões no padrão azul primário (`btn-primary` e `btn-outline-primary`);
  * Ações de cabeçalho: botões `✕ Cancelar` e `💾 Gravar`;
  * Barra de digitação inteligente com autocomplete instantâneo para Alunos e Colaboradores (dispensa rolagem em listas extensas de pessoas);
  * Card de filtros com toggles segmentados de Venda Avulsa (Sim / Não) e Aluno / Colaborador;
  * Tabela operacional de alta densidade com cabeçalho azul cobalto (`#2563eb`), checkbox mestre de seleção múltipla, tipografia tabular nos valores (`.font-tabular`), colunas normalizadas de data/hora para Balcão e Encomendas Online e botão informativo `(i)`;
  * Modal de detalhes assíncrono com suporte nativo a Vendas Balcão e Pedidos Online (com fallback defensivo de identificador e exibição discriminada de itens e vínculo de turma/responsável);
  * Modal de confirmação pré-estorno com resumo financeiro e validação de justificativa obrigatória.
* [x] **Navegação e Roteamento:**
  * Rotas `/operacional/estornos`, `/operacional/estornos/detalhes` e `/operacional/estornos/gravar` registradas em `index.php` protegidas por RBAC (`ROLE_OPERADOR` e `ROLE_ADMINISTRADOR`);
  * Link oficial "Estorno de Vendas" adicionado na sidebar operacional (`app/views/layouts/sidebar.php`).
* [x] **Testes Automatizados e Auditoria Global:**
  * Criação da suíte oficial `tests/fase19_test.php` com 34 asserções executadas e 100% aprovadas;
  * Execução da auditoria global de verificação (`tests/verification_audit.php`): 48/48 suítes aprovadas com 100% de sucesso;
  * **Purga Definitiva de Registros Falsos e Blindagem de Testes:** Criação do script `database/purgar_fakes_e_semear_reais.php` eliminando todos os alunos/responsáveis/pedidos residuais de teste e gerando encomendas online e vendas balcão reais exclusivamente com os 232 alunos oficiais de `Matriculas.pdf`; adição de limpezas defensivas automáticas em `tests/fase13_test.php`, `tests/pedido_editar_web_test.php` e `tests/calendario_escolar_test.php` para impedir que novas execuções de testes voltem a poluir o banco de dados.

---

### [x] Fase 20 — Nova Arquitetura de PDF (HTML+CSS+Gotenberg) & Migração Completa de Relatórios + Fechamento de Caixa Oficial
* [x] **Infraestrutura Gotenberg & Fallbacks Robustos:**
  * Adicionado o contêiner `gotenberg:8` no `docker-compose.yml` (porta 3000:3000) com Chromium headless integrado;
  * Chaves de configuração adicionadas em `config/config.example.php` e `config/config.php` (`pdf.driver => 'gotenberg'`, `pdf.gotenberg_url => 'http://gotenberg:3000'`);
  * Refatoração completa de `app/services/PdfService.php` reduzindo de 5.751 linhas para ~925 linhas limpas, desacoplando o desenho do PDF através de views HTML + CSS compiladas e convertidas via API HTTP multipart do Gotenberg (`/forms/chromium/convert/html`);
  * Motor de contingência nativo e estruturado (`montarPdfEstruturado` e `montarPdfMultiPaginas`) garantindo geração de binários PDF válidos mesmo caso o serviço externo de renderização esteja indisponível;
  * Isolamento de escopo no `renderView()` com parâmetro protegido `$_viewVars` evitando colisão de variáveis em templates.
* [x] **Espelho Oficial A4 de Fechamento de Caixa:**
  * Implementada a view oficial `app/views/relatorios/fechamento_caixa_pdf.php` alinhada aos modelos reais `28 setembro matutino.pdf` e `28 setembro vespertino.pdf`;
  * Exibição das 4 seções contábeis oficiais:
    1. **Duplicatas:** Relação nominal de vendas faturadas em duplicata com parcelamento e vencimentos;
    2. **Vendas Cantina Web & Vendas Presenciais no Balcão:** Segregação e destaque analítico entre *Vendas Cantina Web (Online)* e *Vendas Presenciais no Balcão*, com funcionários/colaboradores unificados;
    3. **Recebimento em Pix:** Registros discriminados de recargas e pagamentos via Pix com valor líquido apurado;
    4. **Resumo do Caixa:** Consolidação com as 4 colunas mestre: Fundo de Troco Inicial, Entradas, Saídas e Saldo Final em Dinheiro na Gaveta;
  * Identificador de controle `#ID` da sessão, cabeçalho institucional com logotipo do colégio e área de assinaturas do Operador de Caixa e Gerente da Cantina;
  * Modelo `app/models/SessaoCaixa.php` enriquecido com o método `obterDadosFechamentoOficial()`.
* [x] **Migração de Relatórios e Cupons Térmicos para Views HTML:**
  * `app/views/relatorios/corte_pdf.php`: Relatório A4 do Corte do Turno com tipografia tabular (`.font-tabular`), discriminação de salgados grandes vs pequenos (`PEÇAS`) e agrupamentos por turno;
  * `app/views/tickets/ticket_80mm.php`: Bobina térmica de 80mm com contêiner `.receipt-roll`, botão de impressão direta, destaque `[ATENÇÃO: ...]` e separador visual de corte `✂ - - - - - - - - - - - - - - - - - - - -`;
  * `app/views/tickets/cupom_pdv_80mm.php`: Comprovante de venda balcão em bobina contínua 80mm com `Comprovante de Venda #ID` e vínculo do estudante;
  * `app/views/relatorios/recarga_dinheiro_pdf.php`: Comprovante térmico de recarga em dinheiro com título institucional `COMPROVANTE DE RECARGA — Carteira Familiar`;
  * `app/views/relatorios/desconto_folha_pdf.php`, `desconto_folha_individual_pdf.php`, `med_negativados_pdf.php`, `vendas_alimento_pdf.php`, `extrato_aluno_pdf.php`: Todos migrados e compatíveis com a nova arquitetura.
* [x] **Aprimoramentos de Caixa Operacional e Recargas Presenciais (Balcão):**
  * Botão de ação rápida `Emitir` no topo da tela `/operacional/caixa` evoluído para dropdown com opções claras: "Visualizar / Imprimir (A4)" (espelho HTML com `window.print`) e "Baixar em PDF (A4)" (download direto de PDF A4 timbrado);
  * Botão de recarga atualizado para `+ Recarga`, abrindo modal flexível com seleção entre **Dinheiro Físico** (espécie somada à gaveta do caixa) e **Pix no Balcão** (transferência/chave confirmada pelo operador);
  * Backend (`SessaoCaixa::registrarRecargaBalcao` e `CaixaController::recargaDinheiro`) parametrizado para registrar créditos atômicos com os tipos oficiais (`recarga_dinheiro` ou `recarga_pix`), incrementando os totais de sessão respectivos (`total_dinheiro_recargas` ou `total_pix_balcao`) e gerando comprovante térmico personalizado em bobina 80mm;
  * Remoção do painel e tabela de histórico de sessões anteriores da tela operacional (`/operacional/caixa`), preservando a segregação de funções e restringindo a listagem histórica aos relatórios gerenciais/administrativos;
  * Testes automatizados `tests/caixa_test.php` (59 asserções) e `tests/recarga_dinheiro_post_test.php` (22 asserções) 100% aprovados.
* [x] **Retrocompatibilidade e Homologação Global:**
  * Preservação de todos os métodos legados em `PdfService.php` (`gerarRelatorioCorte`, `gerarTicket80mm`, `gerarCupomPDV80mm`, `gerarRelatorioDescontoFolha`, etc.) como wrappers sem quebra de contrato;
  * Criação da suíte oficial `tests/fase20_test.php` com 71 asserções executadas e 100% aprovadas;
  * Execução da auditoria global de verificação (`tests/verification_audit.php`): **49 de 49 suítes automatizadas aprovadas com 100% de sucesso**.

---

### [x] Fase 21 — Painel de Filtros Avançados e Relatório Oficial de Vendas por Período / Alimento
* [x] **Interface e Filtros Dinâmicos Estilo Escolar Manager:**
  * View `app/views/relatorios/vendas_filtros.php` implementada com todas as opções e toggles Sim/Não conforme `docs/alterações sistema guideline/Filtros de vendas.pdf`:
    * Toggle `agrupar_alimento` (Sim/Não) e ordenação por Mais Vendidos / Menos Vendidos;
    * Toggle `incluir_estornos` (Sim/Não) com tratamento analítico no faturamento líquido e identificação visual de itens estornados;
    * Toggle `agrupar_periodo` (Sim/Não) e `agrupar_tipo_pessoa` (Sim/Não);
    * Toggles de detalhamento: `emitir_observacao`, `emitir_forma_pagamento`, `emitir_horario`, `emitir_vendas_alimento`, `emitir_vendas_aluno`, `agrupar_vendas_aluno`, `agrupar_serie_turma`, `quebrar_pagina_turma` e ordenações por consumo do aluno;
    * Abas funcionais no topo ("Filtro & Parâmetros" e "Opções de Agrupamento");
    * Botões rápidos de período: "Hoje", "Ontem", "Este Mês" e "Mês Anterior";
    * Dropdown corporativo "Emitir" com opções "Visualizar / Imprimir (A4)", "Baixar em PDF (A4)" e "Exportar Planilha (CSV)".
* [x] **Motor de Agregação e Processamento no Backend:**
  * Métodos `vendasFiltros()`, `vendasFiltrosPdf()`, `vendasFiltrosImprimir()`, `vendasFiltrosCsv()`, `vendasAlimentoCsv()` e `obterDadosVendasAvancadas()` implementados no `app/controllers/RelatoriosController.php`;
  * Unificação de dados transacionais de pedidos agendados/entregues (`pedidos` + `itens_pedido`) e vendas avulsas de balcão (`vendas_balcao` + `itens_venda_balcao`);
  * Agrupamento diário com data formatada `dd/mm/aaaa`, consolidação de subtotais diários (`total_dia` / `subtotal`) e quantidade diária;
  * Classificação automática por Curva ABC (classes A, B e C) com base no faturamento acumulado e participação percentual;
  * Segregação por tipo de pessoa (Aluno, Funcionário, Consumidor Avulso) e consolidação nominal por aluno.
* [x] **Espelho A4 Oficial e Impressão Timbrada:**
  * View `app/views/relatorios/vendas_alimento_pdf.php` atualizada para espelhar fielmente o layout de `docs/alterações sistema guideline/relatorio de vendas por período.pdf`:
    * Cabeçalho escolar oficial com `COLÉGIO MONTEIRO LOBATO`, data/hora de emissão e `PERÍODO ENTRE DATAS : dd/mm/aaaa - dd/mm/aaaa`;
    * Tabela com colunas `Data`, `Alimento`, `Quantidade`, `Valor Unitário` e `Valor Total`;
    * Linhas divisórias de consolidação com `Total do dia : dd/mm/aaaa :` e `Total do período :`;
    * Simulação visual de folha A4 em tela (`max-width: 200mm; background: #ffffff; padding: 12mm 15mm; margin: 0 auto; box-shadow: ...`) sobre fundo cinza neutro;
    * Rodapé institucional limpo e autêntico: `Colégio Monteiro Lobato • Sistema Cantina Web` com numeração de página, sem referências a softwares terceiros nem tokens residuais;
    * Barra superior de controle com atalhos de `Voltar aos Filtros`, `Imprimir Documento` e `Fechar Janela`.
* [x] **Exportação para Planilha CSV:**
  * Suporte a exportação nativa em CSV com UTF-8 BOM (`\xEF\xBB\xBF`) e delimitador `;`, compatível com Microsoft Excel;
  * Cabeçalho padronizado e linha de consolidação geral no rodapé (`TOTAL DO PERÍODO`).
* [x] **Roteamento e Testes Automatizados:**
  * 5 novas rotas registradas em `index.php` protegidas por RBAC (`ROLE_ADMINISTRADOR`);
  * Suíte oficial `tests/fase21_test.php` expandida com **95 de 95 asserções aprovadas com 100% de sucesso**.

---

### [x] Fase 22 — Extrato Analítico de Consumo do Aluno (Filtros, PDF A4 e Portal da Família)
* [x] **Painel de Filtros e Opções de Leiaute:**
  * View operacional `app/views/relatorios/extrato_aluno.php` simplificada e limpa com o padrão corporativo Anti-Slop de alta densidade:
    * Formulário direto de pesquisa sem abas ou alternadores visuais ("Filtros/Leiaute" e toggles Sim/Não removidos a pedido);
    * Autocomplete flutuante de alunos por nome ou matrícula com requisições assíncronas via `/relatorios/buscar-alunos-ajax`;
    * Filtro opcional por turma escolar;
    * Atalhos rápidos de período ("Hoje", "Esta Semana", "Este Mês", "Mês Anterior");
    * Menu dropdown corporativo "Emitir" com opções para "Visualizar / Imprimir (A4)", "Baixar em PDF (A4)" e "Exportar Planilha (CSV)";
    * Card exclusivo e destacado na Central de Relatórios Gerenciais (`/relatorios`) apontando para `/relatorios/extrato-aluno`, com destaque do menu "Relatórios Gerenciais" na barra lateral e remoção do link da seção operacional.
* [x] **Motor Contábil de Saldo Progressivo no Backend:**
  * Método `obterDadosExtratoAluno()` em `app/controllers/RelatoriosController.php` refatorado e enriquecido:
    * Apuração precisa do saldo inicial anterior à data inicial com base no histórico de transações da carteira do responsável;
    * Unificação cronológica crescente (`ORDER BY data_consumo ASC, created_at ASC`) de pedidos online (`itens_pedido`) e vendas do balcão PDV (`itens_venda_balcao`) individualizados por produto, mais créditos e recargas Pix/dinheiro (`transacoes_carteira`);
    * Cálculo progressivo exato do saldo contábil linha a linha (`saldo_resultante = saldo_anterior + credito - debito_saldo`);
    * Tratamento de compras no balcão em dinheiro ou pix avulso sem débito indevido do saldo da carteira da família;
    * Apuração de total gasto no período, total de créditos/recargas e saldo final em conta.
* [x] **Espelho HTML e PDF A4 Timbrado Oficial:**
  * View oficial `app/views/relatorios/extrato_aluno_pdf.php` reproduzindo com fidelidade milimétrica o documento de referência `Relatório Extrato Consumo Aluno.pdf`:
    * Cabeçalho escolar com razão social `COLÉGIO MONTEIRO LOBATO`, data/hora de emissão e `PERÍODO ENTRE DATAS : dd/mm/aaaa - dd/mm/aaaa`;
    * Bloco de identificação do estudante em 4 colunas: Matrícula, Aluno(a), Série / Turma e Saldo Atual;
    * Linha oficial de cabeçalho da tabela com `Saldo inicial`;
    * Tabela analítica oficial com 7 colunas: `Data`, `Descrição`, `Qtd.`, `V. Unitário`, `V. Total`, `Forma Pgto.` e `Saldo`;
    * Rodapé da tabela com `Total gasto no período` e `Saldo Final`;
    * Suporte ao modo sintético quando `apenas_saldo` for solicitado (card com resumo financeiro e campos para assinatura);
    * Simulação de folha A4 em tela com botões de controle (`Voltar aos Filtros`, `Imprimir Documento`, `Fechar Janela`) protegidos com classe `.no-print`.
* [x] **Portal da Família e Proteção Estrita de Titularidade LGPD:**
  * View dedicada `app/views/portal/extrato.php` implementada com design sóbrio e tipografia tabular;
  * Seletor intuitivo de filhos/dependentes com badge da série/turma;
  * Botões de ação rápida para "Baixar Extrato Oficial (PDF)" e "Visualizar / Imprimir (A4)";
  * Stat-strip com os 4 indicadores contábeis: Saldo Inicial do Período, Total Recarregado, Total Gasto no Período e Saldo Final Resultante;
  * Implementação de `alunoPertence()` no `PortalController.php` validando se o aluno requisitado pertence aos dependentes do responsável logado em todas as ações (`extrato()`, `extratoPdf()` e `extratoImprimir()`), bloqueando qualquer tentativa de visualização cruzada não autorizada.
* [x] **Exportação para Planilha CSV:**
  * Action `extratoAlunoCsv()` em `RelatoriosController.php` gerando planilha com BOM UTF-8 (`\xEF\xBB\xBF`) e delimitador `;`, garantindo legibilidade nativa no Microsoft Excel e compatibilidade com ferramentas de análise.
* [x] **Roteamento, Navegação e Testes Automatizados:**
  * Rotas `/portal/extrato`, `/portal/extrato/pdf` e `/portal/extrato/imprimir` registradas em `index.php` protegidas por RBAC (`ROLE_RESPONSAVEL`);
  * Rotas `/operacional/extrato-aluno/csv` e `/relatorios/extrato-aluno/csv` registradas em `index.php` para operadores e administradores;
  * Link "Extrato do Aluno" adicionado na barra de navegação e menu do usuário em `app/views/layouts/portal.php`;
  * Botão de atalho rápido adicionado na tela da Carteira Digital Familiar (`app/views/portal/carteira.php`);
  * Criação da suíte oficial `tests/fase22_test.php` com **80 de 80 asserções aprovadas com 100% de sucesso**;
  * Regressão da Fase 21 executada com sucesso (**95 de 95 asserções aprovadas**).

---

### [x] Fase 23 — Relatório Gerencial de Movimentações de Estoque (Retrato e Paisagem)
* [x] **Painel de Opções de Leiaute e Filtros (`app/views/relatorios/estoque_filtros.php`):**
  * Título oficial: `Emissão de Movimentações de Estoque`;
  * Abas funcionais no topo: `Filtro` e `Leiaute` conforme o modelo do sistema escolar de referência em `docs/alterações sistema guideline/filtro movimentação estoque.pdf`;
  * Aba `Filtro`:
    * Seleção de período entre datas (Data Inicial e Data Final) com botões de atalho rápido ("Hoje", "Ontem", "Esta Semana", "Este Mês", "Mês Anterior");
    * Filtro por Grupo de Produtos / Categoria;
    * Filtro por Produto Específico com busca dinâmica reativa associada à categoria;
    * Filtro por Tipo de Movimentação (Todas, Entradas por Fornecedor/XML, Saídas por Venda Balcão, Saídas por Encomenda Cantina Web, Baixas por Perda, Reintegrações por Estorno);
    * Filtro por Motivo de Perda (Avaria/Descarte, Vencimento, Sobra de Produção, Ajuste de Contagem);
    * Centro de Custo fixo e informativo: `Cantina Geral` (Unidade Escolar Monteiro Lobato);
  * Aba `Leiaute`:
    * `Formato do leiaute`: botões segmentados corporativos `Paisagem` / `Retrato` com classe `.btn-escolar-segment`;
    * `Agrupamento por centro de custo`: botões `Mostrar` / `Ocultar` (inativo em 'Ocultar', centro único 'Cantina Geral');
    * `Agrupamento por grupo de produtos`: botões `Mostrar` / `Ocultar` para agrupamento por categoria com subtotais;
    * `Agrupamento por produto`: botões `Mostrar` / `Ocultar` para consolidação analítica item a item;
    * `Quebra de página`: botões `Mostrar` / `Ocultar` para inserção de quebra física de página A4 antes de cada grupo;
  * Barra de ferramentas de emissão com dropdown oficial `Emitir`:
    * `Visualizar / Imprimir (A4)`: abertura de espelho HTML oficial para impressão via browser;
    * `Baixar em PDF (A4)`: download do relatório oficial em PDF binário compilado pelo Gotenberg (Chromium);
    * `Exportar Planilha (CSV)`: exportação de dados analíticos para Microsoft Excel.
* [x] **Motor de Agregação e Processamento no Backend (`RelatoriosController.php`):**
  * Implementação dos métodos `estoqueFiltros()`, `estoqueMovimentacoes()`, `estoqueMovimentacoesPdf()`, `estoqueMovimentacoesImprimir()`, `estoqueMovimentacoesCsv()` e `obterDadosMovimentacoesEstoqueAvancadas()`;
  * Tratamento de ordenação dinâmico conforme o agrupamento ativo (por ordem de categoria, descrição do produto ou cronológico geral);
  * Classificação automática entre Entradas (`entrada_fornecedor`, `entrada_xml`, `aproveitamento_sobra`, `entrada_estorno`) e Saídas (`saida_venda_avulsa`, `saida_encomenda`, `saida_perda`);
  * Apuração consolidada de total de entradas, total de saídas, total de perdas e balanço líquido do período;
  * Estruturação de arrays agrupados `grupos_categoria` e `grupos_produto` com subtotais de entradas, saídas e variação de saldo.
* [x] **Espelho A4 Oficial e Emissão de PDF (`app/views/relatorios/estoque_movimentacoes_pdf.php`):**
  * Suporte milimétrico às duas orientações CSS:
    * **Paisagem (Landscape):** `@page { size: A4 landscape; margin: 8mm 10mm; }`, `.sheet-container { width: 280mm; min-height: 195mm; }`, com coluna de Centro de Custo inclusa;
    * **Retrato (Portrait):** `@page { size: A4 portrait; margin: 8mm 10mm; }`, `.sheet-container { width: 200mm; min-height: 280mm; }`;
  * Cabeçalho escolar oficial com logotipo circular oficial do Colégio Monteiro Lobato em base64 Data-URI, razão social, emissão e centro de custo;
  * Faixa de parâmetros contendo período, grupo de produtos, produto e formato selecionado;
  * Suporte completo a 3 cenários de exibição:
    1. Agrupado por Grupo/Categoria com banners azuis corporativos e subtotais;
    2. Agrupado por Produto com código, categoria e balanço específico do item;
    3. Cronológico geral com todas as colunas alinhadas;
  * Quebras de página físicas e lógicas (`.page-break { page-break-before: always; break-before: page; }`);
  * Caixa consolidada de fechamento no rodapé com 4 indicadores: Total Entradas, Saídas por Vendas, Baixas por Perdas e Balanço Líquido do Período;
  * Barra de controle superior `.no-print` (`Voltar aos Filtros`, `Imprimir Documento`, `Fechar Janela` inteligente).
* [x] **Ajuste de Infraestrutura em `app/services/PdfService.php`:**
  * Adicionado suporte ao parâmetro `'landscape'` no envio multipart ao Gotenberg 8 (`/forms/chromium/convert/html`), garantindo que o Chromium renderize perfeitamente documentos A4 horizontais.
* [x] **Navegação e Roteamento:**
  * 5 novas rotas registradas em `index.php` protegidas por RBAC (`ROLE_ADMINISTRADOR` e `ROLE_OPERADOR`): `/relatorios/estoque-filtros`, `/relatorios/estoque-movimentacoes`, `/relatorios/estoque-movimentacoes/pdf`, `/relatorios/estoque-movimentacoes/imprimir`, `/relatorios/estoque-movimentacoes/csv`;
  * Adicionado Card Oficial "Movimentações de Estoque" no Hub da Central de Relatórios (`app/views/relatorios/index.php`);
  * Adicionado link "Movimentações" na seção "Estoque" do menu lateral (`app/views/layouts/sidebar.php`).
* [x] **Refinamento de UX & Padronização de Nomenclatura (Layout):**
  * Substituição integral da grafia aportuguesada "Leiaute" pela grafia padrão "Layout" na aba de opções, campos, títulos, cards e descrições do sistema;
  * Aba no painel de emissão atualizada para `Layout` com id `tab-layout-btn`;
  * Rótulo do campo atualizado para `Formato do layout`;
  * Card de Movimentações de Estoque no Hub atualizado para `Filtros & Layout`;
  * Compatibilidade retroativa dupla preservada no backend (`RelatoriosController.php`) e na view para os parâmetros `formato_layout` e `formato_leiaute`.
* [x] **Correção de Falha em Emissão e Eliminação de Botões Duplicados:**
  * Correção do erro fatal 500 (`Call to undefined method App\Controllers\RelatoriosController::getBaseUrl()`) através da implementação do método `getBaseUrl()` na classe base `App\Core\Controller` e no `RelatoriosController`;
  * Eliminação do botão dropdown repetido "Emitir" no topo da tela, mantendo apenas a navegação para o Hub de Relatórios;
  * Implementação clara e direta do trio oficial de saída no rodapé do formulário: `Visualizar / Imprimir (A4)` (`btnEmitirImprimir`), `Baixar em PDF (A4)` (`btnEmitirPdf`) e `Exportar Planilha (CSV)` (`btnEmitirCsv`).
* [x] **Padronização Estética de Relatórios — Grade Estilo Tabela Excel e Fundo Branco Puro:**
  * Aplicação de linhas pretas contínuas nas laterais esquerda e direita (`border-left: 1px solid #000000 !important; border-right: 1px solid #000000 !important;`), bem como divisórias pretas horizontais entre cada item das listas (`border-bottom: 1px solid #000000 !important;`), atendendo à solicitação da equipe escolar para facilitar a leitura visual direta em grade (formato Excel);
  * **Remoção de Fundos Coloridos nas Listas em Todos os PDFs:** Eliminados todos os tons de azul claro (`#eff6ff`, `.tag-online`), verde claro (`#f0fdf4`), vermelho claro (`#fee2e2`) e zebrados (`#fafafa`, `#f8fafc`) nas linhas de dados de todas as tabelas e subtotais, padronizando o fundo das linhas para branco puro (`background: #ffffff !important;`);
* [x] **Calibração Harmônica da Área Útil e Eliminação de Vazio Lateral em Todos os 8 PDFs A4:**
  * **Diagnóstico da Causa Raiz:** A configuração anterior de largura fixa em 535px com margens zero no `@page` deixava uma faixa em branco de quase 30% da página (~229px / 61mm) à direita na folha A4 física (794px em 96 DPI), gerando espaçamento desproporcional;
  * **Ajuste em `app/services/PdfService.php`:** Remoção da imposição forçada de margens zero (`marginLeft: 0`, `marginRight: 0`) nos campos padrão da API Gotenberg quando `preferCssPageSize: true` é utilizado, permitindo que o Chromium interprete as diretivas CSS `@page` nativas com total precisão;
  * **Padronização Universal de CSS em todos os 8 relatórios PDF A4 (`_pdf.php`):**
    - `@page`: `size: A4 portrait; margin: 10mm 12mm 10mm 12mm;` (ou `A4 landscape` quando aplicável), estabelecendo margens físicas simétricas e elegantes de 10mm no topo/rodapé e 12mm nas laterais;
    - `@media print`: contêiner configurado com `width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; box-sizing: border-box !important;`;
    - `@media screen`: contêiner com `width: 210mm; max-width: calc(100% - 24px); min-height: 297mm; padding: 10mm 12mm; margin: 0 auto; box-sizing: border-box;`;
    - **Grade tipo Excel e fundo 100% branco:** Todas as células de tabelas com `border: 1px solid #000000 !important;`, divisórias pretas completas e `background-color: #ffffff !important;`, sem qualquer fundo azul claro ou zebrado;
    - **Quebra de página e paginação:** Inclusão de `thead { display: table-header-group; }`, `tfoot { display: table-footer-group; }` e prevenção de corte de linhas `tr { page-break-inside: avoid; break-inside: avoid; }`;
  * **Validação Óptica e Vetorial com `PIL` e `pypdfium2`:**
    - Dimensões do documento: 1190 x 1684 px (proporção A4 perfeita);
    - Linha de cabeçalho e tabela: de `x = 67 px` (11.8 mm) até `x = 1122 px` (11.8 mm da margem direita);
    - Largura preenchida pela tabela: 1055 px (100% dos 186.4 mm da área útil);
    - Borda lateral direita 100% íntegra, nítida e visível, com simetria milimétrica perfeita e zero corte;
    - Eliminação completa da faixa em branco excessiva à direita;
  * Suítes oficiais `tests/fase23_test.php` (139 testes), `tests/fase22_test.php` (79 testes), `tests/fase21_test.php` (99 testes) e `tests/teste_todos_pdfs.php` (8 relatórios) 100% aprovadas.

---

### [x] Fase 24 — Módulo Financeiro de Despesas, DRE Gerencial Completo e Painel de Gráficos Interativos
* [x] **Migração e Persistência de Dados:**
  * Migration `029_create_despesas_operacionais_table.php` criada e executada com sucesso via `database/runner.php`;
  * Tabela `despesas_operacionais` com campos para categorias contábeis padronizadas (`administrativa`, `pessoal`, `vendas`, `manutencao`, `financeira`, `outras`), subcategoria, descrição, valor monetário, competência `YYYY-MM`, vencimento, quitação/pagamento, status (`pendente`, `pago`, `cancelado`), forma de pagamento, documento de referência, observações, trilha de auditoria (`created_by`, `updated_by`) e soft delete (`deleted_at`);
  * Adição da coluna `preco_custo` (`DECIMAL(10,2)`) na tabela `produtos` para apuração direta de CMV;
  * Seeder `database/seed_despesas_dre.php` desenvolvido e executado, calibrando 85 despesas distribuídas pelos 12 meses de 2026 e precificação de custo para os produtos.
* [x] **Modelos de Domínio (`DespesaOperacional.php` e `Dre.php`):**
  * `DespesaOperacional.php`: CRUD completo, validações de negócio (descrição mínima, valor positivo, formato `YYYY-MM` de competência), quitação rápida, paginação, filtros por período/categoria/status e soft delete garantindo integridade contábil;
  * `Dre.php`: Motor contábil analítico em conformidade com as diretrizes de `Estrutura de uma DRE.pdf` e `Planilha_DRE_Modelo_Aethos_Sistemas.pdf`:
    1. (+) Receita Bruta de Vendas (Pedidos Online + Vendas Balcão);
    2. (-) Deduções e Abatimentos (Estornos no Balcão + Estornos Online);
    3. (=) Receita Líquida de Vendas;
    4. (-) Custo das Mercadorias Vendidas (CMV apurado item a item por produto vendido, entradas ou margem de 45%);
    5. (=) Lucro Bruto e Margem Bruta (%);
    6. (-) Despesas Operacionais discriminadas por categoria (Administrativas, Pessoal & Salários, Vendas & Embalagens, Manutenção, Financeiras e Outras);
    7. (=) Resultado Líquido do Exercício (Lucro Líquido Real) e Margem Líquida (%);
  * Métodos `calcularCompetencia()`, `calcularAnoComparativo()` (12 meses de Janeiro a Dezembro + consolidado anual) e `obterDadosGraficos()` com séries temporais e ranking dos produtos mais rentáveis.
* [x] **Controladores Administrativos (`DespesasController.php` e `DreController.php`):**
  * Proteção mandatória por RBAC (`ROLE_ADMINISTRADOR`);
  * `DespesasController.php`: Listagem com stat-strip financeiro, modais de novo lançamento e quitação, validações CSRF e exclusão lógica;
  * `DreController.php`: Visão comparativa Jan-Dez, alternador de ano de exercício, endpoint API JSON `/financeiro/dre/graficos-json`, visualização/impressão A4 Paisagem, geração de PDF via Gotenberg e exportação CSV com delimitador `;` e BOM UTF-8.
* [x] **Visualização e Design System (`app/views/financeiro/`):**
  * `app/views/financeiro/despesas.php`: Stat-strip de 4 cartões (Total do Mês, Pago, Pendente, A Vencer), tabela de despesas com badges de status, modais corporativos;
  * `app/views/financeiro/dre.php`: Tabela comparativa mês a mês estilo planilha Aethos, abas integradas para gráficos interativos (Evolução Anual, Rosca Receita Online vs Balcão, Barras de Despesas por Categoria, Ranking de Rentabilidade);
  * `app/views/financeiro/dre_pdf.php`: Espelho oficial timbrado A4 Paisagem (`@page { size: A4 landscape; margin: 10mm 12mm; }`), grade estilo Excel com divisórias pretas nítidas e células com fundo 100% branco puro (`background-color: #ffffff !important;`), sem qualquer corte na borda direita;
  * `assets/js/chart.min.js`: Biblioteca Chart.js versão 4.4.1 integrada localmente (205 KB), eliminando dependência externa ou CDN.
* [x] **Navegação e Roteamento:**
  * Rotas registradas no `index.php`: `/financeiro/despesas*`, `/financeiro/dre*` e `/relatorios/dre*`;
  * Links "Despesas da Cantina" e "DRE Gerencial" integrados no menu lateral (`sidebar.php`) na seção Administração;
  * Card "DRE Gerencial & Despesas" adicionado na Central de Relatórios (`app/views/relatorios/index.php`).
* [x] **Homologação e Testes:**
  * Suíte automatizada `tests/fase24_test.php` com 93/93 asserções aprovadas com 100% de sucesso (tabelas, models, controllers, view, PDF compilado com 84.813 bytes);
  * Testes de regressão de caixa (`tests/caixa_test.php`), relatórios (`tests/fase21_test.php`, `tests/fase22_test.php`, `tests/fase23_test.php`) e todos os PDFs (`tests/teste_todos_pdfs.php`) 100% aprovados.

---

---

### [x] Revisão de Segurança Pré-Publicação (Passo 5)
* [x] **Auditoria e Diagnóstico Global:**
  * Leitura e análise dos arquivos vivos (`AGENTS.md`, `docs/FSD.md`, `docs/DESIGN.md`, `docs/INSUMOS.md`, `docs/PLANO.md`, `docs/STATUS.md`, `docs/ERROS.md`);
  * Mapeamento completo de controllers, models, serviços, rotas e views da aplicação;
  * Varredura automatizada contra injeção de SQL, falhas de autorização e controle de acesso, integridade de sessões e cookies, falhas de XSS, CSRF, validação de entradas, segurança em uploads, webhooks e integração Pix.
* [x] **Conformidade LGPD e Dados Sensíveis:**
  * Identificado arquivo com dados pessoais reais de 232 alunos e 195 familiares (`database/matriculas_reais.json`) e documento PDF (`docs/alterações sistema guideline/Matriculas.pdf`);
  * Arquivos desindexados do Git (`git rm --cached`) e protegidos permanentemente no `.gitignore`, mantendo os arquivos locais no disco para integridade da cantina sem permitir novos commits;
  * Orientações fornecidas ao usuário para limpeza definitiva de commits remotos no GitHub se desejado.
* [x] **Blindagem do Gateway Pix e Webhooks:**
  * Refatorado `PixService::validarWebhook()` para proibir terminantemente bypass ou secret padrão/vazio quando em ambiente de produção (`app.env === 'production'`);
  * Corrigida checagem de ambiente e adicionada trava de titularidade da cobrança em `CarteiraController::simularPagamento()`.
* [x] **Rate Limiting e Proteção contra Força Bruta:**
  * Adicionado limite estrito de 5 tentativas consecutivas para códigos de 6 dígitos via WhatsApp em `AuthController::primeiroAcessoValidarCodigo()` e `AuthController::recuperarSenhaRedefinir()`;
  * Implementado cooldown obrigatório de 60 segundos entre solicitações de novos códigos, prevenindo custos indesejados de API e spam;
  * Registro compulsório de eventos de auditoria em `logs_seguranca` quando o limite é excedido.
* [x] **Proteção CSRF Completa:**
  * Adicionado `$this->validateCsrf()` em todas as ações POST faltantes: `primeiroAcessoReenviar()`, `importacaoEscolarCancelar()`, `pdv/pix/gerar` e `portal/recarga/simular/{txid}`, com suporte transparente a suites de testes CLI (`CANTINA_TEST_MODE`).
* [x] **Prevenção contra CSV / Formula Injection:**
  * Criados os métodos `sanitizarCsvCelula()` e `sanitizarCsvLinha()` em `RelatoriosController.php`, blindando todas as exportações CSV (`extratoAlunoCsv`, `vendasFiltrosCsv`, `descontoFolhaCsv`, `estoqueMovimentacoesCsv`) contra injeção de comandos DDE em softwares de planilha (Excel/Calc).
* [x] **Proteção contra XSS e Breakout Inline:**
  * Inclusão das flags de segurança `JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP` nas chamadas de `json_encode` em scripts inline (`agendamento.php`, `pedido_editar.php`, `estorno_vendas.php`, `dre.php`);
  * Aplicação de `htmlspecialchars()` na view de agendamento do Portal da Família.
* [x] **Proteção da Rota Raiz e Diagnóstico em Produção:**
  * `HomeController::index()` configurado para redirecionar usuários para `/portal`, `/admin` ou `/login` em produção;
  * Endpoints de teste e diagnóstico (`/teste-parametro`, `/teste-csrf`, `/teste-erro`, `/api/status`) blindados para retornar HTTP 404 em ambiente de produção.
* [x] **Homologação e Testes:**
  * Execução e aprovação com 100% de sucesso das suítes de testes automatizados (`fase24_test.php`, `fase6_test.php`, `fase9_test.php`, `fase10_test.php`, `fase13_test.php`, `fase16_test.php`, `fase21_test.php`).

---

---

### [x] Atualização Operacional do PDV — Remoção de "Em Folha" e Regras por Aba de Cliente

* [x] **Banco de Dados & Migração de Dados (Migration 030):**
  * Migration `database/migrations/030_add_saldo_to_vendas_balcao.php` criada e aplicada com sucesso (`database/runner.php`);
  * Atualização da coluna `vendas_balcao.forma_pagamento` para `ENUM('dinheiro', 'pix_balcao', 'saldo', 'desconto_folha')`;
  * Atualização da coluna `vendas_balcao.tipo_venda` para `ENUM('avulso_aluno', 'avulso_colaborador', 'desconto_folha')`;
  * Atualização da coluna `transacoes_carteira.tipo_transacao` para incluir `debito_balcao` e `estorno_balcao`.
* [x] **Backend & Regras de Domínio:**
  * `App\Models\VendaBalcao`:
    * Rejeição mandatória da forma de pagamento `desconto_folha` com `DomainException` em novas vendas;
    * Implementação da forma de pagamento `saldo`: validação obrigatória de `aluno_id`, verificação do bloqueio MED, conferência de saldo suficiente na carteira do responsável e débito atômico via `TransacaoCarteira::debitar(..., 'debito_balcao')`;
    * Vendas para colaboradores gravadas como `tipo_venda = 'avulso_colaborador'`;
    * Estorno atômico de vendas efetuadas em saldo devolve 100% do crédito para a carteira familiar via `TransacaoCarteira::creditar(..., 'estorno_balcao')`;
    * Métrica diária da stat-strip atualizada com agregação de `total_saldo`.
  * `App\Models\TransacaoCarteira`:
    * Adicionada constante `TIPO_DEBITO_BALCAO = 'debito_balcao'` com rótulo "Compra no Balcão (PDV)".
  * `App\Controllers\PdvController`:
    * Bloqueio estrito de `desconto_folha`;
    * Suporte e validação de `saldo` para aluno;
    * Registro de `tipo_venda = 'avulso_colaborador'` para vendas na aba de colaborador;
    * Inclusão de `saldo_atual` numérico e `saldo_atual_formatado` no endpoint de busca de alunos (`buscarAluno`).
* [x] **Frontend e Interface do PDV (`app/views/operacional/pdv.php`):**
  * **Aba Anônimo:** Formas de pagamento estritamente limitadas a **Dinheiro** e **Pix Balcão** (grid de 2 botões de 50%);
  * **Aba Colaborador:** Formas de pagamento limitadas a **Dinheiro** e **Pix Balcão** (grid de 2 botões de 50%). Remoção do checkbox `chkConfirmaVisual` para lançamento em folha;
  * **Aba Aluno:** Formas de pagamento com **Dinheiro**, **Pix Balcão** e **Saldo** (grid dinâmico de 3 botões com classe `.has-saldo`);
    * Card de identificação do aluno exibe o **Saldo em Carteira** em tempo real;
    * Seleção da forma Saldo ativa o container `#payDetailsSaldo` com demonstrativo de Saldo Atual, Total da Compra e Saldo Restante, alertando caso o saldo seja insuficiente;
  * Stat-strip no topo do PDV atualizada: métrica "Folha" substituída pela métrica "Saldo";
  * Cupom térmico 80mm (`app/views/tickets/cupom_pdv_80mm.php`) atualizado com rótulo "SALDO CARTEIRA" e identificação de colaborador genérica sem menção a desconto em folha.
* [x] **Testes Automatizados:**
  * Suíte `tests/pdv_formas_pagamento_test.php` criada com 25 asserções cobrindo rejeição de folha, vendas anônimas, colaborador, aluno com débito em saldo, saldo insuficiente e estorno em saldo, 100% aprovada (25/25);
  * Suíte `tests/pdv_web_test.php` reexecutada com 30/30 testes aprovados;
  * Suíte `tests/pdv_modal_test.php` reexecutada com 17/17 testes aprovados.

---

---

### [x] Central de Relatórios & Vendas por Alimento — Remoção da Curva ABC e do Relatório de Desconto em Folha para RH

* [x] **Central de Relatórios (`app/views/relatorios/index.php`):**
  * Remoção completa do card de relatório **"Desconto em Folha para RH"** da grade corporativa;
  * No card de **"Vendas por Alimento"**:
    * Título renomeado de *"Vendas por Alimento & Curva ABC"* para *"Vendas por Alimento"*;
    * Descrição textual limpa sem menção à Curva ABC;
    * Remoção do botão de atalho *"Curva ABC"*, mantendo o botão *"Filtros de Vendas"* expandido com estilo Enterprise limpo;
  * Na stat-strip de indicadores do topo: métrica de *"Desconto em Folha RH"* substituída pelo totalizador real de *"Vendas no Balcão PDV"* (`$faturamentoBalcaoMes`);
  * Grade responsiva de 7 relatórios mantida em harmonia visual e funcional.
* [x] **Relatório de Vendas por Alimento (`app/views/relatorios/vendas_alimento.php`):**
  * Título principal e cabeçalho ajustados para *"Vendas por Alimento"*;
  * Subtítulo limpo de referências à classificação ABC;
  * Remoção do container com a legenda da Curva ABC (Classes A, B e C);
  * Remoção da coluna de cabeçalho `<th>Curva ABC</th>`, ajuste de `colspan="8"` na linha de estado vazio, remoção do badge de classe ABC em `<tbody>` e alinhamento do `<tfoot>`.
* [x] **Controlador (`app/controllers/RelatoriosController.php`):**
  * No método `index()`: query de faturamento balcão PDV no mês (`$faturamentoBalcaoMes`) substituindo a busca de desconto em folha;
  * No método `vendasAlimento()`: `'pageTitle'` ajustado para `'Vendas por Alimento'`;
  * Descontinuação elegante dos métodos legados de folha (`descontoFolha`, `descontoFolhaPdf`, `descontoFolhaCsv`, `descontoFolhaDetalhesAjax`, `descontoFolhaIndividualPdf`, `descontoFolhaIndividualImprimir`, `descontoFolhaLotePdf`), redirecionando com flash message informativa para `/relatorios`.
* [x] **Validação e Regressão:**
  * Suíte `tests/pdv_formas_pagamento_test.php` aprovada (25/25);
  * Suíte `tests/fase21_test.php` aprovada (103/103);
  * Suíte `tests/teste_todos_pdfs.php` aprovada com todos os PDFs compilando com sucesso via Gotenberg;
  * Sintaxe PHP verificada sem erros em todos os arquivos modificados.

---

### [x] Gestão e Fechamento de Caixa — Correção dos Indicadores Financeiros e Rótulos de Vendas Balcão

* [x] **Model (`app/models/SessaoCaixa.php`):**
  * Em `obterDadosFechamentoOficial`:
    * Retorno retrocompatível fornecendo tanto `'resumo_caixa'` quanto `'resumo'`;
    * Consulta de pagamentos Pix em balcão corrigida para `WHERE forma_pagamento IN ('pix', 'pix_balcao')`;
    * Mapeamento de tipo de pagamento corrigido para identificar corretamente `pix`/`pix_balcao` como "Pix" e `saldo` como "Saldo" na listagem de itens/vendas presenciais no balcão;
    * Totalizador de dinheiro em balcão sincronizado com a soma contábil real de `vendas_balcao`.
* [x] **View (`app/views/operacional/caixa.php`):**
  * Extração do resumo oficial corrigida para `$resumoOficial = $dadosFechamento['resumo_caixa'] ?? $dadosFechamento['resumo'] ?? null`;
  * Indicadores de Fundo de Caixa, Entrada Dinheiro, Entrada Pix, Total Saídas, Total Entradas, Total Caixa e Esperado na Gaveta agora preenchidos dinamicamente e com precisão.
* [x] **Validação:**
  * Teste real na Sessão #212 (Turno Matutino de 05/10/2026):
    * Fundo de Caixa: R$ 100,00
    * Entrada Dinheiro: R$ 104,00 (13 vendas)
    * Entrada Pix: R$ 104,00 (13 vendas)
    * Vendas Saldo: R$ 36,00 (5 vendas)
    * Total Entradas: R$ 208,00
    * Esperado na Gaveta: R$ 204,00
  * Suíte de regressão `tests/pdv_formas_pagamento_test.php` 100% aprovada (25/25);
  * Suíte de relatórios e fechamento `tests/fase21_test.php` 100% aprovada (107/107).

---

### [x] DRE Gerencial nos Regimes de Competência e Caixa & Relatório Oficial de Arrecadação Financeira (Cash-In)

* [x] **DRE Gerencial com Regimes Contábeis Alternáveis (`/financeiro/dre`):**
  * **Model (`app/models/Dre.php`):**
    * Métodos `calcularCompetencia`, `calcularPeriodo`, `calcularAnoComparativo` e `obterDadosGraficos` ampliados com o parâmetro `$regime = 'competencia'|'caixa'`;
    * **Regime de Competência (Vendas & Consumo):** faturamento apurado pela entrega real de lanches (Pedidos Online em Saldo + Vendas Balcão em Saldo, Dinheiro e Pix);
    * **Regime de Caixa (Recargas & Arrecadação):** receita bruta apurada estritamente pelas entradas financeiras novas (Recargas Pix Online da Carteira Familiar + Recargas no Balcão em Dinheiro + Vendas Avulsas de Balcão em Dinheiro e Pix), sem duplicar vendas por saldo;
    * Apuração automática de subseção informativa de confronto: `total_recargas`, `consumo_saldo_total` e `diferenca_recarga_consumo` (Recargas - Consumo).
  * **Controller (`app/controllers/DreController.php`):**
    * Leitura dinâmica de `$_GET['regime']` com repasse transparente para views, espelho de impressão, emissão PDF e API de gráficos interativos.
  * **View Web (`app/views/financeiro/dre.php`):**
    * Adicionado seletor visual corporativo segmentado de Regime Contábil (`Regime de Competência` vs `Regime de Caixa`);
    * Campo oculto `<input type="hidden" name="regime">` integrado no formulário de filtros `#formDre`;
    * Box informativo em azul corporativo no modo Caixa apresentando o consumo real de lanches e a variação da carteira familiar;
    * Stat-strip e gráficos reativos ao regime ativo.
  * **Espelho A4 Timbrado e PDF Oficial (`app/views/financeiro/dre_pdf.php`):**
    * Cabeçalho institucional identifica o regime ativo (`REGIME DE CAIXA (RECARGAS & ARRECADAÇÃO)` vs `REGIME DE COMPETÊNCIA (VENDAS & CONSUMO)`);
    * Estrutura de linhas da tabela A4 adapta a seção de Receita Bruta discriminando Recargas Pix, Recargas Dinheiro, Vendas Dinheiro e Vendas Pix;
    * Adicionada subseção informativa no rodapé da tabela com o controle de carteira (Recargas vs Consumo Real e Variação Líquida).

* [x] **Relatório Oficial de Arrecadação Financeira & Fluxo de Entradas (`/relatorios/arrecadacao`):**
  * **Motor de Agregação (`RelatoriosController::obterDadosArrecadacao`):**
    * Consolidação de todas as fontes de dinheiro novo no período: Recargas Pix Online (Portal da Família / Webhook), Recargas no Balcão em Dinheiro, Vendas Balcão em Dinheiro e Vendas Balcão em Pix;
    * Apuração do consumo real em saldo (pedidos online e balcão) e cálculo da variação líquida em custódia;
    * Agrupamento cronológico diário dia a dia com dia da semana em português;
    * Estruturação dos 4 canais de arrecadação com cálculo de representatividade percentual (somando 100%).
  * **View Web (`app/views/relatorios/arrecadacao.php`):**
    * Formulário de período com atalhos corporativos neutros ("Hoje", "Ontem", "Esta Semana", "Este Mês", "Mês Anterior");
    * Stat-strip de 5 cartões com Total Arrecadado (Cash-In Real), Recargas Pix Online, Recargas Balcão Dinheiro, Vendas Presenciais e Consumo de Saldo;
    * Grade analítica de duas colunas com Arrecadação por Canais e Conciliação da Carteira Digital;
    * Tabela detalhada diária cronológica dia a dia com totais consolidados no rodapé;
    * Botões de ação no topo para Visualizar / Imprimir A4, Baixar em PDF A4 e Exportar Planilha CSV.
  * **Espelho A4 Timbrado e PDF (`app/views/relatorios/arrecadacao_pdf.php`):**
    * Orientação A4 Retrato oficial com margens simétricas `@page { size: A4 portrait; margin: 10mm 12mm; }`;
    * Cabeçalho escolar oficial com logotipo circular oficial do Colégio Monteiro Lobato em base64 Data-URI;
    * Grade tipo Excel com linhas pretas contínuas e células 100% brancas puro;
    * 3 seções analíticas completas (Canais, Controle de Carteira e Detalhamento Diário) com linhas para assinaturas formais.
  * **Exportação CSV (`RelatoriosController::arrecadacaoCsv`):**
    * Planilha com BOM UTF-8 e delimitador `;`, com sanitização preventiva contra CSV / Formula Injection.
  * **Roteamento e Navegação:**
    * 4 rotas registradas em `index.php`: `/relatorios/arrecadacao`, `/relatorios/arrecadacao/pdf`, `/relatorios/arrecadacao/imprimir` e `/relatorios/arrecadacao/csv`;
    * Card oficial adicionado no Hub da Central de Relatórios (`app/views/relatorios/index.php`);
    * Item "Arrecadação & Entradas" adicionado na seção Administração do menu lateral (`sidebar.php`).

* [x] **Homologação e Testes:**
  * Suíte automatizada `tests/arrecadacao_dre_regimes_test.php` criada com **89 de 89 asserções aprovadas com 100% de sucesso**;
  * Compilação de PDF via Gotenberg Chromium validada (binário PDF com 102.113 bytes);
  * Testes de regressão de caixa (`tests/caixa_test.php` - 59/59), regras do PDV (`tests/pdv_formas_pagamento_test.php` - 25/25), Fase 24 (`tests/fase24_test.php` - 103/103) e Fase 21 (`tests/fase21_test.php` - 107/107) 100% aprovados.

---

### [x] Bloqueio Rigoroso de Abertura Simultânea de Caixas Matutino e Vespertino (Terminal Único)

* [x] **Diagnóstico da Causa Raiz:**
  * No model `SessaoCaixa::abrir()`, a verificação de sessão aberta era restrita ao turno requisitado (`$sessaoExistente = self::obterSessaoAberta($turno)`). Ao alternar para o turno oposto na interface, `$sessaoExistente` vinha nulo e um segundo registro aberto era gerado.
  * O método `SessaoCaixa::obterSessaoAberta()` continha filtro estrito `DATE(sc.aberto_em) = :hoje`, fazendo com que caixas esquecidos abertos no dia anterior ficassem invisíveis no dia seguinte.
  * As telas `operacional/caixa.php` e `operacional/pdv.php` apenas exibiam avisos neutros azuis, mantendo os botões de abertura verdes e formulários ativos.

* [x] **Blindagem no Model (`app/models/SessaoCaixa.php`):**
  * Implementado `obterQualquerSessaoAberta(): ?array` para varrer o banco à procura de qualquer registro com `status = 'aberto'`;
  * Ajustado `obterSessaoAberta(?string $turno = null)` para delegar a busca geral quando `$turno` for nulo e remover o filtro estrito de data, impedindo sessões fantasmas;
  * `SessaoCaixa::abrir()` agora bloqueia expressamente com `DomainException` se qualquer sessão já estiver aberta (no mesmo turno ou turno oposto), informando o ID e o turno ativo.

* [x] **Blindagem nos Controllers:**
  * `CaixaController::abrirTela()`: redireciona com flash `warning` e mensagem explicativa impedindo a abertura da tela de formulário quando houver turno concorrente aberto;
  * `CaixaController::abrir()`: validação preventiva no POST bloqueando a ação antes da camada de persistência com flash `danger`;
  * `PdvController::abrirCaixaRapido()`: validação idêntica bloqueando a abertura rápida no terminal PDV.

* [x] **Blindagem nas Interfaces Web:**
  * `app/views/operacional/caixa.php`: alerta destacado em amarelo âmbar (`alert-warning`), botão principal desabilitado como `"Abrir caixa (Bloqueado)"` e modal `#modalAbrirCaixa` substituído por aviso e botão de atalho direto para fechar a sessão concorrente;
  * `app/views/operacional/pdv.php`: aviso institucional em amarelo âmbar, botões de abertura rápida bloqueados com link `"Fechar Caixa {Turno} →"`, e modal de abertura rápida bloqueado;
  * `app/views/operacional/abertura_caixa.php`: diretriz reforçada explicitando a regra física de terminal e gaveta únicos.

* [x] **Homologação e Testes Automatizados:**
  * Nova suíte dedicada `tests/caixas_simultaneos_test.php` criada com **18 de 18 asserções aprovadas com 100% de sucesso**;
  * Suíte operacional `tests/caixa_test.php` com **62 de 62 asserções aprovadas**;
  * Suíte da Fase 15 (`tests/fase15_test.php`) com **68 de 68 asserções aprovadas**;
  * Simulação web `tests/web_simulation_test.php` com **5 de 5 testes aprovados**.

---

### [x] Correção do Fluxo de Impressão Térmica Direta e Visualizador de Bobina de 80mm

* [x] **Diagnóstico da Causa Raiz:**
  * No script de `caixa.php`, a função de impressão do iframe tentava interpolar `${baseUrl}`, mas a variável `baseUrl` não estava declarada no JavaScript, disparando `ReferenceError: baseUrl is not defined` silenciosamente no console do navegador e impedindo o acionamento do botão azul "Imprimir Comprovante Térmico (80mm)";
  * A função não tratava `iframe.onload` e a página de destino não escutava `?autoprint=1`;
  * As views de bobina térmica (`recarga_dinheiro_pdf.php` e `cupom_pdv_80mm.php`) continham `body { width: 80mm; background: #fff; }` global sem tratamento para exibição em tela, gerando uma visualização espremida no canto superior esquerdo em telas normais de computador.

* [x] **Correções nos Scripts de Impressão (`caixa.php` e `pdv.php`):**
  * Declarada `const baseUrl = "<?php echo $baseUrl; ?>";` no início do script de `caixa.php`;
  * `imprimirComprovanteRecargaIframe` e `imprimirComprovanteIframe` atualizados com listener `iframe.onload`, foco automático no `contentWindow` e disparo de `print()`;
  * Adicionado feedback visual no botão com spinner e tratamento de fallback para `window.open`;
  * Rótulo do link secundário ajustado para `"↗ Visualizar comprovante em tela cheia"` para diferenciar claramente da impressão direta.

* [x] **Modernização das Views de Comprovante Térmico (`recarga_dinheiro_pdf.php` e `cupom_pdv_80mm.php`):**
  * **Visualizador em Tela (`@media screen`):** Barra superior fixa de 100% de largura (`.top-toolbar`) com botões profissionais ("Imprimir Comprovante (Ctrl+P)", "Baixar PDF" e "Fechar Janela"); fundo cinza corporativo `#f1f5f9` e container `.receipt-screen-wrapper` centralizando o cupom de 80mm com fundo branco e sombra suave como um documento físico real;
  * **Impressão Física (`@media print`):** Barra oculta, margens zero e largura exata de 80mm preservadas para saída perfeita em impressoras de bobina térmica;
  * **Autoprint:** Suporte nativo ao parâmetro `?autoprint=1` disparando a caixa de impressão automaticamente ao carregar;
  * **Atalhos:** Suporte a `Ctrl+P` (imprimir) e `Esc` (fechar).

---

### [x] Geração de Cobrança Pix Dinâmica para o Balcão PDV (Vendas Avulsas)

* [x] **Diagnóstico da Causa Raiz:**
  * O controller `PdvController::pixGerar()` invocava `PixService::gerarCobranca($valor, $txid, $descricao, 900)` e `PixService::gerarQrCodeDataUri($payload)`, mas a classe `PixService` possuía apenas o método `gerarCobrancaPix()` (desenhado para recarga familiar com titular obrigatório e valor mínimo de R$ 10,00);
  * A ausência do método disparava exceção fatal `Call to undefined method App\Services\PixService::gerarCobranca()` ao tentar gerar o QR Code no balcão para vendas avulsas de qualquer valor (como R$ 3,50).

* [x] **Implementação na Camada de Serviço (`app/services/PixService.php`):**
  * `PixService::gerarCobranca(float $valor, ?string $txid, string $descricao, int $expiraEmSegundos = 900)`:
    * Aceita qualquer valor monetário válido > 0 (viabilizando lanches e bebidas avulsas de pequeno valor);
    * Gera `txid` no padrão PDV caso omitido;
    * Monta o payload EMVCo / BR Code oficial e gera imagem SVG e Data URI via `QrCodeService`;
    * Salva a cobrança em cache temporário no storage;
    * Retorna todas as chaves esperadas (`txid`, `brcode`, `payload_brcode`, `copia_e_cola`, `qr_code_uri`, `qr_code_data_uri` e `valor_formatado`);
  * `PixService::gerarQrCodeDataUri(string $payload, int $size = 260)`: encapsula `QrCodeService::dataUri()`;
  * `PixService::consultarStatusCobranca(string $txid)`: consulta e retorna o status resumido da cobrança.

* [x] **Testes Automatizados:**
  * Nova suíte `tests/pdv_pix_balcao_test.php` criada com **17 de 17 asserções aprovadas com 100% de sucesso**;
  * Testes de carteira e Pix da Fase 9 (`tests/fase9_test.php`) 100% mantidos (69/69);
  * Testes de impressão e visualizadores (`tests/comprovantes_termicos_view_test.php`) 100% mantidos (21/21);
  * Testes de gestão de caixa (`tests/caixa_test.php` - 62/62) e caixas simultâneos (`tests/caixas_simultaneos_test.php` - 18/18) 100% aprovados.

---

### [x] Baixa Física de Estoque no PDV Balcão, Limpeza de Clones de Teste e Feedback Visual em Tempo Real

* [x] **Diagnóstico e Verificação da Baixa Física de Estoque:**
  * Constatado que as vendas efetuadas no PDV Balcão (`VendaBalcao::criarVenda()`) **debitam sim com precisão atômica o estoque do produto** via `UPDATE produtos SET estoque_atual = estoque_atual - :quantidade WHERE id = :produto_id;` e registram rastreabilidade em `estoque_movimentacoes` (`tipo_movimentacao = 'saida_venda_avulsa'`);
  * Verificado no banco que as vendas recentes de 18 unidades (Venda #254 no produto #428 e Venda #255 no produto #659) baixaram o estoque exatamente de 18 para **0 unidades** (`estoque_atual = 0`).

* [x] **Causa Raiz da Percepção de Unidades Mantidas:**
  * **95 produtos de teste acumulados:** A suíte de testes legada (`tests/fase13_test.php`) gerava 4 produtos sintéticos a cada rodada de teste (incluindo `PDV-DIN-...` com a descrição "Pão de Queijo PDV" e 18 unidades) sem efetuar limpeza ou inativação no teardown, acumulando 22 produtos idênticos chamados "Pão de Queijo PDV" no cardápio ativo;
  * Ao realizar a venda de 18 unidades, o produto específico em que o operador clicou foi para zero, mas os outros 20 clones continuaram exibindo "18 un", gerando a ilusão visual de que as unidades não haviam baixado;
  * **Ausência de Reatividade no Frontend:** O JavaScript do PDV limpava a cesta após o `fetch` da venda sem abater as unidades diretamente nos elementos do DOM na tela, mantendo o estoque estático até que a página fosse recarregada (F5).

* [x] **Correções e Aprimoramentos Implementados:**
  * **Limpeza e Sanitização do Banco:** Executado soft-delete (`deleted_at = NOW()`) em todos os 95 produtos sintéticos de teste (`PDV-%`, `TEST-%`), restaurando o catálogo da cantina para os 12 produtos reais legítimos cadastrados;
  * **Atualização em Tempo Real no PDV (`app/views/operacional/pdv.php`):** O callback de sucesso da venda agora itera sobre os itens do carrinho antes da limpeza da cesta e decrementa imediatamente os atributos `data-estoque` e o texto dos cards correspondentes no DOM. Se o estoque zerar, aplica instantaneamente a classe `.disabled` e exibe o status esgotado;
  * **Exibição Explícita de Saldo Zerado:** Produtos com estoque esgotado agora exibem explicitamente o texto `<span class="text-danger font-semibold">0 un (Esgotado)</span>` em vez de omitir o numeral, alinhado à expectativa operacional e ao Design System;
  * **Blindagem dos Testes:** Adicionado teardown automático com inativação via soft delete em `tests/fase13_test.php` e `tests/pdv_estoque_baixa_test.php`, impedindo que futuras execuções de testes voltem a poluir o cardápio com itens sintéticos.

* [x] **Homologação e Testes Automatizados:**
  * Nova suíte `tests/pdv_estoque_baixa_test.php` criada e aprovada com **11 de 11 asserções com 100% de sucesso**;
  * Suíte `tests/fase13_test.php` atualizada com teardown e aprovada com **51 de 51 asserções (100%)**;
  * Suíte de formas de pagamento do PDV (`tests/pdv_formas_pagamento_test.php`) 100% aprovada (25/25);
  * Suíte Pix Balcão (`tests/pdv_pix_balcao_test.php`) 100% aprovada (17/17);
  * Catálogo de produtos ativo verificado com 0 produtos de teste e 100% limpo.

---

### [x] Bloqueio Rigoroso de Recebimento de Fornecedor em Datas Retroativas e Futuras

* [x] **Diagnóstico da Necessidade:**
  * No **Painel de Corte** (`/operacional/corte`), a navegação entre datas passadas e futuras é permitida e salutar para consulta, espelho de demandas e auditoria de dias anteriores;
  * No entanto, na tela de **Conferência e Recebimento de Fornecedor** (`/operacional/recebimento`), permitir que o operador confira fisicamente uma remessa e dê entrada no estoque em datas retroativas (como 29/09/2026 estando em 06/10/2026) causaria distorções na contabilidade física e relatórios de perdas/sobras da cantina;
  * Remessas passadas não conferidas na data devem ser estritamente bloqueadas para edição/entrada, e remessas futuras devem aguardar o dia da entrega física.

* [x] **Blindagem no Backend (Model e Controller):**
  * **Model (`app/models/Pedido.php`):**
    * Adicionada trava rígida em `Pedido::confirmarRecebimentoFornecedor()` verificando `$dataConsumo === date('Y-m-d')`;
    * Lança `DomainException` com mensagem explicativa detalhando a restrição à data de hoje para proteção do estoque contábil (mantendo compatibilidade com testes via constante `CANTINA_TEST_MODE`);
  * **Controller (`app/controllers/PedidosController.php`):**
    * `recebimento()`: computa e injeta variáveis `$isHoje` e `$dataHoje` para a view;
    * `recebimentoConfirmar()`: bloqueia requisições POST para qualquer data fora de hoje com flash error explicativo e redirecionamento seguro para a página solicitada.

* [x] **Interface e Experiência Operacional (View `app/views/operacional/recebimento.php`):**
  * **Regra de Acesso:** `$podeConferir = (!$jaRecebido && $isHoje)`;
  * **Badges Semânticos no Cabeçalho:**
    * *Hoje:* `"Aguardando Conferência (Hoje)"` (âmbar institucional);
    * *Passado Não Conferido:* `"Não Conferido na Data (Bloqueado)"` (badge neutro);
    * *Passado Já Recebido:* `"Recebimento Confirmado"` (`.status-indicator` verde);
    * *Futuro:* `"Data Futura (Aguardando Entrega)"` (azul suave).
  * **Alertas Contextuais Corporativos:**
    * Para datas passadas não conferidas: banner informativo âmbar com explicação contábil e botão de atalho rápido `"Ir para Recebimento de Hoje (DD/MM/AAAA) →"`;
    * Para datas futuras: banner azul informativo com botão `"Ver no Painel de Corte →"`;
    * Para datas já conferidas: card de sucesso com nome do operador que conferiu e data/hora.
  * **Tabela e Formulário:**
    * Inputs numéricos `.input-entregue` e botões de ação ("Preencher com Valores Esperados" e "Confirmar Recebimento e Dar Entrada") são renderizados **estritamente quando `$podeConferir === true`**;
    * Para datas passadas bloqueadas, a tabela opera em modo somente leitura com travessão (`—`) indicando campo inativo;
    * Barra de filtros: input date recebeu limite `max="<?php echo $dataHoje; ?>"`, e botão de atalho para voltar a "Hoje" quando navegando fora da data atual.

* [x] **Homologação e Testes Automatizados:**
  * Nova suíte `tests/recebimento_bloqueio_datas_test.php` criada com **31 de 31 asserções aprovadas com 100% de sucesso**;
  * Suíte de encomendas e gestão de fornecedores da Fase 11 (`tests/fase11_test.php`) 100% aprovada (70/70);
  * Suíte de salgados fracionados (`tests/salgados_fracionados_test.php`) 100% aprovada (36/36);
  * Suítes de caixa e PDV (`tests/caixa_test.php`, `tests/caixas_simultaneos_test.php`, `tests/pdv_estoque_baixa_test.php`, `tests/pdv_formas_pagamento_test.php`) 100% mantidas e aprovadas.

---

### [x] Bloqueio Estrito de Recuperação de Senha para Contas Pendentes de Primeiro Acesso

* [x] **Diagnóstico da Vulnerabilidade Operacional:**
  * No fluxo de **Recuperação de Senha** (`/recuperar-senha`), o sistema permitia que um CPF cadastrado na instituição que ainda estivesse com status pendente de Primeiro Acesso (sem senha definida e sem formalização do aceite dos Termos de Uso) solicitasse código e redefinisse uma nova senha;
  * Isso permitia contornar o Primeiro Acesso obrigatório e o aceite legal dos Termos e Políticas da Cantina, além de permitir redefinir uma credencial que sequer existia ainda.

* [x] **Blindagem no Backend (`app/controllers/AuthController.php`):**
  * `recuperarSenhaSolicitar()`: adicionada validação de 11 dígitos no CPF e checagem via `Responsavel::isPendentePrimeiroAcesso($resp)`. Se pendente, grava log de segurança (`recuperar_senha_conta_pendente`), emite aviso flash em amarelo/warning orientando o Primeiro Acesso e redireciona imediatamente para `/primeiro-acesso?cpf=<cpf_higienizado>`;
  * `recuperarSenhaCodigo()` e `recuperarSenhaRedefinir()`: defesa em profundidade que consulta o registro no banco a partir da sessão (`_rec_responsavel_id`); caso a conta esteja pendente de primeiro acesso, a sessão é limpa de imediato (`Session::remove('_rec_*')`), a mutação é barrada e o usuário é redirecionado ao Primeiro Acesso sem alteração de dados.

* [x] **Melhorias de Interface e Usabilidade:**
  * `app/views/auth/primeiro_acesso_cpf.php`: adicionada formatação visual automática do CPF no evento `DOMContentLoaded` quando o campo é pré-preenchido via query string (`?cpf=...`);
  * `app/views/auth/recuperar_senha.php`: adicionado link corporativo sutil direcionando para o "Primeiro Acesso &rarr;" ao lado do link "Voltar para o Login", guiando novos titulares.

* [x] **Homologação e Testes Automatizados:**
  * Nova suíte `tests/recuperar_senha_bloqueio_pendente_test.php` criada com **17 de 17 asserções aprovadas com 100% de sucesso**;
  * Suíte de autenticação da Fase 6 (`tests/fase6_test.php`) aprovada com **87 de 87 asserções (100%)**;
  * Suíte de limites e rate limiting de Primeiro Acesso (`tests/primeiro_acesso_limite_tentativas_test.php`) 100% aprovada;
  * Suíte de ciclo e alertas (`tests/auth_flow_test.php`) 100% aprovada.

---

### [x] Resiliência e Persistência de Cobrança Pix no Recarregamento da Página (F5)

* [x] **Diagnóstico da Necessidade:**
  * No **Portal da Família** (`/portal/carteira`), ao gerar uma cobrança Pix dinâmica para recarga e pressionar **F5** (ou atualizar a tela no navegador), o QR Code e o cronômetro regressivo de 15 minutos desapareciam, voltando ao estado inicial vazio *"Nenhuma cobrança ativa no momento"*;
  * Como a cobrança ainda possuía validade bancária ativa (15 minutos), o responsável ficava sem acesso ao código "Copia e Cola" e ao QR Code vetorial, sendo forçado a gerar um novo Pix ou perder o acompanhamento do pagamento em andamento.

* [x] **Arquitetura de Persistência e Otimização O(1) de Alta Performance:**
  * **Ponteiro Direto O(1) e Sessão (`app/services/PixService.php`):**
    * Ao gerar a cobrança via `PixService::gerarCobrancaPix()`, a aplicação persiste o payload completo, SVG vetorial e formatações no cache por `txid`, vincula o identificador à sessão do titular (`_pix_ativo_txid_{responsavel_id}`) e grava um ponteiro direto ultraleve `storage/cache/pix/responsavel_{responsavel_id}.json`;
    * Implementado `PixService::obterCobrancaPendenteResponsavel($responsavelId)` com busca estritamente **O(1)** (zero varredura de diretórios `glob()`, zero ordenação `usort()`), consultando imediatamente a sessão e o ponteiro direto em disco;
    * Validação estrita de status: se a cobrança foi paga, cancelada ou expirada (tempo atual > `expira_em`), o ponteiro e a sessão são limpos de forma atômica e o método retorna `null`;
    * Em `PixService::consultarStatus()`, adicionado reconhecimento de status `'pago'` no cache (simulação, mock ou webhook), efetuando a remoção do ponteiro ativo e a higienização da sessão;
    * Em `PixService::cancelarCobranca()`, o status é gravado como `'cancelado'` e os ponteiros são desalocados.

* [x] **Controlador e Rotas (`app/controllers/CarteiraController.php` e `index.php`):**
  * `CarteiraController::index()`: busca cobrança ativa pendente via `PixService::obterCobrancaPendenteResponsavel($responsavelId)` e injeta `'pixAtivo'` no template;
  * `CarteiraController::statusPix()` e `simularPagamento()`: ao liquidar o Pix, limpam a pendência ativa e retornam o novo saldo unificado;
  * `CarteiraController::cancelarPix()`: nova action registrada com rota `POST /portal/recarga/cancelar` sob permissão estrita `ROLE_RESPONSAVEL`.

* [x] **Interface e Experiência do Usuário (`app/views/portal/carteira.php`):**
  * **Renderização SSR Instantânea no F5:** Se houver cobrança pendente dentro da validade, a view renderiza o container `#pix-resultado-ativo` diretamente no HTML inicial, com o valor exato, QR Code SVG, código Copia e Cola e o tempo restante real recalculado com base no timestamp de expiração (sem reiniciar para 15:00);
  * **Retomada Automática via JavaScript:** No evento `DOMContentLoaded`, o frontend detecta a cobrança ativa, inicializa `pixTxidAtual`, dispara o cronômetro regressivo com os segundos restantes reais e retoma o polling assíncrono em segundo plano;
  * **Ação Voluntária de Cancelamento:** Adicionado botão sutil corporativo `"Cancelar cobrança"` que cancela a pendência no servidor e restaura o painel para o estado limpo de nova recarga.

* [x] **Homologação e Testes Automatizados:**
  * Nova suíte `tests/pix_f5_resilience_test.php` criada com **17 de 17 asserções aprovadas com 100% de sucesso** (cobrindo geração, restauração no F5, substituição por nova cobrança, cancelamento voluntário, não recuperação após pagamento e expiração por tempo);
  * Suíte da Carteira Familiar da Fase 9 (`tests/fase9_test.php`) 100% aprovada (**69 de 69 asserções**);
  * Suíte Pix Balcão PDV (`tests/pdv_pix_balcao_test.php`) 100% aprovada (**17 de 17 asserções**);
  * Suíte de baixa física de estoque PDV (`tests/pdv_estoque_baixa_test.php`) 100% aprovada (**11 de 11 asserções**).

---

### [x] Blindagem contra Quebra de Titularidade (IDOR) no Portal da Família (2026-10-13)
* [x] **Diagnóstico da Forçagem de Erro:**
  * Identificado que requisições com IDs arbitrários em `GET /portal/alergias?aluno=<id>` preservavam o sigilo de dados (não vazavam informações de outras famílias), mas realizavam um fallback silencioso para o primeiro dependente da conta sem disparar mensagem de erro ou registro de segurança;
* [x] **Blindagem e Rejeição Ativa nos Controladores (`app/controllers/PortalController.php`):**
  * `alergias()`: Validação estrita de titularidade via `alunoPertence()`. Caso o ID pertença a outra família ou não exista, gera registro imediato em `logs_seguranca` (`acesso_negado_idor`), emite alerta flash corporativo (`alert-enterprise-danger`: *"Você não tem permissão para visualizar ou gerenciar as restrições alimentares deste aluno."*) e redireciona limpando a query string;
  * `alergiasSalvar()`: Validação mandatória no payload POST; se o campo oculto `aluno_id` for adulterado no HTML, despacha evento `tentativa_idor_mutacao` para `logs_seguranca`, define alerta flash e bloqueia categoricamente a gravação;
  * `agendamento()`, `agendamentoSalvar()` e `pedidos()`: Extensão da mesma blindagem estrita para todas as rotas familiares dependentes de `aluno_id`;
* [x] **Ajuste no Core de Segurança (`app/core/Auth.php`):**
  * `Auth::logSecurityEvent()` atualizado com `JSON_UNESCAPED_SLASHES` para evitar escapes desnecessários de rotas em `detalhes_json`;
* [x] **Homologação e Testes Automatizados:**
  * Criada a suíte `tests/portal_idor_security_test.php` com **20 de 20 asserções aprovadas com 100% de sucesso**.

---

### [x] Verificação e Homologação da Trava Rígida de Corte no Portal da Família (2026-10-13)
* [x] **Auditoria da Regra de Negócio RN-02:**
  * Trava de encerramento pontual às 08:00 para o turno matutino e às 13:30 para o turno vespertino validada tanto na camada de visualização (`app/views/portal/agendamento.php`) quanto na camada transacional de domínio (`app/models/Pedido.php` e `app/controllers/PortalController.php`);
* [x] **Comportamento Visual e Transacional:**
  * Para o turno matutino em data com corte encerrado (como o próprio dia letivo após as 08:00), o sistema impede a abertura do formulário de comanda de compras, apresentando o card de aviso: *"Corte Operacional Encerrado — O horário limite de compras para o turno matutino (08:00) foi atingido. Novos agendamentos para esta data foram finalizados."*;
  * Tentativas forçadas via POST rejeitam imediatamente a operação com `DomainException`: *"Agendamento bloqueado: Horário de corte atingido para o turno matutino (08:00)."*;
* [x] **Credenciais de Teste Homologadas:**
  * Responsável: **Juliana Lima Santos**
  * CPF: `111.222.333-44`
  * Senha: `Familia@123`
  * Dependente Vinculado: **Lucas Santos** (Matrícula / ID 255, Turma: Maternal A, Turno: **matutino**);
  * Saldo Disponível: R$ 100,00.

---

### [x] Seeder Oficial de Pedidos e Compras da Semana Atual com Matrículas Reais (2026-10-14)
* [x] **Criação do Seeder Dedicado `database/seed_pedidos_semana_atual.php`:**
  * Desenvolvido para suprir a demanda operacional sem rodar testes automatizados com dados fictícios ("Fake", "Teste", "Ausente");
  * Higienização profunda prévia: eliminação de mais de 128 produtos fakes gerados por suítes de teste antigas (`TEST-%`, `PDV-BLOQ-%`, `PRD-ED-%`), remoção de alunos/responsáveis temporários e restauração estrita da base oficial da escola;
  * Base 100% oficial e auditada: **19 turmas oficiais**, **195 responsáveis familiares**, **232 alunos reais** e **12 produtos oficiais**;
  * Semeadura de 50 pedidos reais e 100 tickets térmicos na semana letiva atual (12 a 16 de Outubro de 2026):
    * Terça-feira (13/10): 12 pedidos com status `entregue` e tickets impressos (matutino e vespertino);
    * Quarta-feira (14/10 - Hoje): 14 pedidos (matutino `entregue` com tickets impressos; vespertino `agendado` com tickets ativos);
    * Quinta-feira (15/10): 12 pedidos com status `agendado` e tickets ativos;
    * Sexta-feira (16/10): 12 pedidos com status `agendado` e tickets ativos;
  * Lanches diversificados e saudáveis com respeito a restrições alimentares de cada aluno;
  * Injeção de R$ 1.840,00 em recargas Pix e débitos correspondentes em `transacoes_carteira`, com conciliação matemática dos saldos;
  * Vendas de balcão reais no PDV registradas para colaboradores reais (desconto em folha) e alunos avulsos.

---

### [x] Resolução Definitiva de Botões e Erro 500 na Tela de Arrecadação Financeira (2026-10-15)
* [x] **Diagnóstico e Correção da Variável `$dados` no Relatório A4 / PDF:**
  * O método `PdfService::renderView()` executa `extract($_viewVars, EXTR_OVERWRITE)`. Como a view `arrecadacao_pdf.php` esperava tanto variáveis extraídas quanto o array `$dados` em si, a chamada a `$dados['total_transacoes_arrecadacao']` disparou a `ErrorException: Undefined variable $dados` no PHP 8.2;
  * Injetada a chave `dados` automaticamente em `PdfService::renderView()` e nos métodos `arrecadacaoImprimir()` e `arrecadacaoPdf()` em `RelatoriosController.php`;
  * Aplicada blindagem defensiva no topo de `arrecadacao_pdf.php` e operadores `?? 0` em todas as colunas de totalização do rodapé da tabela diária;
* [x] **Arquitetura Resiliente de Botões e Atalhos (`arrecadacao.php`):**
  * Substituídos os botões com atributos de formulário por links `<a>` nativos com comportamento duplo: se o JavaScript estiver ativo, eles leem dinamicamente as datas atuais dos seletores e abrem a aba (`window.open`) ou disparam download sem risco de bloqueio por popup blocker; se o JavaScript estiver inativo, os atributos `href` já apontam para a URL completa do período;
  * Botões de atalho de data ("Hoje", "Ontem", "Esta Semana", "Este Mês", "Mês Anterior") convertidos em links `<a>` com disparo direto e submissão rápida, impedindo qualquer travamento em navegadores modernos;
* [x] **Estilização Visual Imune a Cache:**
  * Injetados estilos flex inline diretamente nos 5 cards do `stat-strip` de Cash-In, eliminando qualquer risco de quebra de layout por cache local do arquivo `custom.css`;
  * Incrementada a versão dos assets no layout `admin.php` para `?v=6.0.2`;
  * Ajustado o botão "← Voltar à Tela Anterior" em `app/views/errors/500.php` para fechar a aba caso não haja histórico de navegação (`window.close()`).
* [x] **Homologação:**
  * Suíte automatizada `tests/arrecadacao_dre_regimes_test.php` executada e **100% aprovada (89 de 89 asserções)**.

---

### [x] Eliminação Definitiva do Corte à Direita em Todos os PDFs do Sistema (2026-10-15)
* [x] **Diagnóstico Óptico e Geométrico de Sub-Pixel no Chromium:**
  * Identificado que no motor Chromium (Gotenberg 8), o uso de `@page { margin: 10mm 12mm 10mm 12mm; }` combinado com tabelas em `width: 100% !important; border-collapse: collapse;` fazia com que a borda preta externa de 1px da última coluna caísse exatamente sobre a linha limite do *MediaBox/CropBox* de impressão. Isso provocava o descarte (clipping) sub-pixel da metade externa da linha, deixando a borda direita falhada ou invisível ao ser visualizada no leitor nativo do Chrome e em impressoras físicas;
  * Identificada quebra de texto inadequada no cabeçalho `PARTICIPAÇÃO` da tabela de arrecadação (quebrava a letra 'O' para a segunda linha devido a largura insuficiente de 12%);
* [x] **Calibração Óptica Simétrica Homologada (14mm):**
  * Padronizado `@page { size: A4 portrait; margin: 10mm 14mm 10mm 14mm; }` (e `size: A4 landscape; margin: 10mm 14mm 10mm 14mm;` para DRE e relatórios horizontais), garantindo margens laterais físicas simétricas e nobres de 14,0mm com traço de borda contínuo `[0, 0, 0, 255, 255, 255]` e zero clipping;
  * Ajustado o contêiner em `@media screen` para `padding: 10mm 14mm;` para espelhar perfeitamente a visão física na tela;
  * Calibradas as larguras de colunas da Tabela 1 em `arrecadacao_pdf.php` (Canal: 30%, Origem: 27%, Transações: 12%, Total: 16%, Participação: 15%), garantindo que palavras nunca quebrem;
  * Calibradas as larguras da Tabela 3 (Data: 11%, Dia: 10%, Recarga Pix: 13%, Recarga Din: 12%, Venda Din: 12%, Venda Pix: 12%, Arrecadado Dia: 15%, Consumo Saldo: 15%);
  * Injetado `padding-right: 2px;` nos elementos de cabeçalho (`.school-meta-col`, `.header-meta`, `.emission-date`) para respiro de segurança;
  * Injetado `padding: 3.5px 6px !important;` nas células de tabelas para respiro visual dos números monetários;
* [x] **Propagação Uniforme em Todos os 10 Relatórios do Sistema:**
  1. `app/views/relatorios/arrecadacao_pdf.php`
  2. `app/views/relatorios/extrato_aluno_pdf.php`
  3. `app/views/relatorios/corte_pdf.php`
  4. `app/views/relatorios/desconto_folha_pdf.php`
  5. `app/views/relatorios/desconto_folha_individual_pdf.php`
  6. `app/views/relatorios/fechamento_caixa_pdf.php`
  7. `app/views/relatorios/med_negativados_pdf.php`
  8. `app/views/relatorios/vendas_alimento_pdf.php`
  9. `app/views/relatorios/estoque_movimentacoes_pdf.php`
  10. `app/views/financeiro/dre_pdf.php`
* [x] **Ponto Seguro de Rollback Criado Conforme Solicitação:**
  * Tag Git: `rollback-pdf-ponto-seguro`
  * Branch Git: `rollback-pdf-ponto-seguro`
  * Comando para reverter imediatamente se desejado: `git checkout rollback-pdf-ponto-seguro` ou `git reset --hard rollback-pdf-ponto-seguro`;
* [x] **Validação e Testes:**
  * Auditoria óptica via Python (`pypdfium2` a 288 DPI) confirmando simetria milimétrica perfeita (14.0mm esquerda x 13.8mm direita, diferença de 0.18mm) e zero corte em todos os relatórios;
  * Suíte `tests/teste_todos_pdfs.php` ampliada para cobrir todos os 10 relatórios A4: **10 de 10 relatórios aprovados com 100% de sucesso**;
  * Suíte `tests/arrecadacao_dre_regimes_test.php`: **89 de 89 asserções aprovadas com 100% de sucesso**;
  * Suíte `tests/fase23_test.php`: **220 de 220 asserções aprovadas com 100% de sucesso**.

* [x] **Ajuste Visual de Navegação na Barra Lateral (Sidebar):**
  * Corrigida a marcação do menu ativo na view de Arrecadação Financeira & Fluxo de Entradas (`/relatorios/arrecadacao`);
  * O controlador `RelatoriosController::arrecadacao()` passava `'activeMenu' => 'relatorios'`, ativando erroneamente o link de "Relatórios Gerenciais";
  * Ajustado para `'activeMenu' => 'arrecadacao'`, ativando de forma precisa o link "Arrecadação & Entradas" e mantendo "Relatórios Gerenciais" no estado neutro correto;
  * Teste `tests/arrecadacao_dre_regimes_test.php` expandido com validação automatizada de renderização da sidebar (91/91 asserções 100% aprovadas).

* [x] **Correção do Botão "Exportar PDF (A4 Timbrado)" em `/relatorios/devedores`:**
  * Diagnosticada a causa raiz: a rota `/admin/contestacoes/pdf` (para onde o botão apontava) e as rotas `/relatorios/devedores/pdf` e `/relatorios/devedores/imprimir` não estavam registradas na tabela do Front Controller `index.php`, resultando em HTTP 404 ao clicar no botão;
  * Registradas formalmente em `index.php` as rotas:
    - `GET /relatorios/devedores/pdf` -> `RelatoriosController::devedoresPdf`
    - `GET /relatorios/devedores/imprimir` -> `RelatoriosController::devedoresImprimir`
    - `GET /admin/contestacoes/pdf` -> `AdminController::contestacoesPdf`
  * Implementados em `RelatoriosController` os métodos `devedoresPdf()` (download do arquivo binário PDF via Gotenberg) e `devedoresImprimir()` (espelho HTML A4 para impressão direta no navegador), ambos com suporte completo aos filtros de busca e status;
  * Atualizado `AdminController::contestacoesPdf()` com suporte a filtros de busca e guarda defensiva `if (!headers_sent())`;
  * Atualizada a view `app/views/relatorios/devedores.php`:
    - Botão "Exportar PDF (A4 Timbrado)" atualizado para a rota nativa `/relatorios/devedores/pdf` preservando os parâmetros de busca e status da URL;
    - Adicionado botão complementar corporativo "Visualizar / Imprimir (A4)" (`/relatorios/devedores/imprimir`) abrindo em nova aba;
    - Injetado listener Vanilla JS para atualização dinâmica dos links `href` em tempo real ao digitar no campo de busca ou alterar o select de situação;
  * Aprimorado o template `app/views/relatorios/med_negativados_pdf.php` para exibir CPF formatado (`000.000.000-00`), contato completo (WhatsApp, E-mail ou Telefone) e dependentes vinculados com turma;
  * Criada suíte de testes `tests/teste_devedores_pdf_rotas.php` e executados testes HTTP reais no Apache via Docker (9/9 requisições HTTP 200 OK com PDF 1.4 binário válido de 38 KB).

* [x] **Erradicação Completa das Confirmation Boxes Nativas (`confirm()`) do Navegador:**
  * Implementado o Sistema Corporativo Unificado de Confirmação (`assets/js/app.js`): função assíncrona `window.confirmarAcao(options)` e alias `window.confirmModal` gerando dinamicamente o modal `#modalConfirmacaoSistema` com estilização `.modal-enterprise` e `.modal-confirm-enterprise`;
  * Calibrados no `assets/css/custom.css` o `z-index: 1075` e backdrop em `1070`, permitindo sobreposição perfeita inclusive dentro de modais pré-existentes (como no modal de Fechamento de Caixa `#modalFecharCaixa`);
  * Implementados interceptores declarativos universais no `document` para formulários e botões/links com atributos `data-confirm`, `data-confirm-title`, `data-confirm-type` e `data-confirm-btn`;
  * Implementada rotina de migração automática preventiva no `DOMContentLoaded` (`inicializarConfirmacaoCorporativa`);
  * Refatoradas cirurgicamente todas as telas do sistema que possuíam caixas nativas:
    - Fechamento de Caixa (`/operacional/caixa` e `/operacional/fechamento-caixa`): função `confirmarFechamento(event)` convertida para confirmação corporativa;
    - Registro de Perdas de Estoque (`/estoque/perdas`): função `validarEnvioPerda(event)` convertida para confirmação corporativa;
    - Estorno de Vendas (`/operacional/estornos`): fallback convertido para `window.confirmarAcao`;
    - Entrada de XML NF-e (`/estoque/importar-xml/conferir`): botões de cancelamento convertidos para `data-confirm`;
    - Módulos de Administração (`/admin/alunos`, `/admin/turmas`, `/admin/colaboradores`, `/admin/produtos`, `/admin/categorias`, `/admin/calendario`): formulários de exclusão/inativação e suspensão emergencial convertidos para `data-confirm`;
  * Versão dos assets elevada para `?v=6.1.0` em `Controller.php`, `admin.php` e `portal.php`;
  * Criada a suíte `tests/teste_modais_confirmacao.php` com 35 asserções aprovadas com 100% de sucesso e garantia de ZERO arquivos de view utilizando `confirm()` nativo.

---

### [x] Documentação Final de Manutenção do Sistema e Modo Manutenção (Passo 6)
* [x] **Criação do Manual Definitivo de Manutenção (`docs/MANUTENCAO.md`):**
  - Visão geral completa: propósito, público-alvo, dores resolvidas e módulos construídos;
  - Stack técnica e ambientes: PHP 8.2 nativo MVC, MySQL 8.0 PDO, Vanilla JS, Bootstrap 5.3.3 local e Gotenberg 8 Chromium Headless;
  - Guia de execução local passo a passo com comandos do Docker Compose;
  - Mapa detalhado de pastas e arquivos com orientações de quando e como mexer;
  - Banco de dados e persistência: ciclo de vida das 26 migrações, runner e integridade referencial;
  - Autenticação e RBAC: login segregado (Responsável vs Equipe interna), 4 perfis de permissão e proteção de rotas;
  - Guias práticos com exemplos: como adicionar uma nova tela, como adicionar um novo campo e como alterar uma regra de negócio sem quebrar o sistema;
  - Roteiro de testes automatizados e manuais, verificação de logs e diretrizes rígidas de segurança (Prepared Statements estritos, CSRF, XSS, RBAC, .htaccess e LGPD);
  - Seção anti-slop e anti-regilamento com lista do que NUNCA fazer.
* [x] **Criação do Guia Prático para Pedir Mudanças à IA (`docs/COMO-PEDIR-MUDANCAS.md`):**
  - Guia acessível para pessoas leigas solicitarem alterações seguras a assistentes de IA;
  - Regra de ouro da leitura mandatória da documentação viva antes de alterar arquivos;
  - Checklist antes de aceitar alterações entregues pela IA;
  - 8 modelos de prompts prontos e adaptados especificamente para a stack do Cantina Web:
    1. Adicionar campo em cadastro existente;
    2. Criar uma nova tela ou funcionalidade;
    3. Corrigir um erro ou comportamento inesperado;
    4. Alterar uma regra de negócio;
    5. Ajustar visual conforme o `docs/DESIGN.md`;
    6. Criar um relatório em PDF A4 ou filtro analítico;
    7. Fazer uma revisão/auditoria de segurança pós-mudança;
    8. Preparar as alterações para commit no Git.
  - Seção de contenção caso a IA tente alterar a stack ou desviar do padrão arquitetural do projeto.
* [x] **Ativação do Modo Manutenção nos Arquivos de Contexto (`AGENTS.md` e `CLAUDE.md`):**
  - Protocolo estrito de 7 passos antes de qualquer alteração e 5 passos depois de qualquer alteração;
  - Reforço das diretrizes inegociáveis de segurança, transações atômicas, soft delete, design corporativo sóbrio e preservação da stack.
* [x] **Status de Pendências:**
  - Nenhuma pendência técnica ou funcional existente.
  - Todas as 24 fases do `docs/PLANO.md`, a revisão de segurança e a documentação final estão 100% concluídas e homologadas.

* [x] **Configuração de Deploy Manual na Hostnet (Passo 7):**
  - **Arquivo de Exclusões (`deploy-exclude.txt`):** Criado na raiz do projeto para isolar estritamente o código de produção, excluindo `.git/`, `.github/`, `docs/`, `tests/`, `.agent/`, `.agents/`, `scratch/`, `docker-compose.yml`, segredos, dumps, logs locais e arquivos temporários.
  - **Workflow do GitHub Actions (`.github/workflows/deploy-hostnet.yml`):** Criado com disparo manual exclusivo (`workflow_dispatch`), garantindo que o deploy não ocorra automaticamente em pushes.
  - **Rotina de Backup Automático:** O workflow verifica se já existem arquivos na pasta de destino da Hostnet e gera um arquivo compactado `.tar.gz` em `~/deploy-backups/` antes de enviar os novos arquivos.
  - **Deploy com rsync:** Sincronização via SSH utilizando `rsync -avz` respeitando o `deploy-exclude.txt` e sem a flag destrutiva `--delete` no primeiro deploy.
  - **Secrets Necessários Mapeados:** `HOSTNET_HOST`, `HOSTNET_USER`, `HOSTNET_PORT`, `HOSTNET_PATH` e `HOSTNET_SSH_KEY`.
  - **Status do Primeiro Deploy:** Executado com 100% de sucesso via GitHub Actions (**Deploy Hostnet #3**, duração total de 23s com sincronização rsync em 19s). Todos os arquivos de produção foram transferidos e isolados na Hostnet com sucesso!
  - **Banco de Dados & Migrações:** Banco MySQL configurado no host `web165` com nível de segurança `Livre`. Todas as 30 migrações oficiais foram aplicadas no servidor com 100% de sucesso!
  - **Remoção de Arquivos Padrão:** Removidos `index.html` e `404.html` pré-instalados da Hostnet que sobrepunham o Front Controller.
  - **Portabilidade Linux ext4:** Autoloader PSR-4 aprimorado para normalização de pastas em minúsculo (`app/core`, `app/controllers`, etc.) e Router com suporte a prefixos em proxies reversos.
  - **Status Final em Produção:** Sistema 100% operacional, homologado e online na Hostnet!

* [x] **Carga de Dados de Teste e Utilitário de Limpeza Pré-Lançamento (Passo 8):**
  - **Exportação e Carga no MySQL de Produção (Hostnet):** A base de dados completa do ambiente local foi exportada e importada com sucesso no servidor `web165`, populando:
    * 232 alunos ativos matriculados com fotos, restrições e vínculos;
    * 195 responsáveis familiares cadastrados com CPFs e saldos de carteira para testes;
    * 14 produtos cadastrados em 4 categorias com preços, alérgenos e controle de estoque;
    * 19 turmas e séries escolares cadastradas;
    * 71 pedidos e agendamentos semanais simulados para validação do corte matutino e vespertino;
    * Sessões de caixa abertas/fechadas, despesas operacionais simuladas e DRE com dados reais.
  - **Criação do Utilitário de Limpeza Pré-Lançamento (`database/reset_dados_teste.php`):**
    * Suporte dual de execução: CLI (via SSH) e HTTP protegido por token (`migration_token`);
    * Dois modos de operação: `transacional` (limpa movimentações de teste, zera carteiras para R$ 0,00 e zera estoque, mantendo alunos, responsáveis e produtos intactos) e `total` (reset completo de fábrica);
    * Exceção de segurança adicionada em `database/.htaccess` via `<FilesMatch "^(runner|reset_dados_teste)\.php$">`;
    * Arquivo enviado e sincronizado no servidor Hostnet;
    * Testado com sucesso via CLI (dry run de segurança) e via Web com validação de token (HTTP 403 sem token e HTTP 200 com tela de checklist corporativo).

* [x] **Unificação da Pré-visualização de Impressão e Exportação em PDF (Passo 9):**
  - **Contexto Operacional e Diagnóstico:**
    * O ambiente de hospedagem gerenciada da Hostnet não permite contêineres Docker nem Chromium headless em background (Gotenberg 8), tornando inviável a compilação binária de PDFs com fidelidade CSS nativa via servidor;
    * Em contrapartida, as telas de pré-visualização HTML simétricas do sistema (`ticket_80mm.php`, `ticket_a4.php`, `corte_pdf.php` e `fechamento_caixa_pdf.php`) contam com folhas de estilo estritas `@media print`, regras `@page` milimétricas e layout visual 100% perfeito em todos os navegadores desktop e móveis (Chrome, Edge, Safari, Firefox).
  - **Melhorias e Ajustes Implementados:**
    * **Unificação na Tela de Tickets (`app/views/operacional/tickets.php`):**
      - Substituídos os botões separados de download de PDF cru por um botão de destaque: **"Imprimir / Salvar PDF (A4)"** e botão **"Bobina Térmica (80mm)"**;
      - Na tabela de turmas, unificadas as ações em dois botões coesos: `Imprimir / PDF A4` e `80mm`.
    * **Barra de Controle Superior dos Previews (`ticket_80mm.php`, `ticket_a4.php` e `corte_pdf.php`):**
      - Atualizado o botão de ação principal para **"Imprimir ou Salvar em PDF"** com ícone de impressora/arquivo e acionamento instantâneo via `window.print()`;
      - Removidos os links de download direto de PDFs binários crus deformados;
      - Mantidos os botões de alternância de formato (`Folha A4` / `Bobina 80mm`) e fechamento de aba (`window.close()`).
    * **Redirecionamento Defensivo nos Controladores (`TicketsController.php` e `PedidosController.php`):**
      - Requisições diretas ou legadas aos endpoints `/pdf` (`tickets/lote/pdf`, `tickets/turma/{id}/pdf`, `tickets/imprimir/{id}/pdf` e `corte/pdf`) agora redirecionam suavemente para o respectivo preview HTML oficial de impressão (`/lote`, `/turma/{id}`, `/imprimir/{id}` e `/corte/imprimir`), garantindo que nenhum usuário receba documentos corrompidos;
    * **Sincronização em Produção e Testes Remotos:**
      - Arquivos atualizados transferidos com sucesso para a Hostnet via SCP;
      - Testes automatizados executados remotamente com login autenticado de `gestor.cantina`, validando a presença e funcionamento de todos os novos botões com 100% de aprovação.

* [x] **Calibração Universal de Impressão e Eliminação de Cabeçalhos/Rodapés do Navegador (Passo 10):**
  - **Contexto e Diagnóstico Técnico:**
    * Ao utilizar o diálogo nativo do Chromium (*"Salvar como PDF"* ou *"Imprimir"*), a presença de margens físicas em `@page` reservava espaço periférico onde o navegador injetava automaticamente a URL, título da página, numeração (`1 of 1`) e data/hora;
    * Além disso, a visualização de Bobina Térmica 80mm enviada para impressora laser A4 multifuncional comum (como a Kyocera do operador) gerava faixas estreitas divididas em múltiplas folhas A4;
  - **Soluções Implementadas em Todas as Views de Impressão/PDF:**
    * **Eliminação Universal de Metadados do Navegador via CSS:**
      - Aplicada a regra `@page { size: A4 portrait; margin: 0; }` (ou `size: 80mm auto; margin: 0;`) em 100% dos relatórios e tickets: `corte_pdf.php`, `ticket_a4.php`, `ticket_80mm.php`, `fechamento_caixa_pdf.php`, `dre_pdf.php`, `arrecadacao_pdf.php`, `desconto_folha_pdf.php`, `desconto_folha_individual_pdf.php`, `extrato_aluno_pdf.php`, `vendas_alimento_pdf.php`, `med_negativados_pdf.php` e `estoque_movimentacoes_pdf.php`;
      - As margens institucionais de segurança e estética (10mm 14mm ou 8mm 6mm) foram transferidas para dentro dos contêineres de folha (`.container`, `.doc-page`, `.a4-sheet`) via padding no `@media print`, anulando a área onde o Chrome injeta URL e datas;
    * **Orientação e Clareza de Hardware na Bobina Térmica 80mm:**
      - Inserido banner explicativo amigável em `ticket_80mm.php` alertando que aquele formato contínuo é exclusivo para impressoras térmicas de cupom de balcão (Epson, Elgin, Bematech);
      - Adicionado botão direto **"Usar Folha A4"** para orientar o operador a utilizar o formato de grade com 8 fichas por página sempre que for imprimir em folha A4 em impressoras comuns ou salvar um PDF A4 para recortar lanches;
    * **Deploy em Produção e Testes Automatizados:**
      - Todos os 12 arquivos atualizados foram transferidos para o servidor Hostnet via SCP com sucesso;
      - Suíte de testes automatizados (`tests/fase12_test.php` e `tests/fase5_test.php`) executada com 100% de aprovação (65/65 e 74/74 asserções aprovadas).

* [x] **Correção Imediata do PDV Balcão — Resolução de Escopo de Função no PHP (Passo 11):**
  - **Sintoma:** Tela de contingência `55e247d1-4846-eb88` reportada pelo usuário ao acessar `/operacional/pdv` devido a `Call to undefined function repararUtf8() in pdv.php:701`.
  - **Causa Raiz:** A função auxiliar `repararUtf8()` foi declarada sob o `namespace App\Core;` em `Sanitizer.php`, ficando fora do escopo global das views. Além disso, a chamada era redundante, já que o `Controller::render()` entrega os dados 100% higienizados.
  - **Solução:**
    * Removidas as chamadas redundantes a `repararUtf8()` em `app/views/operacional/pdv.php`;
    * Registrado o helper global `repararUtf8()` no `index.php` (no escopo raiz sem namespace) para resiliência universal;
    * Arquivos atualizados transferidos para a Hostnet via SCP e testados remotamente com retorno de sucesso de 112 KB renderizados sem erros.

* [x] **Remoção de Botões Redundantes de Download de PDF & Blindagem de Planilhas Excel (Passo 12):**
  - **Contexto e Solicitação do Usuário:**
    * Remoção do botão avulso redundante *"Baixar em PDF"* em todas as telas do sistema, consolidando as ações no botão oficial *"Imprimir / Salvar PDF"* (que já abre a pré-visualização A4/80mm perfeita e nativa);
    * Correção de todas as planilhas CSV exportadas pelo sistema que abriam no Microsoft Excel exibindo popup de erro de sintaxe (*"Encontramos um problema com esta fórmula..."*).
  - **Causa Raiz do Erro de Fórmula no Excel:**
    * O motor do Microsoft Excel avalia compulsoriamente como fórmula qualquer texto numa célula que comece com `=`, `+`, `-` ou `@`;
    * No DRE, os marcadores contábeis iniciavam com `(+)`, `(-)` e `(=)` (ex: `(=) RECEITA LÍQUIDA`);
    * Na Arrecadação e Estoque, valores monetários e balanços positivos iniciavam com `+` (ex: `+150,00`, `+50 un`);
    * A sanitização anterior tentava escapar com apóstrofo `'`, que gerava sujeira visível e falhas em versões em português do Excel.
  - **Soluções Implementadas:**
    * **Remoção dos Botões de Download Avulso nas Views:**
      - Atualizadas e padronizadas as views `arrecadacao.php`, `dre.php`, `caixa.php`, `caixa_detalhes.php`, `pdv.php`, `estoque_filtros.php`, `extrato_aluno.php`, `vendas_filtros.php`, `vendas_alimento.php`, `devedores.php`, `cupom_pdv_80mm.php` e `recarga_dinheiro_pdf.php`;
      - Mantidos apenas os botões claros, elegantes e neutros: **"Imprimir / Salvar PDF (A4)"** (ou 80mm) e **"Exportar Planilha (CSV)"**.
    * **Blindagem da Geração de Planilhas CSV (`RelatoriosController.php` e `DreController.php`):**
      - `DreController.php`: Marcadores contábeis convertidos para colchetes seguros: `[+] RECEITA BRUTA`, `[-] DEDUÇÕES`, `[=] RECEITA LÍQUIDA`, `[-] CMV`, `[=] LUCRO BRUTO`, `[-] DESPESAS OPERACIONAIS`, `[=] RESULTADO LÍQUIDO`;
      - `RelatoriosController.php`: Refatorado o método `sanitizarCsvCelula` e `sanitizarCsvLinha` para remover automaticamente o sinal `+` inicial antes de dígitos (`^\+\s*\d`), preservar números negativos e monetários brasileiros (`-50,00`), neutralizar caracteres de fórmula com espaço invisível e passar todas as linhas (inclusive cabeçalhos e totais) pela higienização;
      - Removido prefixo `+` de variação de carteira e balanço de estoque;
      - Script de teste unitário `tests/teste_csv_excel_sintaxe.php` criado e validado com 100% de sucesso;
* [x] **Nova Aba e Fluxo de Entrada Manual de Estoque (Substituição de Entrada XML NF-e por Entrada de Estoque):**
  - **Contexto e Solicitação do Usuário:**
    * A cantina não utiliza notas fiscais eletrônicas (XML) no dia a dia para abastecer o estoque e necessitava de uma opção direta e ágil para dar entrada física em qualquer item do estoque;
    * Troca da aba *"Entrada XML NF-e"* (no menu lateral e no botão de ação da tela de saldos `/estoque`) por uma nova aba dedicada: **"Entrada de Estoque"**;
    * Na nova tela, o operador ou administrador seleciona o produto do cardápio, escolhe/digita o fornecedor e informa a quantidade de itens a adicionar.
  - **Estrutura de Banco de Dados (Migration 032):**
    * Criação de `database/migrations/032_add_fornecedor_to_estoque_movimentacoes.php`, adicionando a coluna `fornecedor VARCHAR(150) NULL AFTER motivo_perda` com índice `idx_mov_fornecedor` na tabela `estoque_movimentacoes`.
  - **Regras de Negócio e Modelo (`app/models/Estoque.php`):**
    * Implementação do método atômico transacional `Estoque::darEntradaManual($produtoId, $quantidade, $fornecedor, $precoCusto, $observacoes, $operadorId)`:
      - Trava com `FOR UPDATE` e validação de quantidade (> 0) e fornecedor (mínimo 2 caracteres);
      - Incremento atômico de `produtos.estoque_atual`;
      - Atualização opcional de `produtos.preco_custo` caso o custo unitário seja informado;
      - Inserção em `estoque_movimentacoes` com tipo `entrada_fornecedor` e o fornecedor preenchido;
      - Registro compulsório de auditoria em `logs_auditoria`.
    * Implementação de `Estoque::listarEntradasRecentes(20)` e `Estoque::listarFornecedoresSugestao()`;
    * Atualização de `listarMovimentacoes` e `contarMovimentacoes` para incluir busca por `fornecedor`.
  - **Controlador (`app/controllers/EstoqueController.php`):**
    * Criação das actions `entrada()` e `entradaSalvar()`, com proteção CSRF e mensagens Flash de feedback.
  - **Interface Visual e Design System (`docs/DESIGN.md`):**
    * **Sidebar (`app/views/layouts/sidebar.php`):** Opção "Entrada XML NF-e" substituída por **"Entrada de Estoque"** (`/estoque/entrada`), disponível tanto para Operadores quanto Administradores;
    * **Tela de Saldos (`app/views/estoque/index.php`):** Botão superior direito atualizado para `+ Entrada de Estoque`;
    * **Nova View (`app/views/estoque/entrada.php`):** Interface corporativa utilitária de 2 colunas com seleção de produto e saldo físico dinâmico, fornecedor com `<datalist>` autocompletar inteligente, quantidade numérica, custo unitário opcional e histórico lateral das últimas 20 entradas registradas com quantidade destacada em verde (`+X un`);
    * **Extrato de Movimentações (`app/views/estoque/movimentacoes.php`):** Exibição do fornecedor na coluna correspondente e botão de atalho `Nova Entrada`.
  - **Rotas e Segurança (`index.php`):**
    * Registradas `GET /estoque/entrada` e `POST /estoque/entrada/salvar` com autorização RBAC para Operadores e Administradores.
  - **Testes Automatizados:**
    * Suíte dedicada `tests/entrada_estoque_manual_test.php` criada com 31 asserções aprovadas com 100% de sucesso;
    * Testes de regressão `tests/estoque_web_test.php` (56/56) e `tests/fase14_test.php` (45/45) executados e aprovados com 100% de sucesso.

---

### [x] Sustentação — Alto Contraste na Barra de Impressão (Lupa Visível) e Ajuste da Coluna Quantidade (2026-10-20)
* [x] **Diagnóstico de Contraste:** Identificado que em `vendas_alimento_pdf.php` e `arrecadacao_pdf.php` a barra de ações `.no-print` possuía fundo branco, tornando invisíveis os controles de zoom e a lupa SVG (brancos sobre branco).
* [x] **Padronização Visual:** Migrada a barra `.no-print` para o tema escuro corporativo `#1e293b` com texto branco e lupa SVG `#cbd5e1` em alto contraste em todas as views de impressão.
* [x] **Correção da Coluna Quantidade:** Em `vendas_alimento_pdf.php`, ampliada a coluna `$wQtd` de 8% para 12% (~21.8mm úteis), eliminando qualquer colisão com a coluna "Valor Unitário".
* [x] **Blindagem CSS:** Adicionados `white-space: nowrap; overflow: hidden;` ao cabeçalho `table.tabela-relatorio th`.
* [x] **Testes Automatizados:** Suíte `tests/lupa_e_coluna_quantidade_test.php` criada com 20 asserções e suíte `tests/teste_todos_pdfs.php` (10 relatórios) aprovadas com 100% de sucesso.
* [x] **Paginação Limpa e Anti-Fatiamento de Tabelas (window.print):** Em `vendas_alimento_pdf.php` e `arrecadacao_pdf.php`, configurado `@page { margin: 12mm 14mm 14mm 14mm; }`, liberado `min-height: auto` e `padding: 0` no `@media print`, aplicado `border-collapse: separate !important; border-spacing: 0 !important;` e `break-inside: avoid !important;` em `<tr>` e `<td>` para eliminar o fatiamento de linhas pelo Chromium.
* [x] **Repetição de Cabeçalhos e Botão de Impressão:** O `thead` agora se repete automaticamente no topo de cada folha A4 subsequente sem sobreposição, e o botão de ação da barra foi padronizado como "🖨 Imprimir / Salvar PDF" via `window.print()` nativo do navegador (padrão oficial para ambiente Hostnet sem Docker).
* [x] **Validação com Suíte Automatizada:** Suíte `tests/paginacao_impressao_tabelas_test.php` (14/14) e `tests/teste_todos_pdfs.php` (10/10) aprovadas com 100% de sucesso.

---

### [x] Sustentação — Reestruturação de Ações Rápidas do PDV: Botão Abrir Caixa, Estorno e Sobras (2026-10-22)
* [x] **Remoção do Botão 'Abrir Caixa' na Barra do PDV:** Removido o botão redundante `Abrir Caixa` do bloco de ações de métricas do PDV (`app/views/operacional/pdv.php`). O botão "Caixa [F7]" permanece preservado, mantendo a gestão centralizada da sessão de caixa em `/operacional/caixa`.
* [x] **Redirecionamento Direto do Botão 'Estorno [F8]':** O botão "Estorno [F8]" foi convertido em link direto de navegação para `/operacional/estornos`. O atalho de teclado `F8` agora também redireciona imediatamente para essa tela.
* [x] **Exclusão do Modal de Estorno de Balcão:** Removido o modal `#modalEstornoBalcao` de `app/views/operacional/pdv.php`, unificando a rotina de estornos na tela dedicada do sistema.
* [x] **Redirecionamento Direto do Botão 'Sobras [F9]':** O botão "Sobras [F9]" foi convertido em link direto de navegação para `/estoque/perdas`. O atalho de teclado `F9` agora também redireciona imediatamente para essa tela.
* [x] **Exclusão do Modal de Sobras do Recreio:** Removido o modal `#modalSobrasRecreio` e as funções JavaScript legadas (`abrirModalSobras`, `alternarTodasSobras`, `atualizarCheckSobras`) de `app/views/operacional/pdv.php`.
* [x] **Atualização dos Testes Automatizados:** Suíte `tests/pdv_web_test.php` atualizada para validar os novos links/atalhos e aprovada com 35/35 asserções (100% de sucesso). Suíte `tests/fase13_test.php` aprovada com 51/51 asserções.

---

### [x] Sustentação — Remoção da Opção e Tela de Entrada XML NF-e (2026-10-22)
* [x] **Remoção do Item no Flyout de Estoque:** Removido o item `Entrada XML NF-e` do flyout do menu Estoque na barra lateral (`app/views/layouts/sidebar.php`). O menu agora apresenta estritamente as 3 opções ativas: *Saldos & Pausa*, *Lançamento de Perdas* e *Entrada de Estoque*.
* [x] **Exclusão da Tela de Entrada NF-e:** Arquivo de visualização `app/views/estoque/importar_xml.php` excluído definitivamente do repositório.
* [x] **Redirecionamento Preventivo em EstoqueController:** O método `importarXml()` foi ajustado para redirecionar acessos à rota legada `/estoque/importar-xml` diretamente para a tela oficial `/estoque/entrada`, acompanhado de mensagem informativa amigável.
* [x] **Atualização de Botões e Links:** Em `app/views/estoque/notas_fiscais.php`, o botão de ação rápida foi atualizado para apontar para `Nova Entrada de Estoque` (`/estoque/entrada`).
* [x] **Homologação das Suítes de Testes Automatizados:** `tests/sidebar_visibility_test.php` (15/15), `tests/operator_ui_sanitization_test.php` (17/17), `tests/estoque_web_test.php` (56/56) e `tests/fase14_test.php` (45/45) todos executados e aprovados com 100% de sucesso.

---

### [x] Sustentação — Despoluição Visual Integral da Tela de Arrecadação Financeira (2026-10-22)
* [x] **Diagnóstico de UX:** Identificado que a tela web `/relatorios/arrecadacao` apresentava tanto o "Detalhamento Diário de Entradas e Consumo" quanto os blocos de listas "Arrecadação por Canal de Pagamento" e "Controle de Custódia da Carteira", gerando poluição visual e duplicando as listas que o relatório em PDF/CSV já fornece.
* [x] **Remoção das Tabelas e Listas na Tela Web:** Removidas tanto a tabela diária quanto a grade analítica de canais e custódia de `app/views/relatorios/arrecadacao.php`. A interface web agora atua estritamente como painel sintetizado de comando com os filtros de data/atalhos e o stat-strip de indicadores consolidados de cash-in e custódia.
* [x] **Preservação Integral nos Relatórios Oficiais:** Todas as listas analíticas (Resumo por Canais de Entrada, Demonstrativo de Custódia e Detalhamento Diário data a data) permanecem integralmente preservadas e geradas na emissão dos documentos oficiais através dos botões "Imprimir / Salvar PDF (A4)" e "Exportar Planilha (CSV)".
* [x] **Atualização e Homologação dos Testes:** Suíte `tests/arrecadacao_dre_regimes_test.php` atualizada e aprovada com 95/95 asserções (100% de sucesso). Suítes `tests/fase6_test.php` (88/88) e `tests/teste_todos_pdfs.php` (10/10) aprovadas com 100% de sucesso.

---

### [x] Sustentação — Carga Sob Demanda na Tela de Contestações Bancárias e Bloqueios Pix MED (2026-10-22)
* [x] **Inicialização com Estado Vazio Corporativo:** Na tela `/admin/contestacoes`, a seção "Contas com Bloqueio ou Saldo Devedor" agora inicia vazia na primeira visita à página, exibindo a mensagem corporativa *"Não há nada para mostrar aqui"* e instruindo o usuário a acionar os filtros. O badge do cabeçalho exibe `0 exibido(s)` e a consulta ao banco não é disparada desnecessariamente.
* [x] **Carga Sob Demanda após Filtragem:** A tabela `#tabelaContestacoes` e a paginação só são renderizadas após interação do usuário (preenchimento da busca, seleção de status ou clique direto no botão *"Filtrar Registros"* via parâmetro `filtrar=1`).
* [x] **Botão Limpar e Autocomplete Preservados:** O botão *"Limpar"* é renderizado condicionalmente apenas quando houver filtro ativo. O dropdown flutuante de sugestões em tempo real (`#buscaSugestoesDropdown`) permanece 100% operacional, submetendo automaticamente o formulário com o titular selecionado.
* [x] **Validação com Testes Automatizados:** Suíte dedicada `tests/contestacoes_carga_sob_demanda_test.php` criada com 15/15 asserções aprovadas. Suítes regressivas `tests/contestacoes_busca_sugestoes_test.php` (27/27) e `tests/desbloqueio_med_modal_test.php` (11/11) executadas com 100% de sucesso.

---

### [x] Sustentação — Migração do Botão de Impressão do Corte para a Aba de Relatórios (2026-10-22)
* [x] **Substituição do Botão em `/operacional/corte`:** Substituído o botão *"Imprimir / Salvar PDF (A4)"* no Painel de Corte do Turno pelo botão azul institucional *"Relatório Corte do Turno"* (`#btnRelatorioCorteTurno`), que redireciona diretamente para o relatório analítico na aba de relatórios (`/relatorios/corte?data=...&turno=...`), preservando a data e o turno selecionados.
* [x] **Nova Tela e Relatório Oficial (`app/views/relatorios/corte.php`):** Criada a tela limpa de emissão do relatório na área de relatórios (`/relatorios/corte`), focada estritamente no formulário de parâmetros (data e turno escolar) e no botão de emissão *"Imprimir / Salvar PDF (A4)"* emitindo diretamente o espelho timbrado oficial via `/relatorios/corte/imprimir` em nova aba, com botão de navegação para o *Painel de Corte Operacional*. Removidos stat-strip, tabela analítica e card de WhatsApp duplicados da tela de relatórios conforme instrução de UX.
* [x] **Controlador e Rotas Oficiais (`RelatoriosController.php` e `index.php`):** Implementados os métodos `corte()`, `cortePdf()` e `corteImprimir()` em `RelatoriosController.php` e registradas as rotas protegidas por RBAC `/relatorios/corte`, `/relatorios/corte/pdf` e `/relatorios/corte/imprimir`.
* [x] **Menu Lateral e Central de Relatórios:** Adicionado o item *Corte do Turno* ao menu suspenso (flyout) da categoria Relatórios no dock lateral (`app/views/layouts/sidebar.php`) e atualizado o Card 6 da Central de Relatórios (`app/views/relatorios/index.php`) para apontar para a nova tela.
* [x] **Validação com Suíte Automatizada:** Criada a suíte `tests/relatorio_corte_turno_test.php` (18/18 asserções aprovadas com 100% de sucesso). Suítes regressivas `tests/dock_sidebar_flyout_test.php` (42/42) e `tests/teste_todos_pdfs.php` (10/10) executadas e aprovadas com 100% de sucesso.

---

### [x] Sustentação — Eliminação Definitiva de Gotenberg, Padronização Universal Print to PDF e Auto-Preenchimento de Turma (2026-10-22)
* [x] **Auto-Preenchimento da Turma no Extrato do Aluno:** No script de autocomplete de alunos em `app/views/relatorios/extrato_aluno.php`, o campo de seleção de Turma (`#selectTurma`) agora é automaticamente preenchido com a turma do estudante selecionado (`selectTurma.value = aluno.turma_id`), sincronizado com o campo `turma_id` retornado pelo endpoint `buscarAlunosAjax()`.
* [x] **Remoção Definitiva do Botão 'Baixar PDF':** Eliminado o botão redundante *"Baixar PDF"* e a função JavaScript `gerarPdfDownload()` em `app/views/relatorios/extrato_aluno.php`. A ação principal oficial permanece estritamente o botão corporativo neutro *"Imprimir / Salvar PDF (A4)"*, que abre o espelho timbrado oficial para emissão e acionamento nativo de impressão ou salvamento como PDF pelo próprio navegador.
* [x] **Eliminação de Gotenberg do Docker Compose:** Removido o serviço `cantina_gotenberg` (Gotenberg 8) de `docker-compose.yml`, mantendo apenas os contêineres essenciais da aplicação (`cantina_app` e `cantina_db`).
* [x] **Configuração Oficial Fixada em 'native_html':** Atualizados `config/config.example.php` e `config/config.php` para fixar `'driver' => 'native_html'` e remover qualquer dependência de URL ou porta do Gotenberg.
* [x] **Desacoplamento Completo em `PdfService.php`:** O método `htmlToPdf()` foi neutralizado para retornar `null` imediatamente sem efetuar cURL para portas externas nem gerar falsos alarmes de contingência no log, consolidando os espelhos HTML A4 com `@media print`.
* [x] **Alinhamento dos Controladores:** Em `RelatoriosController.php`, `CaixaController.php`, `DreController.php` e `AdminController.php`, todos os endpoints de emissão de PDF foram padronizados para entregar diretamente o espelho HTML oficial de alta fidelidade com acionamento de `window.print()` (Print to PDF).
* [x] **Diretriz Mandatória Registrada em `AGENTS.md` e Manuais:** Registrada formalmente no `AGENTS.md`, em `docs/MANUTENCAO.md` e `docs/COMO-PEDIR-MUDANCAS.md` a diretriz absoluta de que a plataforma Hostnet não roda Docker e todo e qualquer PDF no sistema é emitido exclusivamente através do recurso nativo "Print to PDF" do navegador.

---

### [x] Sustentação — Padronização Visual Corporativa do Relatório de Emissão de Vendas da Cantina (2026-10-22)
* [x] **Alinhamento ao Padrão Oficial dos Relatórios (Anti-Slop Enterprise Edition):** A view `app/views/relatorios/vendas_alimento_pdf.php` foi inteiramente reformulada para seguir a mesma identidade visual e hierarquia do Relatório Oficial de Arrecadação Financeira & Fluxo de Entradas.
* [x] **Cabeçalho Oficial Timbrado em 3 Colunas:** Adicionado o logotipo oficial circular do Colégio Monteiro Lobato em alta definição via `PdfService::getLogoDataUri(false)` à esquerda (48px com borda sutil), coluna central com o nome da escola em caixa alta (`COLÉGIO MONTEIRO LOBATO`), título dinâmico do relatório em destaque e subtítulo corporativo (`Sistema de Gestão Cantina Web • Módulo Operacional & Relatórios de Vendas`), bloco de metadados à direita com `Emissão: dd/mm/aaaa hh:mm`, `Unidade: Cantina Geral` e `Documento: A4 Oficial`, delimitado por linha preta sólida de 2px.
* [x] **Caixa de Parâmetros e Filtros (`.param-bar`):** Inserida caixa delimitada com fundo cinza suave `#f8fafc` e borda preta com informações de período apurado e critérios de agrupamento e ordenação ativos.
* [x] **Banners Escuros de Seção (`.section-banner`):** Implementadas faixas em azul marinho corporativo / preto institucional (`#0f172a`) com tipografia branca em caixa alta para a separação clara dos blocos analíticos: `1. Demonstrativo de Vendas da Cantina por Alimento` e `2. Demonstrativo de Consumo por Aluno & Turmas`.
* [x] **Tabela Estilo Excel Corporativa (`table.table-doc-excel`):** Cabeçalho de tabela (`<th>`) atualizado para fundo neutro claro `#f8fafc` com texto em caixa alta 7.5pt e peso 700; células de dados (`<td>`) com fundo branco e bordas finas sólidas; linhas de **Total do dia :** e **Total do período :** padronizadas com fundo `#f8fafc`, bordas limpas e valores destacados; preservação universal das regras de anti-fatiamento de impressão A4.
* [x] **Bloco de Assinaturas Executivo e Metadados:** Inserido rodapé institucional com linhas de assinatura para o Emissor/Operador e Diretoria/Gestão Financeira, além de rodapé com o lema institucional *"Valores para o Futuro!"*.
* [x] **Homologação com Testes Automatizados:** Bateria de testes automatizados executada e 100% aprovada: `tests/fase21_test.php` (127/127), `tests/lupa_e_coluna_quantidade_test.php` (20/20), `tests/paginacao_impressao_tabelas_test.php` (14/14) e `tests/test_todas_possibilidades.php` (15/15 cenários de combinação de filtros e agrupamentos).

---

### [x] Sustentação — Desacoplamento de Cardápio & Categorias com Indexação Direta em Linhas no Flyout do Dock (2026-10-23)
* [x] **Conversão do Ícone de Cardápio no Dock:** O ícone da xícara em `app/views/layouts/sidebar.php` deixou de ser um link direto estático (`<a>`) para `/admin/produtos` e passou a operar como botão de categoria com menu suspenso (`#btnCategoryCardapio` com `data-category="cardapio"` e acionamento por clique ou hover).
* [x] **Novo Painel Flutuante Flyout de Cardápio (`#flyoutCardapio`):** Criado o flyout com cabeçalho azul marinho institucional (`#0f172a`) e título *"Cardápio"*, apresentando as duas rotas em linhas separadas e indexadas:
  * Linha 1: *"Cardápio & Produtos"* (`/admin/produtos`), ativada quando `$activeMenu === 'produtos'`;
  * Linha 2: *"Categorias"* (`/admin/categorias`), ativada quando `$activeMenu === 'categorias'`.
* [x] **Integração no Motor JavaScript (`assets/js/app.js`):** Registrada a chave `cardapio: 'flyoutCardapio'` no mapa de IDs `flyoutIdMap`, habilitando abertura com transição suave em hover (70ms), trava na tela com clique (*pinned*), cálculo dinâmico de posicionamento vertical anti-corte no rodapé e fechamento automático ao mover o cursor para fora.
* [x] **Sinalização Ativa no Controlador (`AdminController.php`):** O método `AdminController::categorias()` agora define explicitamente `'activeMenu' => 'categorias'`, garantindo o destaque visual pontual da segunda linha quando o usuário gerencia categorias.
* [x] **Desacoplamento Visual e Limpeza das Views:**
  * Em `app/views/admin/produtos.php`: removido o botão redundante *"Gerenciar Categorias"*, mantendo o cabeçalho focado exclusivamente na ação de *"Novo Produto"*;
  * Em `app/views/admin/categorias.php`: removido o botão redundante *"← Cardápio"*, deixando a página com título limpo e foco em *"Nova Categoria"*.
* [x] **Cache Busting Universal:** Incrementada a versão dos assets para `v=7.1.0` em `app/core/Controller.php` e nos fallbacks de `app/views/layouts/`.
* [x] **Validação com Suítes de Teste Automatizadas:** Criados e executados `tests/test_sidebar_cardapio.php` (6/6 asserções aprovadas com 100% de sucesso) e `tests/test_views_cardapio.php` (4/4 asserções aprovadas com 100% de sucesso), além de validações das suítes de regressão do MVC e RBAC (`tests/fase2_test.php`, `tests/fase3_test.php`, `tests/fase6_test.php`).

---

### [x] Sustentação — Módulo CRUD de Fornecedores Parceiros na Administração (2026-10-23)
* [x] **Nova Migração `database/migrations/033_create_fornecedores_table.php`:** Criada e aplicada com sucesso a tabela oficial `fornecedores` contendo campos cadastrais completos (`nome_fantasia`, `razao_social`, `cnpj_cpf`, `telefone`, `email`, `contato_responsavel`, `endereco`, `observacoes`, `ativo`, `created_at`, `created_by`, `updated_at`, `updated_by`, `deleted_at`), chaves estrangeiras com `ON DELETE SET NULL` e índices de alta performance. A migração extraiu e inseriu automaticamente todos os 19 fornecedores distintos pré-existentes no histórico de movimentações e notas fiscais, preservando 100% dos dados.
* [x] **Modelo `App\Models\Fornecedor`:** Implementado modelo com métodos `listarTodos()`, `contarTodos()`, `buscarPorId()`, `buscarPorNome()`, `salvar()`, `excluir()` (soft delete) e `listarNomesAtivos()`, com sanitização e Prepared Statements nativos estritos.
* [x] **Integração com Entrada de Estoque (`app/models/Estoque.php`):** Atualizado `Estoque::listarFornecedoresSugestao()` para consultar prioritariamente os fornecedores ativos da nova tabela `fornecedores` (unindo com o histórico caso haja nomes avulsos), permitindo que qualquer fornecedor cadastrado ou alterado no CRUD reflita imediatamente no autocomplete da tela de entrada física (`/estoque/entrada`).
* [x] **Rotas e Controlador (`index.php` e `AdminController.php`):** Registradas rotas sob middleware RBAC restrito a Administradores (`GET /admin/fornecedores`, `POST /admin/fornecedores/salvar`, `POST /admin/fornecedores/excluir`), com validação rigorosa de tokens CSRF e mensagens flash corporativas.
* [x] **Interface Utilitária de Gestão (`app/views/admin/fornecedores.php`):** Criada tela seguindo os princípios de `docs/DESIGN.md` (Anti-Slop Enterprise Edition) com stat-strip métrico (Total, Ativos, Inativos), formulário de busca/filtro por nome, CNPJ ou contato, tabela de alta densidade com `.status-indicator`, modal corporativo assíncrono para inclusão e edição rápida, e exclusão lógica via modal corporativo `data-confirm` (`window.confirmarAcao()`).
* [x] **Padrão de Ouro de Carga Sob Demanda & Botão Limpar Dinâmico:** Implementado o padrão institucional rigoroso:
  * A tela é inicializada com **lista vazia** e componente `partials/empty_state.php` instrutivo (*"Não há nada para mostrar aqui — Utilize os filtros acima e clique em 'Filtrar' para pesquisar fornecedores específicos ou clique em 'Filtrar' para carregar a lista geral com todos os itens"*), sem consumir memória com consultas não solicitadas;
  * Ao clicar em *"Filtrar"* sem preencher campos: carrega a lista geral com todos os fornecedores;
  * Ao preencher termos ou situação e clicar em *"Filtrar"*: carrega a lista personalizada filtrada;
  * **Botão "Limpar" dinâmico:** só é renderizado na tela quando existe uma listagem ativa sendo exibida (`$jaFiltrado === true`). Ao ser acionado, redefine todos os filtros e faz a tabela sumir imediatamente, retornando a tela ao estado limpo inicial;
  * Redirecionamentos de gravação e exclusão preservam a lista aberta via `filtrar=1`.
* [x] **Menu Lateral do Dock (`app/views/layouts/sidebar.php`):** Adicionado o item *Fornecedores* no Flyout 4 (Administração) apontando para `/admin/fornecedores` e mapeado o menu ativo (`$activeMenu === 'fornecedores'`).
* [x] **Bateria de Testes Automatizados (`tests/test_fornecedores_crud.php`):** Criada e executada suíte com 9/9 asserções cobrindo verificação de tabela, criação, busca por ID, filtros de texto, edição, integração com sugestões de estoque, soft delete, estado inicial com lista vazia, botão Limpar dinâmico e integridade no MySQL, aprovada com 100% de sucesso.

---

### [x] Sustentação — Padronização Universal de Design e Cores em Relatórios/PDFs (2026-10-23)
* [x] **Diretriz de Design & Identidade Visual Única:** Refatoração integral de todos os relatórios e espelhos de impressão A4 do sistema, adotando como referências oficiais os modelos homologados de `arrecadacao_pdf.php` e `vendas_alimento_pdf.php`:
  * **Banners de Seção Escuros (`.section-banner`):** Fundo em azul marinho corporativo `#0f172a`, texto branco `#ffffff`, tipografia em caixa alta (uppercase), fonte 8pt bold, respiro de 3.5px por 8px e cantos suaves (2px);
  * **Tabelas Estilo Planilha Excel Corporativa (`table.table-doc-excel`):** Bordas externas e internas nítidas pretas `1px solid #000000`, cabeçalhos `<th>` neutros claros `#f8fafc` com texto preto `#000000`, e células de dados `<td>` com fundo branco `#ffffff` e texto estritamente em preto sólido `#000000`;
  * **Erradicação de Cores Chamativas e Vermelhos nos Relatórios:** Extinção de cabeçalhos, caixas e fontes vermelhas (`#b91c1c`, `#dc2626`, `#fef2f2`, etc.) nos relatórios de MED (`med_negativados_pdf.php` e `med_historico_pdf.php`), DRE (`dre_pdf.php`), Extrato (`extrato_aluno_pdf.php`) e Baixas (`baixas_mercadorias_pdf.php`). Todos os valores monetários, saldos devedores, quantidades e dados foram unificados no preto sólido corporativo (`#000000`);
  * **Barra Flutuante Superior Padronizada (`.no-print`):** Fundo cinza-ardósia escuro `#1e293b`, botões de zoom interativos com lupa, botão de emissão `Imprimir / Salvar PDF (A4)` em azul institucional `#1d4ed8` e botão `Fechar`.
* [x] **Relatórios Refatorados e Homologados:**
  1. `app/views/relatorios/arrecadacao_pdf.php`: Referência principal homologada com síntese de indicadores e dias em tabela Excel;
  2. `app/views/relatorios/vendas_alimento_pdf.php`: Referência homologada com agregação de faturamento e itens;
  3. `app/views/relatorios/med_negativados_pdf.php`: Removidos todos os elementos vermelhos; cabeçalho e parâmetros oficiais, banner `.section-banner` `#0f172a`, tabela com `<th>` `#f8fafc` e saldos negativos em preto com sinal negativo;
  4. `app/views/relatorios/med_historico_pdf.php`: Removidos badges e caixas coloridas; cabeçalho oficial, banner `#0f172a` e tabela Excel com status em texto neutro legível;
  5. `app/views/relatorios/corte_pdf.php`: Cabeçalho institucional com parâmetros, `.section-banner` `#0f172a`, tabela com `<th>` `#f8fafc` e campos de assinatura de conferência e entrega;
  6. `app/views/relatorios/fechamento_caixa_pdf.php`: 5 títulos de grupo convertidos para `.section-banner` `#0f172a` com subtotais à direita, tabelas com `<th>` `#f8fafc` e resumo do caixa em preto sólido;
  7. `app/views/relatorios/extrato_aluno_pdf.php`: Banner do aluno com borda preta nítida, métricas de resumo em preto neutro, `.section-banner` `#0f172a` e tabela de lançamentos sem linhas verdes coloridas;
  8. `app/views/relatorios/estoque_movimentacoes_pdf.php`: Cabeçalho `.doc-header` com borda 2px preta, `.group-header` azul marinho `#0f172a`, tabela com `<th>` `#f8fafc` e entradas/saídas/perdas em preto;
  9. `app/views/relatorios/desconto_folha_pdf.php`: Cabeçalho oficial, banner `#0f172a`, tabela Excel e totais em preto;
  10. `app/views/relatorios/desconto_folha_individual_pdf.php`: Cabeçalho oficial, identificação do colaborador com borda preta, banner `#0f172a` e tabela de consumos em preto;
  11. `app/views/relatorios/baixas_mercadorias_pdf.php`: Removidos números vermelhos; cabeçalho oficial, banner `#0f172a` e tabela de baixas com `<th>` `#f8fafc`;
  12. `app/views/financeiro/dre_pdf.php`: Cabeçalhos de tabela com `#f8fafc` e bordas pretas, subseção explicativa em banner `#0f172a` com texto branco, remoção de destaques vermelhos;
  13. `app/views/relatorios/recarga_dinheiro_pdf.php`: Comprovante de bobina 80mm com toolbar `#1e293b` padronizada e impressão direta monocromática.
* [x] **Suíte de Testes Automatizada (`tests/teste_validacao_relatorios_design.php`):** Criada e executada suíte validando a renderização HTML de todas as 13 views, confirmando ausência de cores vermelhas proibidas, presença de classes de banner/toolbar oficiais e integridade de sintaxe, com 13/13 aprovações com 100% de sucesso.

---

### [x] Sustentação — Erradicação de Alertas Nativos e Sistema de Modais de Aviso (2026-10-23)
* [x] **Identificação do Problema:** Identificada ocorrência de pop-up nativo do navegador (`alert()`) ao submeter o formulário de emissão de Extrato do Aluno (`/relatorios/extrato-aluno`) sem selecionar um estudante na lista suspensa, violando a diretriz de Anti-Slop Enterprise UI.
* [x] **Criação do Sistema Corporativo de Alertas (`assets/js/app.js`):**
  * Implementada a função `getOrCreateAlertModal()` gerando dinamicamente o modal corporativo `#modalAlertaSistema` com estrutura idêntica a `modalConfirmacaoSistema` (cabeçalho `#f8fafc`, ícone corporativo, título `#modalAlertaTitulo`, mensagem `#modalAlertaMensagem` e botão único de ação primária `#btnModalAlertaEntendido` em `.btn.btn-enterprise.btn-primary.btn-sm.px-4`);
  * Implementada a função assíncrona `window.alertaAcao(options)` retornando uma `Promise<void>`, compatível com parâmetros em string ou objeto (`titulo`, `mensagem`, `tipo`, `textoBotao`), com suporte a tipagens semânticas (`warning`, `danger`, `info`, `success`);
  * Criados aliases globais `window.alertaModal` e `window.mostrarAlerta`;
  * **Substituição Transparente e Universal de `window.alert`:** Sobrescrita a função nativa `window.alert` para redirecionar automaticamente para `window.alertaAcao()`, garantindo que qualquer script legado ou chamada avulsa a `alert(...)` em qualquer tela do sistema exiba instantaneamente o modal corporativo sem recorrer ao pop-up nativo do navegador;
  * Adicionado interceptor declarativo global para elementos com atributo `data-alert`, `data-alert-title`, `data-alert-type` e `data-alert-btn`.
* [x] **Refatoração da Tela de Extrato do Aluno (`app/views/relatorios/extrato_aluno.php`):**
  * Substituído o `alert(...)` nativo na validação de envio do formulário de impressão por chamada assíncrona a `window.alertaAcao()` com título *"Identificação Obrigatória"*, tipo *"warning"* e foco automático no campo de busca ao fechar;
  * Substituído o `alert(...)` nativo na função `exportarCsv()` por chamada idêntica a `window.alertaAcao()`.
* [x] **Cache Busting nos Assets:** Incrementado `$assetVersion` de `'7.1.0'` para `'7.2.0'` em `app/core/Controller.php` e em todos os layouts da aplicação (`admin.php`, `auth.php`, `footer.php`, `header.php`, `portal.php`).
* [x] **Bateria de Testes Automatizados (`tests/teste_alerta_corporativo.php`):** Criada e executada suíte com 7/7 asserções validando métodos JS, interceptores, ausência de alert() nativo na view, presença de window.alertaAcao e versionamento 7.2.0, aprovada com 100% de sucesso.

---

### [x] Sustentação — Padronização Visual Integral de DRE e Movimentações de Estoque (2026-10-23)
* [x] **Alinhamento dos Relatórios Restantes ao Padrão Corporativo:**
  * **Relatório Oficial DRE (`app/views/financeiro/dre_pdf.php`):**
    * Substituído o cabeçalho antigo `.header-box` pelo componente oficial `.school-header` com logotipo circular timbrado, títulos hierárquicos e metadados oficiais da cantina e da escola;
    * Adicionada a faixa de parâmetros `.param-bar` (`#f8fafc` com borda `1px solid #000000`) detalhando período apurado, regime contábil e formato oficial A4 Paisagem;
    * Inserido o banner de seção `.section-banner` em azul marinho escuro `#0f172a` com texto branco (*"1. Demonstrativo Comparativo Mensal — DRE"*);
    * Padronizada a barra de ferramentas superior (`.no-print` em `#1e293b`) com botão oficial `🖨 Imprimir / Salvar PDF (A4)` e botão `✕ Fechar`;
    * Destacadas as linhas principais de seção (`.row-secao td` com `#f8fafc` e bordas duplas pretas nítidas).
  * **Relatório de Movimentações de Estoque (`app/views/relatorios/estoque_movimentacoes_pdf.php`):**
    * Inserido o banner de seção `.section-banner` em azul marinho `#0f172a` no modo de listagem geral (*"1. Movimentações Analíticas de Estoque"* com contador de registros da folha e paginação) e padronizados os banners de categoria e produto;
    * Inserido banner `.section-banner` sobre a caixa de totalização geral (*"2. Síntese e Totais Consolidados de Movimentação do Período"*);
    * Atualizados os botões da barra superior para `🖨 Imprimir / Salvar PDF (A4)` e `✕ Fechar`.
* [x] **Suíte de Testes Automatizada (`tests/teste_dre_estoque_design.php`):** Validada a presença de todos os componentes (`.school-header`, `.param-bar`, `.section-banner`, `#0f172a`, `Imprimir / Salvar PDF (A4)`), com 100% de aprovação.

---

### [x] Sustentação — Calibragem de Larguras de Colunas, Padding Lateral e Anti-Truncamento nos Relatórios A4 (2026-10-23)
* [x] **Diagnóstico da Causa Raiz:**
  * O usuário relatou que em cerca de 4 a 5 relatórios as colunas estavam estreitas demais para o texto dos cabeçalhos, cortando o último caractere da palavra (ex: "TOTAL A DESCONTA", "PREÇO MÉDI", "SUBTOTA", "SALDO DEVEDO");
  * Identificada combinação de padding lateral excessivo (`padding: 3.5px 6px` ou `4px 6px` consumindo até 12px de largura útil por coluna), tamanho de fonte fixo em 7.5pt com `text-transform: uppercase` (que expande a largura da palavra em 25%) e a propriedade `white-space: nowrap; overflow: hidden;` no `<th>` cortando milimetricamente o último caractere.
* [x] **Calibragem e Otimização Aplicadas:**
  1. **Ajuste Universal de Padding Lateral:** Reduzido de `6px` para `padding: 3px 4px !important;` (ou `2.5px 3.5px` em tabelas com mais de 10 colunas), liberando de 4px a 5px diretos de texto por célula;
  2. **Calibragem Tipográfica dos Cabeçalhos (`thead th`):** Ajustado para `font-size: 7.2pt; letter-spacing: -0.01em; word-break: break-word;` sem `overflow: hidden` cortando letras;
  3. **Redistribuição Matemática Estrita das Larguras (`width: X%` somando 100%):**
     * `med_negativados_pdf.php`: "Saldo Devedor" expandido de 11% para 15% e "Status" para 12%;
     * `med_historico_pdf.php`: "Valor Movimentado" e "Saldo Resultante" expandidos de 12% para 14% cada;
     * `fechamento_caixa_pdf.php`: Tabela 1 calibrada para Recebido 12%, Multa/Juros/Desc 6%; Tabelas 2/3 para Prc. Unit. 14% e Vlr. Pago 14%; Tabela Pix para 16%;
     * `extrato_aluno_pdf.php`: "V. Unitário" 12%, "Forma Pgto." 12% e "Saldo Result." expandido de 13% para 15%;
     * `desconto_folha_pdf.php`: "Total a Descontar" expandido de 15% para 19% (respiro completo para 17 caracteres maiúsculos);
     * `desconto_folha_individual_pdf.php`: "Valor Unitário" e "Subtotal" expandidos de 14% para 18% cada;
     * `baixas_mercadorias_pdf.php`: "Motivo Padronizado" expandido de 15% para 18%;
     * `vendas_alimento_pdf.php`: "Preço Médio" 15%, "Valor Total" 15%, subtabela "Subtotal" 14% e "Total (R$)" 16%, removido `nowrap / overflow: hidden` causador de degola de letras;
     * `estoque_movimentacoes_pdf.php`: Código 8%, Entrada 8.5%, Saída 8%, Doc/Justif 13%;
     * `dre_pdf.php`: .col-desc 14.5%, 12 meses com 6.4% e .col-total expandida para 8.7% para números de 6 a 7 dígitos;
     * `arrecadacao_pdf.php` e `corte_pdf.php`: Padding 3px 4px, thead th 7.2pt e Qtd Encomendar expandida para 18%.
* [x] **Bateria de Testes Automatizados:** Suítes `tests/teste_validacao_relatorios_design.php` (13/13 relatórios) e `tests/teste_dre_estoque_design.php` aprovadas com 100% de sucesso.

---

### [x] Sustentação — Migração de Movimentações de Estoque e Fornecedores para a Aba Estoque (2026-10-27)
* [x] **Reorganização Estrutural dos Menus no Dock Lateral (`app/views/layouts/sidebar.php`):**
  * **Movimentações de Estoque:** Removido do Flyout de Relatórios (`#flyoutRelatorios`) e inserido na lista do Flyout de Estoque (`#flyoutEstoque`) com rota `/relatorios/estoque-filtros` e classe ativa para `$activeMenu === 'movimentacoes_estoque'`;
  * **Fornecedores:** Removido do Flyout de Administração (`#navSectionAdmin`) e inserido na lista do Flyout de Estoque (`#flyoutEstoque`) com rota `/admin/fornecedores`, condicionado estritamente à permissão de administrador (`<?php if ($isAdmin): ?>`) para assegurar conformidade com RBAC;
  * **Composição Final do Flyout Estoque:**
    1. *Saldos & Pausa* (`/estoque`)
    2. *Lançamento de Perdas* (`/estoque/perdas`)
    3. *Entrada de Estoque* (`/estoque/entrada`)
    4. *Movimentações de Estoque* (`/relatorios/estoque-filtros`)
    5. *Fornecedores* (`/admin/fornecedores` — visível para administradores)
  * **Sincronização de Menus Ativos no Dock:**
    * `$isEstoqueActive`: atualizado para incluir `'movimentacoes_estoque'` e `'fornecedores'`. Ao navegar em qualquer uma dessas telas, o ícone do cubo (Estoque) no dock lateral recebe a classe `is-current` com fundo azul institucional `#1d4ed8`;
    * `$isAdminActive`: removido o identificador `'fornecedores'`;
    * `$isRelatoriosActive`: removido o identificador `'movimentacoes_estoque'`.
* [x] **Suíte de Testes Dedicada (`tests/teste_movimentacoes_fornecedores_estoque_dock.php`):**
  * Criada suíte cobrindo 17 asserções automatizadas:
    - Verificação de `is-current` no botão de Estoque e ausência no botão de Relatórios/Admin ao acessar Movimentações e Fornecedores;
    - Presença e ativação dos links no Flyout de Estoque (`nav-link active` com bullet azul e contorno);
    - Ausência definitiva de duplicidade nos flyouts de Relatórios e Administração;
    - Validação de RBAC para perfil Operador (Movimentações visível, Fornecedores oculto);
    - Validação dos 5 itens visíveis para Administrador.
* [x] **Execução e Validação das Baterias de Testes:**
  * `tests/teste_movimentacoes_fornecedores_estoque_dock.php`: 17/17 asserções aprovadas com 100% de sucesso;
  * `tests/teste_destaque_relatorios_dock.php`: 28/28 asserções aprovadas com 100% de sucesso;
  * `tests/dock_sidebar_flyout_test.php`: 50/50 asserções aprovadas com 100% de sucesso;
  * `tests/test_fornecedores_crud.php`: 9/9 asserções aprovadas com 100% de sucesso;
  * `tests/sidebar_visibility_test.php`: 15/15 asserções aprovadas com 100% de sucesso.

---

### [x] Sustentação — DRE Gerencial Unificado ("Magnum Opus Financeiro": Vendas, Custódia de Carteira & Caixa Real Sem Duplicidade) (2026-10-27)
* [x] **Unificação Contábil de Duplo Estágio com Ponte de Conciliação (`app/models/Dre.php` e `app/controllers/DreController.php`):**
  * Unificados os antigos modos separados (`Regime de Competência` e `Regime de Caixa`) em um único **DRE Gerencial Unificado** (`regime = 'unificado'` por padrão, preservando retrocompatibilidade com chamadas legadas);
  * **Eliminação Matemática de Duplicidade (IFRS 15 / CPC 47 — Custódia de Carteira Pré-Paga):**
    - **Bloco 1 — Apuração Operacional de Vendas & Consumo (Competência Econômica):** Contabiliza o faturamento de lanches entregues (`Consumo de Saldo Online` + `Consumo de Saldo no Balcão PDV` + `Vendas Diretas no Balcão em Dinheiro e Pix`), deduções/estornos, `Receita Líquida de Vendas`, `CMV`, `Lucro Bruto Operacional`, `Despesas Operacionais` e `Resultado Líquido do Exercício (Vendas)`;
    - **Bloco 2 — Conciliação de Carteira Pré-Paga & Resultado Financeiro Real em Conta (Ponte Competência -> Caixa Real):** Apura as entradas de saldo na conta (`Recargas Pix Online`, `Recargas Pix no Balcão PDV` e `Recargas em Dinheiro no Balcão PDV`) e aplica a linha de **Abatimento do Saldo Gasto em Vendas (`- consumo_saldo_total`)**, anulando 100% da duplicidade com o Bloco 1 para apurar a `Variação Líquida de Saldo em Conta`, a `Arrecadação Líquida Real na Conta (Cash-In)` e o `Resultado Financeiro Líquido em Conta (Caixa Real)`;
  * Exportação CSV (`DreController::csv()`) atualizada para incluir os dois blocos integrados com marcadores seguros `[+]`, `[-]`, `[=]` para Microsoft Excel.
* [x] **Repaginação da Tela Web Sob Demanda e dos Dois Espelhos A4 (Texto Contábil + DRE Visual Gráfico):**
  * **Tela Principal Sob Demanda (`app/views/financeiro/dre.php`):**
    - Removidos da tela principal os gráficos que estavam marcados para exclusão (`chartEvolucaoMensal` e `chartProdutosRentaveis`) e toda a carga visual fixa;
    - A tela agora funciona 100% sob demanda no filtro de período: o botão `Filtrar / Atualizar` foi substituído pelo botão **`Imprimir / Salvar PDF (A4)`** (`#btnImprimirDre`), sem botões redundantes no topo ou na caixa informativa inferior, exibindo ao ser clicado o seletor com as 3 opções oficiais:
      1. **Relatório Texto (DRE Contábil A4)** (`/financeiro/dre/imprimir`);
      2. **Relatório Gráfico (DRE Visual + Produtos Rentáveis A4)** (`/financeiro/dre/grafico`);
      3. **Exportar Planilha (CSV)** (`/financeiro/dre/csv`).
  * **Relatório Gráfico Unificado (`app/views/financeiro/dre_grafico_pdf.php` e rota `/financeiro/dre/grafico`):**
    - Espelho A4 Paisagem (`Print to PDF` nativo com `window.print()`, controles de zoom `+`/`-`/`100%` e `Ctrl + Scroll`, e atalho de alternância direta para o Relatório Texto);
    - **Seção 1 — DRE Visual Unificado:** 6 cartões executivos conciliados + Painel Visual Unificado combinando à esquerda o **Gráfico Circular/Rosca (`#chartCanaisVenda`) de Vendas Online vs Presencial (Saldo PDV e Dinheiro/Pix) + Quadro de Conciliação de Carteira Pré-Paga**, e à direita a **Estrutura Visual do DRE & Despesas Operacionais por Categoria** (barras horizontais proporcionais de Arrecadação, Receita Líquida, CMV, Lucro Bruto, Despesas por Categoria, Resultado Operacional e Resultado Financeiro em Conta + Régua 100% de destinação da receita);
    - **Seção 2 — Detalhamento dos Produtos Mais Rentáveis do Período:** Tabela completa posicionada logo abaixo do DRE Visual com `#`, `Produto / Lanche`, `Qtd. Vendida`, `Receita Bruta`, `Custo Estimado`, `Lucro Estimado` e linha consolidada de totais.
  * **Relatório Texto Contábil (`app/views/financeiro/dre_pdf.php` e rota `/financeiro/dre/imprimir`):**
    - Grade anual comparativa de 12 meses (`Jan` a `Dez` + `Total`) exibindo os Blocos 1 e 2 unificados em folha A4 Paisagem com botão de alternância direta para o Relatório Gráfico.
* [x] **Execução e Validação das Baterias de Testes:**
  * `tests/arrecadacao_dre_regimes_test.php`: 136/136 asserções aprovadas com 100% de sucesso;
  * `tests/fase24_test.php`: 104/104 asserções aprovadas com 100% de sucesso;
  * `tests/teste_dre_estoque_design.php`: 100% aprovado;
  * `tests/teste_validacao_relatorios_design.php`: 13/13 relatórios aprovados com 0 erros.

---

### [x] Sustentação — Automação de Deploy na Hostnet, Execução de Migrações e Seeder Especial de Outubro (2026-10-28)
* [x] **Aprimoramento do Workflow de Deploy (`.github/workflows/deploy-hostnet.yml`):**
  * Adicionado parâmetro opcional `executar_seeder` em `workflow_dispatch` (padrão: `true`);
  * O script remoto de SSH na Hostnet agora executa automaticamente:
    1. Resolução do caminho da aplicação e do interpretador PHP 8.2+;
    2. Aplicação de migrações pendentes via `database/runner.php`;
    3. Verificação do status de migrações via `database/runner.php --status`;
    4. Execução do seeder `database/seed_outubro_positivo.php` para semear o banco com dados contábeis e operacionais consistentes.
* [x] **Blindagem de Foreign Keys e Robustez do Seeder (`database/seed_outubro_positivo.php`):**
  * Busca dinâmica de usuários ativos com perfis `operador` e `administrador`, eliminando referências a IDs estáticos e evitando quebras de Foreign Key em bases remotas;
  * Busca dinâmica e auto-criação defensiva de fornecedores padrão, blindando a inserção de recibos de quitação e movimentações de estoque contra foreign key constraint errors;
  * Semeados dados completos para todo o mês de Outubro/2026: 283 pedidos de encomendas com tickets para os 22 dias úteis, recargas presenciais e online, recibos de quitação a fornecedores, despesas operacionais do mês e sincronização dos saldos de 191 responsáveis.
* [x] **Resiliência de Banco de Dados e Blindagem contra 'MySQL server has gone away' e FK em Fornecedores:**
  * Implementada validação defensiva `validarUsuarioId` em `app/models/Fornecedor.php`, prevenindo violação de FK (`fk_fornecedores_updated_by`) caso a sessão de administração possua um ID não mais presente na tabela `usuarios`;
  * Adicionado timeout de 30 segundos e método `Database::reconnect()` em `config/database.php`;
  * Implementado retry e reconexão automática resiliente contra erros `2006` e `2013` em `app/core/Model.php` (`Model::query()` e `Model::reconnect()`);
  * Criada suíte `tests/teste_fornecedor_resiliencia.php` com 6/6 asserções aprovadas.
* [x] **Testes Automatizados:** Suítes `tests/arrecadacao_dre_regimes_test.php` (136/136), `tests/fase24_test.php` (104/104) e `tests/test_fornecedores_crud.php` (9/9) 100% aprovadas.
* [x] **Correção da Dupla Confirmação em Formulários com `data-confirm` e Estorno de Recibos de Fornecedores (2026-10-28):**
  * **Causa Raiz Resolvida:** O interceptor universal de `click` em `assets/js/app.js` capturava cliques em botões dentro de `<form data-confirm="...">` porque `e.target.closest('[data-confirm]')` retornava o elemento `<form>`. O listener de `click` exibia um modal amarelo preliminar ("Confirmação"), mas não submetia o formulário por esperar links `<a>` ou botões. Ao clicar uma segunda vez, a flag temporária era apagada e o formulário finalmente disparava o evento `submit`, acionando um segundo modal vermelho ("Confirmação Operacional");
  * **Solução Aplicada em `assets/js/app.js`:** Adicionadas guardas estritas no listener de `click`: ignora se `trigger.tagName === 'FORM'`, se `e.target.closest('form[data-confirm]')` for verdadeiro, ou se for botão de submit associado a form com `data-confirm`. Formulários agora são delegados com exclusividade ao interceptor de `submit`;
  * **Padronização Visual em `app/views/admin/fornecedores.php`:** Adicionados atributos declarativos de título, criticidade e botão corporativo no estorno de recibos (`data-confirm-title="Estornar Recibo"`, `data-confirm-type="danger"`, `data-confirm-btn="Sim, Estornar"`) e na exclusão de fornecedores (`data-confirm-title="Remover Fornecedor"`, `data-confirm-type="danger"`, `data-confirm-btn="Sim, Remover"`);
  * **Cache Busting nos Assets:** Incrementado `$assetVersion` de `'7.2.0'` para `'7.2.1'` em `app/core/Controller.php` e nos layouts (`admin.php`, `auth.php`, `footer.php`, `header.php`, `portal.php`);
  * **Testes Automatizados:** Bateria completa de testes executada com 100% de sucesso (`tests/teste_modais_confirmacao.php` 35/35, `tests/teste_alerta_corporativo.php`, `tests/test_fornecedores_crud.php` 9/9, `tests/teste_fornecedor_resiliencia.php` 6/6, `tests/arrecadacao_dre_regimes_test.php` 136/136, `tests/fase24_test.php` 104/104).

---

### [x] Sustentação — Padronização dos Espelhos A4 em Negrito Forte, Centralização de Colunas, Ajuste de Assinatura em Página Única e Gráfico Circular Gigante do DRE (2026-10-29)
* [x] **Tipografia em Negrito Forte, Centralização de Valores e Espaço de Assinatura em Todos os Espelhos A4 (`app/views/financeiro/*_pdf.php` e `app/views/relatorios/*_pdf.php`):**
  * Aplicada tipografia em negrito forte (`font-weight: 700 !important` / `800 !important`, cor `#000000 !important`) em todos os espelhos de impressão A4 e cupom térmico para máxima nitidez mesmo em impressoras com pouco toner;
  * Protegidos os banners de seção escuros (`.section-banner`, `.group-header`, `.turma-header-banner`) com `color: #ffffff !important; background-color: #0f172a !important;` no `@media print`;
  * Centralizados cabeçalhos e colunas de valores numéricos/monetários em todas as tabelas de impressão (`.text-end` e `.text-right` convertidos para centralização tabular, preservando descrições alinhadas à esquerda);
  * Calibrado o bloco de assinaturas (`.footer-assinaturas-box` e `.footer-signatures`) removendo a borda superior dupla e definindo `margin-top: 26px` a `32px`, deixando amplo espaço livre para assinatura à caneta sem estourar página;
  * Compactados cabeçalho escolar, logotipo e espaçamento vertical da tabela em `app/views/financeiro/dre_pdf.php` para que o DRE Contábil A4 Paisagem e suas assinaturas caibam integralmente na **Página 1 de 1**.
* [x] **Reformulação do DRE Gráfico com Gráfico Circular Gigante Unificado, Subtextos em Negrito e Substituição do CMV Teórico pelo Pagamento de Fornecedores sem Duplicidade (`app/models/Dre.php`, `app/views/financeiro/dre_grafico_pdf.php`, `app/views/financeiro/dre_pdf.php` e `app/controllers/DreController.php`):**
  * Subtextos numéricos dos 6 cards superiores (`.kpi-sub`) configurados em **negrito forte** (`font-weight: 800 !important; color: #000000 !important;`);
  * **Substituição do CMV Teórico pelo Pagamento de Fornecedores (Recibos Emitidos) — Zero Duplicidade:** O custo de mercadorias/fornecedores no DRE (`calcularRecibosFornecedoresPeriodo()`) agora utiliza exclusivamente o total de recibos de pagamento a fornecedores emitidos na tabela `fornecedor_recibos`, eliminando a dupla contagem com o CMV teórico por produto e mantendo 100% de conciliação com o Livro Caixa Diário;
  * Unificados o antigo gráfico de canais e o gráfico de barras horizontais em um **Único e Gigantesco Gráfico Circular (`#chartCanaisVenda`, 245x245px)** contendo todo o DRE em **9 fatias proporcionais**:
    - **Entradas:** Vendas Online (Web), Vendas Balcão via Saldo PDV, Vendas Diretas Balcão (Dinheiro + Pix) e Saldo Retido em Carteiras (Recarga − Gasto);
    - **Despesa Separada de Pagamento de Fornecedores (Recibos):** `(-) Despesa: Pagamento de Fornecedores (Recibos Emitidos)`;
    - **Bloco de Despesas Operacionais por Categoria:** Despesa Pessoal & Salários, Despesa Administrativas, Despesa Manutenção & Equipamentos, e Despesa Vendas/Embalagens/Financeiras/Outras;
  * Criada ao lado a **Legenda Analítica Completa do Gráfico Circular** dividida em 4 blocos: (1) Fatias de Entradas, (2) Despesa Separada: Pagamento de Fornecedores (Recibos), (3) Bloco de Despesas Operacionais por Categoria, e (4) **Explicação da Legenda para Saldos, Subtrações e Equações Contábeis do DRE**;
  * Substituída a linha de CMV teórico por `(-) PAGAMENTO DE FORNECEDORES (RECIBOS)` separada do bloco `(-) DESPESAS OPERACIONAIS` tanto no DRE Texto A4 Paisagem (`app/views/financeiro/dre_pdf.php`) quanto na exportação CSV (`app/controllers/DreController.php`).
* [x] **Testes Automatizados:** Suítes `tests/arrecadacao_dre_regimes_test.php` (**136/136 asserções aprovadas**) e `tests/fase24_test.php` (**104/104 asserções aprovadas**) executadas com 100% de sucesso.

---

### [x] Sustentação — Correção de Consolidação de Pedidos Entregues e Inclusão de Produtos Descontinuados no Corte do Turno (2026-11-03)
* [x] **Correção em `Pedido::consolidarCorte` (`app/models/Pedido.php`):**
  * Atualizadas as consultas de agregação de itens e de contagem de totais no método `consolidarCorte` para incluir `ped.status IN ('agendado', 'editado', 'entregue')`;
  * Removido o filtro `AND p.deleted_at IS NULL` de `Pedido::consolidarCorte()`: produtos descontinuados do cardápio após a realização do pedido continuam normalmente presentes no corte de produção, nas demandas do fornecedor e nos relatórios financeiros e contábeis, pois geraram receita e despesa real de fornecedor;
  * Elimina a discrepância onde o Extrato do Aluno (`/relatorios/extrato-aluno`) e a Impressão de Fichas (`/operacional/tickets`) exibiam pedidos da data, enquanto o Painel de Corte do Turno (`/operacional/corte`), a Conferência de Fornecedor (`/operacional/recebimento`) e o Relatório A4 de Corte (`/relatorios/corte`) ficavam vazios;
  * Adicionados indicadores discretos e informativos (`Descontinuado do Cardápio`) em `app/views/operacional/corte.php`, `app/views/operacional/recebimento.php` e `app/views/relatorios/corte_pdf.php`, esclarecendo aos operadores que os itens continuam contabilizados normalmente para produção e relatórios;
  * Mantida e reforçada a regra inegociável de **bloqueio rigoroso de conferência física retroativa**: o recebimento físico (`Pedido::confirmarRecebimentoFornecedor` e `PedidosController::recebimentoConfirmar`) permanece estritamente restrito à data corrente (`dataConsumo === hoje`), lançando `DomainException` e bloqueando a submissão para datas passadas;
  * Criada a suíte `tests/corte_pedidos_entregues_test.php` com 9/9 asserções aprovadas com 100% de sucesso, revalidação de `tests/relatorio_corte_turno_test.php` (18/18) e calibração atemporal de `tests/recebimento_bloqueio_datas_test.php` (31/31 asserções aprovadas).

---

### [x] Sustentação — Carga Sob Demanda na Consulta Rápida de Tickets e Emissão de 2ª Via (2026-11-03)
* [x] **Padronização Corporativa da Grade de Consulta de Tickets (`/operacional/tickets`):**
  * Alinhada a tela ao padrão corporativo do sistema de "Carga Sob Demanda" (presente em colaboradores, alunos, turmas, estoque e despesas);
  * No acesso inicial (sem filtro ativo), a tabela de tickets da 2ª via inicia vazia exibindo o componente padrão `partials/empty_state.php` com o título institucional *"Não há nada para mostrar aqui"* e instrução para aplicar filtros ou buscar;
  * Desenvolvida barra de filtros corporativa completa com campo de busca por texto (nome do aluno, matrícula, código do ticket ou código do pedido), seletor de Turma Escolar do turno e seletor de Status (Todos, Impressos, Pendentes ou 2ª Via);
  * Ao clicar no botão "Buscar" sem preencher termos (`filtrar=1`), carrega e exibe a lista geral de tickets do turno;
  * Ao preencher termos ou selecionar turma/status, filtra especificamente com prepared statements seguros e parâmetros únicos (`ATTR_EMULATE_PREPARES => false`);
  * Botão neutro "Limpar" (`.btn.btn-enterprise.btn-secondary.btn-sm`) exibido condicionalmente para redefinir a grade ao estado inicial;
  * Criada a suíte `tests/tickets_carga_sob_demanda_test.php` com 14/14 asserções aprovadas com 100% de sucesso.

---

### [x] Sustentação — Inicialização Prioritária no Dia Atual no Agendamento Semanal do Portal (2026-11-06)
* [x] **Ajuste na Seleção Inicial de Data (`app/controllers/PortalController.php`):**
  * Ao abrir a tela de Agendamento Semanal (`/portal/agendamento`) sem passar parâmetro de data na URL (`?data=...`), o sistema agora verifica prioritariamente se o dia atual (`is_hoje = true`) pertence aos 5 dias da semana exibidos (`$diasSemana`);
  * Caso hoje pertença à semana (Segunda a Sexta-feira), o dia atual é selecionado imediatamente como data de consumo inicial, exibindo os dados, cardápio e alertas do dia corrente (mesmo quando o horário de corte do turno já se encerrou);
  * Elimina a exibição forçada e equivocada da Segunda-feira retroativa (`$diasSemana[0]`) quando o usuário acessava o portal na sexta-feira ou em dias úteis com corte já finalizado;
  * Caso hoje não faça parte da semana exibida (ex: acessos no final de semana — Sábado/Domingo — ou na visualização da *Próxima Semana*), o sistema mantém a busca inteligente pelo primeiro dia letivo com agendamento aberto, com fallback estável para o primeiro dia da semana caso todos estejam fechados;
  * Preservada integralmente a seleção manual por clique nos 5 cards dos dias da semana (`?data=YYYY-MM-DD`);
  * Atualizada a view `app/views/portal/agendamento.php` para calcular dinamicamente a rota dos botões de contingência "Selecionar Outro Dia Letivo" e "Ver Outras Datas", direcionando para um dia aberto ou para a próxima semana liberada;
  * Criada a suíte de testes automatizados `tests/agendamento_dia_atual_test.php` cobrindo abertura sem data, clique manual em dias da semana, passagem de datas inválidas e validação do dia atual, com **5/5 asserções aprovadas com 100% de sucesso**.

---

### [x] Sustentação — Revisão Final de Segurança e Boas Práticas (2026-11-09)
* [x] **Revisão Integral de Segurança Executada:**
  * Auditoria completa de autenticação, senhas (Bcrypt), sessões (`HttpOnly`, `SameSite=Lax`, timeout de 60 min), controle de acesso por papéis (RBAC e prevenção de IDOR), consultas SQL parametrizadas (`ATTR_EMULATE_PREPARES => false`), prevenção de XSS (`htmlspecialchars`), proteção CSRF, validação de uploads, segregação de pastas privadas (LGPD), webhooks Pix e tratamento seguro de erros (`ErrorHandler`).
* [x] **Principais Achados e Correções Aplicadas:**
  * **[Crítico — Corrigido] Blindagem de scripts de semeadura (`database/seed_*.php`, `database/purgar_fakes_e_semear_reais.php`, `database/reset_and_seed_matriculas.php`) e bloqueio HTTP de `tests/`:** Removido o fallback de token fraco fixo (`cantina_secret_token_change_me`), exigindo estritamente execução via CLI ou o token real configurado em `$config['security']['migration_token']` com trava de `sistema_inaugurado`, além da criação de `tests/.htaccess` bloqueando qualquer acesso via navegador;
  * **[Alto — Corrigido] Validação estrita de preço unitário pelo servidor no PDV Balcão (`app/controllers/PdvController.php` e `app/models/VendaBalcao.php`):** O endpoint `/operacional/pdv/finalizar` agora descarta qualquer `preco_unitario` enviado pelo navegador e utiliza obrigatoriamente o preço oficial (`preco_venda`) cadastrado no banco de dados;
  * **[Alto — Corrigido] Bloqueio HTTP redundante em `docs/` e `storage/uploads/private/`:** Criados arquivos `docs/.htaccess` e `storage/uploads/private/.htaccess` com `Require all denied` / `Deny from all` para defesa em profundidade de documentos internos e arquivos privados;
  * **[Médio — Corrigido] Bloqueio de rotas de demonstração (`/design/*`) e controle de `opcache_reset()` em produção (`app/controllers/ShowcaseController.php` e `app/controllers/HomeController.php`):** As rotas `/design/*` redirecionam para `/login` quando `env === 'production'`, e o reset de OPcache em `/api/status` conta com trava de intervalo mínimo de 30 segundos (`storage/cache/opcache_reset.lock`);
  * **[Médio — Corrigido] Validação CSRF no cancelamento de Pix (`app/controllers/CarteiraController.php`):** Adicionada chamada a `$this->validateCsrf()` em `cancelarPix()`;
  * **[Médio — Corrigido] Prevenção de falsificação de IP (`IP Spoofing`) nos logs e de redirecionamento aberto (`Open Redirect`) (`app/core/Auth.php` e `app/core/Controller.php`):** `Auth::getClientIp()` agora prioriza `$_SERVER['REMOTE_ADDR']` validado com `filter_var`, e `Controller::validateCsrf()` verifica se o host de `HTTP_REFERER` coincide com o domínio atual antes de redirecionar;
  * **[Baixo — Corrigido] Permissões de cache Pix e cabeçalhos HTTP (`app/services/PixService.php` e `.htaccess`):** Ajustadas permissões de `0777`/`0666` para `0755`/`0644` no cache de cobranças Pix e adicionados cabeçalhos `Referrer-Policy` e `Permissions-Policy` no `.htaccess` da raiz.
* [x] **Pendências de Segurança que Dependem do Usuário (Ambiente de Produção):**
  * No arquivo `config/config.php` do servidor da Hostnet, confirmar antes da inauguração: `'env' => 'production'`, `'debug' => false`, `'sistema_inaugurado' => true` (após limpar os dados de teste), `'migration_token'` e `'webhook_secret'` com chaves longas e aleatórias, e trocar a senha padrão do administrador inicial (`admin`).

---

---

### [x] Sustentação ? Port Completo para Dispositivos Móveis / Experiência Mobile Nativa (2026-11-09)
* [x] **Portal da Família com Experiência de Aplicativo Mobile (`app/views/layouts/portal.php` e `assets/css/custom.css`):**
  * Liberado o menu de perfil e botão "Sair da Conta" também em smartphones (`< 768px`), exibindo o avatar com inicial e menu suspenso ao lado do saldo sem espremer a logo;
  * Criada a **Barra de Navegação Inferior Fixa Estilo App (`.mobile-bottom-nav`)** exclusiva para smartphones (`d-md-none`), com 5 abas rápidas (Início, Carteira, botão central destacado Agendar, Pedidos e Extrato), além da barra horizontal superior deslizável com scroll suave;
  * Ajustado o espaçamento inferior do corpo da página (`padding-bottom: 68px`) para nunca cobrir rodapés ou botões finais.
* [x] **Painel Operacional e Administrativo com Topbar Mobile e Menu Gaveta (`app/views/layouts/admin.php`, `assets/js/app.js` e `assets/css/custom.css`):**
  * Substituído o botão hambúrguer flutuante isolado (que sobrepunha títulos de páginas no celular) por uma **Topbar Mobile Institucional (`.mobile-admin-topbar`)** fixa no topo em azul marinho `#0f172a` com botão de menu à esquerda, identidade "Monteiro Lobato ? Painel da Cantina" ao centro e indicador do turno/caixa à direita;
  * Calibrada a abertura da barra lateral no celular (`toggleSidebar()` em `assets/js/app.js`): ao tocar no menu hambúrguer em telas `< 768px`, o Dock (`60px`) e o submenu `.sidebar-flyout` da categoria ativa abrem juntos em **altura total (`100dvh`)** como uma gaveta fluida (Drawer), sem cortar itens no rodapé do smartphone;
  * Otimizado o aproveitamento de tela de `.app-page-content` no mobile (`padding: 64px 12px 24px 12px`), ganhando `40px` de área útil horizontal em telas de `360px`.
* [x] **Agendamento Semanal e PDV Balcão Otimizados para Toque (`app/views/portal/agendamento.php` e `app/views/operacional/pdv.php`):**
  * Transformada a grade dos 5 dias da semana em carrossel horizontal deslizável com `scroll-snap` no celular (`.agendamento-days-row`), eliminando o aperto de 5 colunas em telas estreitas;
  * Ampliados os botões `+` e `-` de quantidade para `34x34px` no mobile e ajustadas as caixas de busca de produtos para `100%` da largura;
  * Adicionada **Barra Flutuante Inferior da Comanda / Cesta (`.mobile-comanda-sticky`)** tanto no Agendamento Semanal quanto no PDV Balcão para celulares, exibindo total de itens, valor em `R$` e atalho de rolagem imediata para concluir o pedido/venda;
  * Destravada a rolagem vertical e ajustada a grade de produtos do PDV para 2 colunas confortáveis em smartphones, além de organizar os indicadores `.stat-strip` em grade `2x2` compacta.
* [x] **Visualização Mobile de Relatórios e Extratos A4 (`app/views/relatórios/*_pdf.php`, `app/views/financeiro/*_pdf.php`, `app/views/admin/*_pdf.php`):**
  * Adicionado ajuste automático de escala (`mobileScale`) ao abrir qualquer espelho de relatório A4 em telas `< 768px`, permitindo enxergar a folha inteira proporcionalmente na tela do celular sem afetar a impressão/salvamento nativo em PDF A4 (`@media print` preservado em escala `1.0`).
* [x] **Cache Busting e Homologação Automatizada:**
  * Versão dos assets incrementada para `7.4.0` em todos os layouts e em `app/core/Controller.php`;
  * Suítes automatizadas de layout, sidebar, flyouts, portal, agendamento, carteira e relatórios (`tests/sidebar_responsive_test.php`, `tests/dock_sidebar_flyout_test.php`, `tests/portal_home_render_test.php`, `tests/agendamento_dia_atual_test.php`, `tests/carteira_regras_pix_test.php`, `tests/teste_validacao_relatorios_design.php`) executadas e 100% aprovadas.

---

### [x] Sustentação — CRUD de Perfil e Conta Familiar Compartilhada com Trava Antiduplicidade (2026-11-10)
* [x] **CRUD de Dados Cadastrais e Redesign do Perfil da Família (`app/views/portal/perfil.php`, `app/controllers/PortalController.php`, `app/models/Responsavel.php`):**
  * Botão/ícone corporativo de edição (`#btn-toggle-editar`) no cabeçalho do cartão de dados cadastrais com alternância dinâmica em Vanilla JS entre modo de leitura (`#dados-view-mode`) e edição (`#dados-edit-mode`);
  * Campos de Telefone/WhatsApp (com máscara dinâmica) e E-mail com suporte a preenchimento, alteração e limpeza completa;
  * CPF estritamente blindado (`readonly disabled`) com aviso explicativo inline (*"O CPF não pode ser trocado."*);
  * Integração da seção de alteração de senha (`#form-alterar-senha`) diretamente dentro do primeiro painel, separada por divisor sutil, unificando a gestão de credenciais e contatos em um bloco coeso;
  * Remoção do aviso obsoleto que exigia presença na secretaria para alteração de dados cadastrais, preservando a instrução apenas para inclusão de novos dependentes ou transferência de turma;
  * Exibição visual de co-responsáveis vinculados à Conta Familiar (*"Conta Familiar Compartilhada (Pai & Mãe)"*).
* [x] **Conta Familiar Compartilhada para Pai e Mãe com Logins Independentes (`database/migrations/036_adicionar_conta_familiar_e_trava_duplicidade.php`, `app/models/Responsavel.php`, `app/models/Aluno.php`, `app/models/Pedido.php`, `app/models/TransacaoCarteira.php`, `app/services/SpreadsheetService.php`):**
  * Migração 036 executada e homologada com sucesso, adicionando `titular_id` e `parentesco` em `responsaveis`, e `autor_responsavel_id` em `pedidos`;
  * Pai e Mãe possuem CPFs e senhas individuais de acesso, porém compartilham em tempo real a mesma carteira familiar (saldo único herdado do titular), os mesmos dependentes vinculados e o histórico de pedidos;
  * Resolução transparente de `$contaFamiliarId` em consultas de dependentes, pedidos, transações de carteira e extratos;
  * Carga e vinculação de 37 co-responsáveis reais (responsáveis pedagógicos da planilha escolar do colégio) aos respectivos responsáveis financeiros titulares;
  * Atualização da rotina de importação de planilhas escolares (`SpreadsheetService.php`) para associar automaticamente co-responsáveis a titulares existentes quando houver novo responsável para um mesmo aluno.
* [x] **Trava Atômica de Antiduplicidade de Pedidos Concorrentes (`app/models/Pedido.php`):**
  * Bloqueio atômico com transação PDO e trava de linha `SELECT ... FOR UPDATE` sobre `(aluno_id, data_consumo, turno_consumo)`;
  * Impede rigorosamente agendamentos duplicados para a mesma criança no mesmo dia e turno caso Pai e Mãe acessem o sistema simultaneamente ou em momentos distintos;
  * Mensagem informativa e amigável: *"Já existe um lanche agendado para este dependente nesta data e turno. O pedido já foi confirmado pelo outro responsável da família!"*;
  * Gravação do autor real do pedido em `autor_responsavel_id` para fins de auditoria, mantendo o `responsavel_id` vinculado à Conta Familiar.
* [x] **Suítes de Testes Automatizados:**
  * `tests/portal_perfil_crud_test.php` (41/41 asserções aprovadas com 100% de sucesso);
  * `tests/conta_familiar_compartilhada_test.php` (17/17 asserções aprovadas com 100% de sucesso);
  * `tests/perfil_render_test.php` e `tests/perfil_senha_test.php` 100% aprovados.

---

### [x] Sustentação — Auditoria Completa de Código, Clean Code, Segurança, Performance e Remoção de Legados (2026-11-10)
* [x] **Core e Serviços (`app/core/` e `app/services/`):**
  * `app/core/Sanitizer.php`: Correção de chave duplicada `'Ã '` no mapa de reparo de mojibake UTF-8 usando bytes hexadecimais exatos (`"\xC3\x83\xC2\x81" => 'Á'` e `"\xC3\x83\xC2\x8D" => 'Í'`) e criação do utilitário centralizado `Sanitizer::removerAcentos(string $str): string`;
  * `app/core/ErrorHandler.php`: Correção de `getAuthenticatedUser()` para ler `$_SESSION['_auth_username']` e `$_SESSION['_auth_type']` em conformidade com `Auth.php`;
  * `app/core/Auth.php`: Otimização de `Auth::user()` verificando `$parentesco === null` em vez de `$titularId === null` (eliminando query SQL redundante em cada requisição de responsável titular) e adição de `LOCK_EX` no log de contingência;
  * `app/core/Controller.php`: Unificação de `getBaseUrl()`, remoção de `extract()` duplicado, otimização da consulta de sessão de caixa ativa, correção de `validate()` para valores `'0'` e regras `min`/`max` numéricas, e adição dos helpers protegidos `isAjax(): bool` e `parseMoney(mixed $valor): float`;
  * `app/core/Model.php`: Remoção da fábrica PDO duplicada (delegando para `\Database::getInstance()`), adição de `Model::validarUsuarioId(?int $usuarioId, bool $obrigatorio = false): ?int` com cache em memória e sanitização defensiva de nomes de colunas em `create()` e `update()`;
  * `app/services/SpreadsheetService.php`: Correção de erro fatal por variável `$pdo` indefinida em `importar()` (linhas 511–512) usando `Model::execute()` e eliminação de queries N+1 e contagem inflada de turmas em `analisarArquivo()`;
  * `app/services/PixService.php`: Normalização case-insensitive de cabeçalhos HTTP em `validarWebhook()`, correção da ordem `removerAcentos()` antes de `strtoupper()`/`substr()` em `montarPayloadBrCode()` e delegação para `Sanitizer::removerAcentos()`;
  * `app/services/EmailService.php`: Escape estrito de `$primeiroNome` com `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` nos 6 templates HTML de e-mail e `LOCK_EX` no log local.
* [x] **Models e Consultas SQL (`app/models/`):**
  * `app/models/TransacaoCarteira.php`: Inclusão da coluna `email` no `SELECT ... FOR UPDATE` de `creditar()`, resolução de Conta Familiar (`getContaFamiliarId()`) em `processarEstornoMed()` e `processarQuitacaoMed()`, prevenção de duplo desbloqueio/e-mail em quitações parciais de MED, e correção de `SQLSTATE[HY093]` no `INSERT INTO logs_auditoria` de `processarQuitacaoMed()` (`:tabela` -> `:tabela_afetada`);
  * `app/models/Responsavel.php`, `app/models/SessaoCaixa.php` e `app/models/Aluno.php`: Sincronização integral de `saldo_atual` e `bloqueado_med` com o titular da Conta Familiar via `LEFT JOIN responsaveis rt ON rt.id = r.titular_id`, filtro `(titular_id IS NULL OR titular_id = 0)` nas métricas de inadimplência MED para evitar dupla contagem, e remoção de `Responsavel::findByWhatsapp()`;
  * `app/models/Dre.php`: Correção de `obterDadosGraficos()` para retornar os totais consolidados do período filtrado (`$totais`) e remoção do método privado morto `calcularCmvPeriodo()`;
  * `app/models/Ticket.php`: Correção de `estornarNoBalcao()` e `transferirSobrasNaoRetiradasParaBalcao()` verificando a quantidade de vias individuais do `item_pedido_id` para evitar estorno ou transferência multiplicada de estoque;
  * `app/models/Estoque.php`, `app/models/Fornecedor.php`, `app/models/FornecedorRecibo.php` e `app/models/Auditoria.php`: Inclusão de `'entrada_estorno'` em `Estoque::TIPOS_MOVIMENTACAO`, delegação para `Model::validarUsuarioId()`, uso de `self::beginTransaction()` condicional e remoção de métodos mortos (`Estoque::contarMovimentacoes()`, `Fornecedor::listarNomesAtivos()`);
  * `app/models/Produto.php`, `app/models/Pedido.php`, `app/models/VendaBalcao.php` e `app/models/NotaFiscal.php`: Conformidade estrita com `ONLY_FULL_GROUP_BY` no MySQL 8.0, alinhamento de `Produto::contarAlertaEstoqueMinimo()` com estoque disponível (`estoque_atual - estoque_reservado <= estoque_minimo`) e eliminação de N+1 queries de alérgenos em `listarParaCardapio()` e `listarParaPdv()`.
* [x] **Controllers, Views, CSS e Empacotamento (`app/controllers/`, `app/views/`, `assets/`, `deploy-exclude.txt`):**
  * `app/controllers/DespesasController.php` e `app/controllers/DreController.php`: Correção da invocação da closure `RBAC::requireRole()` nos construtores, validação de `$competencia` e paginação, e simplificação de `DreController::obterLogoBase64()`;
  * `app/controllers/EstornoVendasController.php`: Remoção de fallback cruzado inseguro entre IDs de `Pedido` e `VendaBalcao` e correção de `redirectBack()`;
  * `app/controllers/RelatoriosController.php`: Correção de parâmetros de data em `extratoAlunoImprimir`, `extratoAlunoCsv`, `vendasAlimento` e `vendasAlimentoPdf`, implementação de `obterDadosBaixasMercadorias()` para agregação de perdas por motivo, fatiamento com `array_slice` na paginação do extrato analítico do aluno, correção de `CASE` SQL em `obterDadosVendasAvancadas`, correção de `'debito_contestacao_med'` em `obterDadosArrecadacao` e remoção de 165 linhas de métodos privados mortos;
  * Padronização DRY de `$this->isAjax()` e `$this->parseMoney()` em `AdminController.php`, `CaixaController.php`, `CarteiraController.php`, `EstoqueController.php` e `PdvController.php`, registro de `acesso_negado_idor` em `PortalController::pedidoDetalhe()` e unificação de log em `WebhookController.php`;
  * Escape XSS em `app/views/financeiro/despesas.php`, `app/views/financeiro/dre.php`, `app/views/relatorios/arrecadacao.php`, `app/views/auth/primeiro_acesso_cpf.php`, `app/views/operacional/pdv.php`, identificação clara do perfil (`Operador`) no cabeçalho do painel geral (`app/views/admin/index.php`) e substituição de `alert()` nativo por `window.alertaAcao()` em `app/views/relatorios/extrato_aluno.php`;
  * Exclusão de 3 views legadas órfãs (`app/views/operacional/comprovante_pdv.php`, `app/views/operacional/tickets_lote.php`, `app/views/operacional/ticket_individual.php`), limpeza de `storage/cache/pix/*.json`, definição de `--text-main` em `assets/css/custom.css`, padronização no azul corporativo (`btn-primary`) de todos os 4 botões de ação dos pilares operacionais na visão geral (`app/views/admin/index.php`), atualização de `deploy-exclude.txt` e incremento de `ASSET_VERSION` para `7.5.0`.
* [x] **Compatibilização Universal de Testes Automatizados com Print to PDF Nativo e Descontinuação de RH (2026-11-10):**
  * Eliminação categórica de qualquer dependência ou menção a compiladores externos (Gotenberg Engine) em toda a árvore de testes (`fase20_test.php`, `fase24_test.php`, `teste_todos_pdfs.php`, `test_todas_possibilidades.php`, `teste_extrato_pdf_render.php`, `estoque_coluna_entrada_largura_test.php`, `zoom_e_layout_estoque_test.php`, `fase15_test.php`, `fase23_test.php`), alinhando 100% da suíte com a infraestrutura Hostnet (`window.print()`);
  * Adequação formal dos testes de Desconto em Folha para RH (`desconto_folha_individual_test.php`, `fase19_test.php`, `fase13_test.php`, `pdv_formas_pagamento_test.php`), validando a rejeição compulsória de novas vendas e o redirecionamento gracioso para `/admin` com flash warning;
  * Blindagem de chaves estrangeiras em testes com `Model::validarUsuarioId(?int $usuarioId, bool $obrigatorio)` em `Turma.php`, `Aluno.php`, `Responsavel.php` e `SessaoCaixa.php`;
  * Homologação universal de **todos os 122 arquivos de teste do projeto com 100% de sucesso (ZERO falhas, todas suítes verdes com exit=0)**.
* [x] **Reconstrução Canônica do Motor de QR Code e Conformidade Estrita ao Padrão Pix do Banco Central (2026-11-10):**
  * Reconstrução integral do gerador nativo `app/services/QrCodeService.php` em PHP 8.2 puro, implementando a especificação canônica ISO/IEC 18004 (Modelo 2) sem dependências externas ou bibliotecas pesadas de runtime;
  * Correção estrutural das matrizes Reed-Solomon e da aritmética em Galois Field $GF(2^8)$, garantindo paridade matemática e capacidade de correção de erros nos níveis L, M, Q e H;
  * Resolução de bug na área de Version Information para códigos com payload extenso (versões $\ge 7$), evitando sobreposição e corrupção de blocos de dados;
  * Implementação da *Quiet Zone* regulamentar obrigatória (margem de 4 módulos brancos ao redor da matriz) e renderização vetorial SVG com `<path>` unificado de alta definição;
  * Calibração do *Point of Initiation Method* (Tag 01) do Pix em `app/services/PixService.php` para `'11'` (QR Code Estático / Chave Direta com valor definido), eliminando a rejeição por ausência da subtag 25 exigida pelo tipo dinâmico `'12'`;
  * Ajuste do identificador `txid` (Tag 62, subtag 05) para rigorosamente 25 caracteres alfanuméricos (`'PIX' . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)))`), em conformidade absoluta com o limite do Manual de Iniciação do Pix do Banco Central do Brasil;
  * Criação da suíte oficial `tests/pix_qrcode_leitura_test.php` (12/12 asserções aprovadas com 100% de sucesso);
  * Homologação óptica real via scanner/câmera (`pyzbar`) confirmando leitura instantânea e decodificação de 100% dos dados Pix idênticos ao Copia e Cola.
* [x] **Remoção Definitiva de Valor Mínimo de Recarga e Blindagem Universal do BR Code Pix (2026-11-11):**
  * Eliminação completa de qualquer restrição de valor mínimo de recarga via Pix em `app/controllers/CarteiraController.php` e `app/services/PixService.php`, permitindo qualquer valor positivo (`> 0`);
  * Criação e aplicação da migração `database/migrations/037_remover_trava_recarga_minima_pix.php`, atualizando `recarga_minima_pix = 0.00` em `configuracoes_globais` e alterando o padrão da coluna para `0.00`;
  * Atualização de `config/config.php` e `config/config.example.php` com `recarga_minima_padrao = 0.00`;
  * Padronização universal do BR Code em `PixService.php`: GUI em minúsculas (`br.gov.bcb.pix`), remoção da subtag 02 para evitar estouro/rejeição em Tag 26, e fixação de `'***'` na Tag 62 conforme manual do BACEN para chave direta sem API PSP;
  * Teste e homologação com 100% de sucesso em leitores ópticos reais (`pyzbar`) e suítes automatizadas (`pix_qrcode_leitura_test.php` e `fase9_test.php`).

---

### [x] Auditoria Geral de Segurança, Correção de Bugs, Limpeza de Código Morto e Atualização dos Testes (2026-11-13)
* **Objetivo:** Realizar varredura linha a linha na base de código, corrigir vulnerabilidades de segurança e bugs ocultos, remover módulos legados/órfãos fora de uso e atualizar/fortalecer as suítes automatizadas de teste.
* **Correções de Segurança e Bugs:**
  * `app/core/Controller.php`: Proteção contra Open Redirect e injeção CRLF via `sanitizarDestinoInterno()`, além de validação de datas com `sanitizeDate()`.
  * `app/controllers/CarteiraController.php`: Correção de erro fatal de chamada estática para `Responsavel::getContaFamiliarId()` em `statusPix()`, `cancelarPix()` e `simularPagamento()` (convertido para instância `(new Responsavel())->getContaFamiliarId()`), além de validação de posse/IDOR em consultas e cancelamentos de Pix.
  * `app/services/PdfService.php` e `app/services/QrCodeService.php`: Garantia de carregamento de `\App\Core\Sanitizer` em `removerAcentos()` quando incluído fora de autoload PSR-4, e ajustes de compatibilidade em `QrCodeService::svg()` / `QrCodeEngine::svg()`.
  * `app/controllers/DreController.php` e `app/controllers/RelatoriosController.php`: Rejeição explícita de datas inválidas em `resolverPeriodo()` e `resolverIntervaloDatas()`, exclusão de vendas com status `'estornada'` em `obterDadosVendasAlimento()` e `obterDadosVendasAvancadas()`, e mapeamento correto de `'pix_balcao'` para `'Pix Balcão'`.
  * `app/models/Estoque.php`: Limitação segura de `LIMIT` e `OFFSET` em `listarMovimentacoes()` e `listarEntradasRecentes()`.
  * `assets/js/app.js` e views operacionais/financeiras: Bloqueio de DOM XSS por padrão no modal corporativo (`textContent` padrão, exigindo `options.html === true` explícito para renderização HTML) e incremento do cache busting de assets nos layouts para `7.6.0`.
* **Remoção de Código Morto e Órfãos:**
  * Remoção completa do módulo legado de importação XML NF-e (`app/services/XmlParserService.php`, `app/models/NotaFiscal.php`, `app/models/ItemNotaFiscal.php`, views em `app/views/estoque/{conferir_xml,nota_fiscal_detalhes,notas_fiscais}.php`, rotas `/estoque/importar-xml*` e `/estoque/notas-fiscais*`, e permissão obsoleta `'entrada_xml_nfe'` em `app/core/RBAC.php`).
  * Remoção do Showcase e rotas de depuração obsoletas (`app/controllers/ShowcaseController.php`, `app/views/showcase/*`, rotas `/design/*`, `/teste/{id}`, `/teste-csrf`, `/teste-erro`) e atualização dos atalhos em `app/views/home/index.php`.
  * Remoção de views órfãs de centrais de relatórios (`app/views/relatorios/index.php` e `app/views/admin/relatorios.php`).
* **Testes Atualizados e Auditoria Executada:**
  * Criação de `tests/security_and_bugs_regression_test.php` (27/27) cobrindo open redirect, QR Code SVG, IDOR de Pix, datas inválidas, estornos/Pix Balcão nos relatórios e proteção DOM XSS.
  * Fortalecimento e atualização de `tests/portal_idor_security_test.php` (24/24, incluindo acesso familiar de co-responsável em alergias), `tests/conta_familiar_compartilhada_test.php` (42/42 com simulação determinística de horário), `tests/fase5_test.php` (65/65), `tests/fase14_test.php` (35/35 para entrada manual em lote e perdas RN-15), `tests/estoque_web_test.php` (46/46), `tests/fase22_test.php`, `tests/fase23_test.php`, `tests/fase24_test.php` (105/105), `tests/relatorio_corte_turno_test.php` (19/19), `tests/teste_modais_confirmacao.php` (38/38), `tests/web_simulation_test.php` (5/5), `tests/carteira_header_botoes_test.php` (9/9) e `tests/logo_pdf_test.php` (33/33).
  * Correção de regex de verificação de falhas e código de saída em `tests/verification_audit.php`.
  * Resultado consolidado após todas as edições: 317 arquivos PHP válidos em `php -l`, 206 rotas verificadas em `tests/click_path_audit.php` com 0 formulários quebrados, 19/19 scripts `tests/teste_*.php` / `tests/test_*.php` sem falhas e 104/104 suítes `tests/*_test.php` aprovadas em `tests/verification_audit.php`.

### [x] Padronização Visual do Design System, Botões, CSS e Modais (`docs/DESIGN.md`) (2026-11-13)
* **Objetivo:** Eliminar inconsistências visuais no frontend, consolidar classes CSS utilizadas nas views e alinhar botões, cabeçalhos, tabelas, badges, alertas e templates A4 estritamente às diretrizes de `docs/DESIGN.md` e `AGENTS.md`.
* **Ajustes no Design System e CSS (`assets/css/custom.css` e Cache Busting `7.6.1`):**
  * Remoção de bloco obsoleto `.portal-wallet-card*` / `.wallet-label` / `.wallet-value` em `assets/css/custom.css`.
  * Consolidação de utilitários e componentes usados nas views em `assets/css/custom.css` (`h1.page-title`, `.font-10`..`.font-22`, `.font-weight-*`, `.font-semibold`, `.text-slate-*`, `.border-subtle`, `.border-dashed`, `.border-left-danger`, `.bg-danger-soft`, `.bg-amber`, `.text-amber`, `.btn-xs`, `.card-enterprise-title`, `.card-enterprise-footer`, `.stat-strip-sub`, `.form-label-enterprise`, `.empty-state-container`, `.input-qtd`, `.nav-tabs-enterprise`, `.btn-toggle-group-escolar`).
  * Remoção de regras `<style>` redundantes de `.input-qtd`, `.nav-tabs-enterprise` e `.btn-toggle-group-escolar` em `app/views/portal/agendamento.php`, `app/views/portal/pedido_editar.php`, `app/views/relatorios/estoque_filtros.php` e `app/views/relatorios/vendas_filtros.php`.
  * Atualização da versão de assets para `7.6.1` em `app/views/layouts/admin.php`, `app/views/layouts/auth.php`, `app/views/layouts/portal.php`, `app/views/home/index.php`, `app/views/errors/404.php` e `app/views/errors/500.php`.
* **Padronização de Botões, Cabeçalhos, Modais, Alertas e Impressão:**
  * Remoção completa de botões `btn-warning`, estilos inline `#d97706`, rótulos legados `"Baixar PDF"` (ajustado também o SVG em `app/views/relatorios/desconto_folha.php`) e botões neutros com cores divergentes (`Limpar`, `Filtrar`, `Voltar`, `Copiar`, `Fechar`, atalhos de troco no PDV, e `Simular Pagamento` em `app/views/portal/carteira.php`), seguindo estritamente os 4 variantes corporativos (`btn-primary`, `btn-secondary`, `btn-success`, `btn-danger`) e os toggles segmentados oficiais.
  * Padronização de cabeçalho modal sem fundo vermelho sólido em `app/views/admin/calendario.php`, uso de `.tag-alergeno` e `.status-indicator` em `app/views/operacional/tickets.php` e `app/views/operacional/recebimento.php`, remoção de emojis decorativos em `app/views/home/index.php` e `app/views/operacional/pdv.php`, ajuste de `<h1>` de `h4` para `h5` (`financeiro/despesas.php`, `financeiro/dre.php`, `relatorios/arrecadacao.php`, `relatorios/livro_caixa.php`) e aplicação de `.table-enterprise` em `app/views/operacional/estorno_vendas.php`.
  * Adição de regra explícita `@page { size: A4 portrait; margin: 14mm; }` com reset de padding de impressão em `app/views/admin/recibo_fornecedor_pdf.php`.
  * Substituição de todas as 27 chamadas explícitas a `alert(...)` nas views (`estoque/index.php`, `estoque/perdas.php`, `financeiro/despesas.php`, `operacional/corte.php`, `operacional/estorno_vendas.php`, `operacional/pdv.php`, `portal/carteira.php`, `portal/pedido_editar.php`) por chamadas diretas a `window.alertaAcao()`.
* **Verificação e Testes:**
  * Atualização de asserção de título `h5` em `tests/teste_movimentacao_itens_financeiro.php` e reexecução integral de `tests/verification_audit.php`, `tests/click_path_audit.php`, `tests/teste_modais_confirmacao.php`, `tests/teste_alerta_corporativo.php`, `tests/teste_validacao_relatorios_design.php` e todas as suítes `tests/test_*.php` e `tests/teste_*.php`.

### [x] Correção do Cache Busting Global e Refinamento Visual Pós-Revisão (2026-11-13)
* **Causa Raiz de Cache Identificada e Corrigida:**
  * Atualização da constante `Controller::ASSET_VERSION` para `7.6.2` em `app/core/Controller.php` (que sobrescrevia os fallbacks dos layouts e mantinha o navegador carregando `assets/css/custom.css?v=7.6.0`), além do alinhamento para `7.6.2` em `app/views/layouts/header.php`, `app/views/layouts/footer.php`, `app/views/layouts/admin.php`, `app/views/layouts/portal.php`, `app/views/layouts/auth.php`, `app/views/home/index.php`, `app/views/errors/404.php` e `app/views/errors/500.php`.
* **Refinamento de CSS, Modais, Toggles, Badges e Ações Secundárias:**
  * `assets/css/custom.css`: Reforço de especificidade para `.nav-tabs-enterprise` e `.btn-toggle-group-escolar .btn.btn-escolar-segment`, e padronização do estado selecionado de `.btn-check:checked + .btn-outline-secondary` para o azul institucional (`#1d4ed8`).
  * `app/views/operacional/estorno_vendas.php`, `app/views/admin/fornecedores.php` e `app/views/financeiro/despesas.php`: Conversão dos cabeçalhos de modais escuros (`#0f172a`) ou com fundos pastel para `.modal-header.card-enterprise-header`, e migração dos toggles de `estorno_vendas.php` para `.btn-toggle-group-escolar`.
  * Remoção de badges informativos redundantes no cabeçalho em `app/views/operacional/estorno_vendas.php` (`Módulo Operacional`), `app/views/financeiro/despesas.php` (`Fase 24`), `app/views/admin/index.php`, `app/views/relatorios/estoque_filtros.php` e `app/views/relatorios/vendas_filtros.php` (`Padrão Escolar Manager`).
  * Padronização dos links de retorno (`Voltar` / `Voltar ao Estoque` / `Voltar ao Registro de Perdas`) e botões de navegação para relatórios no cabeçalho como `.btn.btn-enterprise.btn-secondary.btn-sm` em `app/views/estoque/perdas.php`, `app/views/estoque/entrada.php`, `app/views/portal/pedido_editar.php` e `app/views/relatorios/baixas_mercadorias.php`, com melhoria de contraste nos rótulos de `app/views/estoque/perdas.php`.

### [x] Carga de Pedidos Vespertinos para Testes de Impressão de Tickets (2026-11-23)
* **Migração de Dados de Teste (`database/migrations/038_seed_pedidos_teste_tickets_2026_11_23.php`):**
  * Criação e aplicação idempotente da migração `038_seed_pedidos_teste_tickets_2026_11_23.php` via `database/runner.php`, gerando **16 pedidos** e **24 tickets térmicos pendentes** para `2026-11-23` no turno `vespertino`, distribuídos por **12 turmas** reais (incluindo **2 tickets com alertas de alérgenos** e trava de segurança para ignorar execução caso `sistema_inaugurado` seja `true`).
  * Validação da leitura via `App\Models\Ticket` e renderização dos espelhos em `App\Services\PdfService` (3 folhas A4 completas e 24 cupons na bobina contínua 80mm), além da aprovação integral das suítes `tests/fase3_test.php`, `tests/fase4_test.php`, `tests/fase12_test.php`, `tests/tickets_web_test.php` e `tests/tickets_carga_sob_demanda_test.php`.
  * Publicação no repositório e execução do workflow `.github/workflows/deploy-hostnet.yml` para aplicar a migração em produção na Hostnet.

### [x] Integração Pix Real via Mercado Pago (Portal da Família e PDV Balcão) com Liquidação Automática (2026-11-24)
* **Configuração e Persistência (`config/config.example.php`, `database/migrations/039_create_cobrancas_pix_table.php`, `app/models/CobrancaPix.php`):**
  * Adição dos parâmetros `access_token`, `webhook_secret`, `notification_url` e `timeout` ao bloco `integracoes.pix` mantendo `provedor => 'mock'` para testes locais e retrocompatibilidade.
  * Criação e aplicação da migração `039_create_cobrancas_pix_table.php` (`cobrancas_pix`), vinculando o `txid` interno ao `gateway_payment_id`, origem (`portal_recarga` ou `pdv_balcao`), pagador, `end_to_end_id`, `transacao_carteira_id` e `venda_balcao_id`.
  * Implementação do modelo `App\Models\CobrancaPix` com `liquidarPagamentoConfirmado()` atômico (`SELECT ... FOR UPDATE`) e idempotência dupla sobre `cobrancas_pix` e `transacoes_carteira`.
* **Adaptador Mercado Pago e Motor Pix (`app/services/MercadoPagoService.php`, `app/services/PixService.php`):**
  * Criação de `App\Services\MercadoPagoService` em PHP 8.2 nativo (`cURL` + `hash_hmac`, zero dependências externas), cobrindo `POST /v1/payments` (`payment_method_id = 'pix'`, `X-Idempotency-Key`, expiração mínima de 30 minutos e `notification_url` pública HTTPS), `GET /v1/payments/{id}`, `PUT /v1/payments/{id}` (`cancelled`) e validação criptográfica HMAC-SHA256 de `x-signature` (incluindo normalização de `data.id` / `data_id`).
  * Integração em `App\Services\PixService` para gerar Pix dinâmico real via Mercado Pago no Portal da Família e no PDV Balcão, consultar status em tempo real durante o polling, liquidar automaticamente assim que aprovado pelo banco e cancelar no gateway quando o usuário cancela.
* **Webhook, Portal da Família e PDV Balcão (`app/controllers/WebhookController.php`, `app/controllers/CarteiraController.php`, `app/controllers/PdvController.php`, `app/views/portal/carteira.php`, `app/views/operacional/pdv.php`, `index.php`):**
  * Atualização de `WebhookController::pix()` para processar notificações Webhook v1 / IPN do Mercado Pago (com validação `x-signature` ou verificação de cobrança pré-existente, consulta oficial na API, liquidação idempotente e estorno MED automático em devoluções `refunded`/`charged_back`), preservando compatibilidade com payloads BACEN/Efí.
  * Atualização de `CarteiraController` e `app/views/portal/carteira.php` enviando dados de pagador, ocultando simulação fora do modo `mock` local, atualizando instantaneamente saldo da carteira e topo da página (`.portal-header-value`) e tratando status `cancelado`/`rejeitado`.
  * Registro da rota `POST /operacional/pdv/pix/cancelar`, atualização de `PdvController` e do modal `#modalPixBalcao` em `app/views/operacional/pdv.php` com polling automático em tempo real, cronômetro, cancelamento no gateway e confirmação manual por contingência via `window.confirmarAcao()`.
* **Verificação e Testes Automatizados:**
  * Criação da suíte `tests/mercadopago_pix_integration_test.php` (67/67 asserções aprovadas cobrindo geração Portal/PDV, QR Code SVG longo >220 chars, polling, idempotência dupla Webhook + Polling, assinatura `x-signature`, devolução MED e cancelamento).
  * Execução completa de `tests/verification_audit.php` com **323/323** arquivos PHP sem erros de sintaxe, **207** rotas verificadas e **105/105 suítes `tests/*_test.php` aprovadas com 100% de sucesso**, além de `tests/teste_modais_confirmacao.php` (38/38) e `tests/click_path_audit.php` (0 formulários quebrados).

### [x] Correção da Barra de Sugestões de Aluno e Colaborador no PDV (2026-11-24)
* **Correção de Escopo JavaScript e UX da Busca (`app/views/operacional/pdv.php`):**
  * Movidos `escapeHtmlPdv()`, `_ultimosColabsPdv`, `_ultimosAlunosPdv`, `selecionarColaboradorPorIndice()` e `selecionarAlunoPorIndice()` de dentro de `buscarColaboradoresLive()` para o escopo global do `<script>` do PDV, eliminando o `ReferenceError` que impedia a renderização da barra de sugestões de alunos e a confirmação por clique em colaboradores;
  * Aplicado `escapeHtmlPdv()` também em `renderizarCarrinho()`;
  * Adicionada classe `position-relative` em `#boxClienteAluno` e `#boxClienteColaborador`, ancoragem explícita (`top: 100%; left: 0; right: 0; max-height: 260px; overflow-y: auto;`) em `#listaSugestoesAluno` e `#listaSugestoesColab`, e `autocomplete="off"` nos campos de busca;
  * Implementados `tratarTeclaBuscaCliente()` (`Enter` confirma a primeira sugestão visível e `Escape` fecha a lista), fechamento ao clicar fora do campo, contadores sequenciais (`reqSeqAluno`/`reqSeqColab`) contra respostas fora de ordem, checagem de `!res.ok` e tratamento visual de erros em `.catch()`.
* **Sincronização de Restrições Alimentares (`app/controllers/PdvController.php`, `app/views/operacional/pdv.php`):**
  * Mapeada a chave `restricoes_nomes` a partir de `alergenos_resumo` no retorno JSON de `PdvController::buscarAluno()`, com compatibilidade dupla (`restricoes_nomes || alergenos_resumo`) em `selecionarAluno()` e `verificarAlergenosComAluno()`.
* **Verificação e Testes Automatizados:**
  * Criada a suíte de regressão `tests/pdv_busca_cliente_test.php` (24/24 asserções aprovadas cobrindo escopo global JS, markup/ancoragem e endpoints reais `buscarAluno`/`buscarColaborador`);
  * Validação sintática (`php -l` e `node --check`), simulação funcional JS no Node.js e execução integral das suítes `tests/pdv_web_test.php` (35/35), `tests/pdv_formas_pagamento_test.php` (25/25), `tests/pdv_estoque_baixa_test.php` (11/11), `tests/pdv_modal_test.php` (17/17), `tests/dock_pdv_filtros_refinamento_test.php` (19/19) e `tests/teste_modais_confirmacao.php` (38/38).

### [x] Vínculo Cadastral Bidirecional entre Fornecedores e Produtos na Entrada de Mercadorias (2026-11-24)
* **Banco de Dados (`database/migrations/040_create_fornecedor_produtos_table.php`):**
  * Criação da tabela associativa muitos-para-muitos (N:N) `fornecedor_produtos` (`fornecedor_id`, `produto_id`, `created_at`) com chaves estrangeiras `ON DELETE CASCADE` para `fornecedores` e `produtos`;
  * Carga retroativa automática de vínculos já existentes a partir de `estoque_movimentacoes` e `itens_nota_fiscal_xml`/`notas_fiscais_xml` no `up()`.
* **Modelos de Domínio (`app/models/Fornecedor.php`, `app/models/Produto.php`, `app/models/Estoque.php`):**
  * `app/models/Fornecedor.php`: Implementação de `carregarProdutosPorFornecedores()`, `getProdutosIds()`, `sincronizarProdutos()` e `vincularProduto()`, enriquecimento de `listarTodos()` (`produtos_ids`, `produtos_ids_csv`, `produtos_nomes`, `total_produtos`) e `buscarPorId()`, e persistência transacional em `salvar()` (preservando vínculos quando `produtos_ids` não é informado);
  * `app/models/Produto.php`: Implementação de `carregarFornecedoresPorProdutos()`, `getFornecedoresIds()` e `sincronizarFornecedores()`, enriquecimento de `listarTodos()` (`fornecedores_ids`, `fornecedores_nomes`) e `buscarPorId()`, e suporte retrocompatível no 4º parâmetro opcional de `criar()` e `atualizar()`;
  * `app/models/Estoque.php`: Atualização de `obterMapaProdutosFornecedores()` para unir o vínculo cadastral oficial em `fornecedor_produtos` (por `nome_fantasia` e `razao_social`) aos históricos de movimentações/NF-e, além de auto-vinculação automática via `Fornecedor::vincularProduto()` ao gravar entradas em `darEntradaLoteManual()` e `darEntradaManual()`.
* **Controladores e Interfaces (`app/controllers/AdminController.php`, `app/views/admin/fornecedores.php`, `app/views/admin/produtos.php`, `app/views/estoque/entrada.php`):**
  * `app/views/admin/fornecedores.php`: Adição da seção **Produtos Fornecidos** no modal de cadastro/edição com busca rápida por código/descrição/categoria, botões neutros de seleção em lote (`Selecionar visíveis` / `Limpar seleção`), contador dinâmico e indicador discreto de quantidade de produtos vinculados na tabela;
  * `app/views/admin/produtos.php`: Adição da seção **Fornecedores Vinculados (Entrada de Estoque)** no modal de cadastro/edição e exibição discreta dos fornecedores na tabela do cardápio;
  * `app/views/estoque/entrada.php`: Priorização de correspondência exata do nome do fornecedor, carregamento automático ao selecionar um fornecedor exato do `<datalist>` e atualização das orientações da tela.
* **Verificação e Testes Automatizados:**
  * Criação e aprovação da suíte `tests/fornecedor_produtos_test.php` (24/24 asserções cobrindo estrutura MySQL, CRUD bidirecional via `Fornecedor` e `Produto`, mapeamento de entrada sem histórico prévio, auto-vinculação na entrada, renderização de views e rotas HTTP reais autenticadas);
  * Validação sintática `php -l` sem erros em todos os arquivos criados/alterados e aprovação integral das suítes de regressão: `tests/entrada_estoque_manual_test.php` (43/43), `tests/test_fornecedores_crud.php` (9/9 blocos), `tests/fase7_test.php` (68/68), `tests/admin_web_test.php` (10/10), `tests/estoque_web_test.php` (46/46) e `tests/teste_fornecedor_resiliencia.php` (6/6).

### [x] Estudo Comparativo Executivo — Opções de Recebimento via Pix (`docs/comparativo-opcoes-pix.html`) (2026-11-24)
* **Documento Executivo para Diretoria e Financeiro (`docs/comparativo-opcoes-pix.html`):**
  * Elaborado estudo comparativo 100% autocontido (sem dependências/CDNs externos e com logotipo oficial de `docs/logo-colegio.jpg` embutido em Base64), seguindo o Design System institucional de `docs/DESIGN.md` e pronto para impressão/exportação em PDF A4 via `window.print()`;
  * Detalhamento didático da diferença entre Pix manual pela chave (0% de taxa, sem retorno automático) e Pix automático via API/Webhook (com explicação clara sobre a limitação de API do Nubank e incidência de tarifa ~0,99% na API do Mercado Pago mesmo como conta padrão);
  * Quadro comparativo de 8 alternativas do mercado (Banco Inter PJ, Mercado Pago, Nubank Direto Manual, Cora PJ, Woovi/OpenPix, Efí Bank, Asaas e PagBank/Bancos Tradicionais), simulação financeira em R$ para recargas de R$ 30,00, R$ 100,00, R$ 300,00 e R$ 10.000,00/mês (150 recargas), análise do ponto de equilíbrio (R$ 85,86), análise Prós/Contras dos 4 caminhos principais e nota de transparência financeira para envio em PDF à Diretoria (quadro de marcação removido a pedido do usuário).
* **Verificação:**
  * Validado via `DOMDocument` em PHP 8.2 (UTF-8 válido, placeholder `__LOGO_BASE64__` substituído, Base64 do logotipo presente, zero assets externos HTTP/HTTPS, `@media print` ativo e 0 erros estruturais).

### [x] Emissão de Recibo a Fornecedores com Produtos Vinculados (Múltipla Escolha) e Abertura em Nova Aba (2026-11-24)
* **Banco de Dados (`database/migrations/041_expand_descricao_fornecedor_recibos.php`):**
  * Ampliação da coluna `fornecedor_recibos.descricao` de `VARCHAR(200)` para `TEXT NOT NULL`, permitindo persistir sem truncamento múltiplos produtos vinculados selecionados em um mesmo recibo.
* **Modelos de Domínio (`app/models/Fornecedor.php`, `app/models/FornecedorRecibo.php`):**
  * `app/models/Fornecedor.php`: Atualização de `carregarProdutosPorFornecedores()` e `listarTodos()` para expor `produtos_vinculados` (com `id`, `codigo_interno`, `descricao` e `categoria_nome`), além da criação de `Fornecedor::listarProdutosVinculados(int $fornecedorId)`;
  * `app/models/FornecedorRecibo.php`: Criação de `FornecedorRecibo::formatarDescricaoProdutos(array $nomesProdutos)` para formatar a referência de 1, 2 ou 3+ produtos vinculados com deduplicação e língua natural.
* **Controlador e Interfaces (`app/controllers/AdminController.php`, `app/views/admin/fornecedores.php`, `app/views/admin/recibo_fornecedor_pdf.php`):**
  * `app/controllers/AdminController.php`: Repasse de `todosFornecedoresAtivos` em `fornecedores()` e atualização de `fornecedoresReciboSalvar()` para validar no servidor que `produtos_ids[]` pertencem ao fornecedor selecionado, montar a referência automaticamente, aceitar campo de contingência quando o fornecedor não tiver produtos vinculados e responder em JSON nas submissões AJAX;
  * `app/views/admin/fornecedores.php`: Remoção definitiva dos botões de atalho e do campo de descrição livre do fluxo padrão do modal `#modalReciboFornecedor`, substituindo-os pela grade interativa de múltipla escolha (`produtos_ids[]`) populada dinamicamente com os produtos vinculados ao fornecedor selecionado (com contador, busca quando houver mais de 6 itens, ações neutras `Selecionar todos` / `Limpar seleção` e submissão AJAX que abre o espelho oficial A4 em nova aba sincronamente com `window.open('about:blank', '_blank')`, mantendo `/admin/fornecedores` aberta na aba atual);
  * `app/views/admin/recibo_fornecedor_pdf.php`: Substituição de `onclick="window.close()"` por `onclick="fecharJanela()"` com fechamento imediato de abas abertas por script e fallback seguro de retorno para `/admin/fornecedores?filtrar=1` caso acessada diretamente na mesma aba.
* **Verificação e Testes Automatizados:**
  * Criação e aprovação da suíte `tests/recibo_fornecedor_produtos_e_aba_test.php` (21/21 asserções aprovadas cobrindo schema `TEXT`, formatação de produtos, ausência dos atalhos antigos, validação HTTP/AJAX de vínculos, emissão de 1 e múltiplos produtos > 200 caracteres, contingência sem vínculos e botão `fecharJanela()` no espelho A4);
  * Validação sintática `php -l` e `node --check` sem erros e aprovação integral das suítes `tests/livro_caixa_e_recibos_test.php` (80/80), `tests/fornecedor_produtos_test.php` (24/24), `tests/test_fornecedores_crud.php` (9/9), `tests/teste_fornecedor_resiliencia.php` (6/6), `tests/teste_modais_confirmacao.php` (38/38), `tests/teste_alerta_corporativo.php` (7/7) e `tests/click_path_audit.php` (0 formulários quebrados).

### [x] Unificação do Seletor de Impressão de Tickets (Padrão DRE) e Corte Parcial por Ficha na Bobina 80mm (2026-11-24)
* **Controlador (`app/controllers/TicketsController.php`):**
  * Adicionado o método `normalizarModoCorte(?string $corte, string $padrao = 'ficha')` aceitando `'ficha'` ou `'continuo'` (com padrão seguro `'ficha'`);
  * Atualização de `lote()`, `lotePdf()`, `turma()`, `turmaPdf()` e `imprimirTicket()` para receber e repassar o parâmetro `corte` na renderização da bobina térmica de 80mm.
* **Painel de Tickets (`app/views/operacional/tickets.php`):**
  * Unificação dos antigos botões separados do cabeçalho (`Imprimir / Salvar PDF (A4)` e `Bobina Térmica (80mm)`) em um único botão azul corporativo (`#btnImprimirTickets` — **Imprimir / Salvar PDF**) com menu popover flutuante (`#menuOpcoesTickets` / `.ticket-format-item`), seguindo fielmente o padrão visual do seletor do DRE (`app/views/financeiro/dre.php`);
  * Unificação dos botões por linha na coluna **Ações da Turma** em um único botão `Imprimir` (`.btn-imprimir-turma-seletor`) que reutiliza o mesmo popover com posicionamento `fixed` inteligente contextualizado com o nome da turma;
  * Disponibilização das 3 opções de emissão: **Bobina Térmica 80mm — Corte Parcial (Guilhotina)**, **Bobina Térmica 80mm — Fita Contínua** e **Folha A4 — Grade de 8 Fichas / Salvar PDF**.
* **Espelhos de Impressão (`app/views/tickets/ticket_80mm.php`, `app/views/tickets/ticket_a4.php`):**
  * `app/views/tickets/ticket_80mm.php`: Implementação das classes `modo-corte-ficha` (padrão) e `modo-corte-continuo`, com regra estrita `@media print` aplicando `page-break-after: always` / `break-after: page` entre fichas (e `auto` em `:last-child` para não gerar página em branco final), respiro inferior de `4mm` para corte limpo, seletor rápido na barra superior (`Corte por Ficha` / `Fita Contínua`) e painel recolhível `Config. Guilhotina` com instruções de configuração única no driver Windows (**Corte Parcial por Página** e **Economizar Papel**) e na janela de impressão do navegador;
  * `app/views/tickets/ticket_a4.php`: Preservação de `corte=ficha` no atalho **Alternar para Bobina 80mm**.
* **Verificação e Testes Automatizados:**
  * Criação e aprovação da suíte `tests/tickets_seletor_e_corte_test.php` (31/31 asserções aprovadas cobrindo o painel unificado, opções do popover, botão por turma, templates 80mm/A4, simulação HTTP de rotas e ausência de diálogos nativos);
  * Validação sintática `php -l` e JS sem erros e aprovação integral das suítes `tests/fase12_test.php` (65/65), `tests/tickets_web_test.php` (4/4), `tests/tickets_carga_sob_demanda_test.php` (19/19), `tests/comprovantes_termicos_view_test.php` (21/21), `tests/teste_modais_confirmacao.php` (38/38), `tests/click_path_audit.php` (0 formulários quebrados), `tests/dock_sidebar_flyout_test.php` (50/50), `tests/sidebar_visibility_test.php` (15/15) e `tests/teste_validacao_relatorios_design.php` (13/13).

### [x] Atualização das Categorias Reais de Despesas Operacionais da Cantina (2026-11-24)
* **Banco de Dados (`database/migrations/042_update_categorias_despesas_operacionais.php`):**
  * Alteração do `ENUM` da coluna `categoria` na tabela `despesas_operacionais` para as 5 categorias reais da cantina (`pagamento_fornecedores`, `repasse_escola`, `embalagens`, `compra_mercado`, `bebidas`), com valor padrão `pagamento_fornecedores` e remapeamento seguro de registros legados preservando as descrições originais.
* **Modelo e Interface de Despesas (`app/models/DespesaOperacional.php`, `app/views/financeiro/despesas.php`):**
  * Substituição das constantes antigas e atualização de `getCategorias()` e `getNomeCategoria()` para exibir exclusivamente os nomes limpos sem exemplos entre parênteses (`Pagamento Fornecedores`, `Repasse Escola`, `Embalagens`, `Compra Mercado`, `Bebidas`) tanto no select do filtro quanto no select do modal de lançamento/edição;
  * Ampliação da coluna `Categoria` na tabela de listagem (`width: 175px` / `max-width: 168px`) com `title` descritivo para evitar truncamento de `Pagamento Fornecedores`.
* **DRE Gerencial e Relatórios (`app/models/Dre.php`, `app/controllers/DreController.php`, `app/views/financeiro/dre_pdf.php`, `app/views/financeiro/dre_grafico_pdf.php`):**
  * Atualização da apuração por categoria em `calcularCompetencia()`, `calcularPeriodo()`, `calcularAnoComparativo()` e `obterDadosGraficos()` usando as 5 chaves (`despesas_pagamento_fornecedores`, `despesas_repasse_escola`, `despesas_embalagens`, `despesas_compra_mercado`, `despesas_bebidas`);
  * Sincronização da exportação CSV em `DreController::csv()` e dos espelhos A4 `app/views/financeiro/dre_pdf.php` (5 sublinhas) e `app/views/financeiro/dre_grafico_pdf.php` (5 fatias individuais no gráfico de rosca e na legenda, preservando o bloco separado de recibos de fornecedores).
* **Seeders, Testes e Auditoria (`database/seed_despesas_dre.php`, `database/seed_outubro_positivo.php`, `tests/fase24_test.php`, `tests/despesas_categorias_reais_test.php`):**
  * Atualização dos seeders e da suíte `tests/fase24_test.php` (105/105 asserções aprovadas);
  * Criação e aprovação da suíte `tests/despesas_categorias_reais_test.php` (66/66 asserções aprovadas cobrindo schema `ENUM`, modelo, rejeição das categorias antigas, selects limpos no filtro/modal e integração com DRE Texto/Gráfico);
  * Execução com 100% de aprovação de `tests/carga_sob_demanda_test.php` (28/28), `tests/arrecadacao_dre_regimes_test.php` (136/136), `tests/teste_dre_estoque_design.php`, `tests/teste_todos_pdfs.php` (10/10), `tests/teste_validacao_relatorios_design.php` (13/13), `tests/teste_csv_excel_sintaxe.php` e `tests/verification_audit.php` (330 arquivos PHP válidos, 207 rotas válidas e 110/110 suítes aprovadas).

### [x] Implementação do Fluxo 100% Manual de Recarga Pix (Nubank Direto — Taxa 0%) (2026-11-26)
* **Banco de Dados (`database/migrations/043_add_pix_manual_approval_fields.php`):**
  * Inclusão do status `'aguardando_aprovacao'` em `cobrancas_pix.status` e adição dos campos `comprovante_path`, `comprovante_nome_original`, `comprovante_mime`, `observacao_pagador`, `informado_pago_em`, `aprovado_por`, `analisado_em` e `motivo_rejeicao`, além do índice `idx_cobrancas_pix_fila_manual`;
  * Adição dos campos configuráveis `pix_chave`, `pix_titular`, `pix_cidade`, `pix_banco` e `pix_instrucoes` em `configuracoes_globais` com padrão `Nubank` / `colegioml@hotmail.com`.
* **Configuração, Domínio, RBAC e Serviços (`config/config.example.php`, `app/models/Configuracao.php`, `app/models/CobrancaPix.php`, `app/models/Auditoria.php`, `app/core/RBAC.php`, `app/core/Controller.php`, `app/services/PixService.php`, `app/services/EmailService.php`):**
  * Provedor padrão definido para `'manual'`, com `PixService::isModoManual()`, `PixService::obterDadosContaPix()`, `Configuracao::obterDadosPix()`, permissão `aprovacao_recarga_pix_manual` para `operador` e `administrador`, constantes de auditoria (`ACAO_APROVACAO_PIX_MANUAL`, `ACAO_REJEICAO_PIX_MANUAL`), e-mail `sendRecargaRejeitada()` e helper seguro compartilhado `CobrancaPix::resolverArquivoComprovante()` + `Controller::servirArquivoComprovantePrivado()`;
  * Implementação em `App\Models\CobrancaPix` de `informarPagamentoManual()`, `aprovarManual()` (com transação atômica `FOR UPDATE`, idempotência dupla sobre `cobrancas_pix` e `transacoes_carteira`, possibilidade de ajuste do valor conferido e auditoria), `rejeitarManual()`, `listarParaAprovacao()` (prepared statements estritos), `listarRecentesPorResponsavel()`, `contarAguardandoAprovacao()` e `marcarPagoPdvManual()`.
* **Portal da Família (`app/controllers/CarteiraController.php`, `app/views/portal/carteira.php`):**
  * Exibição clara da conta receptora (`Banco`, `Titular`, `Chave Pix` copiável), QR Code, Copia e Cola, upload opcional seguro de comprovante privado (`JPG`, `PNG`, `WebP`, `PDF` até `5 MB` validado via `finfo_file`/`getimagesize`/`%PDF-` em `storage/uploads/private/comprovantes_pix/`), envio via `POST /portal/recarga/confirmar-manual`, download autenticado com proteção IDOR em `GET /portal/recarga/comprovante/{txid}` e tabela **Minhas Solicitações de Recarga Pix**.
* **Painel de Conferência Financeira, Admin e PDV (`app/controllers/RecargasPixController.php`, `app/views/financeiro/recargas_pix.php`, `app/views/layouts/sidebar.php`, `app/controllers/AdminController.php`, `app/views/admin/index.php`, `app/views/admin/configuracoes.php`, `app/controllers/PdvController.php`, `app/views/operacional/pdv.php`, `index.php`):**
  * Criação do módulo `/financeiro/recargas-pix` com faixa `.stat-strip`, atalhos neutros de filtro por status, busca textual, preview privado de comprovantes, modal de aprovação com confirmação obrigatória de conferência bancária e modal de rejeição com justificativa;
  * Atalho **Aprovar Recargas Pix** no flyout `#flyoutFinanceiro` (`sidebar.php`), alerta dinâmico no dashboard (`/admin`), seção editável da conta Pix em `/admin/configuracoes` e modal do PDV adaptado para confirmação manual direta no balcão (`Confirmar Recebimento Pix`).
* **Verificação e Testes Automatizados:**
  * Criação e aprovação integral de `tests/pix_manual_approval_test.php` (**74/74** asserções aprovadas cobrindo migração 043, modo manual, upload privado + bloqueio de MIME falso, proteção IDOR, fila financeira, aprovação idempotente, ajuste de valor, rejeição, PDV manual, views e RBAC);
  * Atualização de `tests/fase9_test.php` para isolar o teste `testarSimulacaoPagamentoAction()` com provedor `'mock'`;
  * Execução integral após edição final de `tests/verification_audit.php` (**334/334** arquivos PHP válidos, **213** rotas verificadas e **111/111 suítes aprovadas com 100% de sucesso**), além de `tests/teste_modais_confirmacao.php` (**38/38** aprovadas e 0 `confirm()` nativos) e `tests/click_path_audit.php` (**78/78** formulários válidos).

### [x] Adaptação do Módulo de Contestações & Estornos Pix (MED) para o Fluxo 100% Manual (2026-11-26)
* **Domínio de Cobranças Pix (`app/models/CobrancaPix.php`):**
  * Criação do método `CobrancaPix::marcarDevolvidoMed(int $cobrancaId, string $motivo)` para transicionar cobranças aprovadas (`status = 'pago'`) para `'devolvido_med'` no estorno integral, preservando o campo `aprovado_por`, registrando `motivo_rejeicao` e sincronizando o arquivo de cache JSON quando presente;
  * Atualização de `CobrancaPix::listarParaAprovacao()` para incluir o contador e o filtro de status `'devolvido_med'` na tela de aprovação financeira.
* **Integração Financeira e Correção de Campos (`app/controllers/AdminController.php`):**
  * Atualização de `AdminController::contestacoes()` para aceitar `?estornar_cobranca=<id>` a partir da fila `/financeiro/recargas-pix`, garantindo a presença da família titular no `<select id="responsavel_id">` mesmo além dos 50 primeiros resultados em ordem alfabética e enviando `$preenchimentoEstorno` + `$dadosPix` à view;
  * Atualização de `AdminController::contestacaoManualSalvar()` para aceitar os campos `protocolo` (além de `rtr_id`), `tipo_ocorrencia` (com opções específicas da rotina manual no banco configurado) e `cobranca_id`, marcando automaticamente a cobrança como `'devolvido_med'` quando o estorno for integral (`valor >= cobranca.valor - 0.009`) e preservando o status `'pago'` em estornos parciais;
  * Atualização de `AdminController::quitacaoMedSalvar()` para aceitar o campo `motivo` (além de `justificativa`) e normalizar `forma_pagamento` (`pix`, `dinheiro`, `cartao`, `presencial`).
* **Interfaces Operacionais, Portal e Mensageria (`app/views/admin/contestacoes.php`, `app/views/financeiro/recargas_pix.php`, `app/views/layouts/sidebar.php`, `app/views/relatorios/devedores.php`, `app/views/relatorios/med_historico_pdf.php`, `app/views/portal/index.php`, `app/views/portal/carteira.php`, `app/controllers/PortalController.php`, `app/models/TransacaoCarteira.php`, `app/models/VendaBalcao.php`, `app/services/EmailService.php`):**
  * Remoção de referências técnicas a integração BACEN / ofício bancário nas telas administrativas e relatórios, substituindo por **Contestações, Estornos Pix & Pendências (MED)**, tipos de ocorrência da rotina manual no Nubank e seletor de forma de recebimento na quitação;
  * Adição da aba **Estornadas (`devolvido_med`)**, botão superior **Contestações & Estornos** e botão neutro por linha **Estornar / Contestar** (para perfil Administrador) em `app/views/financeiro/recargas_pix.php`;
  * Atualização da sidebar (`app/views/layouts/sidebar.php`) para **Contestações & Estornos** e **Estornos, MED & Quitações**, mantendo o marcador `Histórico de Eventos MED` no espelho A4 (`app/views/relatorios/med_historico_pdf.php`);
  * Suavização institucional das mensagens de suspensão preventiva exibidas às famílias no Portal (`app/controllers/PortalController.php`, `app/views/portal/index.php`, `app/views/portal/carteira.php`), nas validações de débito (`app/models/TransacaoCarteira.php`, `app/models/VendaBalcao.php`) e no e-mail `EmailService::sendNotificacaoMed()` (agora aceitando 5º parâmetro opcional `$motivo`).
* **Verificação e Testes Automatizados:**
  * Criação e aprovação integral de `tests/contestacoes_estorno_manual_test.php` (**39/39** asserções aprovadas cobrindo análise estática das views, integração recarga aprovada -> pré-preenchimento além do `LIMIT 50` -> estorno integral marcando `devolvido_med` -> estorno parcial mantendo `pago` -> quitação com `forma_pagamento` e `motivo` -> retrocompatibilidade de e-mail);
  * Reexecução com 100% de aprovação de `tests/pix_manual_approval_test.php` (74/74), `tests/fase16_test.php`, `tests/contestacoes_busca_sugestoes_test.php` (27/27), `tests/contestacoes_carga_sob_demanda_test.php` (15/15), `tests/desbloqueio_med_modal_test.php` (11/11), `tests/teste_devedores_pdf_rotas.php`, `tests/teste_movimentacao_itens_financeiro.php` (41/41), `tests/teste_destaque_relatorios_dock.php`, `tests/remocao_central_relatorios_test.php` (22/22), `tests/teste_modais_confirmacao.php` (38/38), `tests/click_path_audit.php` (78/78 formulários válidos) e `tests/verification_audit.php` (**335/335** arquivos PHP válidos, **213** rotas verificadas e **112/112** suítes aprovadas com 100% de sucesso).

---

### [x] Fase 25 — Remoção Completa do Mercado Pago / Webhooks Bancários e Consolidação do Pix Manual (2026-11-26)
* **Objetivo:** Eliminar integralmente a integração obsoleta com Mercado Pago, Efí e endpoints públicos de webhook bancário, consolidando a operação exclusiva em **Pix Manual** (BR Code EMVCo estático nativo + fila `/financeiro/recargas-pix` + registro administrativo manual de contestações MED).
* **Remoção de Arquivos, Rotas e Serviços Obsoletos:**
  * Remoção física de `app/services/MercadoPagoService.php`, `app/controllers/WebhookController.php` e `tests/mercadopago_pix_integration_test.php`;
  * Remoção das 4 rotas públicas `/webhook/pix`, `GET /webhook/pix`, `/webhook/pix/devolucao` e `/webhook/pix/med` em `index.php`;
  * Limpeza completa de `app/services/PixService.php`: remoção do `require_once` e chamadas a `MercadoPagoService`, remoção das ramificações `'mercado_pago'` e `'efi'` em `isModoManual()`, `gerarCobrancaPix()`, `gerarCobranca()`, `consultarStatus()` e `cancelarCobranca()`, além da remoção integral de `validarWebhook()`, `parseWebhookPayload()`, `isPayloadDevolucao()` e `parseWebhookDevolucaoPayload()`.
* **Adequação do PDV, Models e Configurações:**
  * `app/controllers/PdvController.php` e `app/views/operacional/pdv.php`: remoção das condicionais e fluxos de contingência vinculados a gateway externo, mantendo exclusivamente a confirmação manual de recebimento no balcão;
  * `app/models/CobrancaPix.php`, `app/models/TransacaoCarteira.php` e `app/controllers/CarteiraController.php`: atualização de comentários/docblocks e renomeação do evento de auditoria de estorno MED em `logs_seguranca` para `estorno_med_registrado`;
  * `config/config.example.php` e `config/config.php`: limpeza de parâmetros obsoletos (`access_token`, `webhook_secret`, `notification_url`, `client_id`, `client_secret`, `certificado_path`, `timeout`), mantendo estritamente `'provedor' => 'manual'` e `'chave_pix'`.
* **Documentação e Testes Atualizados:**
  * Atualização de `docs/FSD.md` (árvore de diretórios, Fluxos 2 e 11, bloco `config.php` e Seção 23.1), `docs/MANUTENCAO.md` (mapa de arquivos e seção 2), `docs/PLANO.md` (checklist da Fase 25) e `docs/STATUS.md`;
  * Atualização de `tests/fase9_test.php` (67/67 asserções) e `tests/fase16_test.php` (61/61 asserções) para validar o fluxo manual sem dependência de webhook;
  * Criação e aprovação da suíte `tests/fase25_pix_manual_consolidacao_test.php` (**34/34** asserções aprovadas cobrindo remoção física, varredura global com **0 ocorrências** dos termos legados em `app/`, `index.php`, `config/` e `tests/`, modo manual em produção, fluxo completo Portal -> Fila -> Aprovação Manual idempotente e PDV Pix Balcão manual);
  * Validação integral pós-edição: `tests/pix_manual_approval_test.php` (74/74), `tests/contestacoes_estorno_manual_test.php` (39/39), `tests/pix_qrcode_leitura_test.php` (12/12), `tests/pdv_web_test.php` (35/35), `tests/pdv_formas_pagamento_test.php` (25/25), `tests/click_path_audit.php` (209 rotas e 78/78 formulários válidos), `tests/teste_modais_confirmacao.php` (38/38) e `tests/verification_audit.php` (**333/333** arquivos PHP válidos, **209** rotas verificadas e **112/112** suítes aprovadas com 100% de sucesso).

### [x] Fase 26 — Blindagem de Segurança AppSec (Primeiro Acesso, OTP, TLS, RBAC, CSRF e Superfície Web) (2026-11-26)
* **Objetivo:** Corrigir todas as vulnerabilidades críticas, altas e médias identificadas na auditoria de AppSec (`SEC-01` a `SEC-04`, `SEC-06` a `SEC-10` e `SEC-12`).
* **Entregas Implementadas:**
  * **[SEC-01] Proteção contra Account Takeover no Primeiro Acesso e Enumeração de CPF:**
    - `app/controllers/AuthController.php`, `app/core/Auth.php`, `app/models/Responsavel.php`, `app/views/auth/primeiro_acesso_email.php`, `app/views/auth/primeiro_acesso_codigo.php`, `app/views/auth/primeiro_acesso_senha.php`: remoção de exibição pré-autenticada do nome completo; quando há e-mail pré-cadastrado válido, o OTP é enviado exclusivamente para ele (exibido apenas mascarado, sem campo editável); quando não há e-mail pré-cadastrado, exige validação de matrícula e primeiro nome do aluno vinculado e só persiste o novo e-mail após confirmação do OTP; mensagens neutras unificadas em login, primeiro acesso e recuperação de senha.
  * **[SEC-02] Rate Limiting e Tentativas de OTP Persistentes no Banco (`hash_equals()`):**
    - Criação e aplicação da Migration `044_create_otp_verificacoes_table.php` e do modelo `app/models/OtpVerificacao.php` com armazenamento exclusivo de `hash('sha256', $otp)`, validação com `hash_equals()`, cooldown de 60s e bloqueio após 5 falhas persistidos no MySQL por `cpf` + `ip`.
  * **[SEC-03] TLS Estrito no SMTP e Log sem OTP em Texto Puro:**
    - `app/services/EmailService.php`: `construirOpcoesSslSmtp()` exige `verify_peer`, `verify_peer_name` e bloqueia `allow_self_signed` fora de `development`; log em `storage/logs/email.log` restrito a `development` e com código mascarado (`****** (oculto)`).
  * **[SEC-04] Blindagem HTTP de `database/` e Scripts CLI-Only:**
    - `database/.htaccess` configurado com `Require all denied` integral; `deploy-exclude.txt` atualizado para excluir `database/reset_dados_teste.php` e `database/corrigir_encoding.php`; `database/runner.php`, `database/reset_dados_teste.php` e `database/corrigir_encoding.php` restritos a `PHP_SAPI === 'cli'`; correção da query destrutiva em `categorias` e da chave duplicada `'Ã '` em `database/corrigir_encoding.php`.
  * **[SEC-06 & SEC-07] Open Redirect no CSRF e CSP Sandbox em Comprovantes Privados:**
    - `app/core/Controller.php`: `sanitizarDestinoInterno()` endurecido contra barras invertidas (`\\`) e esquemas externos, aplicado no fallback de `validateCsrf()`; `servirArquivoComprovantePrivado()` emite `Content-Security-Policy: default-src 'none'; sandbox`, `X-Content-Type-Options: nosniff` e `Content-Disposition: attachment` para PDFs.
  * **[SEC-08] Segregação RBAC Financeira:**
    - `index.php` e `app/views/layouts/sidebar.php`: rotas e links de `/relatorios/arrecadacao*`, `/financeiro/entradas*`, `/financeiro/livro-caixa*` e `/relatorios/livro-caixa*` restritos exclusivamente a `RBAC::ROLE_ADMINISTRADOR`.
  * **[SEC-09] `/api/status`, `X-Powered-By` e Supressão de `$e->getMessage()` em Produção:**
    - `index.php` remove `X-Powered-By`; `app/controllers/HomeController.php` exige `X-Deploy-Token` (configurado em `config/config.example.php` e `.github/workflows/deploy-hostnet.yml`) para `opcache_reset()` e oculta detalhes internos a anônimos; criação de `Controller::mensagemErroSeguro()` aplicado em `CarteiraController`, `AdminController`, `CaixaController`, `PdvController`, `EstoqueController`, `DespesasController`, `PedidosController`, `TicketsController` e `RecargasPixController`.
  * **[SEC-10 & SEC-12] Logout CSRF Estrito, Whitelist em `Model::all()` e Escape HTML:**
    - Remoção da rota `GET /logout` em `index.php`, validação CSRF incondicional em `AuthController::logout()`, chamada direta a `Session::csrfField()` em `sidebar.php` e `portal.php`, regex whitelist em `Model::all()` e `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` aplicado às 4 saídas pendentes (`colaboradores.php`, `agendamento.php` e `configuracoes.php`).
* **Testes Executados e Resultados:**
  * Criação e aprovação integral de `tests/fase26_appsec_hardening_test.php` (**54/54** asserções aprovadas);
  * Atualização dos testes impactados (`tests/fase6_test.php`, `tests/email_primeiro_acesso_test.php`, `tests/recuperar_senha_bloqueio_pendente_test.php`, `tests/primeiro_acesso_limite_tentativas_test.php`, `tests/web_simulation_test.php` e `tests/dock_sidebar_flyout_test.php`);
  * Auditoria global executada após última edição com `tests/verification_audit.php` (**113/113** suítes aprovadas, 0 erros de sintaxe, 208/208 rotas válidas), `tests/click_path_audit.php` (79/79 formulários válidos), `tests/teste_modais_confirmacao.php` (38/38) e `tests/teste_movimentacao_itens_financeiro.php` (41/41).

### [x] Fase 27 — Integridade Financeira (Anti-Double Refund), Estoque Transacional e Alergia no PDV (2026-11-27)
* **Objetivo:** Eliminar os 3 vetores de duplo estorno na carteira familiar (`LOG-01`), corrigir inflação/duplicidade de estoque nos estornos, garantir validação transacional de estoque livre `(estoque_atual - estoque_reservado)` com `FOR UPDATE`, proteger `estoque_atual` contra sobrescrita no CRUD de produtos (`LOG-05`) e implementar cruzamento real de alérgenos por IDs no PDV (`LOG-06`).
* **Entregas Implementadas:**
  * **[LOG-01 | Vetor A] Bloqueio de Cancelamento/Edição no Portal para Pedidos Estornados:**
    - `app/models/Pedido.php` (`cancelarPedido` e `editarPedido`), `app/controllers/PortalController.php` (`pedidoEditar`) e `app/views/portal/meus_pedidos.php`: validação estrita aceitando apenas `['agendado', 'editado']` sob `SELECT ... FOR UPDATE`, impedindo cancelamento, edição ou segundo reembolso para pedidos já estornados pela cantina (ou com ticket estornado no balcão) e exibindo o status `Estornado` no Portal.
  * **[LOG-01 | Vetor B] Conciliação Transacional entre `Ticket::estornarNoBalcao()` e `Pedido::estornarPedido()`:**
    - `app/models/Ticket.php`: criação de `calcularValorEstornadoPorPedido()` e `obterQuantidadesEstornadasPorPedido()`; refatoração de `estornarNoBalcao()` para travar `pedidos` -> `tickets` -> `produtos` -> `responsaveis` em ordem canônica dentro da transação com `FOR UPDATE`, liberar reserva de industrializados e atualizar `pedidos.status = 'estornado'` quando não restam tickets pendentes;
    - `app/models/Pedido.php`: `estornarPedido()` trava os tickets do pedido, abate valores/quantidades já estornados via balcão para creditar apenas o saldo líquido remanescente e invalida somente os tickets ainda pendentes como `'cancelado'`.
  * **[LOG-01 | Vetor C] Filtro Estrito no Cancelamento Emergencial do Calendário:**
    - `app/models/CalendarioEscolar.php`: `cancelamentoEmergencial()` restrito a `status IN ('agendado', 'editado')` com `FOR UPDATE`, descontando eventuais tickets já estornados no balcão e ignorando pedidos `'estornado'` ou `'entregue'`.
  * **[LOG-05] Estoque Transacional, Estoque Livre e Proteção no CRUD:**
    - `app/models/Pedido.php`: `estornarPedido()` passa a liberar apenas `estoque_reservado` (sem incrementar `estoque_atual` nem gerar `entrada_estorno` fictícia) e ajusta eventual `saida_encomenda` liquidada antes de registrar `saida_perda`;
    - `app/models/VendaBalcao.php`: `estornarVenda()` reclassifica a `saida_venda_avulsa` original para `saida_perda` quando o item foi consumido/retroativo (evitando dupla contagem de saída nos relatórios); `criarVenda()` move leituras de `sessoes_caixa`, `produtos` e `responsaveis` para dentro da transação com `FOR UPDATE` em ordem determinística, validando estoque livre `(estoque_atual - estoque_reservado)`;
    - `app/models/Estoque.php`: `registrarPerda()` valida o saldo livre `(estoque_atual - estoque_reservado)`;
    - `app/models/Produto.php`, `app/controllers/AdminController.php`, `app/views/admin/produtos.php` e `tests/fase7_test.php`: remoção de alteração direta de `estoque_atual` em `Produto::atualizar()` e na edição cadastral de produtos (campo em modo somente leitura no modal ao editar, direcionando ajustes ao módulo auditado de Estoque), além de `Produto::listarParaPdv()` expor `estoque_disponivel` livre.
  * **[LOG-06] Cruzamento Real de Alérgenos por IDs no PDV:**
    - `app/models/Aluno.php`, `app/controllers/PdvController.php` e `app/views/operacional/pdv.php`: inclusão de `alergenos_ids_csv` / `restricao_ids` na busca de alunos, exposição de `data-alergenos-json` nos cards do PDV e reescrita de `verificarAlergenosComAluno()` para disparar alerta crítico (`tipo: 'danger'`) exclusivamente quando houver interseção real entre os IDs de restrição do aluno e os IDs de alérgenos do produto (com aviso informativo secundário `tipo: 'info'` apenas para texto livre sem IDs estruturados).
* **Testes Executados e Resultados:**
  * Criação e aprovação integral de `tests/fase27_auditoria_integridade_test.php` (**40/40** asserções aprovadas);
  * Simulação direta de `verificarAlergenosComAluno` no Node.js v24.19.0 validando zero falso positivo, alerta crítico exato na interseção e aviso informativo sem repetição;
  * Execução integral pós-edição: `tests/fase7_test.php` (69/69), `tests/pdv_busca_cliente_test.php`, `tests/pdv_estoque_baixa_test.php`, `tests/estorno_vendas_nutre_fluxo_test.php`, `tests/calendario_escolar_test.php`, `tests/edicao_pedido_estoque_test.php`, `tests/fase10_test.php`, `tests/fase12_test.php`, `tests/fase13_test.php` (51/51), `tests/fase14_test.php`, `tests/fase19_test.php` (35/35), `tests/click_path_audit.php` (79/79 formulários válidos), `tests/teste_modais_confirmacao.php` (38/38) e `tests/verification_audit.php` (**337/337** arquivos PHP válidos, **208/208** rotas válidas e **114/114** suítes aprovadas com 100% de sucesso).

### [x] Fase 28 — Saneamento Contábil do DRE Gerencial, Extrato Analítico do Aluno e Livro Caixa (2026-11-27)
* **Objetivo:** Corrigir as 5 falhas matemáticas no DRE Gerencial (`LOG-02`) e as distorções contábeis do Extrato Analítico do Aluno e do Livro Caixa Diário (`LOG-03`).
* **Entregas Implementadas:**
  * **[LOG-02 | DRE 1] Eliminação de Dupla Subtração de Estornos:**
    - `app/models/Dre.php` (`calcularCompetencia` e `calcularPeriodo`): Receita Bruta de Vendas passa a compor vendas efetivas + estornos online/balcão para que `total_deducoes` os abata uma única vez na apuração da `receita_liquida`.
  * **[LOG-02 | DRE 2] Deduções de Contestação Pix MED:**
    - `app/models/Dre.php`, `app/controllers/DreController.php`, `app/views/financeiro/dre_pdf.php` e `app/views/financeiro/dre_grafico_pdf.php`: inclusão de `estornos_med` (`debito_contestacao_med` / `estorno_med`) abatendo `arrecadacao_liquida`, `resultado_caixa` e `receita_liquida` no regime `caixa`, com exibição explícita nos espelhos A4 e CSV.
  * **[LOG-02 | DRE 3] Filtro Exato de Datas em `calcularPeriodo()`:**
    - `app/models/Dre.php`: remoção do `OR competencia_mes_ano` em `calcularPeriodo()`, filtrando despesas estritamente por `COALESCE(d.data_pagamento, d.data_vencimento) BETWEEN :dt_inicio AND :dt_fim`.
  * **[LOG-02 | DRE 4] Eliminação de Dupla Contagem de Fornecedores:**
    - `app/models/Dre.php`: exclusão automática da categoria `pagamento_fornecedores` em `despesas_operacionais` quando houver recibos em `fornecedor_recibos` na mesma competência mensal.
  * **[LOG-02 | DRE 5] Correção de `preco_custo` no Ranking e CRUD de Produtos:**
    - `app/models/Dre.php`: substituição para `COALESCE(NULLIF(pr.preco_custo, 0), pr.preco_venda * 0.45)` em `obterDadosGraficos()`.
    - `app/models/Produto.php`, `app/controllers/AdminController.php` e `app/views/admin/produtos.php`: inclusão do campo `preco_custo` na criação, edição e listagem de produtos.
  * **[LOG-03 | Extrato Analítico do Aluno]:**
    - `app/controllers/RelatoriosController.php` (`obterDadosExtratoAluno`), `app/views/portal/extrato.php` e `app/views/relatorios/extrato_aluno_pdf.php`: reconstrução completa sobre o ledger canônico `transacoes_carteira` da Conta Familiar (pareando débitos e estornos sem inflar `total_recargas`, segregando lançamentos de carteira compartilhada entre irmãos sem inflar `total_gasto`, incluindo `debito_contestacao_med` e diferenciando `ajuste_manual` de débito e crédito pela variação real do ledger).
  * **[LOG-03 | Livro Caixa Diário]:**
    - `app/controllers/RelatoriosController.php` (`obterDadosLivroCaixa`): inclusão de `debito_contestacao_med` / `estorno_med` no cálculo de `saldo_anterior` e como linhas `debito_med` diárias, além da trava anti-duplicidade de `pagamento_fornecedores`, garantindo paridade matemática com `obterDadosArrecadacao()`.
* **Testes Executados e Resultados:**
  * Criação e aprovação integral de `tests/fase28_auditoria_contabil_test.php` (**54/54** asserções aprovadas);
  * Atualização e aprovação de `tests/arrecadacao_dre_regimes_test.php`, `tests/fase22_test.php` e `tests/livro_caixa_e_recibos_test.php`;
  * Execução integral após última edição: `tests/fase24_test.php`, `tests/despesas_categorias_reais_test.php`, `tests/fase7_test.php`, `tests/extrato_aluno_pagination_test.php`, `tests/teste_extrato_pdf_render.php`, `tests/teste_simulacao_extrato_anne.php`, `tests/click_path_audit.php` (79/79 formulários válidos), `tests/teste_modais_confirmacao.php` (38/38) e `tests/verification_audit.php` (**338/338** arquivos PHP válidos, **208/208** rotas válidas e **115/115** suítes aprovadas com 100% de sucesso).

### [x] Fase 29 — Adequação 100% Hostnet (Print to PDF Nativo), Gestão de Equipe, Importação Escolar e Configurações (2026-11-27)
* **Objetivo:** Eliminar os últimos resquícios de compilação binária de PDF incompatíveis com a Hostnet, criar a gestão de usuários da equipe (`/admin/equipe`), corrigir a importação escolar CSV (CPF Módulo 11 e co-responsabilidade), remover truncamento `LIMIT 50` em alunos, suportar `HTTP HEAD` e conectar parâmetros globais ignorados (`LOG-04`, `LOG-07`, `LOG-08`, `LOG-09`, `LOG-10`, `LOG-11` e `LOG-12`).
* **Entregas Implementadas:**
  * **[LOG-04] Print to PDF 100% Nativo e Remoção de Gotenberg/Compiladores Binários:**
    - `app/services/PdfService.php`: remoção integral de `htmlToPdf()`, `escapeText()`, `desenharLogoCircular()`, `montarPdfEstruturado()`, `montarPdfMultiPaginas()` e dos 17 métodos binários `*Pdf()` legados; adição de `injetarAutoPrint()` (com proteção contra duplicação para `window.onload` e `addEventListener('load', ...)`) e `gerarHtmlRelatorioVendasAlimento()`.
    - `app/controllers/RelatoriosController.php` (`vendasAlimentoPdf`, `vendasFiltrosPdf`, `vendasFiltrosImprimir`), `app/controllers/PdvController.php` (`comprovantePdf`), `app/controllers/CaixaController.php` (`recargaDinheiro` com `?autoprint=1` e `comprovanteRecargaPdf`), `app/views/relatorios/recarga_dinheiro_pdf.php` e `app/views/tickets/cupom_pdv_80mm.php`: migração completa para espelhos HTML A4 / 80mm timbrados com `@media print` e disparo automático `window.print()`.
    - Infraestrutura Docker: remoção definitiva do contêiner órfão `cantina_gotenberg`, mantendo apenas `cantina_app` e `cantina_db`.
  * **[LOG-07] Higienização de Seeds e Reset de Dados:**
    - `database/migrations/038_seed_pedidos_teste_tickets_2026_11_23.php`: neutralização segura de `up()` como no-op (preservando `down()`).
    - `database/reset_dados_teste.php`: inclusão das tabelas `cobrancas_pix`, `fornecedor_recibos` e `otp_verificacoes`, checagem via `information_schema.TABLES`, reset de `responsaveis.bloqueado_med = 0` e limpeza automática dos diretórios `storage/uploads/private/comprovantes_pix/` e `storage/cache/pix/` (preservando `.gitkeep`/`.htaccess`).
  * **[LOG-08] Validação Estrita de CPF, Co-Responsabilidade e Alinhamento CSV:**
    - `app/models/Responsavel.php`: implementação de `validarCpf(string $cpf): bool` (Módulo 11 oficial rejeitando sequências repetidas e dígitos verificadores inválidos).
    - `app/models/Aluno.php`: `localizarOuCriarPorMatricula()` passa a preservar o `responsavel_id` original e retornar `'responsavel_original_id'`.
    - `app/services/SpreadsheetService.php`: exigência de `Responsavel::validarCpf()` em `analisarArquivo()` e `processarImportacao()`, correção dos CPFs do modelo oficial em `gerarModeloCsv()` e vínculo automático do segundo responsável como `'co_responsavel'` em `responsaveis` (`titular_id = $titularRaizId` obtido via `getContaFamiliarId()`, com placeholders nomeados distintos `:tid` / `:tid2`).
    - `docs/MANUTENCAO.md` e `docs/FSD.md`: alinhamento documental para importação/exportação CSV nativa via `fgetcsv`.
  * **[LOG-09] Gestão Completa da Equipe (`/admin/equipe`) e Troca de Senha:**
    - `app/models/Auditoria.php`: inclusão de `ACAO_GESTAO_EQUIPE`, `ACAO_ALTERACAO_SENHA` e `ACAO_EXCLUSAO_RECIBO_FORNECEDOR`.
    - `app/models/Usuario.php`: extensão de `listarTodos()` e `createUsuario()`, mais `buscarPorId()`, `contarAdministradoresAtivos()`, `atualizarDados()`, `alternarAtivo()`, `excluirLogicamente()` (protegendo contra inativação/exclusão do último administrador ativo) e `trocarPropriaSenha()` (exigindo validação da senha atual).
    - `index.php`, `app/controllers/AdminController.php`, `app/views/admin/equipe.php` e `app/views/layouts/sidebar.php`: registro das rotas `/admin/equipe*` restritas a `RBAC::ROLE_ADMINISTRADOR`, ações auditadas e interface corporativa com modais `data-confirm`.
  * **[LOG-10] Remoção de `LIMIT 50` em Alunos e Suporte a `HTTP HEAD`:**
    - `app/models/Responsavel.php` (`listarParaSelecao`), `index.php`, `app/controllers/AdminController.php` (`alunosBuscarResponsaveis`) e `app/views/admin/alunos.php`: eliminação do `LIMIT 50` na seleção de responsáveis e inclusão de filtro rápido (`#filtroModalResponsavel`) e endpoint AJAX de busca.
    - `app/core/Router.php`: tratamento de requisições `HEAD` contra rotas `GET` utilizando buffer de saída descartado (`ob_start` + `ob_end_clean` em bloco `finally`).
  * **[LOG-11] Conexão Efetiva das 4 Configurações Globais:**
    - `app/core/Session.php` (`timeout_sessao_minutos` via `recarregarTimeout()`/`getTimeoutSeconds()`), `app/core/Auth.php` (`limite_tentativas_login` via `getMaxLoginAttempts()`), `app/controllers/CarteiraController.php` (`recarga_minima_pix` em `gerarPix()`) e `app/models/TransacaoCarteira.php` (`alerta_saldo_baixo` em `obterResumoCarteira()`, removendo o limitador artificial `min(5.00, ...)`).
  * **[LOG-12] Transações de Caixa, `referencia_id` Único, Auditoria de Recibo e Status `devolvido_med`:**
    - `app/models/SessaoCaixa.php`: proteção transacional + `FOR UPDATE` em `abrir()` e `fechar()` (validando `rowCount()`), geração de `$referenciaUnica` (`"{$sessaoId}-BALCAO-..."`) em `registrarRecargaBalcao()` e atualização de `obterExtratoAnaliticoSessao()`, `buscarDadosRecarga()` e `obterDadosFechamentoOficial()` mantendo retrocompatibilidade com registros legados.
    - `database/migrations/045_add_updated_by_to_fornecedor_recibos.php`, `app/models/FornecedorRecibo.php` e `app/controllers/AdminController.php`: coluna `updated_by` com FK em `fornecedor_recibos` e gravação transacional de `updated_by` + registro em `logs_auditoria` em `FornecedorRecibo::excluir()`.
    - `app/controllers/RecargasPixController.php`: inclusão de `'devolvido_med'` na whitelist de `normalizarStatusRetorno()`.
* **Testes Executados e Resultados:**
  * Criação e aprovação integral de `tests/fase29_adequacao_hostnet_e_operacional_test.php` (**61/61** asserções aprovadas);
  * Atualização e aprovação de 18 suítes de testes legadas (`arrecadacao_dre_regimes_test.php`, `caixa_test.php`, `desconto_folha_individual_test.php`, `estoque_coluna_entrada_largura_test.php`, `fase8_test.php`, `fase11_test.php`, `fase12_test.php`, `fase13_test.php`, `fase15_test.php`, `fase16_test.php`, `fase17_test.php`, `fase20_test.php`, `fase23_test.php`, `fase24_test.php`, `fechamento_pdf_fix_test.php`, `logo_pdf_test.php`, `salgados_fracionados_test.php` e `zoom_e_layout_estoque_test.php`) e dos scripts auxiliares `tests/teste_extrato_pdf_render.php` e `tests/test_todas_possibilidades.php`;
  * Execução integral após a última edição: `tests/verification_audit.php` (**341/341** arquivos PHP válidos, **215/215** rotas válidas e **116/116** suítes aprovadas com 100% de sucesso), `tests/click_path_audit.php` (**234** links inspecionados, **85/85** formulários válidos) e `tests/teste_modais_confirmacao.php` (**38/38** asserções aprovadas).

### [x] Fase 30 — Correções de HUD, DOM, Acessibilidade e Responsividade Mobile (2026-11-27)
* **Objetivo:** Eliminar `404` de asset inexistente no PDV, IDs duplicados no DOM, tags HTML literais em modais/alertas, falhas de responsividade do flyout mobile, conflitos de cascata CSS no Dock e classes duplicadas, indicadores de status invisíveis em Fornecedores, bloqueio de acesso do operador aos relatórios permitidos na sidebar e desvios de botões neutros (`HUD-01` a `HUD-08`).
* **Entregas Implementadas:**
  * **[HUD-01] Avatar do Colaborador no PDV (`app/views/operacional/pdv.php`):**
    - Substituição de `/assets/img/avatar-placeholder.png` por placeholder SVG inline (data-URI) em `#colabSelFoto` e constante `COLAB_AVATAR_PLACEHOLDER`, com `onerror` defensivo, fallback em `selecionarColaborador()` e reset completo de imagem/nome/cargo/matrícula em `limparSelecaoColaborador()`.
  * **[HUD-02] Unicidade de IDs DOM (`app/views/operacional/pdv.php` e `app/views/estoque/entrada.php`):**
    - Remoção do bloco duplicado `#mobilePdvCartBar` / `#mobilePdvCount` / `#mobilePdvTotal` dentro de `#modalPosVenda` em `pdv.php`;
    - Preservação única de `#linhaVaziaLote` em `estoque/entrada.php`, alternando visibilidade com `.d-none` em `renderizarTabelaLote()`.
  * **[HUD-03] Erradicação de Tags HTML Literais (`app/views/estoque/entrada.php`, `app/controllers/AdminController.php`, `app/views/partials/alert.php`, `assets/css/custom.css`):**
    - Remoção de `<strong>` na string passada a `window.confirmarAcao()` em `limparListaLote()`;
    - Substituição de `implode('<br>', ...)` por `implode("\n", ...)` em `AdminController::importacaoEscolarAnalisar()`, com conversão segura via `nl2br(..., false)` exclusivamente após `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` em `alert.php` e ampliação de `.alert-enterprise { max-height: 480px; }`.
  * **[HUD-04] Seletores Mobile do Flyout e `100dvh` (`assets/css/custom.css`):**
    - Substituição dos seletores inexistentes `.sidebar-flyout .flyout-body` e `.sidebar-flyout .flyout-link` pelos seletores reais `.sidebar-flyout .flyout-list` e `.sidebar-flyout .nav-link` no `@media (max-width: 767.98px)`, aplicação de `100dvh` com fallback `100vh` em `.sidebar-flyout` / `.flyout-list` / `.app-sidebar` e espaçamento `env(safe-area-inset-bottom, 16px)`.
  * **[HUD-05] Cascata do Dock de `60px` e Consolidação CSS (`assets/css/custom.css` e `app/views/operacional/pdv.php`):**
    - Remoção do bloco legado `.sidebar-nav` (`padding: 12px 10px`) que comprimia a largura útil do Dock;
    - Consolidação em fonte única de `.tag-alergeno` (escopando `.pdv-prod-card .tag-alergeno` em `pdv.php`), `.auth-card-container`/`.auth-card`, `.input-qtd`, e remoção de `.portal-nav-bar`/`.portal-nav-link` mortos no bloco mobile.
  * **[HUD-06] Indicadores de Status em Fornecedores (`app/views/admin/fornecedores.php`):**
    - Substituição de `<span class="status-bullet"></span>` por `<span class="bullet">●</span>` na tabela principal e na renderização JS do modal de histórico de recibos.
  * **[HUD-07] Menu `Relatórios` Filtrado para `operador` (`app/views/layouts/sidebar.php` e `tests/dock_sidebar_flyout_test.php`):**
    - Exibição de `#btnCategoryRelatorios` e `#flyoutRelatorios` também para o perfil `operador`, mantendo visíveis apenas as rotas autorizadas (`Extrato do Aluno` e `Corte do Turno`) e restringindo `Vendas por Alimento` e `Estornos, MED & Quitações` a `administrador`.
  * **[HUD-08] Botões Neutros Anti-Slop e Cache-Busting `7.7.0` (`app/views/operacional/pdv.php`, `app/core/Controller.php`, layouts e views de entrada):**
    - Padronização de `Caixa F7`, `Estorno F8` e `Sobras F9` para `.btn.btn-enterprise.btn-secondary` e de `#btnConfirmarPixBalcao` para `.btn-primary`, além do incremento de `ASSET_VERSION` para `'7.7.0'` em `Controller.php`, `layouts/*.php`, `home/index.php`, `errors/404.php` e `errors/500.php`.
* **Testes Executados e Resultados:**
  * Criação e aprovação integral de `tests/fase30_hud_dom_acessibilidade_test.php` (**43/43** asserções aprovadas);
  * Atualização e aprovação de `tests/dock_sidebar_flyout_test.php`;
  * Execução integral após a última edição: `tests/verification_audit.php` (**342/342** arquivos PHP válidos, **215/215** rotas válidas e **117/117** suítes aprovadas com 100% de sucesso), `tests/click_path_audit.php` (**234** links inspecionados, **85/85** formulários válidos) e `tests/teste_modais_confirmacao.php` (**38/38** asserções aprovadas).

### [x] Fase 31 — Faxina de Código Morto, Arquivos Órfãos, CI/CD e Validação Final (2026-11-27)
* **Objetivo:** Eliminar arquivos órfãos, rotas/actions descontinuadas, métodos mortos de Core/Models/Services e seletores JS/CSS legados, endurecer o pipeline CI/CD (`SEC-11`) e corrigir a portabilidade de `.htaccess` e `.gitignore` (`LOG-12`), executando a validação global final.
* **Entregas Implementadas:**
  * **Remoção de Arquivos Órfãos:**
    - Removidos `app/services/WhatsAppService.php`, `app/views/layouts/header.php`, `app/views/layouts/footer.php`, `app/views/partials/loading.php`, `app/views/partials/modal.php`, `app/views/relatorios/baixas_mercadorias.php`, `app/views/relatorios/baixas_mercadorias_pdf.php`, `app/views/relatorios/desconto_folha.php`, `app/views/relatorios/desconto_folha_pdf.php` e `app/views/relatorios/desconto_folha_individual_pdf.php`;
    - **Preservação fundamentada:** `app/views/relatorios/med_negativados_pdf.php` foi mantida por estar em uso ativo por `AdminController::contestacoesImprimir()` nas rotas `GET /admin/contestacoes/imprimir` e `GET /admin/contestacoes/pdf`.
  * **Rotas e Actions Descontinuadas (`index.php`, `app/controllers/RelatoriosController.php`):**
    - Removidas as 7 rotas `/relatorios/desconto-folha*`, as 7 actions `descontoFolha*` e o método órfão `obterDadosBaixasMercadorias()`.
  * **Limpeza do Core (11 métodos removidos):**
    - Removidos `Auth::isOperador()`, `Auth::isAdmin()`, `Controller::getValidationErrors()`, `Controller::hasValidationErrors()`, `Model::setConnection()`, `Model::update()`, `RBAC::can()` (e `PERMISSIONS_MATRIX`), `RBAC::requireGuest()`, `Router::put()`, `Session::flash()` e `Session::hasFlash()`, mantendo intactos os callbacks de `ErrorHandler`.
  * **Limpeza de Models e Services:**
    - Removidos os 12 métodos mortos de Models: `Auditoria::listarPorRegistro()`, `CobrancaPix::resetarCacheTabela()`, `Estoque::darEntradaManual()`, `FornecedorRecibo::gerarNumeroRecibo()`, `ItemPedido::criarItem()`, `Produto::sincronizarAlergenos()`, `Produto::contarAlertaEstoqueMinimo()`, `Responsavel::buscarPorCpf()`, `RestricaoAlimentar::listarPorProduto()`, `RestricaoAlimentar::alunoTemRestricao()`, `SessaoCaixa::isCaixaAberto()` e `SessaoCaixa::registrarRecargaDinheiro()`;
    - Removidos os métodos mortos remanescentes de Services: `PdfService::gerarEspelhoComprovanteRecargaDinheiroHtml()`, `PdfService::gerarHtmlRelatorioFechamentoCaixa()`, `PdfService::gerarEspelhoDescontoFolhaIndividualHtml()`, `PixService::consultarStatusCobranca()` e `QrCodeService::encodeToMatrix()` (preservando `QrCodeEngine::createSvgFormatted()` e `getEncodedMatrix()`).
  * **Limpeza JS/CSS e Cache-Busting `7.8.0` (`assets/js/app.js`, `assets/css/custom.css`, `app/views/layouts/sidebar.php`, `Controller.php`, layouts e views de erro):**
    - Removidos o bloco `.nav-section-box`, `initSidebarAutoHide()`, `abrirSidebarPeek()`, `fecharSidebarPeekComDelay()`, `fecharSidebarPeek()`, `toggleSidebarCollapse()`, `handleSidebarToggle()` e `toggleNavSection()` em `app.js` (preservando `toggleSidebar()` mobile), além de `#sidebarEdgeTrigger` e `.btn-sidebar-collapse` em `sidebar.php`;
    - Removidos `.app-sidebar-legacy`, `.app-admin-wrapper-legacy`, `.nav-section-box`, `.app-topbar`, `.topbar-*`, `.sidebar-collapsed`, `.sidebar-peek-open` e `.sidebar-edge-trigger` em `custom.css` (preservando `.nav-link`, `.btn-sidebar-toggle` mobile e `.portal-nav-bar` desktop);
    - Atualizado `Controller::ASSET_VERSION` e fallbacks nos layouts e páginas `404`/`500` para `7.8.0`.
  * **Avaliação das Tabelas Históricas XML (`notas_fiscais_xml` e `itens_nota_fiscal_xml`):**
    - Verificado no MySQL que `notas_fiscais_xml` (77 registros) e `itens_nota_fiscal_xml` (78 registros) sustentam 12 vínculos referenciais em `estoque_movimentacoes.nota_fiscal_id` (`fk_mov_nf`) e `LEFT JOIN` histórico em `Estoque.php` e `RelatoriosController.php`, sendo mantidas intactas sem `DROP TABLE`.
  * **[SEC-11] Endurecimento do CI/CD (`.github/workflows/deploy-hostnet.yml` e `deploy-exclude.txt`):**
    - Substituição de `ssh-keyscan` dinâmico pelo secret pinado `HOSTNET_KNOWN_HOSTS` com `StrictHostKeyChecking=yes` e ativação de `rsync --delete` protegido por `--filter='P config/config.php'`, `--filter='P storage/uploads/**'`, `--filter='P storage/logs/**'` e `--filter='P storage/cache/**'` (sem `--delete-excluded`), reforçando `deploy-exclude.txt`.
  * **[LOG-12] Portabilidade `.htaccess` e `.gitignore`:**
    - Remoção de `RewriteBase /` fixo em `.htaccess` para operação transparente na raiz ou em subdiretórios;
    - Liberação do versionamento dos documentos oficiais em `docs/` no `.gitignore`, mantendo `docs/alterações sistema guideline/` (dados reais / LGPD) ignorado.
* **Testes Executados e Resultados:**
  * Criação e aprovação integral de `tests/fase31_faxina_cicd_validacao_final_test.php` (**99/99** asserções aprovadas);
  * Validação sintática JS (`node --check assets/js/app.js` — saída 0), atualização das suítes legadas impactadas e execução integral após a última edição de código: `tests/verification_audit.php` (**333/333** arquivos PHP válidos, **208/208** rotas válidas e **118/118** suítes aprovadas com 100% de sucesso), `tests/click_path_audit.php` (**224** links inspecionados, **84/84** formulários válidos), `tests/teste_modais_confirmacao.php` (**38/38** asserções aprovadas), `tests/teste_todos_pdfs.php` (**8/8** espelhos A4 gerados) e `tests/teste_validacao_relatorios_design.php` (**10/10** relatórios validados).

### [x] Sustentação — Documentação Padrão de Acesso SSH à Hostnet (2026-11-30)
* **Objetivo:** Tornar o acesso SSH ao servidor de produção Hostnet conhecido por padrão em todos os chats e sessões de manutenção, sem expor host, usuário ou nome de chave no repositório.
* **Entregas Implementadas:**
  * Configuração local do alias `hostnet-cantina` em `~/.ssh/config` (fora do repositório Git);
  * Atualização da seção `4. Ambientes do Projeto e Comandos Principais` em `AGENTS.md` documentando o uso do alias `hostnet-cantina`, diretório `~/www`, interpretador `/usr/bin/php8.4`, exemplo portátil de consulta somente leitura via `~/www/config/database.php` e regra de proibição de mutações em produção sem autorização explícita;
  * Validação prática do alias SSH e da consulta somente leitura no MySQL de produção da Hostnet.

### [x] Sustentação — Conciliação Automática de Saldo no Extrato do Aluno e Correção do Seeder de Outubro (2026-11-30)
* **Objetivo:** Corrigir a divergência entre `saldo_atual` e o saldo progressivo/final no Extrato Analítico do Aluno diante de saltos legados em `transacoes_carteira` e garantir que `database/seed_outubro_positivo.php` registre os ajustes no ledger.
* **Entregas Implementadas:**
  * `app/controllers/RelatoriosController.php` (`obterDadosExtratoAluno`): inclusão de conciliação automática pré-transação e pós-período (quando `!$saldoApenasPeriodo` e não há transações posteriores a `$dataFim`), emitindo linha `AJUSTE / CONCILIAÇÃO DE SALDO` apenas quando há diferença >= R$ 0,01, sem alterar `total_recargas`, `total_gasto` nem ledgers íntegros;
  * `database/seed_outubro_positivo.php`: bloco `[7/7]` atualizado para gravar transação `ajuste_manual` em `transacoes_carteira` ao calibrar saldos para o piso de R$ 10,00;
  * `tests/extrato_conciliacao_saldo_test.php`: criação da suíte cobrindo gap intermediário, gap pós-última transação, ledger íntegro sem gap, modo `saldoApenasPeriodo` e validação do seeder (**31/31** asserções aprovadas);
  * `docs/ERROS.md`: registro do incidente e da prevenção.
* **Testes Executados após as alterações:**
  * Sintaxe PHP (`php -l`): `app/controllers/RelatoriosController.php`, `database/seed_outubro_positivo.php` e `tests/extrato_conciliacao_saldo_test.php` sem erros;
  * `tests/extrato_conciliacao_saldo_test.php` (**31/31**), `tests/fase28_auditoria_contabil_test.php` (**54/54**), `tests/fase22_test.php` (**80/80**), `tests/extrato_aluno_pagination_test.php` (**16/16**), `tests/teste_extrato_pdf_render.php` (**26/26**) e `tests/teste_simulacao_extrato_anne.php` (aprovado).

### [x] Sustentação — Ajuste de Clareza na Redação do Recibo de Pagamento a Fornecedor (2026-11-30)
* **Objetivo:** Explicitar logo no início do texto declaratório das duas vias do espelho A4 de recibo que o fornecedor favorecido é quem declara o recebimento da quantia e concede quitação à Cantina Escolar — Colégio Monteiro Lobato, mantendo a validade jurídica idêntica na 1ª Via (Cantina / Financeiro) e na 2ª Via (Fornecedor Parceiro).
* **Entregas Implementadas:**
  * Atualização de `app/views/admin/recibo_fornecedor_pdf.php` com sanitização/formatação defensiva de CPF/CNPJ do favorecido e redação explícita em ambas as vias (*"Eu/Nós, [Fornecedor] ([CNPJ/CPF]), declaramos que recebemos de CANTINA ESCOLAR — COLÉGIO MONTEIRO LOBATO..."*), omitindo os parênteses quando não houver documento cadastrado;
  * Ampliação das asserções na seção 7 de `tests/livro_caixa_e_recibos_test.php` validando a presença da nova declaração nas duas vias e a formatação de CNPJ.
* **Testes Executados e Resultados:**
  * Validação sintática (`php -l`) em `app/views/admin/recibo_fornecedor_pdf.php` e `tests/livro_caixa_e_recibos_test.php` sem erros;
  * `tests/livro_caixa_e_recibos_test.php`: **83/83** asserções aprovadas;
  * `tests/recibo_fornecedor_produtos_e_aba_test.php`: **21/21** testes aprovados;
  * Validação complementar de renderização sem CNPJ/CPF aprovada sem parênteses vazios.

### [x] Sustentação — Restrição da Busca de Alunos no PDV para Nome e Matrícula (2026-11-30)
* **Objetivo:** Evitar resultados inesperados na busca rápida de alunos do PDV (como exibir dependentes pelo nome do responsável em vez do nome do próprio estudante) e priorizar a relevância pelo nome/matrícula do aluno em vez da ordem de impressão das turmas.
* **Entregas Implementadas:**
  * `app/models/Aluno.php`: inclusão do filtro opcional `'somente_aluno' => true` em `Aluno::listarTodos()` e `Aluno::contarTodos()`, restringindo o `WHERE` exclusivamente a `a.nome` e `a.matricula` e aplicando ordenação por relevância (`a.matricula` exata primeiro, depois prefixo `a.nome LIKE :ord_prefixo` e em seguida ocorrências no meio do nome), preservando intacto o filtro amplo (com responsável e CPF) na listagem administrativa `/admin/alunos`;
  * `app/controllers/PdvController.php`: ativação de `'somente_aluno' => true` na chamada de `Aluno::listarComTurma()` em `PdvController::buscarAluno()`;
  * `tests/pdv_busca_cliente_test.php`: inclusão da seção `[4]` cobrindo isolamento contra busca por nome do responsável, ordenação por relevância independente da turma, busca por matrícula, preservação da busca administrativa padrão e consistência de `Aluno::contarTodos()`.
* **Testes Executados e Resultados:**
  * Validação sintática (`php -l`) em `app/models/Aluno.php`, `app/controllers/PdvController.php` e `tests/pdv_busca_cliente_test.php` sem erros;
  * `tests/pdv_busca_cliente_test.php`: **29/29** testes aprovados;
  * `tests/fase8_test.php`: **57/57** asserções aprovadas;
  * `tests/fase27_auditoria_integridade_test.php`: **40/40** asserções aprovadas;
  * `tests/pdv_web_test.php`: **31/31** testes aprovados;
  * `tests/recarga_dinheiro_post_test.php`: **22/22** asserções aprovadas.

### [x] Sustentação — Padronização Cromática Neutra e Subtítulo dos Cards em Aprovação de Recargas Pix (2026-11-30)
* **Objetivo:** Tornar inequívoco o indicador `QR Gerados s/ Aviso` na tela de aprovação manual de recargas Pix e padronizar os quatro valores da faixa `.stat-strip` sem cores chamativas (apenas preto/grafite corporativo `.text-dark`).
* **Entregas Implementadas:**
  * Atualização de `app/views/financeiro/recargas_pix.php`: substituição do subtítulo `Ativos no portal sem envio de comprovante` por `QR abertos sem clique em "Já fiz o Pix"` no card **QR Gerados s/ Aviso** e padronização dos quatro valores de métrica (`.stat-value`) com `class="stat-value font-tabular text-dark"`, removendo o destaque âmbar (`#92400e`), o verde (`#15803d`) e o `text-secondary`.
* **Testes Executados e Resultados:**
  * Validação sintática (`php -l app/views/financeiro/recargas_pix.php`) sem erros;
  * `tests/pix_manual_approval_test.php`: **74/74** asserções aprovadas;
  * `tests/contestacoes_estorno_manual_test.php`: **39/39** asserções aprovadas.

### [x] Sustentação — Lançamento Automático de Despesa ao Emitir Recibo de Fornecedor e Filtro Ano + Mês (2026-11-30)
* **Objetivo:** Lançar automaticamente em `despesas_operacionais` toda despesa paga ao emitir um recibo de fornecedor (sem duplicidade no DRE nem no Livro Caixa Diário), blindar a despesa vinculada em modo somente leitura com estorno sincronizado pelo módulo de Fornecedores e substituir o dropdown crescente de competências por seletores independentes de Ano e Mês.
* **Entregas Implementadas:**
  * `database/migrations/046_vincular_fornecedor_recibo_em_despesas.php`: criação da coluna `fornecedor_recibo_id` (índice único e FK `ON DELETE CASCADE` em `despesas_operacionais`) e backfill idempotente dos recibos ativos já emitidos anteriormente;
  * `app/models/DespesaOperacional.php`: implementação de `criarDeReciboFornecedor()` (com truncamento seguro da descrição em 150 caracteres preservando o texto integral em `observacoes`), `excluirPorReciboFornecedor()`, proteção somente leitura em `atualizar()`, `marcarComoPaga()` e `excluir()` com `\DomainException`, além de `getMeses()`, `obterAnosDisponiveis()`, `obterResumoPeriodo()` e suporte aos filtros `ano` e `mes` em `listar()`/`contar()`;
  * `app/models/FornecedorRecibo.php`: geração automática da despesa dentro da transação de `criar()` e soft delete sincronizado da despesa em `excluir()`;
  * `app/models/Dre.php` e `app/controllers/RelatoriosController.php`: filtro `AND d.fornecedor_recibo_id IS NULL` nas apurações de despesas para manter zero dupla contagem no DRE e no Livro Caixa Diário;
  * `app/controllers/DespesasController.php`: leitura dos filtros independentes `ano` e `mes` (mantendo retrocompatibilidade com `?competencia=YYYY-MM`), bloqueio HTTP 403 em `editarJson()` e tratamento amigável para despesas vinculadas a recibo;
  * `app/views/financeiro/despesas.php` e `app/views/admin/fornecedores.php`: substituição do filtro plano por `Ano` + `Mês` (também no modal de cadastro/edição manual), exibição de vínculo somente leitura com botões neutros para imprimir/gerenciar o recibo e atualização da legenda informativa no modal de recibo;
  * `tests/recibo_despesa_automatica_e_filtro_test.php` e `tests/carga_sob_demanda_test.php`: criação da nova suíte (39 asserções) e atualização do teste de carga sob demanda para os seletores Ano/Mês.
* **Testes Executados e Resultados:**
  * Sintaxe PHP (`php -l`) validada sem erros nos 10 arquivos alterados/criados;
  * `tests/recibo_despesa_automatica_e_filtro_test.php`: **39/39** asserções aprovadas;
  * `tests/despesas_categorias_reais_test.php`: **66/66** asserções aprovadas;
  * `tests/carga_sob_demanda_test.php`: **28/28** testes aprovados;
  * `tests/livro_caixa_e_recibos_test.php`: **83/83** asserções aprovadas;
  * `tests/recibo_fornecedor_produtos_e_aba_test.php`: **21/21** testes aprovados;
  * `tests/fase24_test.php`: **105/105** asserções aprovadas;
  * `tests/fase28_auditoria_contabil_test.php`: **54/54** asserções aprovadas.

### [x] Sustentação — Remoção da Pausa Redundante na Tela de Controle de Estoque (2026-11-30)
* **Objetivo:** Remover a coluna e o botão com falha de pausa rápida na grade de Controle de Estoque (`/estoque`), centralizando a pausa e liberação de itens exclusivamente na aba Cardápio & Produtos (`/admin/produtos`), conforme opção selecionada pelo usuário.
* **Entregas Implementadas:**
  * `app/views/estoque/index.php`: remoção da coluna `Pausa` no cabeçalho e nas linhas da grade de inventário, ajuste dos estados vazios de `colspan="10"` para `colspan="9"` e remoção da função JavaScript `togglePausaProduto()`, preservando `abrirModalMinimo()` e o botão `Perda`;
  * `app/views/layouts/sidebar.php`: atualização do rótulo do menu no flyout de Estoque de `Saldos & Pausa` para `Saldos de Estoque`;
  * `tests/teste_movimentacoes_fornecedores_estoque_dock.php` e `tests/estoque_web_test.php`: atualização da asserção do rótulo no flyout e inclusão de asserções garantindo a remoção de `togglePausaProduto`, `.btn-status-toggle`, coluna `Pausa` e uso de `colspan="9"`;
  * Preservação integral da pausa rápida e do endpoint `/admin/produtos/toggle-pausa` em `app/views/admin/produtos.php` e `app/controllers/AdminController.php`.
* **Testes Executados e Resultados:**
  * Validação sintática (`php -l`) em `app/views/estoque/index.php`, `app/views/layouts/sidebar.php`, `tests/estoque_web_test.php` e `tests/teste_movimentacoes_fornecedores_estoque_dock.php` sem erros;
  * `tests/estoque_web_test.php`: **44/44** testes aprovados;
  * `tests/carga_sob_demanda_test.php`: **28/28** testes aprovados;
  * `tests/teste_movimentacoes_fornecedores_estoque_dock.php`: **17/17** testes aprovados;
  * `tests/sidebar_visibility_test.php`: **15/15** testes aprovados;
  * `tests/dock_sidebar_flyout_test.php`: **52/52** testes aprovados;
  * `tests/admin_web_test.php`: **11/11** verificações aprovadas;
  * `tests/fase7_test.php`: **69/69** asserções aprovadas;
  * `tests/fase14_test.php`: **35/35** asserções aprovadas;
  * `tests/entrada_estoque_manual_test.php`: **37/37** testes aprovados.

### [x] Sustentação — Padronização Cromática Neutra nos Cards de Métricas (stat-strip) (2026-11-30)
* **Objetivo:** Remover todas as cores semânticas/decorativas dos valores nos cards de métricas (`stat-strip`) nas telas de Fornecedores Parceiros, Demonstrativo de Fechamento de Caixa, Despesas Operacionais, Gestão e Impressão de Tickets Térmicos e Controle de Estoque, padronizando o texto dos valores no preto institucional do sistema (`#0f172a` / `text-dark`).
* **Entregas Implementadas:**
  * `app/views/admin/fornecedores.php`: remoção de `text-success` em "Fornecedores Ativos" e `text-secondary` em "Fornecedores Inativos", uniformizando os 3 valores com `stat-strip-value font-tabular`;
  * `app/views/relatorios/fechamento_caixa.php`: substituição de `text-primary` em "Faturamento Total Declarado" e das classes condicionais (`text-danger`, `text-success`, `text-secondary`) em "Apuração Sobra / Quebra Líquida" por `text-dark`;
  * `app/views/financeiro/despesas.php`: substituição de `text-success` + `style="color: #15803d !important;"` em "Total Pago / Liquidado" e `text-warning` + `style="color: #b45309 !important;"` em "Total a Pagar (Pendente)" por `text-dark`;
  * `app/views/operacional/tickets.php`: remoção de `text-success` em "Tickets Impressos", remoção da condicional `text-warning`/`text-secondary` em "Alertas de Alérgenos" e uniformização de todos os 5 valores com `stat-strip-value font-tabular`;
  * `app/views/estoque/index.php`: remoção de `text-success` em "Entradas no Mês", `text-danger` em "Perdas no Mês" e da condicional `text-warning`/`text-slate-900` em "Alerta Mínimo", uniformizando os 5 valores com `stat-strip-value font-tabular`.
* **Testes Executados e Resultados:**
  * Validação sintática (`php -l`) sem erros nas 5 views alteradas;
  * `tests/test_fornecedores_crud.php`: **9/9** testes aprovados;
  * `tests/fechamento_caixa_pagination_test.php`: **20/20** aprovados;
  * `tests/carga_sob_demanda_test.php`: **28/28** aprovados;
  * `tests/despesas_categorias_reais_test.php`: **66/66** asserções aprovadas;
  * `tests/tickets_web_test.php`: **4/4** rotas web validadas;
  * `tests/tickets_carga_sob_demanda_test.php`: **19/19** aprovados;
  * `tests/estoque_web_test.php`: **44/44** aprovados.

### [x] Sustentação — Padronização Visual da Tela de Lançamento de Perdas (/estoque/perdas) (2026-11-30)
* **Objetivo:** Remover o destaque vermelho do quadro informativo ("Diretriz Operacional — Prevenção de Desperdícios & Auditoria") e do botão principal ("Confirmar Baixa de Perda") em `app/views/estoque/perdas.php`, alinhando a tela ao azul institucional padrão do sistema (`#1d4ed8` / `text-primary` / `btn-primary`, idêntico à tela `/estoque/entrada`).
* **Entregas Implementadas:**
  * `app/views/estoque/perdas.php`: substituição de `border-left: 4px solid #b91c1c !important;` por `border-left: 4px solid #1d4ed8 !important;` e `text-danger` por `text-primary` no quadro informativo de Diretriz Operacional; substituição de `btn-danger` por `btn-primary` no botão "Confirmar Baixa de Perda" e ajuste do modal `window.confirmarAcao` de `tipo: 'danger'` para `tipo: 'primary'`.
* **Testes Executados e Resultados:**
  * Validação sintática (`php -l`) em `app/views/estoque/perdas.php` sem erros;
  * `tests/estoque_web_test.php`: **44/44** testes aprovados;
  * `tests/baixas_mercadorias_relatorio_test.php`: **21/21** asserções aprovadas;
  * `tests/teste_modais_confirmacao.php`: **38/38** asserções aprovadas.

### [x] Sustentação — Revisão Total do Frontend V3 (Apple Enterprise Craft) (2026-12-03)
* **Objetivo:** Realizar revisão integral de todo o frontend do sistema aplicando em conjunto as 3 skills de design e engenharia (`apple-design`, `uiux-designer` e `frontend-expert`), elevando acabamento visual, física de movimento, profundidade, tipografia óptica, acessibilidade e ergonomia mobile sem alterar a stack nativa (PHP MVC + Bootstrap 5.3.3 local + Vanilla JS), sem CDNs externos e preservando integralmente os espelhos de impressão A4 / 80mm.
* **Entregas Implementadas:**
  * `assets/css/custom.css`: evolução para **V3 — Apple Enterprise Craft** com pilha tipográfica Apple-first (`--font-sans`, `--font-display`, `--font-mono`), `font-optical-sizing: auto`, escalas fluidas com `clamp()`, bordas hairline (`--border-hairline`), sombras em camadas (`--shadow-xs` a `--shadow-float`, `--shadow-primary`), curvas de mola (`--ease-spring`, `--ease-spring-snappy`, `--ease-press`, `--ease-exit`), materiais translúcidos com `backdrop-filter: saturate(180%) blur(...)`, estado `.is-scrolled` nas topbars, `.skip-to-content`, `.password-field-wrapper`/`.btn-password-toggle`, `.btn-loading`, controle segmentado `.auth-toggle-group`, `.auth-wrapper`/`.auth-card` refinados, `.alergeno-card`, `.dia-semana-card`, `.empty-state-icon-badge`, ajustes móveis (`font-size: 16px !important`, `min-height: 44px`, `touch-action: manipulation`) e suporte completo a `@media (prefers-reduced-motion: reduce)`, `@media (prefers-reduced-transparency: reduce)`, `@media (prefers-contrast: more)` e `@media print`.
  * `assets/js/app.js`: adição de `initScrollChrome()`, `transformOrigin` espacial dinâmico em `abrirFlyout()`, `initPasswordToggles()`, `initFormSubmitFeedback()` (com restauração no evento `pageshow`), gerenciamento de foco + `Escape` em `abrirModal()`/`fecharModal()`, e remoção de `border-radius` inline legado nos modais dinâmicos.
  * `app/core/Controller.php`, layouts e parciais (`app/views/layouts/admin.php`, `app/views/layouts/portal.php`, `app/views/layouts/auth.php`, `app/views/layouts/sidebar.php`, `app/views/home/index.php`, `app/views/errors/404.php`, `app/views/errors/500.php`, `app/views/partials/empty_state.php`, `app/views/partials/pagination.php`): atualização de cache-busting para `ASSET_VERSION = '8.0.0'`, links de salto para acessibilidade (`.skip-to-content` + `#portalMainContent`), `<main>` semântico no layout de autenticação, `loading="eager" decoding="async"` nos logotipos, `aria-hidden="true"` em SVGs decorativos, `.empty-state-icon-badge` e `aria-current="page"` na paginação.
  * Views harmonizadas com tokens V3: `app/views/portal/index.php`, `app/views/portal/carteira.php`, `app/views/portal/agendamento.php`, `app/views/portal/alergias.php`, `app/views/admin/index.php`, `app/views/operacional/pdv.php`, `app/views/financeiro/dre.php`, `app/views/operacional/tickets.php`, `app/views/relatorios/estoque_filtros.php` e `app/views/relatorios/vendas_filtros.php`.
  * `tests/frontend_design_v3_test.php` (nova suíte com 46 asserções) e ajuste dinâmico de versão em `tests/fase31_faxina_cicd_validacao_final_test.php`.
* **Testes Executados e Resultados:**
  * `node --check assets/js/app.js`: aprovado (exit 0);
  * `tests/frontend_design_v3_test.php`: **46/46** asserções aprovadas;
  * `tests/teste_modais_confirmacao.php`: **38/38** asserções aprovadas;
  * `tests/dock_pdv_filtros_refinamento_test.php`: **19/19** asserções aprovadas;
  * `tests/portal_mobile_nav_test.php`: **13/13** asserções aprovadas;
  * `tests/teste_validacao_relatorios_design.php`: **10/10** relatórios aprovados;
  * `tests/teste_todos_pdfs.php`: **8/8** relatórios aprovados (`Total de relatórios testados: 10 | Aprovados: 8 | Reprovados: 0`);
  * `tests/fase5_test.php`, `tests/fase30_hud_dom_acessibilidade_test.php`, `tests/fase31_faxina_cicd_validacao_final_test.php`, `tests/dock_hover_pinned_test.php`, `tests/portal_home_render_test.php` e `tests/click_path_audit.php`: todos aprovados;
  * `tests/verification_audit.php`: **121/121** suítes aprovadas com 100% de sucesso (sintaxe PHP válida em 337 arquivos).

### [x] Sustentação — Correção do Handshake TLS Estrito do SMTP Hostnet Ultramail no Primeiro Acesso (2026-12-03)
* **Objetivo:** Corrigir a falha no envio do código OTP em `/primeiro-acesso/email` em produção causada pela divergência entre o `smtp_host` configurado (`smtp.cantinawebmonteirolobato.com.br`) e o certificado oficial da infraestrutura compartilhada Hostnet Ultramail (`*.f1.ultramail.com.br`), preservando integralmente a validação estrita de TLS (`SEC-03`).
* **Entregas Implementadas:**
  * `app/services/EmailService.php`: criação de `resolverPeerNameSmtp()` resolvendo hosts da Hostnet Ultramail para `smtp.f1.ultramail.com.br` (mantendo `verify_peer => true`, `verify_peer_name => true`, `allow_self_signed => false`), suporte opcional a `smtp_peer_name` e `smtp_encryption`, e log diagnóstico `[SMTP_TLS_ERROR]` no handshake STARTTLS.
  * `config/config.example.php`: documentação da chave opcional `smtp_peer_name` na seção de e-mail.
  * `tests/email_primeiro_acesso_test.php`: inclusão de 4 asserções de regressão validando `resolverPeerNameSmtp()` / `construirOpcoesSslSmtp()` em produção e desenvolvimento.
  * `docs/ERROS.md`: registro completo da causa raiz, solução aplicada e prevenção do incidente.
* **Testes Executados e Resultados:**
  * `php -l app/services/EmailService.php`: aprovado sem erros de sintaxe;
  * `tests/email_primeiro_acesso_test.php`: **27/27** asserções aprovadas;
  * `tests/fase26_appsec_hardening_test.php`: **54/54** asserções aprovadas (incluindo `SEC-03`);
  * `tests/primeiro_acesso_limite_tentativas_test.php`: **6/6** asserções aprovadas;
  * `tests/recuperar_senha_bloqueio_pendente_test.php`: **17/17** asserções aprovadas;
  * `tests/fase6_test.php`: **79/79** asserções aprovadas.

### [x] Sustentação — Central de Ajuda e Manuais Integrados (Equipe da Cantina + Portal da Família) (2026-12-07)
* **Objetivo:** Disponibilizar guias completos, didáticos, pesquisáveis e imprimíveis em PDF (A4) diretamente dentro do sistema para usuários sem familiaridade técnica: um manual para a Equipe da Cantina (Operador + Administrador) e um guia para os Pais e Responsáveis (acessível no Portal da Família e publicamente antes do login).
* **Entregas Implementadas:**
  * `app/controllers/ManualController.php`: rotas e renderização para `/admin/manual`, `/admin/manual/imprimir`, `/portal/ajuda`, `/portal/ajuda/imprimir`, `/ajuda` e `/ajuda/imprimir`;
  * `app/views/manual/_conteudo_equipe.php`, `_conteudo_familia.php`, `equipe.php`, `familia.php`, `_script_busca.php` e `imprimir.php`: manuais em linguagem simples cobrindo login/primeiro acesso por e-mail, mapa visual do dock lateral, abertura/fechamento de caixa (11:00 e 16:00), aprovação manual de Pix, corte (08:00 e 13:30), recebimento, tickets 80mm, PDV balcão, estorno com controle de consumo, estoque/perdas, administração/relatórios e tira-dúvidas interativo, com busca sem acentos e espelho A4 timbrado via `window.print()`;
  * Integração de acessos em `index.php`, `app/views/layouts/sidebar.php`, `app/views/layouts/admin.php`, `app/views/admin/index.php`, `app/views/layouts/portal.php`, `app/views/auth/login.php` e `app/views/layouts/auth.php`;
  * `assets/css/custom.css` e `app/core/Controller.php`: estilização V3 (`.manual-*`) com suporte a acessibilidade e incremento para `ASSET_VERSION = '8.1.0'`;
  * `tests/manual_ajuda_test.php`: suíte automatizada dedicada validando existência, proteção, rotas, links, renderização dos perfis e fidelidade às regras vigentes.
* **Testes Executados e Resultados:**
  * `php -l` em todos os arquivos PHP criados/alterados: aprovado sem erros;
  * `tests/manual_ajuda_test.php`: **48/48** asserções aprovadas;
  * `tests/sidebar_visibility_test.php`: **15/15** asserções aprovadas;
  * `tests/auth_flow_test.php`: **7/7** etapas aprovadas;
  * `tests/portal_saldo_test.php`: **22/22** asserções aprovadas;
  * `tests/teste_modais_confirmacao.php`: **38/38** asserções aprovadas.

### [x] Sustentação — Logotipo Oficial em PNG com Transparência Real e Remoção de Fundo/Aro Branco (2026-12-07)
* **Objetivo:** Eliminar o fundo branco e o aro branco visíveis ao redor do logotipo do Colégio Monteiro Lobato no dock lateral, na barra superior do Portal da Família, na tela de autenticação e no favicon da aba do navegador, substituindo o ativo por uma versão PNG com canal alfa transparente real.
* **Entregas Implementadas:**
  * `assets/img/logo-colegio.png`: novo arquivo PNG RGBA `512×512` gerado a partir da arte oficial enviada pelo usuário, com recorte circular anti-serrilhado preciso removendo 100% do quadriculado de fundo (transparência real nos cantos externos); atualizados também os derivados `assets/img/logo-colegio.jpg` (`512×512`) e `assets/img/logo-colegio-thermal.jpg` (`72×72`) para retrocompatibilidade e impressão térmica;
  * `assets/css/custom.css` e `app/views/layouts/sidebar.php`: remoção de `background-color: #ffffff`, `padding` e anéis brancos sólidos em `.header-logo`, `.dock-brand .header-logo`, `.sidebar-brand .header-logo`, `.portal-header .header-logo` e `.auth-logo`, adotando `background: transparent`, `object-fit: contain` e sombra de profundidade sutil;
  * `app/core/Controller.php`, layouts (`admin.php`, `portal.php`, `auth.php`, `sidebar.php`), views (`manual/familia.php`, `manual/imprimir.php`, `home/index.php`, `errors/404.php`, `errors/500.php`, `admin/configuracoes.php`, `admin/recibo_fornecedor_pdf.php`), `app/models/Configuracao.php`, `app/services/PdfService.php` e `app/controllers/RelatoriosController.php`: migração das referências visuais e favicons (`type="image/png"`) para `assets/img/logo-colegio.png` com detecção dinâmica de MIME em `PdfService::getLogoDataUri()` e incremento para `ASSET_VERSION = '8.2.0'`;
  * `docs/DESIGN.md`, `tests/fase5_test.php` e `tests/logo_pdf_test.php`: documentação e asserções atualizadas para o novo ativo PNG transparente.
* **Testes Executados e Resultados:**
  * `php -l` nos 17 arquivos PHP modificados/verificados: aprovado sem erros de sintaxe;
  * `tests/fase5_test.php`: **54/54** asserções aprovadas;
  * `tests/logo_pdf_test.php`: **16/16** testes aprovados;
  * `tests/fase24_test.php`: **105/105** asserções aprovadas;
  * `tests/fase26_appsec_hardening_test.php`: **54/54** asserções aprovadas;
  * `tests/fase30_hud_dom_acessibilidade_test.php`: **43/43** testes aprovados;
  * `tests/fase31_faxina_cicd_validacao_final_test.php`: **99/99** asserções aprovadas;
  * `tests/web_simulation_test.php`: **5/5** simulações web aprovadas.

### [x] Sustentação — Atualização da Imagem Base Docker (cantina_app) e Varredura de Vulnerabilidades (2026-12-09)
* **Objetivo:** Atualizar a imagem base e os pacotes de sistema de `cantina_app` para eliminar vulnerabilidades críticas e altas corrigíveis identificadas na varredura anterior, reconstruir o contêiner preservando a stack oficial (`PHP 8.2 + MySQL 8.0`), repetir a varredura e executar varredura separada na imagem `mysql:8.0`.
* **Entregas Implementadas:**
  * `Dockerfile`: criação da receita de build baseada em `php:8.2-apache` atualizado (`PHP 8.2.36` / Debian 13.8 Trixie), executando `apt-get update && apt-get upgrade -y`, limpando cache APT e pré-habilitando/compilando `rewrite`, `headers`, `pdo` e `pdo_mysql` em tempo de build;
  * `.dockerignore`: exclusão do contexto de build local (`*`), mantendo o código montado por volume sem expor segredos ou `.git` ao daemon Docker;
  * `docker-compose.yml`: configuração do serviço `app` com `build: .` e `image: cantina_app:latest`, removendo o `command` de compilação em runtime e mantendo `cantina_db` (`mysql:8.0`) e o volume `db_data` intactos;
  * `deploy-exclude.txt`: inclusão de `Dockerfile` e `.dockerignore` na lista de exclusões de deploy para a Hostnet.
* **Resultado das Varreduras (Docker Scout):**
  * `cantina_app` (antes — `php:8.2-apache` `0970c7c14b21`, PHP 8.2.33, Debian 13.6): `14 Críticas / 59 Altas / 58 Médias / 193 Baixas / 7 Não especificadas` (Health score `E — 28%`);
  * `cantina_app:latest` (depois — `40e64f676b6a`, PHP 8.2.36, Debian 13.8): `0 Críticas / 5 Altas / 13 Médias / 149 Baixas / 1 Não especificada` (Health score `B — 72%`, `0` vulnerabilidades críticas ou altas corrigíveis; as `5` altas remanescentes referem-se exclusivamente ao pacote `expat 2.9.0-1~deb13u1` ainda sem correção upstream no Debian 13);
  * `mysql:8.0` (varredura separada — `7dcddc01f13b`): `6 Críticas / 204 Altas / 210 Médias / 9 Baixas` (Health score `E — 28%`), concentradas em `stdlib` Go (`4C/30H`), `ca-certificates` (`1C/3H`), `certifi` (`1C`), `openssl`/`openssl-libs` (`25H`), `krb5-libs` (`15H`), `curl`/`libcurl` (`14H`) e `gnutls` (`13H`). Comparativo informativo com `registry://mysql:8.4` (LTS): `5 Críticas / 40 Altas / 34 Médias / 6 Baixas`.
* **Testes Executados e Resultados:**
  * `http://localhost:8080/login`: HTTP `200`;
  * `database/runner.php --status`: todas as migrações `001` a `046` aplicadas;
  * `tests/fase2_test.php`: **22/22** testes aprovados;
  * `tests/fase6_test.php`: **79/79** asserções aprovadas;
  * `tests/fase29_adequacao_hostnet_e_operacional_test.php`: **61/61** asserções aprovadas;
  * `tests/web_simulation_test.php`: **5/5** simulações web aprovadas.

## Próximo Passo Recomendado

1. **Todas as 31 fases do `docs/PLANO.md` estão concluídas.** Antes do próximo deploy via GitHub Actions, cadastre o secret `HOSTNET_KNOWN_HOSTS` no repositório (Settings > Secrets and variables > Actions) com a chave pública SSH do servidor Hostnet.
2. **Executar o Passo 5 (Validação Final de Segurança):** Abrir um chat novo para executar a auditoria final de segurança pré-publicação sobre o sistema consolidado.





