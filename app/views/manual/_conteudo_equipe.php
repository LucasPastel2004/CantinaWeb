<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Conteúdo Parcial Reutilizável: Manual de Uso da Equipe da Cantina (Operador + Administrador)
 *
 * Linguagem simples, passo a passo, sem jargões técnicos, fiel às telas atuais do sistema.
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$modoImpressao = !empty($modoImpressao);
$faqOpenAttr = $modoImpressao ? ' open' : '';
?>

<!-- =========================================================================
     SEÇÃO 1: PRIMEIROS PASSOS E MAPA DA TELA
     ========================================================================= -->
<section class="manual-section-card" id="sec-inicio" data-manual-section data-category="inicio">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 1 &bull; Primeiros Passos</span>
        <h2 class="manual-section-title">Como Entrar e Entender a Tela do Sistema</h2>
        <p class="manual-section-desc">
            Veja como fazer login com segurança, o que cada ícone da barra escura lateral faz e qual a diferença entre o acesso de Operador e o de Administrador.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Como entrar no sistema</h3>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Abra o endereço do sistema da cantina no navegador (no computador do balcão ou no celular).</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Na tela inicial, clique no botão <strong>Equipe da Cantina</strong> (ao lado de "Portal da Família").</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Digite o seu <strong>Identificador de Usuário</strong> (fornecido pela gerência da escola) e a sua <strong>Senha</strong>.</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div>Clique em <strong>Acessar Painel Operacional</strong>. Você cairá na tela <em>Painel da Cantina — Visão Geral</em> com os atalhos principais do dia.</div>
            </li>
        </ol>

        <div class="manual-callout is-tip">
            <strong>Dica importante:</strong> Nunca use a aba <em>Portal da Família</em> para entrar no painel da cantina. O acesso da equipe sempre é feito pela aba <strong>Equipe da Cantina</strong>.
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Mapa dos ícones da barra lateral (menu escuro à esquerda)</h3>
        <p class="manual-text">
            Do lado esquerdo da tela fica uma barra vertical azul escura com ícones. Ao clicar em um ícone, abre-se um menu flutuante com as telas daquele grupo. No celular, toque no botão de três tracinhos no topo esquerdo.
        </p>

        <div class="manual-dock-map">
            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                    </svg>
                </div>
                <div>
                    <strong>Logo do Colégio (Topo)</strong>
                    <span>Leva de volta para a tela inicial (<em>Visão Geral</em>), com os horários dos turnos e avisos de Pix aguardando conferência.</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                </div>
                <div>
                    <strong>Operacional (Monitor)</strong>
                    <span>Reúne a rotina dos pedidos agendados: <em>Corte do Turno</em>, <em>Conferência Fornecedor</em> e <em>Tickets Térmicos</em>.</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                </div>
                <div>
                    <strong>Estoque (Caixa)</strong>
                    <span><em>Saldos de Estoque</em>, <em>Lançamento de Perdas</em>, <em>Entrada de Estoque</em>, <em>Movimentações de Estoque</em> e <em>Fornecedores</em> (Admin).</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 7a4 4 0 0 0-4-4H9A4 4 0 0 0 5 7c0 1.25.57 2.37 1.46 3.1A8 8 0 1 0 17.54 10.1C18.43 9.37 19 8.25 19 7z"></path>
                        <path d="M12 10v6"></path>
                        <path d="M9.5 12h5a1.5 1.5 0 0 1 0 3h-5"></path>
                    </svg>
                </div>
                <div>
                    <strong>Financeiro (Saco de Moedas)</strong>
                    <span><em>Caixa do Turno</em>, <em>Estorno de Vendas</em>, <em>PDV Balcão</em>, <em>Fechamento de Caixa</em>, <em>Aprovar Recargas Pix</em> e telas gerenciais (Admin).</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </div>
                <div>
                    <strong>Relatórios (Folha)</strong>
                    <span><em>Extrato do Aluno</em>, <em>Corte do Turno</em> e relatórios gerenciais de <em>Vendas por Alimento</em> e <em>Estornos, MED &amp; Quitações</em> (Admin).</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </div>
                <div>
                    <strong>Administração (Capelo) <span class="manual-role-tag">Somente Administrador</span></strong>
                    <span><em>Importação Escolar</em>, <em>Alunos &amp; Matrículas</em>, <em>Turmas</em>, <em>Colaboradores</em>, <em>Calendário Escolar</em>, <em>Equipe &amp; Usuários</em> e <em>Configurações Globais</em>.</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8h1a4 4 0 0 1 0 8h-1"></path>
                        <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path>
                        <line x1="6" y1="1" x2="6" y2="4"></line>
                        <line x1="10" y1="1" x2="10" y2="4"></line>
                        <line x1="14" y1="1" x2="14" y2="4"></line>
                    </svg>
                </div>
                <div>
                    <strong>Cardápio (Xícara) <span class="manual-role-tag">Somente Administrador</span></strong>
                    <span><em>Cardápio &amp; Produtos</em> (preços, fotos, turnos e alérgenos) e <em>Categorias</em>.</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                    </svg>
                </div>
                <div>
                    <strong>Manual de Uso (Livro — Rodapé)</strong>
                    <span>Abre este guia passo a passo sempre que surgir qualquer dúvida.</span>
                </div>
            </div>

            <div class="manual-dock-item">
                <div class="manual-dock-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </div>
                <div>
                    <strong>Sair (Porta — Rodapé)</strong>
                    <span>Encerra sua sessão com segurança ao final do expediente ou ao trocar de operador.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">3. Quem pode fazer o quê no sistema?</h3>
        <div class="table-responsive">
            <table class="table-enterprise">
                <thead>
                    <tr>
                        <th class="cell-left">Perfil</th>
                        <th class="cell-left">O que faz no dia a dia</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="cell-left"><strong>Operador (Atendente / Caixa)</strong></td>
                        <td class="cell-left">Abre e fecha o caixa do turno, aprova recargas Pix conferindo o banco, confere o corte e a entrega do fornecedor, imprime tickets, atende no PDV Balcão, faz estornos, consulta estoque, lança perdas e consulta o extrato de um aluno para atender os pais.</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Administrador (Gerente)</strong></td>
                        <td class="cell-left">Faz tudo o que o Operador faz, e também cadastra ou altera preços e produtos do cardápio, gerencia fornecedores, importa planilhas de alunos, marca feriados no calendário, lança despesas, acompanha o DRE/Livro Caixa, cria contas da equipe e ajusta configurações da escola.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 2: A ROTINA DE UM DIA NORMAL (MANHÃ E TARDE)
     ========================================================================= -->
