<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View Operacional: Impressão e Gestão de Tickets Térmicos (Bobina 80mm)
 * 
 * Conforme docs/FSD.md (Área 3, Seção 10.16, Seção 11.18, Fluxos 6 e 7, RN-16, RN-17), docs/DESIGN.md e skill design-taste-frontend
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$dataConsumo = $dataConsumo ?? date('Y-m-d');
$turnoConsumo = $turnoConsumo ?? 'matutino';
$buscaTermo = $buscaTermo ?? '';
$metricas = $metricas ?? [
    'total_tickets'       => 0,
    'total_impressos'     => 0,
    'total_pendentes'     => 0,
    'total_com_alergenos' => 0,
    'total_alunos'        => 0,
    'total_turmas'        => 0
];
$turmasAgrupadas = $turmasAgrupadas ?? [];
$ticketsConsulta = $ticketsConsulta ?? [];
$csrf_token = $csrf_token ?? '';
$jaFiltrado = $jaFiltrado ?? false;
$turmaId = $turmaId ?? null;
$statusTicket = $statusTicket ?? '';
$turmasLista = $turmasLista ?? [];

$dataFmt = date('d/m/Y', strtotime($dataConsumo));
$turnoNome = ($turnoConsumo === 'matutino') ? 'Matutino' : 'Vespertino';
?>

<!-- Alertas Flash do Sistema -->
<?php require __DIR__ . '/../partials/alert.php'; ?>

