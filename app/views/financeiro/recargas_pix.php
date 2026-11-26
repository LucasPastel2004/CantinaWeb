<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Conferência e Aprovação Manual de Recargas Pix
 *
 * Conforme docs/FSD.md e docs/DESIGN.md (Anti-Slop Enterprise)
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$csrfField = $csrf_field ?? '';
$filtros = $filtros ?? ['status' => 'aguardando_aprovacao', 'busca' => '', 'data_inicio' => '', 'data_fim' => ''];
$listagem = $listagem ?? ['itens' => [], 'total' => 0, 'pagina' => 1, 'por_pagina' => 25, 'total_paginas' => 1];
$contadores = $contadores ?? [
    'aguardando_aprovacao' => 0,
    'valor_aguardando'     => 0.0,
    'pendente'             => 0,
    'aprovadas_hoje_qtd'   => 0,
    'aprovadas_hoje_valor' => 0.0,
    'devolvido_med'        => 0,
];
$dadosPix = $dadosPix ?? [];
$userRole = $user['role'] ?? $user['perfil'] ?? (\App\Core\Auth::role() ?? 'operador');
$isAdmin = ($userRole === 'administrador');

$itens = $listagem['itens'] ?? [];
$statusAtualFiltro = (string)($filtros['status'] ?? 'aguardando_aprovacao');

$filtrosAbas = [
    'aguardando_aprovacao' => 'Aguardando Conferência (' . (int)$contadores['aguardando_aprovacao'] . ')',
    'pendente'             => 'QR Gerado s/ Aviso (' . (int)$contadores['pendente'] . ')',
    'pago'                 => 'Aprovadas',
    'rejeitado'            => 'Rejeitadas',
    'devolvido_med'        => 'Estornadas (' . (int)($contadores['devolvido_med'] ?? 0) . ')',
    'todos'                => 'Todas',
];
?>