<section class="manual-section-card" id="sec-rotina" data-manual-section data-category="rotina">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 2 &bull; Rotina Diária</span>
        <h2 class="manual-section-title">Passo a Passo de Um Dia Normal na Cantina</h2>
        <p class="manual-section-desc">
            Siga esta ordem todos os dias. Os horários oficiais de corte e fechamento mantêm a cozinha, o fornecedor e o financeiro sincronizados.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">Resumo dos horários dos dois turnos</h3>
        <div class="manual-timeline-grid">
            <div class="manual-timeline-card">
                <div class="manual-timeline-badge">Turno Matutino (Manhã)</div>
                <ul>
                    <li><strong class="font-tabular">07:15</strong> — Abrir o caixa da Manhã com o troco inicial</li>
                    <li><strong class="font-tabular">Antes das 08:00</strong> — Conferir e aprovar recargas Pix pendentes</li>
                    <li><strong class="font-tabular">08:00</strong> — Horário de corte: gerar pedido do fornecedor</li>
                    <li><strong class="font-tabular">Na chegada</strong> — Conferir salgados entregues e imprimir tickets</li>
                    <li><strong class="font-tabular">11:00</strong> — Fechar o caixa da Manhã conferindo a gaveta</li>
                </ul>
            </div>
            <div class="manual-timeline-card">
                <div class="manual-timeline-badge">Turno Vespertino (Tarde)</div>
                <ul>
                    <li><strong class="font-tabular">Início da tarde</strong> — Abrir o caixa da Tarde (o da manhã já deve estar fechado)</li>
                    <li><strong class="font-tabular">Antes das 13:30</strong> — Conferir e aprovar recargas Pix pendentes</li>
                    <li><strong class="font-tabular">13:30</strong> — Horário de corte: gerar pedido do fornecedor</li>
                    <li><strong class="font-tabular">Na chegada</strong> — Conferir salgados entregues e imprimir tickets</li>
                    <li><strong class="font-tabular">16:00</strong> — Fechar o caixa da Tarde conferindo a gaveta</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">Passo 1: Abrir o Caixa do Turno</h3>
        <p class="manual-text">
            Caminho: <strong>Financeiro (ícone de moeda) &rarr; Caixa do Turno</strong>.
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Confira no topo se está selecionado o turno certo: <strong>Matutino (Manhã)</strong> ou <strong>Vespertino (Tarde)</strong>.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Conte as notas e moedas que já estão na gaveta para dar troco (ex.: <span class="font-tabular">R$ 100,00</span>).</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Clique em <strong>Abrir Caixa</strong>, digite o valor do <strong>Fundo de Troco Inicial</strong> e confirme.</div>
            </li>
        </ol>
        <div class="manual-callout is-warn">
            <strong>Atenção:</strong> O sistema não permite dois caixas abertos ao mesmo tempo. Se aparecer um aviso de que o caixa do outro turno ainda está aberto, clique no botão do aviso para fechar o turno anterior primeiro. Sem caixa aberto, não é possível fazer vendas em dinheiro no PDV nem recargas em dinheiro.
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">Passo 2: Conferir e Aprovar Recargas Pix dos Pais</h3>
        <p class="manual-text">
            Caminho: <strong>Financeiro &rarr; Aprovar Recargas Pix</strong> (ou clique no aviso amarelo que aparece na tela inicial quando houver solicitações pendentes).
        </p>
        <p class="manual-text">
            As recargas Pix funcionam com <strong>conferência manual</strong> (sem taxas bancárias): os pais transferem para a conta da escola e clicam em <em>"Já fiz o Pix"</em> no Portal da Família.
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Entre na aba <strong>Aguardando Conferência</strong>. Ali aparecem os pedidos onde o responsável já avisou que pagou.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Se o responsável anexou foto ou PDF do comprovante, clique em <strong>Ver Comprovante</strong> para conferir.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div><strong>Passo obrigatório:</strong> abra o aplicativo ou extrato do banco da escola e confirme se o dinheiro realmente caiu na conta.</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div>Se o pagamento estiver na conta, clique em <strong>Aprovar</strong>. O saldo entra na carteira da família no mesmo instante!</div>
            </li>
            <li>
                <span class="manual-step-num">5</span>
                <div>Se o pagamento não existir, estiver errado ou repetido, clique em <strong>Rejeitar</strong> e escreva o motivo simples (ex.: <em>"Valor não localizado no extrato bancário"</em>).</div>
            </li>
        </ol>
        <div class="manual-callout is-tip">
            <strong>O que é a aba "QR Gerado s/ Aviso"?</strong> Mostra pais que geraram o QR Code, mas ainda não clicaram em <em>"Já fiz o Pix"</em>. Se você vir o Pix no extrato do banco mesmo sem o pai ter avisado, pode conferir por ali também.
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">Passo 3: Corte do Turno e Envio ao Fornecedor</h3>
        <p class="manual-text">
            Caminho: <strong>Operacional (ícone de monitor) &rarr; Corte do Turno</strong>.
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Às <strong class="font-tabular">08:00</strong> (manhã) e <strong class="font-tabular">13:30</strong> (tarde), o sistema trava automaticamente novos agendamentos e cancelamentos dos pais para aquele turno.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Confira a tabela de <strong>Demandas de Produção por Salgado</strong>. Quando houver produtos configurados com conversão (ex.: 2 coxinhas pequenas viram 1 grande), o sistema já mostra o total exato para pedir ao fornecedor.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Clique em <strong>Copiar para WhatsApp</strong> para copiar a lista prontinha e colar na conversa do fornecedor, ou clique em <strong>Relatório Corte do Turno</strong> para imprimir em folha A4.</div>
            </li>
        </ol>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">Passo 4: Conferência de Recebimento do Fornecedor</h3>
        <p class="manual-text">
            Caminho: <strong>Operacional &rarr; Conferência Fornecedor</strong> (ou botão <em>Conferir Recebimento</em> no canto superior direito do Corte).
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Quando o entregador chegar com as bandejas/caixas, conte cada produto fisicamente.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Na tabela da tela, confira se a quantidade entregue é igual à esperada. Se chegou a mais ou faltou algum item, altere o número na coluna de quantidade recebida.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Clique em <strong>Confirmar Recebimento</strong>. O sistema registra o que entrou, calcula automaticamente se deu <em>Exato</em>, <em>Sobra</em> ou <em>Falta</em> e libera os eventuais excedentes para venda no balcão.</div>
            </li>
        </ol>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">Passo 5: Impressão dos Tickets Térmicos por Turma</h3>
        <p class="manual-text">
            Caminho: <strong>Operacional &rarr; Tickets Térmicos</strong>.
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Confira a <strong>Data de Consumo</strong> e o <strong>Turno</strong> no topo da tela.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Clique no botão azul <strong>Imprimir / Salvar PDF</strong> no topo para imprimir todas as turmas de uma vez, ou clique no botão de impressão da linha de uma turma específica na tabela <em>Lotes de Fichas por Turma Escolar</em>.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Escolha o formato: <strong>Bobina Térmica 80mm</strong> (para impressora de cupom, com corte parcial entre fichas) ou <strong>Folha A4</strong> (para impressora comum, recortando depois).</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div>Os tickets saem ordenados por <strong>Turma e Aluno</strong>, facilitando entregar o bloquinho direto para a professora distribuir na sala antes do recreio.</div>
            </li>
        </ol>

        <div class="manual-callout is-warn">
            <strong>Olho vivo nas alergias:</strong> Se o aluno tiver restrição alimentar cadastrada (como Glúten, Lactose, Amendoim, Ovos, etc.), o ticket já sai impresso com o aviso destacado do alérgeno. Sempre confira esse alerta antes de entregar o lanche!
        </div>

        <p class="manual-text mb-0">
            <strong>Aluno perdeu o ticket no pátio?</strong> Na parte inferior da tela <em>Tickets Térmicos</em>, pesquise o nome do aluno na consulta de tickets, clique em <strong>Emitir 2ª Via</strong>, informe o motivo (ex.: <em>"Aluno perdeu o cupom no pátio"</em>) e imprima a ficha marcada como <strong>[2ª VIA]</strong>.
        </p>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 3: RECREIO, PDV BALCÃO, ESTORNOS E FECHAMENTO DE CAIXA
     ========================================================================= -->