<!-- Topo da Página com Título e Contexto -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h5 font-weight-bold text-dark mb-0">Gestão e Impressão de Tickets Térmicos (80mm)</h1>
            <span class="badge bg-light text-dark border" style="font-size: 11px; font-weight: 600;">
                Turno <?php echo htmlspecialchars($turnoNome, ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap position-relative" id="wrapperMenuEmissaoTickets">
        <!-- Botão Único Seletor de Impressão / PDF (Padrão DRE) -->
        <button type="button"
                id="btnImprimirTickets"
                onclick="alternarMenuEmissaoTickets(event, null, '', this)"
                class="btn btn-enterprise btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-2"
                style="height: 33px;"
                aria-expanded="false"
                aria-haspopup="true"
                title="Escolher formato de impressão dos tickets (Bobina Térmica 80mm ou Folha A4)">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
            </svg>
            <span>Imprimir / Salvar PDF</span>
            <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor" class="ms-1" aria-hidden="true">
                <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
            </svg>
        </button>
    </div>
</div>

<!-- Barra de Filtros Reativos (Data e Turno) -->
<div class="card card-enterprise mb-3">
    <div class="card-body py-2 px-3">
        <form method="GET" action="<?php echo $baseUrl; ?>/operacional/tickets" class="row g-2 align-items-center" id="formFiltroTickets">
            <div class="col-auto">
                <label for="filtroData" class="form-label text-microcopy mb-0 fw-semibold">Data de Consumo:</label>
            </div>
            <div class="col-auto">
                <input type="date" 
                       id="filtroData" 
                       name="data" 
                       value="<?php echo htmlspecialchars($dataConsumo, ENT_QUOTES, 'UTF-8'); ?>" 
                       class="form-control form-control-sm font-tabular"
                       onchange="this.form.submit()"
                       style="width: 150px;">
            </div>

            <div class="col-auto ms-lg-3">
                <label for="filtroTurno" class="form-label text-microcopy mb-0 fw-semibold">Turno:</label>
            </div>
            <div class="col-auto">
                <select id="filtroTurno" 
                        name="turno" 
                        class="form-select form-select-sm" 
                        onchange="this.form.submit()"
                        style="width: 140px;">
                    <option value="matutino" <?php echo ($turnoConsumo === 'matutino') ? 'selected' : ''; ?>>Matutino</option>
                    <option value="vespertino" <?php echo ($turnoConsumo === 'vespertino') ? 'selected' : ''; ?>>Vespertino</option>
                </select>
            </div>

            <div class="col-auto ms-auto text-secondary text-microcopy">
                <span>Ordenação de Impressão: <strong>Ordem da Turma &gt; Turma &gt; Aluno &gt; Ticket</strong></span>
            </div>
        </form>
    </div>
</div>

<!-- Stat-Strip com Métricas do Turno -->
<div class="stat-strip mb-4">
    <div class="stat-strip-item">
        <span class="stat-strip-label">Total de Tickets</span>
        <span class="stat-strip-value font-tabular"><?php echo (int)$metricas['total_tickets']; ?></span>
        <span class="stat-strip-sub">Fichas para <?php echo htmlspecialchars($dataFmt, ENT_QUOTES, 'UTF-8'); ?></span>
    </div>

    <div class="stat-strip-item">
        <span class="stat-strip-label">Tickets Impressos</span>
        <span class="stat-strip-value font-tabular"><?php echo (int)$metricas['total_impressos']; ?></span>
        <span class="stat-strip-sub">Já gerados na bobina</span>
    </div>

    <div class="stat-strip-item">
        <span class="stat-strip-label">Tickets Pendentes</span>
        <span class="stat-strip-value font-tabular"><?php echo (int)$metricas['total_pendentes']; ?></span>
        <span class="stat-strip-sub">Aguardando impressão</span>
    </div>

    <div class="stat-strip-item">
        <span class="stat-strip-label">Alertas de Alérgenos</span>
        <span class="stat-strip-value font-tabular">
            <?php echo (int)$metricas['total_com_alergenos']; ?>
        </span>
        <span class="stat-strip-sub">Com restrições (RN-16/17)</span>
    </div>

    <div class="stat-strip-item">
        <span class="stat-strip-label">Turmas Atendidas</span>
        <span class="stat-strip-value font-tabular"><?php echo (int)$metricas['total_turmas']; ?></span>
        <span class="stat-strip-sub">Blocos de entrega</span>
    </div>
</div>

<!-- Seção 1: Lotes por Turma Escolar (Distribuição em Sala de Aula) -->
<div class="card card-enterprise mb-4">
    <div class="card-header d-flex justify-content-between align-items-center py-2 px-3">
        <div>
            <h2 class="h6 mb-0 font-weight-bold text-dark">Lotes de Fichas por Turma Escolar</h2>
        </div>
        <span class="badge bg-light text-dark border font-tabular" style="font-size: 11px;">
            <?php echo count($turmasAgrupadas); ?> turmas com pedidos
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-enterprise table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 80px;" class="text-center">Ordem</th>
                    <th style="width: 200px;">Série / Turma</th>
                    <th style="width: 130px;" class="text-center">Alunos Beneficiados</th>
                    <th style="width: 120px;" class="text-center">Total de Tickets</th>
                    <th style="width: 150px;">Alérgenos</th>
                    <th style="width: 140px;" class="text-center">Status Lote</th>
                    <th style="width: 160px;" class="text-end pe-3">Ações da Turma</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($turmasAgrupadas)): ?>
                    <tr>
                        <td colspan="7" class="empty-state py-4 text-center text-secondary">
                            <div class="text-microcopy">Não há nada para mostrar aqui</div>
                            <div class="text-secondary" style="font-size: 11px; margin-top: 4px;">
                                Nenhum pedido de lanche ativo para o turno e data selecionados.
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($turmasAgrupadas as $tg): ?>
                        <tr>
                            <td class="text-center font-tabular fw-bold text-secondary">
                                #<?php echo (int)$tg['ordem_impressao']; ?>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($tg['nome_turma'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-secondary text-microcopy"><?php echo htmlspecialchars($tg['serie'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td class="text-center font-tabular">
                                <?php echo (int)$tg['total_alunos']; ?> alunos
                            </td>
                            <td class="text-center font-tabular fw-bold text-dark">
                                <?php echo (int)$tg['total_tickets']; ?> fichas
                            </td>
                            <td>
                                <?php if ($tg['total_com_alergenos'] > 0): ?>
                                    <span class="tag-alergeno font-tabular d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                        <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M7.938 2.016A.13.13 0 0 1 8.002 2a.13.13 0 0 1 .063.016.146.146 0 0 1 .054.057l6.857 11.667c.036.06.035.124.002.183a.163.163 0 0 1-.054.06.116.116 0 0 1-.066.017H1.146a.115.115 0 0 1-.066-.017.163.163 0 0 1-.054-.06.176.176 0 0 1 .002-.183L7.884 2.073a.147.147 0 0 1 .054-.057zm1.044-.45a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566z"/><path d="M7.002 12a1 1 0 1 1 2 0 1 1 0 0 1-2 0zM7.1 5.995a.905.905 0 1 1 1.8 0l-.35 3.507a.552.552 0 0 1-1.1 0z"/></svg>
                                        <?php echo (int)$tg['total_com_alergenos']; ?> com restrição
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary text-microcopy">Sem restrições</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($tg['total_pendentes'] === 0): ?>
                                    <span class="status-indicator status-active" style="font-size: 11px;">
                                        <span class="bullet">●</span> Impresso
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark border font-tabular" style="font-size: 11px;">
                                        <?php echo (int)$tg['total_pendentes']; ?> pendente(s)
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <button type="button"
                                        class="btn btn-enterprise btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1 py-0 px-2 btn-imprimir-turma-seletor"
                                        style="font-size: 11px; height: 26px;"
                                        data-turma-id="<?php echo (int)$tg['turma_id']; ?>"
                                        data-turma-nome="<?php echo htmlspecialchars($tg['nome_turma'], ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="alternarMenuEmissaoTicketsPorBotao(event, this)"
                                        aria-expanded="false"
                                        aria-haspopup="true"
                                        title="Escolher formato de impressão das fichas desta turma">
                                    <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                        <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                                        <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
                                    </svg>
                                    <span>Imprimir</span>
                                    <svg width="10" height="10" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Seção 2: Consulta Rápida e Emissão de 2ª Via (Carga Sob Demanda) -->