<div class="container-fluid px-2 pb-5" style="max-width: 1400px; margin: 0 auto;">
    <!-- Cabeçalho da Página -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="text-microcopy text-uppercase font-weight-bold text-secondary">Módulo Financeiro &bull; Conciliação Pix</span>
            </div>
            <h1 class="h5 font-weight-bold text-dark mb-1">Aprovação de Recargas Pix (Manual)</h1>
            <p class="text-microcopy text-secondary mb-0">
                Conta receptora configurada: <strong><?php echo htmlspecialchars((string)($dadosPix['banco'] ?? 'Nubank'), ENT_QUOTES, 'UTF-8'); ?></strong> &bull;
                Titular: <strong><?php echo htmlspecialchars((string)($dadosPix['titular'] ?? 'Colégio Monteiro Lobato'), ENT_QUOTES, 'UTF-8'); ?></strong> &bull;
                Chave: <code class="code-tag font-tabular"><?php echo htmlspecialchars((string)($dadosPix['chave_pix'] ?? 'colegioml@hotmail.com'), ENT_QUOTES, 'UTF-8'); ?></code>
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($isAdmin): ?>
                <a href="<?php echo $baseUrl; ?>/admin/configuracoes" class="btn btn-enterprise btn-secondary btn-sm">
                    Configurar Chave Pix
                </a>
                <a href="<?php echo $baseUrl; ?>/admin/contestacoes" class="btn btn-enterprise btn-secondary btn-sm">
                    Contestações & Estornos
                </a>
            <?php endif; ?>
            <a href="<?php echo $baseUrl; ?>/financeiro/entradas" class="btn btn-enterprise btn-secondary btn-sm">
                Ver Entradas
            </a>
        </div>
    </div>

    <!-- Stat-Strip: Resumo Operacional da Fila -->
    <div class="stat-strip mb-4">
        <div class="stat-item">
            <span class="stat-label">Aguardando Conferência</span>
            <span class="stat-value font-tabular" style="color: <?php echo ((int)$contadores['aguardando_aprovacao'] > 0) ? '#92400e' : '#0f172a'; ?>;">
                <?php echo (int)$contadores['aguardando_aprovacao']; ?> solicitação(ões)
            </span>
            <span class="text-secondary text-microcopy mt-1">
                Pais clicaram em "Já fiz o Pix"
            </span>
        </div>

        <div class="stat-item">
            <span class="stat-label">Valor em Análise</span>
            <span class="stat-value font-tabular text-dark">
                R$ <?php echo number_format((float)$contadores['valor_aguardando'], 2, ',', '.'); ?>
            </span>
            <span class="text-secondary text-microcopy mt-1">
                Total pendente de confirmação no banco
            </span>
        </div>

        <div class="stat-item">
            <span class="stat-label">QR Gerados s/ Aviso</span>
            <span class="stat-value font-tabular text-secondary">
                <?php echo (int)$contadores['pendente']; ?> código(s)
            </span>
            <span class="text-secondary text-microcopy mt-1">
                Ativos no portal sem envio de comprovante
            </span>
        </div>

        <div class="stat-item">
            <span class="stat-label">Aprovadas Hoje</span>
            <span class="stat-value font-tabular" style="color: #15803d;">
                <?php echo (int)$contadores['aprovadas_hoje_qtd']; ?> &bull; R$ <?php echo number_format((float)$contadores['aprovadas_hoje_valor'], 2, ',', '.'); ?>
            </span>
            <span class="text-secondary text-microcopy mt-1 font-tabular">
                Referência: <?php echo date('d/m/Y'); ?>
            </span>
        </div>
    </div>

    <!-- Filtros e Atalhos -->
    <div class="card card-enterprise mb-4" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
        <div class="card-body p-3">
            <!-- Atalhos de Situação (Padrão Neutro Corporativo) -->
            <div class="d-flex flex-wrap gap-2 pb-3 mb-3 border-bottom">
                <?php foreach ($filtrosAbas as $chaveStatus => $rotuloAba): ?>
                    <?php
                    $isAtivo = ($statusAtualFiltro === $chaveStatus);
                    $urlAba = $baseUrl . '/financeiro/recargas-pix?status=' . urlencode($chaveStatus)
                        . (!empty($filtros['busca']) ? '&busca=' . urlencode((string)$filtros['busca']) : '')
                        . (!empty($filtros['data_inicio']) ? '&data_inicio=' . urlencode((string)$filtros['data_inicio']) : '')
                        . (!empty($filtros['data_fim']) ? '&data_fim=' . urlencode((string)$filtros['data_fim']) : '');
                    ?>
                    <a href="<?php echo $urlAba; ?>" class="btn btn-enterprise btn-sm <?php echo $isAtivo ? 'btn-primary' : 'btn-secondary'; ?>">
                        <?php echo htmlspecialchars($rotuloAba, ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form action="<?php echo $baseUrl; ?>/financeiro/recargas-pix" method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusAtualFiltro, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="col-12 col-md-5">
                    <label for="filtroBuscaPix" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary mb-1">
                        Buscar por Responsável, CPF, Aluno ou Protocolo (TXID)
                    </label>
                    <input type="text" id="filtroBuscaPix" name="busca" class="form-control form-control-sm"
                           placeholder="Ex.: Maria, 123.456, PIX2026..."
                           value="<?php echo htmlspecialchars((string)($filtros['busca'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-6 col-md-2">
                    <label for="filtroDataIniPix" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary mb-1">De</label>
                    <input type="date" id="filtroDataIniPix" name="data_inicio" class="form-control form-control-sm font-tabular"
                           value="<?php echo htmlspecialchars((string)($filtros['data_inicio'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-6 col-md-2">
                    <label for="filtroDataFimPix" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary mb-1">Até</label>
                    <input type="date" id="filtroDataFimPix" name="data_fim" class="form-control form-control-sm font-tabular"
                           value="<?php echo htmlspecialchars((string)($filtros['data_fim'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-enterprise btn-primary btn-sm flex-grow-1">Filtrar</button>
                    <a href="<?php echo $baseUrl; ?>/financeiro/recargas-pix?status=<?php echo urlencode($statusAtualFiltro); ?>" class="btn btn-enterprise btn-secondary btn-sm">
                        Limpar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Grade de Solicitações -->
    <div class="card card-enterprise" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
        <div class="card-enterprise-header d-flex justify-content-between align-items-center py-2 px-3" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
            <span class="font-weight-bold text-dark" style="font-size: 13px;">
                Solicitações de Recarga via Pix
            </span>
            <span class="text-microcopy text-muted font-tabular">
                Total encontrado: <strong><?php echo (int)($listagem['total'] ?? 0); ?></strong>
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-enterprise table-data-grid mb-0">
                <thead>
                    <tr>
                        <th class="cell-center" style="width: 135px;">Solicitado em</th>
                        <th class="cell-left">Família / Alunos Vinculados</th>
                        <th class="cell-left" style="width: 185px;">Protocolo (TXID)</th>
                        <th class="cell-right" style="width: 115px;">Valor</th>
                        <th class="cell-center" style="width: 135px;">Comprovante</th>
                        <th class="cell-left" style="width: 210px;">Situação</th>
                        <th class="cell-center" style="width: 175px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($itens)): ?>
                        <tr>
                            <td colspan="7" class="p-0 border-0">
                                <?php
                                $emptyMessage = 'Nenhuma solicitação de recarga Pix encontrada';
                                $emptyDescription = 'Não há solicitações para o filtro selecionado no momento.';
                                require __DIR__ . '/../partials/empty_state.php';
                                ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($itens as $item): ?>
                            <?php
                            $idItem = (int)$item['id'];
                            $txidItem = (string)$item['txid'];
                            $statusItem = (string)($item['status'] ?? 'pendente');
                            $valorItem = (float)($item['valor'] ?? 0.0);
                            $valorFmt = number_format($valorItem, 2, ',', '.');
                            $respNome = (string)($item['responsavel_nome'] ?? 'Responsável #' . (int)($item['responsavel_id'] ?? 0));
                            $respCpf = (string)($item['responsavel_cpf'] ?? '');
                            $dependentes = (string)($item['dependentes_nomes'] ?? '');
                            $obsPagador = (string)($item['observacao_pagador'] ?? '');
                            $dataSolicitada = $item['informado_pago_em'] ?? $item['created_at'] ?? '';
                            $dataFmt = $dataSolicitada ? date('d/m/Y H:i', strtotime($dataSolicitada)) : '—';
                            $temComprovante = !empty($item['comprovante_path']);
                            $podeAnalisar = in_array($statusItem, ['aguardando_aprovacao', 'pendente', 'expirado'], true);

                            $statusMeta = [
                                'aguardando_aprovacao' => ['rotulo' => 'Aguardando conferência', 'cor' => '#92400e'],
                                'pendente'             => ['rotulo' => 'QR gerado (sem aviso)', 'cor' => '#475569'],
                                'pago'                 => ['rotulo' => 'Aprovada e creditada', 'cor' => '#15803d'],
                                'rejeitado'            => ['rotulo' => 'Não aprovada', 'cor' => '#b91c1c'],
                                'expirado'             => ['rotulo' => 'Prazo expirado', 'cor' => '#64748b'],
                                'cancelado'            => ['rotulo' => 'Cancelada', 'cor' => '#64748b'],
                                'devolvido_med'        => ['rotulo' => 'Estornada / Contestada', 'cor' => '#b91c1c'],
                            ][$statusItem] ?? ['rotulo' => ucfirst($statusItem), 'cor' => '#475569'];
                            ?>
                            <tr>
                                <td class="cell-center font-tabular" style="font-size: 12px;">
                                    <?php echo htmlspecialchars($dataFmt, ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td class="cell-left" style="font-size: 12px;">
                                    <div class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($respNome, ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div class="text-muted font-tabular" style="font-size: 11px;">
                                        <?php if ($respCpf !== ''): ?>
                                            CPF: <?php echo htmlspecialchars($respCpf, ENT_QUOTES, 'UTF-8'); ?>
                                        <?php endif; ?>
                                        <?php if ($dependentes !== ''): ?>
                                            <?php echo $respCpf !== '' ? ' &bull; ' : ''; ?>
                                            Aluno(s): <?php echo htmlspecialchars($dependentes, ENT_QUOTES, 'UTF-8'); ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($obsPagador !== ''): ?>
                                        <div class="mt-1 px-2 py-1 rounded bg-light border text-secondary" style="font-size: 11px;">
                                            Obs. pagador: <?php echo htmlspecialchars($obsPagador, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-left">
                                    <code class="code-tag font-tabular" style="font-size: 11px;">
                                        <?php echo htmlspecialchars($txidItem, ENT_QUOTES, 'UTF-8'); ?>
                                    </code>
                                    <?php if (!empty($item['autor_nome']) && $item['autor_nome'] !== $respNome): ?>
                                        <div class="text-muted mt-1" style="font-size: 10.5px;">
                                            Gerado por: <?php echo htmlspecialchars((string)$item['autor_nome'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-right font-tabular fw-bold" style="font-size: 13px;">
                                    R$ <?php echo $valorFmt; ?>
                                </td>
                                <td class="cell-center">
                                    <?php if ($temComprovante): ?>
                                        <button type="button"
                                                class="btn btn-enterprise btn-secondary btn-xs"
                                                data-id="<?php echo $idItem; ?>"
                                                data-txid="<?php echo htmlspecialchars($txidItem, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-mime="<?php echo htmlspecialchars((string)($item['comprovante_mime'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-nome="<?php echo htmlspecialchars((string)($item['comprovante_nome_original'] ?? 'comprovante'), ENT_QUOTES, 'UTF-8'); ?>"
                                                onclick="abrirModalComprovantePix(this)">
                                            Ver comprovante
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 11px;">Sem anexo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-left" style="font-size: 12px;">
                                    <span class="status-indicator" style="color: <?php echo $statusMeta['cor']; ?>;">
                                        <span class="bullet">●</span> <?php echo htmlspecialchars($statusMeta['rotulo'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <?php if (!empty($item['analisado_por_nome'])): ?>
                                        <div class="text-muted font-tabular mt-1" style="font-size: 11px;">
                                            Por <?php echo htmlspecialchars((string)$item['analisado_por_nome'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php if (!empty($item['analisado_em'])): ?>
                                                em <?php echo date('d/m H:i', strtotime((string)$item['analisado_em'])); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($statusItem === 'rejeitado' && !empty($item['motivo_rejeicao'])): ?>
                                        <div class="text-danger mt-1" style="font-size: 11px;">
                                            <?php echo htmlspecialchars((string)$item['motivo_rejeicao'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php elseif ($statusItem === 'devolvido_med' && !empty($item['motivo_rejeicao'])): ?>
                                        <div class="text-danger mt-1" style="font-size: 11px;">
                                            <?php echo htmlspecialchars((string)$item['motivo_rejeicao'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-center">
                                    <?php if ($podeAnalisar): ?>
                                        <div class="d-inline-flex gap-1">
                                            <button type="button"
                                                    class="btn btn-enterprise btn-success btn-xs"
                                                    data-id="<?php echo $idItem; ?>"
                                                    data-txid="<?php echo htmlspecialchars($txidItem, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-responsavel="<?php echo htmlspecialchars($respNome, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-valor="<?php echo htmlspecialchars($valorFmt, ENT_QUOTES, 'UTF-8'); ?>"
                                                    onclick="abrirModalAprovarPix(this)">
                                                Aprovar
                                            </button>
                                            <button type="button"
                                                    class="btn btn-enterprise btn-secondary btn-xs"
                                                    data-id="<?php echo $idItem; ?>"
                                                    data-txid="<?php echo htmlspecialchars($txidItem, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-responsavel="<?php echo htmlspecialchars($respNome, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-valor="<?php echo htmlspecialchars($valorFmt, ENT_QUOTES, 'UTF-8'); ?>"
                                                    onclick="abrirModalRejeitarPix(this)">
                                                Rejeitar
                                            </button>
                                        </div>
                                    <?php elseif ($statusItem === 'pago' && $isAdmin): ?>
                                        <a href="<?php echo $baseUrl; ?>/admin/contestacoes?estornar_cobranca=<?php echo $idItem; ?>"
                                           class="btn btn-enterprise btn-secondary btn-xs"
                                           title="Abrir tela de estorno ou contestação (MED) já preenchida para esta recarga">
                                            Estornar / Contestar
                                        </a>
                                    <?php elseif ($statusItem === 'devolvido_med'): ?>
                                        <span class="text-danger font-weight-semibold" style="font-size: 11px;">Estornada</span>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 11px;">Concluída</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($listagem['total_paginas']) && (int)$listagem['total_paginas'] > 1): ?>
            <?php
            $queryPagBase = '?status=' . urlencode($statusAtualFiltro)
                . (!empty($filtros['busca']) ? '&busca=' . urlencode((string)$filtros['busca']) : '')
                . (!empty($filtros['data_inicio']) ? '&data_inicio=' . urlencode((string)$filtros['data_inicio']) : '')
                . (!empty($filtros['data_fim']) ? '&data_fim=' . urlencode((string)$filtros['data_fim']) : '');
            $paginaAtual = (int)$listagem['pagina'];
            $totalPaginas = (int)$listagem['total_paginas'];
            ?>
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top bg-light" style="font-size: 12px;">
                <span class="text-muted font-tabular">
                    Página <strong><?php echo $paginaAtual; ?></strong> de <strong><?php echo $totalPaginas; ?></strong>
                </span>
                <div class="d-flex gap-1">
                    <?php if ($paginaAtual > 1): ?>
                        <a href="<?php echo $baseUrl; ?>/financeiro/recargas-pix<?php echo $queryPagBase; ?>&pagina=<?php echo $paginaAtual - 1; ?>" class="btn btn-enterprise btn-secondary btn-sm">
                            &laquo; Anterior
                        </a>
                    <?php endif; ?>
                    <?php if ($paginaAtual < $totalPaginas): ?>
                        <a href="<?php echo $baseUrl; ?>/financeiro/recargas-pix<?php echo $queryPagBase; ?>&pagina=<?php echo $paginaAtual + 1; ?>" class="btn btn-enterprise btn-secondary btn-sm">
                            Próxima &raquo;
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal 1: Aprovar Recarga Pix Manual -->
<div class="modal fade" id="modalAprovarPix" tabindex="-1" aria-labelledby="modalAprovarPixLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 8px; border: 1px solid #cbd5e1;">
            <form action="<?php echo $baseUrl; ?>/financeiro/recargas-pix/aprovar" method="POST">
                <?php echo $csrfField; ?>
                <input type="hidden" name="cobranca_id" id="aprovarCobrancaId" value="">
                <input type="hidden" name="status_retorno" value="<?php echo htmlspecialchars($statusAtualFiltro, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="modal-header py-3 px-4" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <h5 class="modal-title font-weight-bold" id="modalAprovarPixLabel" style="font-size: 15px; font-weight: 700; color: #0f172a;">
                        Confirmar Aprovação de Recarga Pix
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="p-3 rounded border bg-light mb-3" style="font-size: 12.5px;">
                        <div><strong>Família:</strong> <span id="aprovarResumoResponsavel">&mdash;</span></div>
                        <div class="mt-1"><strong>Protocolo:</strong> <code class="code-tag font-tabular" id="aprovarResumoTxid">&mdash;</code></div>
                        <div class="mt-1"><strong>Valor solicitado:</strong> <span class="font-tabular fw-bold" id="aprovarResumoValor">R$ 0,00</span></div>
                    </div>

                    <div class="mb-3">
                        <label for="aprovarValorConfirmado" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary mb-1">
                            Valor conferido no extrato do banco (R$) *
                        </label>
                        <input type="text" name="valor_confirmado" id="aprovarValorConfirmado" class="form-control form-control-sm font-tabular input-money" required>
                        <span class="text-muted" style="font-size: 11px;">
                            Altere apenas se o responsável tiver transferido um valor diferente do solicitado.
                        </span>
                    </div>

                    <div class="mb-3">
                        <label for="aprovarObservacao" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary mb-1">
                            Observação interna de conferência (opcional)
                        </label>
                        <input type="text" name="observacao_operador" id="aprovarObservacao" class="form-control form-control-sm" maxlength="160" placeholder="Ex.: Conferido no Nubank às 09:15">
                    </div>

                    <div class="form-check p-2 ps-4 rounded border" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="confirmou_extrato" value="1" id="aprovarConfirmouExtrato" required>
                        <label class="form-check-label" for="aprovarConfirmouExtrato" style="font-size: 12px; color: #14532d; font-weight: 600;">
                            Confirmo que verifiquei o extrato do <?php echo htmlspecialchars((string)($dadosPix['banco'] ?? 'Nubank'), ENT_QUOTES, 'UTF-8'); ?> e o valor entrou na conta da escola.
                        </label>
                    </div>
                </div>

                <div class="modal-footer py-2 px-4" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-enterprise btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-enterprise btn-success btn-sm">Aprovar e Creditar Saldo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Rejeitar Recarga Pix Manual -->
<div class="modal fade" id="modalRejeitarPix" tabindex="-1" aria-labelledby="modalRejeitarPixLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 8px; border: 1px solid #cbd5e1;">
            <form action="<?php echo $baseUrl; ?>/financeiro/recargas-pix/rejeitar" method="POST">
                <?php echo $csrfField; ?>
                <input type="hidden" name="cobranca_id" id="rejeitarCobrancaId" value="">
                <input type="hidden" name="status_retorno" value="<?php echo htmlspecialchars($statusAtualFiltro, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="modal-header py-3 px-4" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <h5 class="modal-title font-weight-bold text-danger" id="modalRejeitarPixLabel" style="font-size: 15px; font-weight: 700;">
                        Não Aprovar Solicitação Pix
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="p-3 rounded border bg-light mb-3" style="font-size: 12.5px;">
                        <div><strong>Família:</strong> <span id="rejeitarResumoResponsavel">&mdash;</span></div>
                        <div class="mt-1"><strong>Protocolo:</strong> <code class="code-tag font-tabular" id="rejeitarResumoTxid">&mdash;</code> &bull; <span class="font-tabular fw-bold" id="rejeitarResumoValor">R$ 0,00</span></div>
                    </div>

                    <div class="mb-2">
                        <span class="text-microcopy text-uppercase font-weight-bold text-secondary d-block mb-1">Atalhos de motivo:</span>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-enterprise btn-secondary btn-xs" onclick="preencherMotivoRejeicao('Valor não localizado no extrato bancário até o momento.')">Não caiu no extrato</button>
                            <button type="button" class="btn btn-enterprise btn-secondary btn-xs" onclick="preencherMotivoRejeicao('Comprovante ilegível ou incompleto; por favor, reenvie.')">Comprovante ilegível</button>
                            <button type="button" class="btn btn-enterprise btn-secondary btn-xs" onclick="preencherMotivoRejeicao('Comprovante refere-se a outra conta/chave diferente da escola.')">Conta incorreta</button>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="rejeitarMotivo" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary mb-1">
                            Motivo da não aprovação (será exibido ao responsável) *
                        </label>
                        <textarea name="motivo_rejeicao" id="rejeitarMotivo" class="form-control form-control-sm" rows="3" minlength="5" maxlength="255" required placeholder="Descreva claramente o motivo..."></textarea>
                    </div>
                </div>

                <div class="modal-footer py-2 px-4" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-enterprise btn-secondary btn-sm" data-bs-dismiss="modal">Voltar</button>
                    <button type="submit" class="btn btn-enterprise btn-danger btn-sm">Confirmar Rejeição</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3: Visualização Rápida de Comprovante Privado -->
<div class="modal fade" id="modalComprovantePix" tabindex="-1" aria-labelledby="modalComprovantePixLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 8px; border: 1px solid #cbd5e1;">
            <div class="modal-header py-3 px-4" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                <div>
                    <h5 class="modal-title font-weight-bold" id="modalComprovantePixLabel" style="font-size: 15px; font-weight: 700; color: #0f172a;">
                        Comprovante de Transferência Pix
                    </h5>
                    <div class="text-muted font-tabular" id="compModalSubtitulo" style="font-size: 11px;">&mdash;</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body p-3 text-center bg-light" style="min-height: 260px;">
                <img id="compPreviewImg" src="" alt="Comprovante Pix" class="img-fluid rounded border bg-white d-none" style="max-height: 70vh;">
                <iframe id="compPreviewPdf" src="" title="Comprovante Pix PDF" class="w-100 rounded border bg-white d-none" style="height: 70vh;"></iframe>
            </div>

            <div class="modal-footer py-2 px-4 d-flex justify-content-between" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <a id="compLinkNovaAba" href="#" target="_blank" rel="noopener" class="btn btn-enterprise btn-secondary btn-sm">
                    Abrir em nova aba
                </a>
                <button type="button" class="btn btn-enterprise btn-primary btn-sm" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<script>
function abrirModalAprovarPix(btn) {
    const id = btn.dataset.id || '';
    const txid = btn.dataset.txid || '';
    const responsavel = btn.dataset.responsavel || '';
    const valor = btn.dataset.valor || '0,00';

    document.getElementById('aprovarCobrancaId').value = id;
    document.getElementById('aprovarResumoResponsavel').textContent = responsavel;
    document.getElementById('aprovarResumoTxid').textContent = txid;
    document.getElementById('aprovarResumoValor').textContent = 'R$ ' + valor;
    document.getElementById('aprovarValorConfirmado').value = valor;
    document.getElementById('aprovarObservacao').value = '';
    document.getElementById('aprovarConfirmouExtrato').checked = false;

    const modalEl = document.getElementById('modalAprovarPix');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function abrirModalRejeitarPix(btn) {
    const id = btn.dataset.id || '';
    const txid = btn.dataset.txid || '';
    const responsavel = btn.dataset.responsavel || '';
    const valor = btn.dataset.valor || '0,00';

    document.getElementById('rejeitarCobrancaId').value = id;
    document.getElementById('rejeitarResumoResponsavel').textContent = responsavel;
    document.getElementById('rejeitarResumoTxid').textContent = txid;
    document.getElementById('rejeitarResumoValor').textContent = 'R$ ' + valor;
    document.getElementById('rejeitarMotivo').value = '';

    const modalEl = document.getElementById('modalRejeitarPix');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function preencherMotivoRejeicao(texto) {
    const campo = document.getElementById('rejeitarMotivo');
    if (campo) {
        campo.value = texto;
        campo.focus();
    }
}

function abrirModalComprovantePix(btn) {
    const id = btn.dataset.id || '';
    const txid = btn.dataset.txid || '';
    const mime = (btn.dataset.mime || '').toLowerCase();
    const nome = btn.dataset.nome || 'comprovante';

    const url = '<?php echo $baseUrl; ?>/financeiro/recargas-pix/comprovante/' + encodeURIComponent(id);
    const imgEl = document.getElementById('compPreviewImg');
    const pdfEl = document.getElementById('compPreviewPdf');
    const linkEl = document.getElementById('compLinkNovaAba');
    const subEl = document.getElementById('compModalSubtitulo');

    if (subEl) subEl.textContent = txid + ' • ' + nome;
    if (linkEl) linkEl.href = url;

    if (mime === 'application/pdf') {
        imgEl.classList.add('d-none');
        imgEl.src = '';
        pdfEl.src = url;
        pdfEl.classList.remove('d-none');
    } else {
        pdfEl.classList.add('d-none');
        pdfEl.src = '';
        imgEl.src = url;
        imgEl.classList.remove('d-none');
    }

    const modalEl = document.getElementById('modalComprovantePix');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}
</script>