<section class="manual-section-card" id="sec-pdv" data-manual-section data-category="pdv">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 3 &bull; Balcão e Caixa</span>
        <h2 class="manual-section-title">Recreio, PDV Balcão, Estornos e Fechamento</h2>
        <p class="manual-section-desc">
            Como atender rápido durante o intervalo, registrar vendas avulsas, atender professores no Desconto em Folha, estornar vendas e fechar o caixa no fim do turno.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Entrega dos lanches agendados no recreio</h3>
        <p class="manual-text">
            Para quem já agendou pelo Portal da Família, o atendimento no recreio é <strong>100% visual com o ticket de papel</strong>: o aluno entrega a ficha no balcão, a atendente lê o item (e verifica se há aviso de alergia), entrega o lanche e descarta o papel. Não é preciso procurar o aluno no computador durante a fila do intervalo.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Como usar o PDV Balcão (Vendas Avulsas e Professores)</h3>
        <p class="manual-text">
            Caminho: <strong>Financeiro &rarr; PDV Balcão</strong>.
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Se o caixa ainda não estiver aberto, você pode clicar direto no botão de <strong>Abrir Caixa</strong> que aparece no topo do PDV.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Clique nos botões dos produtos (ou filtre pelas abas de categoria / caixa de busca) para adicioná-los ao carrinho à direita. Use <strong>+</strong> e <strong>&minus;</strong> para ajustar quantidades.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div><strong>Opcional — Verificar alergia de aluno no balcão:</strong> se um aluno estiver comprando no balcão, digite o nome ou matrícula dele no campo de identificação do aluno para o sistema avisar caso o produto contenha algum ingrediente proibido para ele.</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div>Escolha a forma de pagamento:
                    <ul class="mt-2 mb-0">
                        <li><strong>Dinheiro:</strong> digite quanto o cliente entregou (ex.: R$ 20,00). O visor mostra o <strong>Troco</strong> na hora.</li>
                        <li><strong>Pix Balcão:</strong> gere o QR Code na tela para o cliente pagar e confirme após conferir o recebimento.</li>
                        <li><strong>Desconto em Folha (Colaborador):</strong> selecione o professor ou funcionário pelo nome ou matrícula, <strong>confira a foto na tela</strong> para ter certeza de que é a pessoa certa, e finalize (não cobra dinheiro na hora; entra no relatório mensal de folha).</li>
                    </ul>
                </div>
            </li>
            <li>
                <span class="manual-step-num">5</span>
                <div>Clique em <strong>Finalizar Venda</strong>. Se o cliente pedir comprovante, clique no botão de imprimir cupom 80mm.</div>
            </li>
        </ol>

        <div class="manual-callout is-tip">
            <strong>Sobrou lanche de aluno que faltou?</strong> No topo do PDV existe o botão de <strong>Sobras de Encomendas</strong>. Ao final do turno, você pode transferir os itens não retirados para venda avulsa ou registrar como perda (sobra não retirada).
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">3. Como fazer Estorno de Vendas</h3>
        <p class="manual-text">
            Caminho: <strong>Financeiro &rarr; Estorno de Vendas</strong>. Use quando uma venda foi lançada errada, um item faltou ou uma compra precisa ser cancelada.
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>No filtro superior, escolha <strong>Venda avulsa: Sim</strong> (para vendas anônimas de balcão) ou <strong>Não</strong> (para buscar por <strong>Aluno</strong> ou <strong>Colaborador</strong>).</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Informe o período (<em>De / Até</em>) e clique no botão <strong>Carregar</strong>.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Na tabela, você pode clicar no botão de detalhes da linha para ver os itens daquela venda. Marque as vendas desejadas, escolha o motivo e clique em gravar estorno.</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div><strong>Importante:</strong> se a venda for de <strong>hoje</strong>, a janela de confirmação pergunta <strong>"Produto consumido? (Sim/Não)"</strong>:
                    <ul class="mt-1 mb-0">
                        <li>Marque <strong>Não</strong> se o produto voltou intacto para a prateleira (ele volta ao estoque).</li>
                        <li>Marque <strong>Sim</strong> se o alimento já foi aberto/consumido ou estragou (o sistema registra baixa como perda para não furar o estoque).</li>
                    </ul>
                    Para vendas de <strong>dias anteriores</strong>, o sistema protege o estoque automaticamente registrando o ajuste sem inflar o saldo físico de hoje.
                </div>
            </li>
        </ol>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">4. Fechar o Caixa do Turno e Prestação de Contas</h3>
        <p class="manual-text">
            Caminho: <strong>Financeiro &rarr; Caixa do Turno</strong> (às <strong class="font-tabular">11:00</strong> para Manhã e <strong class="font-tabular">16:00</strong> para Tarde).
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Conte todo o dinheiro físico que está na gaveta (incluindo o fundo de troco inicial).</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Clique em <strong>Fechar Caixa</strong>, digite exatamente o valor que você contou na gaveta e adicione uma observação se houver necessidade.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Ao confirmar, o sistema compara o valor contado com o esperado e mostra se fechou <strong>Exato</strong>, com <strong>Sobra</strong> ou com <strong>Falta (Quebra)</strong>.</div>
            </li>
            <li>
                <span class="manual-step-num">4</span>
                <div>Clique em <strong>Imprimir / Salvar PDF (A4)</strong> para gerar o espelho de prestação de contas com espaço para assinatura do Operador e do Responsável/Gerente.</div>
            </li>
        </ol>
        <div class="manual-callout is-tip">
            <strong>Recarga em dinheiro no balcão:</strong> Se um pai pedir para colocar crédito em dinheiro presencialmente na cantina, use a opção <strong>Recarga em Dinheiro</strong> dentro da tela <em>Caixa do Turno</em> (somente com o caixa aberto). O valor entra na carteira do responsável e na gaveta do turno, com comprovante imprimível.
        </div>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 4: CONTROLE DE ESTOQUE E MERCADORIAS
     ========================================================================= -->