<div class="card card-enterprise mb-4">
    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 mb-0 font-weight-bold text-dark">Consulta Rápida de Tickets &amp; Emissão de 2ª Via</h2>
        </div>
        <?php if (!empty($jaFiltrado)): ?>
            <span class="badge bg-light text-dark border font-tabular" style="font-size: 11px;">
                <?php echo count($ticketsConsulta); ?> ticket(s) localizado(s)
            </span>
        <?php endif; ?>
    </div>

    <!-- Barra de Filtros e Busca de Tickets (Padrão de Carga Sob Demanda) -->
    <div class="p-3 bg-light border-bottom">
        <form method="GET" action="<?php echo $baseUrl; ?>/operacional/tickets" class="row g-2 align-items-end">
            <input type="hidden" name="data" value="<?php echo htmlspecialchars($dataConsumo, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="turno" value="<?php echo htmlspecialchars($turnoConsumo, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="filtrar" value="1">

            <div class="col-12 col-md-4">
                <label for="filtroQ" class="form-label text-microcopy text-secondary mb-1 fw-semibold text-uppercase" style="font-size: 10px;">
                    Buscar por Aluno, Matrícula ou Código
                </label>
                <input type="text" 
                       id="filtroQ"
                       name="q" 
                       class="form-control form-control-sm" 
                       value="<?php echo htmlspecialchars($buscaTermo, ENT_QUOTES, 'UTF-8'); ?>"
                       autocomplete="off"
                       aria-label="Buscar tickets">
            </div>

            <div class="col-6 col-md-3">
                <label for="filtroTurma" class="form-label text-microcopy text-secondary mb-1 fw-semibold text-uppercase" style="font-size: 10px;">
                    Turma Escolar
                </label>
                <select id="filtroTurma" name="turma_id" class="form-select form-select-sm">
                    <option value="">Todas as Turmas</option>
                    <?php if (!empty($turmasLista)): ?>
                        <?php foreach ($turmasLista as $turma): ?>
                            <option value="<?php echo (int)$turma['id']; ?>" <?php echo ($turmaId === (int)$turma['id']) ? 'selected' : ''; ?>>
                                <?php 
                                $serieComplemento = !empty($turma['serie']) ? ' (' . $turma['serie'] . ')' : '';
                                echo htmlspecialchars($turma['nome_turma'] . $serieComplemento, ENT_QUOTES, 'UTF-8'); 
                                ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label for="filtroStatusTicket" class="form-label text-microcopy text-secondary mb-1 fw-semibold text-uppercase" style="font-size: 10px;">
                    Status do Ticket
                </label>
                <select id="filtroStatusTicket" name="status_ticket" class="form-select form-select-sm">
                    <option value="">Todos os Status</option>
                    <option value="impresso" <?php echo ($statusTicket === 'impresso') ? 'selected' : ''; ?>>Apenas Impressos</option>
                    <option value="pendente" <?php echo ($statusTicket === 'pendente') ? 'selected' : ''; ?>>Apenas Pendentes</option>
                    <option value="segunda_via" <?php echo ($statusTicket === 'segunda_via') ? 'selected' : ''; ?>>Apenas 2ª Via Emitida</option>
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-enterprise btn-primary btn-sm flex-fill">
                    Buscar
                </button>
                <?php if (!empty($jaFiltrado)): ?>
                    <a href="<?php echo $baseUrl; ?>/operacional/tickets?data=<?php echo urlencode($dataConsumo); ?>&turno=<?php echo urlencode($turnoConsumo); ?>" 
                       class="btn btn-enterprise btn-secondary btn-sm" 
                       title="Limpar Filtro">
                        Limpar
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (empty($jaFiltrado)): ?>
        <div class="p-3">
            <?php 
            $emptyMessage = 'Não há nada para mostrar aqui';
            $emptyDescription = 'Utilize os filtros acima ou clique em "Buscar" para listar os tickets deste turno.';
            require __DIR__ . '/../partials/empty_state.php'; 
            ?>
        </div>
    <?php elseif (empty($ticketsConsulta)): ?>
        <div class="p-3">
            <?php 
            $emptyMessage = 'Nenhum ticket encontrado';
            $emptyDescription = 'Nenhum ticket localizado com os termos informados para este turno.';
            require __DIR__ . '/../partials/empty_state.php'; 
            ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-enterprise table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 160px;">Código do Ticket</th>
                        <th style="width: 220px;">Aluno / Matrícula</th>
                        <th style="width: 140px;">Turma</th>
                        <th style="width: 220px;">Produto / Salgado</th>
                        <th style="width: 140px;">Alérgenos</th>
                        <th style="width: 100px;" class="text-center">Via</th>
                        <th style="width: 110px;" class="text-center">Status</th>
                        <th style="width: 150px;" class="text-end pe-3">Ação 2ª Via</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ticketsConsulta as $tc): ?>
                        <tr>
                            <td>
                                <span class="code-tag font-tabular fw-bold"><?php echo htmlspecialchars($tc['codigo_ticket'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                <div class="text-secondary text-microcopy mt-1 font-tabular">Ped: <?php echo htmlspecialchars($tc['codigo_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($tc['aluno_nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-secondary text-microcopy font-tabular">Mat: <?php echo htmlspecialchars($tc['aluno_matricula'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <div class="text-dark"><?php echo htmlspecialchars($tc['nome_turma'] ?? 'Sem Turma', ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-secondary text-microcopy"><?php echo htmlspecialchars($tc['serie'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($tc['produto_descricao'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-secondary text-microcopy font-tabular">
                                    R$ <?php echo number_format((float)($tc['produto_preco_venda'] ?? 0), 2, ',', '.'); ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($tc['tag_alergenos'])): ?>
                                    <span class="tag-alergeno text-wrap" style="font-size: 10px; line-height: 1.2;">
                                        <?php echo htmlspecialchars($tc['tag_alergenos'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary text-microcopy">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center font-tabular">
                                <?php $via = (int)($tc['numero_via'] ?? 1); ?>
                                <?php if ($via > 1): ?>
                                    <span class="badge bg-danger text-white" style="font-size: 10px; font-weight: 700;">
                                        <?php echo $via; ?>ª Via
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark border" style="font-size: 10px;">
                                        1ª Via
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php 
                                $st = $tc['ticket_status'] ?? 'ativo';
                                if ($st === 'impresso'): ?>
                                    <span class="status-indicator status-active" style="font-size: 11px;">
                                        <span class="bullet">●</span> Impresso
                                    </span>
                                <?php elseif ($st === 'ativo'): ?>
                                    <span class="badge bg-light text-dark border" style="font-size: 10px;">
                                        Pendente
                                    </span>
                                <?php elseif ($st === 'estornado'): ?>
                                    <span class="badge bg-secondary text-white" style="font-size: 10px;">
                                        Estornado
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light text-secondary border" style="font-size: 10px;">
                                        <?php echo htmlspecialchars(ucfirst($st), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <?php if ($st !== 'cancelado' && $st !== 'estornado'): ?>
                                    <button type="button" 
                                            class="btn btn-enterprise btn-secondary btn-sm"
                                            onclick="abrirModalSegundaVia(<?php echo (int)$tc['ticket_id']; ?>, '<?php echo htmlspecialchars(addslashes($tc['codigo_ticket']), ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars(addslashes($tc['aluno_nome']), ENT_QUOTES, 'UTF-8'); ?>', <?php echo (int)($tc['numero_via'] ?? 1); ?>)"
                                            title="Emitir 2ª via com justificativa compulsória">
                                        Reimprimir 2ª Via
                                    </button>
                                <?php else: ?>
                                    <span class="text-secondary text-microcopy italic">Indisponível</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Corporativo: Emissão de 2ª Via com Justificativa Compulsória (RN-16 e Auditoria) -->
<div class="modal fade" id="modalSegundaVia" tabindex="-1" aria-labelledby="modalSegundaViaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?php echo $baseUrl; ?>/operacional/tickets/segunda-via">
                <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="ticket_id" id="modalTicketId" value="">

                <div class="modal-header py-2 px-3 bg-light border-bottom">
                    <h5 class="modal-title h6 fw-bold text-dark mb-0" id="modalSegundaViaLabel">
                        Reemissão de 2ª Via de Ticket Térmico
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body p-3">
                    <div class="alert alert-warning py-2 px-3 mb-3" style="font-size: 11px; line-height: 1.4;">
                        <strong>Aviso de Auditoria:</strong> A emissão de 2ª via substitui o cupom anterior, carimba a nova etiqueta impressa com o destaque <code>[2ª VIA]</code> e grava um <strong>registro permanente e obrigatório (indelével — que não pode ser apagado)</strong> no histórico de auditoria do sistema, identificando seu usuário e endereço IP. Use apenas em caso de perda ou dano físico comprovado.
                    </div>

                    <div class="p-2 mb-3 bg-light border rounded" style="font-size: 12px;">
                        <div><strong>Código do Ticket:</strong> <span class="font-tabular fw-bold text-primary" id="modalTicketCodigo">—</span></div>
                        <div><strong>Aluno:</strong> <span id="modalAlunoNome">—</span></div>
                        <div><strong>Via Atual:</strong> <span class="font-tabular" id="modalViaAtual">—</span> &rarr; <span class="text-danger fw-bold" id="modalNovaVia">—</span></div>
                    </div>

                    <div class="mb-2">
                        <label for="modalJustificativa" class="form-label fw-bold text-dark text-microcopy mb-1">
                            Justificativa Operacional Obrigatória: <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control form-control-sm" 
                                  id="modalJustificativa" 
                                  name="justificativa" 
                                  rows="3" 
                                  required 
                                  minlength="5"></textarea>
                        <div class="text-secondary text-microcopy mt-1">Mínimo de 5 caracteres.</div>
                    </div>
                </div>

                <div class="modal-footer py-2 px-3 bg-light border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-enterprise btn-secondary btn-sm" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-enterprise btn-danger btn-sm">
                        Confirmar Reemissão (2ª Via)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Menu Popover Unificado de Escolha de Formato de Impressão (Padrão DRE) -->
<style>
    .ticket-format-item {
        display: flex !important;
        align-items: flex-start !important;
        gap: 10px !important;
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        padding: 11px 12px !important;
        margin-bottom: 8px !important;
        text-align: left !important;
        white-space: normal !important;
        background: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.1) !important;
        border-radius: 9px !important;
        cursor: pointer;
        transition: background-color 140ms ease, border-color 140ms ease, transform 90ms ease;
        box-sizing: border-box !important;
    }
    .ticket-format-item:last-child {
        margin-bottom: 0 !important;
    }
    .ticket-format-item:hover {
        background: #f8fafc !important;
        border-color: #94a3b8 !important;
    }
    .ticket-format-item:active {
        transform: scale(0.985);
    }
</style>
<div id="menuOpcoesTickets"
     role="menu"
     aria-labelledby="menuOpcoesTicketsTitulo"
     style="display: none; position: fixed; width: 355px; max-width: calc(100vw - 24px); z-index: 1060; background: rgba(255, 255, 255, 0.96); backdrop-filter: saturate(180%) blur(18px); border: 1px solid rgba(15, 23, 42, 0.12); border-radius: 12px; box-shadow: var(--shadow-float); padding: 12px;">
    <div id="menuOpcoesTicketsTitulo"
         class="text-microcopy text-uppercase fw-bold text-secondary px-1 pb-2 border-bottom mb-2"
         style="font-size: 10.5px;">
        Escolha o formato de impressão dos tickets:
    </div>

    <!-- Opção 1: Bobina Térmica 80mm — Corte Parcial (Guilhotina) -->
    <button type="button"
            role="menuitem"
            onclick="emitirTickets('80mm', 'ficha', event)"
            class="ticket-format-item">
        <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 30px; height: 30px; border-radius: 6px; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; margin-top: 2px;">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                <path d="M1.92.506a.5.5 0 0 1 .434.14L3 1.293l.646-.647a.5.5 0 0 1 .708 0L5 1.293l.646-.647a.5.5 0 0 1 .708 0L7 1.293l.646-.647a.5.5 0 0 1 .708 0L9 1.293l.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .801.13l.5 1A.5.5 0 0 1 15 2v12a.5.5 0 0 1-.053.224l-.5 1a.5.5 0 0 1-.8.13L13 14.707l-.646.647a.5.5 0 0 1-.708 0L11 14.707l-.646.647a.5.5 0 0 1-.708 0L9 14.707l-.646.647a.5.5 0 0 1-.708 0L7 14.707l-.646.647a.5.5 0 0 1-.708 0L5 14.707l-.646.647a.5.5 0 0 1-.708 0L3 14.707l-.646.647a.5.5 0 0 1-.801-.13l-.5-1A.5.5 0 0 1 1 14V2a.5.5 0 0 1 .053-.224l.5-1a.5.5 0 0 1 .367-.27zm.217 1.338L2 2.118v11.764l.137.274.51-.51a.5.5 0 0 1 .707 0l.646.647.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.509.509.137-.274V2.118l-.137-.274-.51.51a.5.5 0 0 1-.707 0L12 1.707l-.646.647a.5.5 0 0 1-.708 0L10 1.707l-.646.647a.5.5 0 0 1-.708 0L8 1.707l-.646.647a.5.5 0 0 1-.708 0L6 1.707l-.646.647a.5.5 0 0 1-.708 0L4 1.707l-.646.647a.5.5 0 0 1-.708 0l-.509-.51z"/>
                <path d="M3 4.5a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 0 1 0 1h-6a.5.5 0 0 1-.5-.5zm8-6a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5z"/>
            </svg>
        </span>
        <div style="flex: 1; min-width: 0;">
            <div class="fw-bold text-dark" style="font-size: 12px; line-height: 1.3; margin-bottom: 3px;">
                Bobina Térmica 80mm — Corte Parcial (Guilhotina)
            </div>
            <div class="text-secondary" style="font-size: 11px; white-space: normal; line-height: 1.35; word-wrap: break-word;">
                Uma ficha por página para acionar o meio corte (serrilhado) da impressora térmica 80mm automaticamente entre cada ticket.
            </div>
        </div>
    </button>

    <!-- Opção 2: Bobina Térmica 80mm — Fita Contínua -->
    <button type="button"
            role="menuitem"
            onclick="emitirTickets('80mm', 'continuo', event)"
            class="ticket-format-item">
        <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 30px; height: 30px; border-radius: 6px; background: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1; margin-top: 2px;">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M2 2.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5V3a.5.5 0 0 0-.5-.5H2zM3 3H2v1h1V3z"/>
                <path d="M5 3.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zM5.5 7a.5.5 0 0 0 0 1h9a.5.5 0 0 0 0-1h-9zm0 4a.5.5 0 0 0 0 1h9a.5.5 0 0 0 0-1h-9z"/>
                <path fill-rule="evenodd" d="M1.5 7a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5H2a.5.5 0 0 1-.5-.5V7zM2 7h1v1H2V7zm0 3.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5H2zm1 .5H2v1h1v-1z"/>
            </svg>
        </span>
        <div style="flex: 1; min-width: 0;">
            <div class="fw-bold text-dark" style="font-size: 12px; line-height: 1.3; margin-bottom: 3px;">
                Bobina Térmica 80mm — Fita Contínua
            </div>
            <div class="text-secondary" style="font-size: 11px; white-space: normal; line-height: 1.35; word-wrap: break-word;">
                Imprime todas as fichas em sequência contínua com linha tracejada de recorte, ideal para impressoras sem guilhotina.
            </div>
        </div>
    </button>

    <!-- Opção 3: Folha A4 — Grade de 8 Fichas / Salvar PDF -->
    <button type="button"
            role="menuitem"
            onclick="emitirTickets('a4', '', event)"
            class="ticket-format-item">
        <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 30px; height: 30px; border-radius: 6px; background: #f8fafc; color: #15803d; border: 1px solid #cbd5e1; margin-top: 2px;">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                <path d="M14 4.5V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h5.5L14 4.5zm-3 0A1.5 1.5 0 0 1 9.5 3V1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V4.5h-2z"/>
                <path d="M4.5 10.5A.5.5 0 0 1 5 10h6a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5zm0-2A.5.5 0 0 1 5 8h6a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5zm0-2A.5.5 0 0 1 5 6h6a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5z"/>
            </svg>
        </span>
        <div style="flex: 1; min-width: 0;">
            <div class="fw-bold text-dark" style="font-size: 12px; line-height: 1.3; margin-bottom: 3px;">
                Folha A4 — Grade de 8 Fichas / Salvar PDF
            </div>
            <div class="text-secondary" style="font-size: 11px; white-space: normal; line-height: 1.35; word-wrap: break-word;">
                Grade com 8 tickets por folha A4 com guias de recorte para impressora comum ou exportação em PDF.
            </div>
        </div>
    </button>
</div>

<script>
let _menuTicketsAbertoBtn = null;
let _menuTicketsTurmaId = null;

function fecharMenuEmissaoTickets() {
    const menu = document.getElementById('menuOpcoesTickets');
    if (menu) {
        menu.style.display = 'none';
    }
    if (_menuTicketsAbertoBtn) {
        _menuTicketsAbertoBtn.setAttribute('aria-expanded', 'false');
    }
    _menuTicketsAbertoBtn = null;
}

function posicionarMenuEmissaoTickets(btn) {
    const menu = document.getElementById('menuOpcoesTickets');
    if (!menu || !btn) return;

    const rect = btn.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 355;
    const menuHeight = menu.offsetHeight || 260;

    let left = Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 12);
    left = Math.max(12, left);

    let top = rect.bottom + 6;
    if (top + menuHeight > window.innerHeight - 12 && rect.top - menuHeight - 6 >= 12) {
        top = rect.top - menuHeight - 6;
    } else if (top + menuHeight > window.innerHeight - 12) {
        top = Math.max(12, window.innerHeight - menuHeight - 12);
    }

    menu.style.left = Math.round(left) + 'px';
    menu.style.top = Math.round(top) + 'px';
}

function alternarMenuEmissaoTicketsPorBotao(event, btn) {
    const turmaId = btn && btn.dataset && btn.dataset.turmaId ? parseInt(btn.dataset.turmaId, 10) : null;
    const turmaNome = btn && btn.dataset && btn.dataset.turmaNome ? btn.dataset.turmaNome : '';
    alternarMenuEmissaoTickets(event, turmaId, turmaNome, btn);
}

function alternarMenuEmissaoTickets(event, turmaId, turmaNome, triggerBtn) {
    if (event && event.preventDefault) event.preventDefault();
    if (event && event.stopPropagation) event.stopPropagation();

    const menu = document.getElementById('menuOpcoesTickets');
    const titulo = document.getElementById('menuOpcoesTicketsTitulo');
    const btn = triggerBtn || (event && event.currentTarget) || document.getElementById('btnImprimirTickets');
    if (!menu || !btn) return;

    const jaAbertoMesmoBotao = menu.style.display === 'block' && _menuTicketsAbertoBtn === btn;
    if (jaAbertoMesmoBotao) {
        fecharMenuEmissaoTickets();
        return;
    }

    if (_menuTicketsAbertoBtn && _menuTicketsAbertoBtn !== btn) {
        _menuTicketsAbertoBtn.setAttribute('aria-expanded', 'false');
    }

    _menuTicketsTurmaId = (turmaId && turmaId > 0) ? turmaId : null;
    _menuTicketsAbertoBtn = btn;

    if (titulo) {
        titulo.textContent = _menuTicketsTurmaId && turmaNome
            ? 'Formato de impressão — ' + turmaNome + ':'
            : 'Escolha o formato de impressão dos tickets:';
    }

    menu.style.display = 'block';
    posicionarMenuEmissaoTickets(btn);
    btn.setAttribute('aria-expanded', 'true');
}

function emitirTickets(formato, modoCorte, event) {
    if (event && event.preventDefault) event.preventDefault();
    if (event && event.stopPropagation) event.stopPropagation();

    const inputData = document.getElementById('filtroData');
    const selectTurno = document.getElementById('filtroTurno');
    const data = (inputData && inputData.value) ? inputData.value : '<?php echo htmlspecialchars((string)$dataConsumo, ENT_QUOTES, 'UTF-8'); ?>';
    const turno = (selectTurno && selectTurno.value) ? selectTurno.value : '<?php echo htmlspecialchars((string)$turnoConsumo, ENT_QUOTES, 'UTF-8'); ?>';
    const baseUrl = '<?php echo htmlspecialchars((string)$baseUrl, ENT_QUOTES, 'UTF-8'); ?>';

    const destino = _menuTicketsTurmaId
        ? baseUrl + '/operacional/tickets/turma/' + encodeURIComponent(String(_menuTicketsTurmaId))
        : baseUrl + '/operacional/tickets/lote';

    let query = '?formato=' + encodeURIComponent(formato);
    if (formato === '80mm' && modoCorte) {
        query += '&corte=' + encodeURIComponent(modoCorte);
    }
    query += '&data=' + encodeURIComponent(data) + '&turno=' + encodeURIComponent(turno);

    fecharMenuEmissaoTickets();
    window.open(destino + query, '_blank');
    return false;
}

document.addEventListener('click', function(e) {
    const menu = document.getElementById('menuOpcoesTickets');
    if (menu && menu.style.display === 'block') {
        const clicouNoMenu = menu.contains(e.target);
        const clicouNoBotao = _menuTicketsAbertoBtn && _menuTicketsAbertoBtn.contains(e.target);
        if (!clicouNoMenu && !clicouNoBotao) {
            fecharMenuEmissaoTickets();
        }
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        fecharMenuEmissaoTickets();
    }
});

window.addEventListener('resize', fecharMenuEmissaoTickets);
window.addEventListener('scroll', fecharMenuEmissaoTickets, true);

function abrirModalSegundaVia(ticketId, codigoTicket, alunoNome, viaAtual) {
    document.getElementById('modalTicketId').value = ticketId;
    document.getElementById('modalTicketCodigo').textContent = codigoTicket;
    document.getElementById('modalAlunoNome').textContent = alunoNome;
    document.getElementById('modalViaAtual').textContent = viaAtual + 'ª Via';
    document.getElementById('modalNovaVia').textContent = (viaAtual + 1) + 'ª Via (Reimpressão)';
    document.getElementById('modalJustificativa').value = '';

    const modalEl = document.getElementById('modalSegundaVia');
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
        setTimeout(() => {
            document.getElementById('modalJustificativa').focus();
        }, 400);
    } else {
        // Fallback defensivo caso modal JS não esteja pronto
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
    }
}
</script>