<section class="manual-section-card" id="sec-estoque" data-manual-section data-category="estoque">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 4 &bull; Estoque</span>
        <h2 class="manual-section-title">Saldos, Entrada de Mercadorias e Perdas</h2>
        <p class="manual-section-desc">
            Mantenha a prateleira controlada em tempo real para evitar vender itens sem saldo e saber a hora certa de repor.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Saldos de Estoque e Pausa Rápida</h3>
        <p class="manual-text">
            Caminho: <strong>Estoque (ícone de caixa) &rarr; Saldos de Estoque</strong>.
        </p>
        <ul class="manual-bullet-list">
            <li><strong>Pesquisa sob demanda:</strong> use a barra de filtro para consultar um produto ou categoria específica.</li>
            <li><strong>Alerta de Estoque Mínimo:</strong> produtos com quantidade igual ou abaixo do mínimo configurado aparecem destacados para lembrar você de comprar reposição.</li>
            <li><strong>Pausa Rápida:</strong> se um produto acabou fisicamente na cantina ou teve problema, você pode pausá-lo rapidamente para que ele suma do catálogo dos pais na hora.</li>
        </ul>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Entrada de Mercadorias (Compras de Fornecedores)</h3>
        <p class="manual-text">
            Caminho: <strong>Estoque &rarr; Entrada de Estoque</strong>. Sempre que chegar compra de bebidas, salgadinhos, doces ou insumos:
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Digite ou selecione o <strong>Fornecedor / Distribuidor</strong>, confira a data da entrega e, se quiser, informe o número da nota ou recibo.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Clique no botão azul <strong>Carregar Produtos</strong> no topo do formulário para listar os produtos ligados àquele fornecedor (ou adicione itens manualmente na lista).</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Informe a quantidade recebida em unidades e confira os itens do lote antes de clicar em gravar. O saldo disponível para o PDV e para os pais sobe imediatamente.</div>
            </li>
        </ol>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">3. Lançamento de Perdas e Movimentações</h3>
        <ul class="manual-bullet-list">
            <li><strong>Lançamento de Perdas</strong> (<em>Estoque &rarr; Lançamento de Perdas</em>): sempre que algum produto estragar, vencer, cair no chão ou sobrar sem retirada, registre a baixa escolhendo o motivo (<em>Avaria/Descarte</em>, <em>Vencimento</em>, <em>Sobra de Produção / Não Retirado</em> ou <em>Ajuste de Contagem</em>). Nunca jogue fora sem lançar a perda, senão o saldo no computador fica errado.</li>
            <li><strong>Movimentações de Estoque</strong> (<em>Estoque &rarr; Movimentações de Estoque</em>): mostra o histórico completo de entradas, vendas, estornos e perdas por data e produto, com opção de imprimir relatório A4.</li>
        </ul>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 5: ADMINISTRAÇÃO, CARDÁPIO E RELATÓRIOS
     ========================================================================= -->
<section class="manual-section-card" id="sec-admin" data-manual-section data-category="admin">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 5 &bull; Gerência e Relatórios</span>
        <h2 class="manual-section-title">Cardápio, Cadastros Escolares, Financeiro e PDFs</h2>
        <p class="manual-section-desc">
            Guia das telas administrativas e dos relatórios de prestação de contas. Os itens com a etiqueta <span class="manual-role-tag">Somente Administrador</span> aparecem apenas para o perfil de Administrador.
        </p>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">1. Cardápio, Categorias e Fornecedores <span class="manual-role-tag">Somente Administrador</span></h3>
        <ul class="manual-bullet-list">
            <li><strong>Categorias</strong> (<em>Cardápio &rarr; Categorias</em>): cria e organiza os grupos (ex.: Salgados, Sucos, Lanches, Sobremesas) e a ordem em que aparecem.</li>
            <li><strong>Cardápio &amp; Produtos</strong> (<em>Cardápio &rarr; Cardápio &amp; Produtos</em>): cadastre nome, código, preço, foto, estoque mínimo, turno de venda (Manhã, Tarde ou Ambos) e marque os <strong>alérgenos</strong> presentes no alimento. Também é possível ativar ou pausar itens com um clique.</li>
            <li><strong>Fornecedores e Recibos</strong> (<em>Estoque &rarr; Fornecedores</em>): cadastre os dados dos fornecedores, vincule quais produtos cada um fornece e use <strong>+ Emitir Recibo</strong> para gerar recibo oficial de pagamento em A4 com valor por extenso.</li>
        </ul>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">2. Alunos, Turmas, Importação Escolar e Colaboradores <span class="manual-role-tag">Somente Administrador</span></h3>
        <ul class="manual-bullet-list">
            <li><strong>Importação Escolar</strong> (<em>Administração &rarr; Importação Escolar</em>): baixe a planilha modelo CSV, preencha com responsáveis, CPFs, matrículas, alunos e turmas e envie. O sistema faz uma <strong>prévia de conferência</strong> antes de gravar e preserva os saldos e senhas que as famílias já tinham!</li>
            <li><strong>Alunos &amp; Matrículas</strong> (<em>Administração &rarr; Alunos &amp; Matrículas</em>): cadastre novos alunos manualmente, edite dados ou <strong>inative</strong> um aluno transferido (nunca se apaga o histórico financeiro).</li>
            <li><strong>Turmas Escolares</strong> (<em>Administração &rarr; Turmas Escolares</em>): gerencie turmas, turnos e a <strong>ordem de impressão</strong> dos tickets.</li>
            <li><strong>Colaboradores</strong> (<em>Administração &rarr; Colaboradores</em>): cadastre professores e funcionários da escola com <strong>foto</strong> e matrícula para aparecerem na conferência visual do Desconto em Folha no PDV.</li>
        </ul>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">3. Calendário Escolar, Equipe e Configurações <span class="manual-role-tag">Somente Administrador</span></h3>
        <ul class="manual-bullet-list">
            <li><strong>Calendário Escolar</strong> (<em>Administração &rarr; Calendário Escolar</em>): fins de semana já ficam fechados. Cadastre feriados, recessos ou férias para impedir agendamentos nesses dias. Se houver uma suspensão repentina de aulas e já existirem pedidos pagos, use <strong>Suspensão Emergencial</strong>: todos os lanches do dia são cancelados e 100% do dinheiro volta na hora para a carteira dos pais.</li>
            <li><strong>Equipe &amp; Usuários</strong> (<em>Administração &rarr; Equipe &amp; Usuários</em>): crie usuários para novos operadores ou administradores, ative/desative acessos e redefina senhas quando algum funcionário esquecer.</li>
            <li><strong>Configurações Globais</strong> (<em>Administração &rarr; Configurações Globais</em>): atualize nome, CNPJ, telefone, logotipo da escola, chave Pix oficial (banco e titular) e regras operacionais.</li>
        </ul>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">4. Financeiro Gerencial e Relatórios</h3>
        <div class="table-responsive">
            <table class="table-enterprise">
                <thead>
                    <tr>
                        <th class="cell-left">Tela / Relatório</th>
                        <th class="cell-left">Para que serve</th>
                        <th class="cell-center">Quem acessa</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="cell-left"><strong>Extrato do Aluno</strong></td>
                        <td class="cell-left">Mostra tudo que entrou (recargas) e saiu (lanches) de um aluno específico. Ótimo para tirar dúvidas dos pais no balcão.</td>
                        <td class="cell-center">Operador e Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Corte do Turno (Relatório)</strong></td>
                        <td class="cell-left">Espelho A4 timbrado com o pedido consolidado de salgados e itens para o fornecedor.</td>
                        <td class="cell-center">Operador e Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Fechamento de Caixa</strong></td>
                        <td class="cell-left">Consulta todos os caixas já fechados por período/turno com valores esperados, contados e diferenças.</td>
                        <td class="cell-center">Operador e Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Entradas</strong></td>
                        <td class="cell-left">Mostra todo o dinheiro que realmente entrou (recargas Pix aprovadas, recargas em dinheiro e vendas avulsas).</td>
                        <td class="cell-center">Somente Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Livro Caixa Diário</strong></td>
                        <td class="cell-left">Planilha contábil com 13 colunas e saldo progressivo dia a dia (entradas e saídas pagas).</td>
                        <td class="cell-center">Somente Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Despesas da Cantina</strong></td>
                        <td class="cell-left">Lançamento de contas a pagar e pagas (fornecedores, água, luz, embalagens, salários, etc.).</td>
                        <td class="cell-center">Somente Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>DRE Gerencial</strong></td>
                        <td class="cell-left">Mostra o resultado financeiro (lucro ou prejuízo), com gráficos e visão de Caixa e Competência.</td>
                        <td class="cell-center">Somente Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Contestações &amp; Estornos (MED)</strong></td>
                        <td class="cell-left">Registra devoluções/estornos de Pix bancário, bloqueia automaticamente contas com saldo devedor e registra quitações.</td>
                        <td class="cell-center">Somente Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Vendas por Alimento</strong></td>
                        <td class="cell-left">Ranking dos produtos mais vendidos no período, faturamento e exportação em PDF ou planilha CSV.</td>
                        <td class="cell-center">Somente Admin</td>
                    </tr>
                    <tr>
                        <td class="cell-left"><strong>Estornos, MED &amp; Quitações</strong></td>
                        <td class="cell-left">Histórico completo e impressão A4 de estornos de Pix, contas bloqueadas e regularizações.</td>
                        <td class="cell-center">Somente Admin</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="manual-block" data-search-item>
        <h3 class="manual-block-title">5. Como salvar qualquer relatório ou documento em PDF</h3>
        <p class="manual-text">
            O sistema usa a impressão inteligente do próprio navegador (funciona tanto para imprimir no papel quanto para gerar arquivo PDF para mandar por WhatsApp ou e-mail):
        </p>
        <ol class="manual-step-list">
            <li>
                <span class="manual-step-num">1</span>
                <div>Em qualquer relatório ou manual, clique no botão <strong>Imprimir / Salvar PDF (A4)</strong>.</div>
            </li>
            <li>
                <span class="manual-step-num">2</span>
                <div>Na tela de impressão que abrir, clique no botão azul <strong>Imprimir / Salvar PDF (A4)</strong> no topo.</div>
            </li>
            <li>
                <span class="manual-step-num">3</span>
                <div>Na janela do navegador, em <strong>Destino</strong> (ou Impressora), escolha sua impressora física para imprimir no papel <strong>ou escolha "Salvar como PDF"</strong> para guardar o arquivo no computador/celular.</div>
            </li>
        </ol>
    </div>
</section>

<!-- =========================================================================
     SEÇÃO 6: DÚVIDAS FREQUENTES (E SE ACONTECER...?)
     ========================================================================= -->
<section class="manual-section-card" id="sec-duvidas" data-manual-section data-category="duvidas">
    <div class="manual-section-header">
        <span class="manual-section-eyebrow">Parte 6 &bull; Tira-Dúvidas Rápido</span>
        <h2 class="manual-section-title">E Se Acontecer...? (Resolvendo Problemas na Hora)</h2>
        <p class="manual-section-desc">
            Clique na dúvida abaixo para ver exatamente o que fazer sem travar o atendimento do balcão.
        </p>
    </div>

    <div class="manual-faq-list">
        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>O PDV diz que o caixa está fechado e não deixa registrar a venda. O que faço?</summary>
            <div class="manual-faq-body">
                Toda venda em dinheiro no PDV ou recarga em dinheiro exige um caixa aberto no turno. Clique no botão <strong>Abrir Caixa</strong> que aparece no topo da tela do PDV (ou vá em <em>Financeiro &rarr; Caixa do Turno</em>), informe o valor do troco inicial na gaveta e confirme.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Tentei abrir o caixa da tarde, mas apareceu aviso de caixa da manhã aberto.</summary>
            <div class="manual-faq-body">
                O sistema só permite um caixa aberto por vez para não misturar o dinheiro dos turnos. Clique no link do próprio aviso (ou vá em <em>Financeiro &rarr; Caixa do Turno</em>, selecione <strong>Matutino</strong>), conte a gaveta, faça o fechamento do turno da manhã e só depois abra o caixa da tarde.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Um pai disse que fez o Pix, mas o saldo ainda não caiu para o filho. O que verificar?</summary>
            <div class="manual-faq-body">
                Vá em <strong>Financeiro &rarr; Aprovar Recargas Pix</strong>. Olhe primeiro na aba <em>Aguardando Conferência</em>. Se não estiver lá, olhe na aba <em>QR Gerado s/ Aviso</em> (acontece quando o pai pagou no aplicativo do banco, mas esqueceu de clicar em <em>"Já fiz o Pix"</em> no portal). Confira o valor no extrato do banco da escola e clique em <strong>Aprovar</strong>.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>O aluno perdeu o ticket de papel antes do recreio!</summary>
            <div class="manual-faq-body">
                Vá em <strong>Operacional &rarr; Tickets Térmicos</strong>, role até a consulta de tickets na parte inferior, pesquise o nome do aluno, clique em <strong>Emitir 2ª Via</strong> e preencha o motivo (ex.: <em>"Aluno perdeu o papel no recreio"</em>). A ficha sairá identificada como <strong>[2ª VIA]</strong> e ficará registrada na auditoria.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Um aluno agendou lanche mas faltou na escola hoje. O que fazemos com o lanche?</summary>
            <div class="manual-faq-body">
                O pedido agendado já foi produzido e pago pela família. Se o ticket não foi recolhido no balcão até o fim do intervalo, acesse o <strong>PDV Balcão</strong> e abra a opção de <strong>Sobras de Encomendas</strong> para transferir o salgado para venda avulsa ou registrar como perda (sobra não retirada).
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Acabou um produto na geladeira bem na hora do recreio. Como evitar que os pais peçam?</summary>
            <div class="manual-faq-body">
                Vá em <strong>Estoque &rarr; Saldos de Estoque</strong> (ou em <em>Cardápio &rarr; Cardápio &amp; Produtos</em> para o Administrador) e clique no botão de status do item para deixá-lo como <strong>Pausado</strong>. Ele deixa de aparecer para novos pedidos na mesma hora. Se algum aluno já tinha ticket pago para aquele item e recusar trocar por outro, use <strong>Financeiro &rarr; Estorno de Vendas</strong> para devolver o valor à carteira da família.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Lancei uma venda errada no PDV ou para o professor errado. Como corrigir?</summary>
            <div class="manual-faq-body">
                Vá em <strong>Financeiro &rarr; Estorno de Vendas</strong>, selecione <em>Venda avulsa: Sim</em> ou filtre pelo nome do <em>Colaborador / Aluno</em> e pela data de hoje, clique em <strong>Carregar</strong>, marque a venda errada e grave o estorno. Se o item não foi consumido, marque <strong>Produto consumido? Não</strong> para que o estoque volte ao normal.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>A escola suspendeu as aulas de última hora e já havia lanches agendados!</summary>
            <div class="manual-faq-body">
                O Administrador deve acessar <strong>Administração &rarr; Calendário Escolar</strong>, clicar em <strong>Suspensão Emergencial</strong>, escolher a data e confirmar. O sistema cancela todos os pedidos agendados daquele dia de uma só vez e devolve 100% do saldo para a carteira de todas as famílias afetadas.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Um pai pediu estorno no banco (MED) depois que o saldo já foi usado. O que acontece?</summary>
            <div class="manual-faq-body">
                O Administrador registra a ocorrência em <strong>Financeiro &rarr; Contestações &amp; Estornos</strong>. O valor é debitado da carteira da família; se a conta ficar negativa, o sistema bloqueia novos agendamentos automaticamente até a família quitar a pendência na cantina e o Administrador registrar a quitação.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>O fechamento de caixa deu diferença (sobra ou falta na gaveta). O que fazer?</summary>
            <div class="manual-faq-body">
                Digite sempre o valor real que está fisicamente na gaveta (nunca invente um valor para "bater"). Confira se alguma venda em dinheiro foi lançada como Pix ou vice-versa (se sim, é possível estornar e relançar corretamente antes de fechar), escreva uma observação simples explicando o motivo e imprima o comprovante A4 para assinar com a gerência.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Um operador esqueceu a senha de acesso ao painel da cantina.</summary>
            <div class="manual-faq-body">
                Por segurança, apenas o Administrador redefine senhas da equipe interna. Peça ao Administrador para entrar em <strong>Administração &rarr; Equipe &amp; Usuários</strong>, localizar o operador e clicar em <strong>Redefinir Senha</strong>.
            </div>
        </details>

        <details class="manual-faq-item" data-search-item<?php echo $faqOpenAttr; ?>>
            <summary>Um pai não sabe usar o Portal da Família ou ativar o Primeiro Acesso. Como ajudar?</summary>
            <div class="manual-faq-body">
                Você pode enviar para ele o link do Guia dos Pais (<code>/ajuda</code>) pelo WhatsApp da cantina ou imprimir uma cópia em PDF pelo botão <strong>Ver Guia dos Pais</strong> no topo deste manual. Lembre sempre que o código do primeiro acesso chega no <strong>e-mail cadastrado</strong> na matrícula do aluno.
            </div>
        </details>
    </div>
</section>
