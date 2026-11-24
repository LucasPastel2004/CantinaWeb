<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Gestão de Fornecedores Parceiros
 * 
 * Conforme docs/FSD.md, docs/DESIGN.md e skill design-taste-frontend
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$fornecedores = $fornecedores ?? [];
$produtosCatalogo = $produtosCatalogo ?? [];
$todosFornecedores = $todosFornecedoresAtivos ?? \App\Models\Fornecedor::listarTodos('1', '');
$catalogoPorId = [];
foreach ($produtosCatalogo as $prodCat) {
    $cid = (int)($prodCat['id'] ?? 0);
    if ($cid > 0) {
        $catalogoPorId[$cid] = [
            'id'             => $cid,
            'codigo_interno' => (string)($prodCat['codigo_interno'] ?? ''),
            'descricao'      => (string)($prodCat['descricao'] ?? ''),
            'categoria_nome' => (string)($prodCat['categoria_nome'] ?? 'Geral'),
        ];
    }
}
$mapaProdutosPorFornecedorRecibo = [];
foreach ($todosFornecedores as $fornItem) {
    $fid = (int)($fornItem['id'] ?? 0);
    if ($fid <= 0) {
        continue;
    }
    if (!empty($fornItem['produtos_vinculados']) && is_array($fornItem['produtos_vinculados'])) {
        $mapaProdutosPorFornecedorRecibo[(string)$fid] = array_values($fornItem['produtos_vinculados']);
    } elseif (!empty($fornItem['produtos_ids']) && is_array($fornItem['produtos_ids']) && !empty($catalogoPorId)) {
        $itens = [];
        foreach ($fornItem['produtos_ids'] as $pid) {
            $pidInt = (int)$pid;
            if (isset($catalogoPorId[$pidInt])) {
                $itens[] = $catalogoPorId[$pidInt];
            }
        }
        $mapaProdutosPorFornecedorRecibo[(string)$fid] = $itens;
    } else {
        $mapaProdutosPorFornecedorRecibo[(string)$fid] = [];
    }
}
$busca = $busca ?? '';
$status = $status ?? '';
$jaFiltrado = $jaFiltrado ?? false;
$totalRegistros = $totalRegistros ?? count($fornecedores);
$totalAtivos = $totalAtivos ?? 0;
$totalGeral = $totalGeral ?? $totalRegistros;
$totalPaginas = $totalPaginas ?? 1;
$paginaAtual = $paginaAtual ?? 1;
$csrfField = $csrf_field ?? '';
$csrfToken = $csrf_token ?? '';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h5 font-weight-bold text-dark mb-1">Fornecedores Parceiros</h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-enterprise btn-secondary" onclick="abrirModalHistoricoRecibos()" title="Consultar recibos emitidos para fornecedores">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" class="me-1"><path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/><path d="M4.5 12.5A.5.5 0 0 1 5 12h6a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5zm0-2A.5.5 0 0 1 5 10h6a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5zm0-2A.5.5 0 0 1 5 8h6a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5z"/></svg>
            Recibos Emitidos
        </button>
        <button type="button" class="btn btn-enterprise btn-secondary" onclick="abrirModalRecibo(0, '')" title="Emitir recibo de pagamento avulso">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" class="me-1"><path d="M1.5 1.5A.5.5 0 0 1 2 1h12a.5.5 0 0 1 .5.5v13a.5.5 0 0 1-.5.5H2a.5.5 0 0 1-.5-.5v-13zM2 2v12h12V2H2z"/><path d="M4 4.5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 0 1h-4a.5.5 0 0 1-.5-.5z"/></svg>
            + Emitir Recibo
        </button>
        <button type="button" class="btn btn-enterprise btn-primary" onclick="abrirModalFornecedor()">
            + Novo Fornecedor
        </button>
    </div>
</div>

<div id="feedbackReciboFornecedor"></div>

<!-- Faixa de Métricas Rápidas (Stat-Strip) -->
<div class="stat-strip mb-4">
    <div class="stat-strip-item">
        <span class="stat-strip-label">Total Cadastrado</span>
        <span class="stat-strip-value font-tabular"><?php echo number_format($totalGeral, 0, ',', '.'); ?></span>
    </div>
    <div class="stat-strip-item">
        <span class="stat-strip-label">Fornecedores Ativos</span>
        <span class="stat-strip-value font-tabular text-success"><?php echo number_format($totalAtivos, 0, ',', '.'); ?></span>
    </div>
    <div class="stat-strip-item" style="border-right: none;">
        <span class="stat-strip-label">Fornecedores Inativos</span>
        <span class="stat-strip-value font-tabular text-secondary"><?php echo number_format(max(0, $totalGeral - $totalAtivos), 0, ',', '.'); ?></span>
    </div>
</div>

<!-- Barra de Filtros e Busca -->
<div class="card-enterprise mb-4">
    <div class="card-enterprise-body p-3">
        <form action="<?php echo $baseUrl; ?>/admin/fornecedores" method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="filtrar" value="1">
            <div class="col-12 col-md-5">
                <label for="busca" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em;">Buscar Fornecedor</label>
                <div class="search-input-wrapper">
                    <span class="search-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </span>
                    <input type="text" class="form-control form-control-sm" style="padding-left: 46px !important;" id="busca" name="busca" value="<?php echo htmlspecialchars($busca, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label for="status" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em;">Situação</label>
                <select class="form-select form-select-sm" id="status" name="status" style="border-color: #cbd5e1;">
                    <option value="">Todas as situações</option>
                    <option value="1" <?php echo ($status === '1') ? 'selected' : ''; ?>>Apenas Ativos</option>
                    <option value="0" <?php echo ($status === '0') ? 'selected' : ''; ?>>Apenas Inativos</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-enterprise btn-primary btn-sm flex-grow-1">
                    Filtrar
                </button>
                <?php if (!empty($jaFiltrado)): ?>
                    <a href="<?php echo $baseUrl; ?>/admin/fornecedores" class="btn btn-enterprise btn-secondary btn-sm" title="Limpar Filtros e Ocultar Lista">
                        Limpar
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Listagem Principal de Fornecedores -->
<div class="card-enterprise mb-4">
    <div class="card-enterprise-header">
        <div class="d-flex align-items-center gap-2">
            <span>Relação de Fornecedores</span>
            <?php if (!empty($jaFiltrado)): ?>
                <span class="badge-count"><?php echo $totalRegistros; ?> <?php echo $totalRegistros === 1 ? 'registro' : 'registros'; ?></span>
            <?php endif; ?>
        </div>
        <div class="text-secondary font-microcopy d-none d-sm-block">
            <?php if (!empty($jaFiltrado)): ?>
                Sincronizado com abastecimento e controle de estoque
            <?php else: ?>
                Aguardando filtragem para exibição
            <?php endif; ?>
        </div>
    </div>
    <div class="card-enterprise-body p-0">
        <?php if (empty($jaFiltrado)): ?>
            <?php 
            $emptyMessage = 'Não há nada para mostrar aqui';
            $emptyDescription = 'Utilize os filtros acima e clique em "Filtrar" para pesquisar fornecedores específicos ou clique em "Filtrar" para carregar a lista geral com todos os itens.';
            require __DIR__ . '/../partials/empty_state.php'; 
            ?>
        <?php elseif (empty($fornecedores)): ?>
            <?php 
            $emptyMessage = 'Nenhum fornecedor encontrado';
            $emptyDescription = 'Nenhum resultado corresponde aos critérios de pesquisa informados.';
            require __DIR__ . '/../partials/empty_state.php'; 
            ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table-enterprise mb-0">
                    <thead>
                        <tr>
                            <th class="cell-center" style="width: 60px;">ID</th>
                            <th class="cell-left">Fornecedor / Razão Social</th>
                            <th class="cell-left" style="width: 160px;">CNPJ / CPF</th>
                            <th class="cell-left" style="width: 170px;">Telefone / WhatsApp</th>
                            <th class="cell-left" style="width: 180px;">Contato Responsável</th>
                            <th class="cell-center" style="width: 100px;">Status</th>
                            <th class="cell-right" style="width: 120px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fornecedores as $f): ?>
                            <tr>
                                <td class="cell-center">
                                    <span class="text-secondary font-tabular" style="font-size: 11px;">#<?php echo (int)$f['id']; ?></span>
                                </td>
                                <td class="cell-left">
                                    <div class="font-weight-semibold text-dark" style="font-size: 13px;">
                                        <?php echo htmlspecialchars($f['nome_fantasia'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <?php if (!empty($f['razao_social']) && $f['razao_social'] !== $f['nome_fantasia']): ?>
                                        <div class="text-secondary text-microcopy" style="font-size: 11px;">
                                            <?php echo htmlspecialchars($f['razao_social'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($f['email'])): ?>
                                        <div class="text-muted" style="font-size: 11px;">
                                            <span style="font-size: 10px;">✉</span> <?php echo htmlspecialchars($f['email'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php $totalProdsVinc = (int)($f['total_produtos'] ?? 0); ?>
                                    <?php if ($totalProdsVinc > 0): ?>
                                        <div class="text-secondary font-tabular mt-1" style="font-size: 11px;">
                                            <?php echo $totalProdsVinc; ?> <?php echo $totalProdsVinc === 1 ? 'produto vinculado' : 'produtos vinculados'; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-muted mt-1" style="font-size: 11px;">Nenhum produto vinculado</div>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-left">
                                    <?php if (!empty($f['cnpj_cpf'])): ?>
                                        <code class="code-tag font-tabular"><?php echo htmlspecialchars($f['cnpj_cpf'], ENT_QUOTES, 'UTF-8'); ?></code>
                                    <?php else: ?>
                                        <span class="text-muted font-microcopy">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-left">
                                    <?php if (!empty($f['telefone'])): ?>
                                        <span class="text-dark font-tabular font-weight-medium" style="font-size: 12px;">
                                            <?php echo htmlspecialchars($f['telefone'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted font-microcopy">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-left">
                                    <?php if (!empty($f['contato_responsavel'])): ?>
                                        <span class="text-secondary" style="font-size: 12px;">
                                            <?php echo htmlspecialchars($f['contato_responsavel'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted font-microcopy">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-center">
                                    <?php if (!empty($f['ativo'])): ?>
                                        <span class="status-indicator status-active" title="Fornecedor ativo">
                                            <span class="status-bullet"></span>
                                            Ativo
                                        </span>
                                    <?php else: ?>
                                        <span class="status-indicator status-inactive" title="Fornecedor inativo">
                                            <span class="status-bullet"></span>
                                            Inativo
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-right">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button" 
                                                class="btn-action text-primary" 
                                                title="Emitir Recibo de Pagamento" 
                                                onclick="abrirModalRecibo(<?php echo (int)$f['id']; ?>, '<?php echo addslashes(htmlspecialchars($f['nome_fantasia'], ENT_QUOTES, 'UTF-8')); ?>')">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                                <polyline points="10 9 9 9 8 9"></polyline>
                                            </svg>
                                        </button>
                                        <button type="button" 
                                                class="btn-action" 
                                                title="Editar fornecedor" 
                                                onclick='editarFornecedor(<?php echo json_encode($f, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                        </button>
                                        <form action="<?php echo $baseUrl; ?>/admin/fornecedores/excluir" 
                                              method="POST" 
                                              class="d-inline m-0" 
                                              data-confirm="Deseja realmente remover o fornecedor [<?php echo htmlspecialchars($f['nome_fantasia'], ENT_QUOTES, 'UTF-8'); ?>]? O histórico de movimentações anteriores permanecerá preservado para auditoria contábil."
                                              data-confirm-title="Remover Fornecedor"
                                              data-confirm-type="danger"
                                              data-confirm-btn="Sim, Remover">
                                            <?php echo $csrfField; ?>
                                            <input type="hidden" name="id" value="<?php echo (int)$f['id']; ?>">
                                            <button type="submit" class="btn-action text-danger" title="Excluir fornecedor">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginação -->
            <?php if ($totalPaginas > 1): ?>
                <div class="card-enterprise-footer d-flex justify-content-between align-items-center py-2 px-3 border-top">
                    <span class="text-secondary font-microcopy">
                        Página <strong><?php echo $paginaAtual; ?></strong> de <strong><?php echo $totalPaginas; ?></strong> 
                        (<?php echo $totalRegistros; ?> fornecedores)
                    </span>
                    <nav aria-label="Navegação da paginação">
                        <ul class="pagination pagination-sm mb-0">
                            <?php if ($paginaAtual > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $baseUrl; ?>/admin/fornecedores?filtrar=1&pagina=<?php echo ($paginaAtual - 1); ?>&busca=<?php echo urlencode($busca); ?>&status=<?php echo urlencode($status); ?>">Anterior</a>
                                </li>
                            <?php endif; ?>
                            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                                <li class="page-item <?php echo ($p === $paginaAtual) ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo $baseUrl; ?>/admin/fornecedores?filtrar=1&pagina=<?php echo $p; ?>&busca=<?php echo urlencode($busca); ?>&status=<?php echo urlencode($status); ?>"><?php echo $p; ?></a>
                                </li>
                            <?php endfor; ?>
                            <?php if ($paginaAtual < $totalPaginas): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo $baseUrl; ?>/admin/fornecedores?filtrar=1&pagina=<?php echo ($paginaAtual + 1); ?>&busca=<?php echo urlencode($busca); ?>&status=<?php echo urlencode($status); ?>">Próxima</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de Cadastro e Edição de Fornecedor -->
<div class="modal fade" id="modalFornecedor" tabindex="-1" aria-labelledby="modalFornecedorLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.2);">
            <form action="<?php echo $baseUrl; ?>/admin/fornecedores/salvar" method="POST" id="formFornecedor" class="m-0">
                <?php echo $csrfField; ?>
                <input type="hidden" name="id" id="forn_id" value="0">
                <input type="hidden" name="sincronizar_produtos" value="1">

                <div class="modal-header card-enterprise-header py-3 px-4">
                    <div class="d-flex align-items-center gap-2 text-dark">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                        </svg>
                        <h5 class="modal-title font-weight-bold text-dark mb-0" id="modalFornecedorLabel" style="font-size: 14px; letter-spacing: 0.02em;">
                            Novo Fornecedor Parceiro
                        </h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body p-4 bg-white">
                    <div class="row g-3">
                        <div class="col-12 col-md-7">
                            <label for="forn_nome_fantasia" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Nome Fantasia / Identificação Comercial <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control form-control-sm" id="forn_nome_fantasia" name="nome_fantasia" 
                                   required maxlength="150">
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="forn_ativo" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Situação Operacional
                            </label>
                            <select class="form-select form-select-sm" id="forn_ativo" name="ativo">
                                <option value="1">Ativo (Permite compras e entradas no estoque)</option>
                                <option value="0">Inativo (Bloqueado para novas entradas)</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-7">
                            <label for="forn_razao_social" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Razão Social Oficial
                            </label>
                            <input type="text" class="form-control form-control-sm" id="forn_razao_social" name="razao_social" 
                                   maxlength="200">
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="forn_cnpj_cpf" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                CNPJ ou CPF
                            </label>
                            <input type="text" class="form-control form-control-sm font-tabular" id="forn_cnpj_cpf" name="cnpj_cpf" 
                                   maxlength="20">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="forn_telefone" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Telefone / WhatsApp
                            </label>
                            <input type="text" class="form-control form-control-sm font-tabular" id="forn_telefone" name="telefone" 
                                   maxlength="30">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="forn_contato" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Contato / Vendedor
                            </label>
                            <input type="text" class="form-control form-control-sm" id="forn_contato" name="contato_responsavel" 
                                   maxlength="100">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="forn_email" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                E-mail Comercial
                            </label>
                            <input type="email" class="form-control form-control-sm" id="forn_email" name="email" 
                                   maxlength="100">
                        </div>

                        <div class="col-12">
                            <label for="forn_endereco" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Endereço / Localização
                            </label>
                            <input type="text" class="form-control form-control-sm" id="forn_endereco" name="endereco" 
                                   maxlength="255">
                        </div>

                        <div class="col-12">
                            <label for="forn_observacoes" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Observações Internas & Condições Comerciais
                            </label>
                            <textarea class="form-control form-control-sm" id="forn_observacoes" name="observacoes" rows="2"></textarea>
                        </div>

                        <!-- Produtos Fornecidos pelo Parceiro -->
                        <div class="col-12 border-top pt-3 mt-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <label for="buscaProdutoFornecedor" class="form-label font-weight-semibold text-secondary mb-0" style="font-size: 11px; text-transform: uppercase;">
                                        Produtos Fornecidos
                                    </label>
                                    <span id="contadorProdutosFornecedor" class="text-secondary font-tabular" style="font-size: 11px;">0 selecionado(s)</span>
                                </div>
                                <?php if (!empty($produtosCatalogo)): ?>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-enterprise btn-secondary btn-sm py-0 px-2" style="font-size: 11px; height: 24px;" onclick="selecionarVisiveisModalFornecedor()">
                                            Selecionar visíveis
                                        </button>
                                        <button type="button" class="btn btn-enterprise btn-secondary btn-sm py-0 px-2" style="font-size: 11px; height: 24px;" onclick="limparSelecaoModalFornecedor()">
                                            Limpar seleção
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($produtosCatalogo)): ?>
                                <div class="mb-2">
                                    <label for="buscaProdutoFornecedor" class="visually-hidden">Filtrar produtos por código, nome ou categoria</label>
                                    <input type="text"
                                           id="buscaProdutoFornecedor"
                                           class="form-control form-control-sm"
                                           oninput="filtrarProdutosModalFornecedor()"
                                           aria-label="Filtrar produtos por código, nome ou categoria">
                                    <div class="form-text" style="font-size: 11px;">Filtre por código, descrição ou categoria para marcar os itens fornecidos por este parceiro.</div>
                                </div>

                                <div id="listaProdutosModalFornecedor" class="border rounded p-2" style="max-height: 210px; overflow-y: auto; background-color: #f8fafc;">
                                    <div class="row g-1.5">
                                        <?php foreach ($produtosCatalogo as $prodItem): ?>
                                            <?php
                                            $pidItem = (int)$prodItem['id'];
                                            $codItem = (string)($prodItem['codigo_interno'] ?? '');
                                            $descItem = (string)($prodItem['descricao'] ?? '');
                                            $catItem = (string)($prodItem['categoria_nome'] ?? 'Geral');
                                            $buscaStr = mb_strtolower(trim($codItem . ' ' . $descItem . ' ' . $catItem), 'UTF-8');
                                            ?>
                                            <div class="col-12 col-md-6 item-produto-forn" data-busca="<?php echo htmlspecialchars($buscaStr, ENT_QUOTES, 'UTF-8'); ?>">
                                                <div class="form-check bg-white border rounded px-2 py-1.5 m-0 d-flex align-items-center gap-2" style="border-color: #e2e8f0 !important;">
                                                    <input class="form-check-input check-produto-forn m-0 flex-shrink-0"
                                                           type="checkbox"
                                                           name="produtos[]"
                                                           value="<?php echo $pidItem; ?>"
                                                           id="forn_prod_item_<?php echo $pidItem; ?>"
                                                           onchange="atualizarContadorProdutosFornecedor()">
                                                    <label class="form-check-label w-100 d-flex flex-column" for="forn_prod_item_<?php echo $pidItem; ?>" style="cursor: pointer; line-height: 1.25;">
                                                        <span class="text-slate-900 fw-semibold" style="font-size: 12px;">
                                                            <?php echo htmlspecialchars($descItem, ENT_QUOTES, 'UTF-8'); ?>
                                                        </span>
                                                        <span class="text-muted" style="font-size: 10.5px;">
                                                            <code class="code-tag font-tabular" style="font-size: 10px; padding: 0 4px;"><?php echo htmlspecialchars($codItem, ENT_QUOTES, 'UTF-8'); ?></code>
                                                            · <?php echo htmlspecialchars($catItem, ENT_QUOTES, 'UTF-8'); ?>
                                                        </span>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="border rounded p-3 text-center text-muted small" style="background-color: #f8fafc;">
                                    Nenhum produto cadastrado no cardápio.
                                    <a href="<?php echo $baseUrl; ?>/admin/produtos" class="text-primary fw-semibold ms-1">Cadastrar produtos</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between align-items-center">
                    <span class="text-muted font-microcopy">Os dados atualizados refletirão imediatamente na entrada de mercadorias.</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-enterprise btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-enterprise btn-primary btn-sm px-3" id="btnSalvarFornecedor">Salvar Fornecedor</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- MODAL: EMISSÃO DE RECIBO DE PAGAMENTO A FORNECEDOR -->
<div class="modal fade" id="modalReciboFornecedor" tabindex="-1" aria-labelledby="modalReciboLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content card-enterprise border-0 shadow-lg" style="border-radius: 8px;">
            <div class="modal-header py-3 px-4 bg-light border-bottom">
                <div>
                    <h5 class="modal-title font-weight-bold text-dark mb-0" id="modalReciboLabel" style="font-size: 15px;">
                        Emitir Recibo de Pagamento a Fornecedor
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <form action="<?php echo $baseUrl; ?>/admin/fornecedores/recibo/salvar" method="POST" id="formReciboFornecedor">
                <?php echo $csrfField; ?>
                <input type="hidden" name="origem_modal_produtos" value="1">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-7">
                            <label for="recibo_fornecedor_id" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Fornecedor Favorecido <span class="text-danger">*</span>
                            </label>
                            <select class="form-select form-select-sm" id="recibo_fornecedor_id" name="fornecedor_id" required onchange="renderizarProdutosReciboFornecedor()">
                                <option value="">Selecione o Fornecedor...</option>
                                <?php foreach ($todosFornecedores as $forn): ?>
                                    <option value="<?php echo (int)$forn['id']; ?>">
                                        <?php echo htmlspecialchars($forn['nome_fantasia'], ENT_QUOTES, 'UTF-8'); ?>
                                        <?php if (!empty($forn['cnpj_cpf'])): ?> (<?php echo htmlspecialchars($forn['cnpj_cpf'], ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-5">
                            <label for="recibo_data" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Data do Pagamento <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control form-control-sm font-tabular" id="recibo_data" name="data_pagamento" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="recibo_valor" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Valor do Pagamento (R$) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-secondary font-tabular">R$</span>
                                <input type="text" class="form-control form-control-sm font-tabular fw-bold" id="recibo_valor" name="valor" required data-mask-moeda="true" style="font-size: 15px;">
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="recibo_forma" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Forma de Liquidação <span class="text-danger">*</span>
                            </label>
                            <select class="form-select form-select-sm" id="recibo_forma" name="forma_pagamento" required>
                                <option value="pix">Transferência Instantânea Pix</option>
                                <option value="dinheiro">Dinheiro em Espécie (Caixa / Gaveta)</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <label class="form-label font-weight-semibold text-secondary mb-0" style="font-size: 11px; text-transform: uppercase;">
                                        Produtos do Pedido / Referência do Pagamento <span class="text-danger">*</span>
                                    </label>
                                    <span id="contadorProdutosRecibo" class="text-secondary font-tabular" style="font-size: 11px;"></span>
                                </div>
                                <div id="acoesLoteProdutosRecibo" class="d-none d-flex gap-1">
                                    <button type="button" class="btn btn-enterprise btn-secondary btn-sm py-0 px-2" style="font-size: 11px; height: 24px;" onclick="selecionarTodosProdutosRecibo()">
                                        Selecionar todos
                                    </button>
                                    <button type="button" class="btn btn-enterprise btn-secondary btn-sm py-0 px-2" style="font-size: 11px; height: 24px;" onclick="limparSelecaoProdutosRecibo()">
                                        Limpar seleção
                                    </button>
                                </div>
                            </div>

                            <div id="wrapBuscaProdutosRecibo" class="mb-2 d-none">
                                <label for="buscaProdutosRecibo" class="visually-hidden">Filtrar produtos vinculados ao fornecedor</label>
                                <input type="text"
                                       id="buscaProdutosRecibo"
                                       class="form-control form-control-sm"
                                       oninput="filtrarProdutosRecibo()"
                                       aria-label="Filtrar produtos vinculados ao fornecedor">
                                <div class="form-text" style="font-size: 11px;">Filtre por código, descrição ou categoria para localizar rapidamente os itens do pedido.</div>
                            </div>

                            <div id="listaProdutosReciboFornecedor" class="border rounded p-2" style="max-height: 210px; overflow-y: auto; background-color: #f8fafc;">
                                <div class="text-muted text-center py-3" style="font-size: 12px;">
                                    Selecione um fornecedor acima para exibir os produtos vinculados.
                                </div>
                            </div>

                            <div id="wrapDescricaoFallbackRecibo" class="mt-2 d-none">
                                <label for="recibo_descricao_fallback" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                    Referência do Pagamento (Fornecedor sem produtos vinculados)
                                </label>
                                <input type="text" class="form-control form-control-sm" id="recibo_descricao_fallback" name="descricao" maxlength="200" disabled>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="recibo_observacoes" class="form-label font-weight-semibold text-secondary" style="font-size: 11px; text-transform: uppercase;">
                                Observações / Número da NF (Opcional)
                            </label>
                            <textarea class="form-control form-control-sm" id="recibo_observacoes" name="observacoes" rows="2"></textarea>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-check-sm">
                                <input class="form-check-input" type="checkbox" name="imprimir_direto" value="1" id="recibo_imprimir_direto" checked>
                                <label class="form-check-label text-secondary font-weight-medium" for="recibo_imprimir_direto" style="font-size: 12px;">
                                    Abrir espelho oficial A4 para impressão / salvar PDF em nova aba imediatamente após salvar
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between align-items-center">
                    <span class="text-muted font-microcopy">Este pagamento alimentará automaticamente a coluna de Débito no Livro Caixa Diário.</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-enterprise btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-enterprise btn-primary btn-sm px-3" id="btnSalvarEmitirRecibo">Salvar e Emitir Recibo</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: HISTÓRICO DE RECIBOS EMITIDOS -->
<div class="modal fade" id="modalHistoricoRecibos" tabindex="-1" aria-labelledby="modalHistoricoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content card-enterprise border-0 shadow-lg" style="border-radius: 8px;">
            <div class="modal-header py-3 px-4 bg-light border-bottom">
                <div>
                    <h5 class="modal-title font-weight-bold text-dark mb-0" id="modalHistoricoLabel" style="font-size: 15px;">
                        Histórico de Recibos Emitidos para Fornecedores
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body p-0">
                <div class="table-responsive" style="max-height: 480px;">
                    <table class="table-enterprise mb-0">
                        <thead class="sticky-top bg-light">
                            <tr>
                                <th class="cell-center" style="width: 130px;">Nº Recibo</th>
                                <th class="cell-center" style="width: 95px;">Data</th>
                                <th class="cell-left">Fornecedor Favorecido</th>
                                <th class="cell-left">Descrição / Referência</th>
                                <th class="cell-center" style="width: 100px;">Forma</th>
                                <th class="cell-right" style="width: 120px;">Valor</th>
                                <th class="cell-center" style="width: 80px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaHistoricoRecibosBody">
                            <tr>
                                <td colspan="7" class="text-center py-4 text-secondary">Carregando recibos emitidos...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between align-items-center">
                <span class="text-muted font-microcopy">Todos os recibos ativos estão sincronizados com os lançamentos de débitos do Livro Caixa.</span>
                <button type="button" class="btn btn-enterprise btn-secondary btn-sm" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<script>
function atualizarContadorProdutosFornecedor() {
    var totalMarcados = document.querySelectorAll('.check-produto-forn:checked').length;
    var el = document.getElementById('contadorProdutosFornecedor');
    if (el) {
        el.textContent = totalMarcados + (totalMarcados === 1 ? ' selecionado' : ' selecionados');
    }
}

function filtrarProdutosModalFornecedor() {
    var input = document.getElementById('buscaProdutoFornecedor');
    var termo = input ? (input.value || '').trim().toLowerCase() : '';
    document.querySelectorAll('.item-produto-forn').forEach(function(item) {
        var texto = item.getAttribute('data-busca') || '';
        item.style.display = (termo === '' || texto.indexOf(termo) !== -1) ? '' : 'none';
    });
}

function selecionarVisiveisModalFornecedor() {
    document.querySelectorAll('.item-produto-forn').forEach(function(item) {
        if (item.style.display !== 'none') {
            var cb = item.querySelector('.check-produto-forn');
            if (cb) cb.checked = true;
        }
    });
    atualizarContadorProdutosFornecedor();
}

function limparSelecaoModalFornecedor() {
    document.querySelectorAll('.check-produto-forn').forEach(function(cb) {
        cb.checked = false;
    });
    atualizarContadorProdutosFornecedor();
}

function abrirModalFornecedor() {
    document.getElementById('forn_id').value = '0';
    document.getElementById('forn_nome_fantasia').value = '';
    document.getElementById('forn_razao_social').value = '';
    document.getElementById('forn_cnpj_cpf').value = '';
    document.getElementById('forn_telefone').value = '';
    document.getElementById('forn_email').value = '';
    document.getElementById('forn_contato').value = '';
    document.getElementById('forn_endereco').value = '';
    document.getElementById('forn_observacoes').value = '';
    document.getElementById('forn_ativo').value = '1';

    var buscaModal = document.getElementById('buscaProdutoFornecedor');
    if (buscaModal) buscaModal.value = '';
    filtrarProdutosModalFornecedor();
    document.querySelectorAll('.check-produto-forn').forEach(function(cb) {
        cb.checked = false;
    });
    atualizarContadorProdutosFornecedor();

    document.getElementById('modalFornecedorLabel').innerText = 'Novo Fornecedor Parceiro';
    document.getElementById('btnSalvarFornecedor').innerText = 'Cadastrar Fornecedor';

    var modalEl = document.getElementById('modalFornecedor');
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
    setTimeout(function() {
        var input = document.getElementById('forn_nome_fantasia');
        if (input) input.focus();
    }, 180);
}

function editarFornecedor(f) {
    document.getElementById('forn_id').value = f.id;
    document.getElementById('forn_nome_fantasia').value = f.nome_fantasia || '';
    document.getElementById('forn_razao_social').value = f.razao_social || '';
    document.getElementById('forn_cnpj_cpf').value = f.cnpj_cpf || '';
    document.getElementById('forn_telefone').value = f.telefone || '';
    document.getElementById('forn_email').value = f.email || '';
    document.getElementById('forn_contato').value = f.contato_responsavel || '';
    document.getElementById('forn_endereco').value = f.endereco || '';
    document.getElementById('forn_observacoes').value = f.observacoes || '';
    document.getElementById('forn_ativo').value = (f.ativo == 1) ? '1' : '0';

    var buscaModal = document.getElementById('buscaProdutoFornecedor');
    if (buscaModal) buscaModal.value = '';
    filtrarProdutosModalFornecedor();

    var idsProdutos = [];
    if (Array.isArray(f.produtos_ids)) {
        idsProdutos = f.produtos_ids.map(function(item) { return parseInt(item, 10); });
    } else if (typeof f.produtos_ids_csv === 'string' && f.produtos_ids_csv !== '') {
        idsProdutos = f.produtos_ids_csv.split(',').map(function(item) { return parseInt(item, 10); });
    }
    document.querySelectorAll('.check-produto-forn').forEach(function(cb) {
        cb.checked = idsProdutos.indexOf(parseInt(cb.value, 10)) !== -1;
    });
    atualizarContadorProdutosFornecedor();

    document.getElementById('modalFornecedorLabel').innerText = 'Editar Fornecedor: ' + (f.nome_fantasia || 'Parceiro');
    document.getElementById('btnSalvarFornecedor').innerText = 'Salvar Alterações';

    var modalEl = document.getElementById('modalFornecedor');
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
    setTimeout(function() {
        var input = document.getElementById('forn_nome_fantasia');
        if (input) input.focus();
    }, 180);
}

var mapaProdutosPorFornecedorRecibo = <?php echo json_encode($mapaProdutosPorFornecedorRecibo, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

function escapeHtmlFornecedores(valor) {
    return String(valor || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function parseValorMoedaRecibo(valorStr) {
    var limpo = String(valorStr || '').replace(/[^\d,.-]/g, '');
    if (!limpo) return 0;
    if (limpo.indexOf(',') !== -1) {
        limpo = limpo.replace(/\./g, '').replace(',', '.');
    }
    var num = parseFloat(limpo);
    return isNaN(num) ? 0 : num;
}

function atualizarContadorProdutosRecibo() {
    var el = document.getElementById('contadorProdutosRecibo');
    if (!el) return;
    var checks = document.querySelectorAll('#listaProdutosReciboFornecedor .check-produto-recibo');
    if (checks.length === 0) {
        el.textContent = '';
        return;
    }
    var totalMarcados = document.querySelectorAll('#listaProdutosReciboFornecedor .check-produto-recibo:checked').length;
    el.textContent = totalMarcados + (totalMarcados === 1 ? ' selecionado' : ' selecionados');
}

function filtrarProdutosRecibo() {
    var input = document.getElementById('buscaProdutosRecibo');
    var termo = input ? (input.value || '').trim().toLowerCase() : '';
    document.querySelectorAll('#listaProdutosReciboFornecedor .item-produto-recibo').forEach(function(item) {
        var texto = item.getAttribute('data-busca') || '';
        item.style.display = (termo === '' || texto.indexOf(termo) !== -1) ? '' : 'none';
    });
}

function selecionarTodosProdutosRecibo() {
    document.querySelectorAll('#listaProdutosReciboFornecedor .item-produto-recibo').forEach(function(item) {
        if (item.style.display !== 'none') {
            var cb = item.querySelector('.check-produto-recibo');
            if (cb) cb.checked = true;
        }
    });
    atualizarContadorProdutosRecibo();
}

function limparSelecaoProdutosRecibo() {
    document.querySelectorAll('#listaProdutosReciboFornecedor .check-produto-recibo').forEach(function(cb) {
        cb.checked = false;
    });
    atualizarContadorProdutosRecibo();
}

function renderizarProdutosReciboFornecedor() {
    var select = document.getElementById('recibo_fornecedor_id');
    var listaEl = document.getElementById('listaProdutosReciboFornecedor');
    var acoesLoteEl = document.getElementById('acoesLoteProdutosRecibo');
    var wrapBuscaEl = document.getElementById('wrapBuscaProdutosRecibo');
    var buscaInput = document.getElementById('buscaProdutosRecibo');
    var wrapFallbackEl = document.getElementById('wrapDescricaoFallbackRecibo');
    var fallbackInput = document.getElementById('recibo_descricao_fallback');
    var contadorEl = document.getElementById('contadorProdutosRecibo');

    if (!select || !listaEl) return;

    var fornId = String(select.value || '').trim();
    if (buscaInput) buscaInput.value = '';

    if (fornId === '') {
        if (acoesLoteEl) acoesLoteEl.classList.add('d-none');
        if (wrapBuscaEl) wrapBuscaEl.classList.add('d-none');
        if (wrapFallbackEl) wrapFallbackEl.classList.add('d-none');
        if (fallbackInput) {
            fallbackInput.disabled = true;
            fallbackInput.value = '';
        }
        if (contadorEl) contadorEl.textContent = '';
        listaEl.innerHTML = '<div class="text-muted text-center py-3" style="font-size: 12px;">Selecione um fornecedor acima para exibir os produtos vinculados.</div>';
        return;
    }

    var produtos = mapaProdutosPorFornecedorRecibo[fornId] || [];

    if (produtos.length === 0) {
        if (acoesLoteEl) acoesLoteEl.classList.add('d-none');
        if (wrapBuscaEl) wrapBuscaEl.classList.add('d-none');
        if (contadorEl) contadorEl.textContent = '';
        listaEl.innerHTML = '<div class="text-secondary text-center py-3 px-2" style="font-size: 12px;">Este fornecedor ainda não possui produtos vinculados no cadastro. Edite o fornecedor para vincular seus produtos ou informe a referência manualmente abaixo.</div>';
        if (wrapFallbackEl) wrapFallbackEl.classList.remove('d-none');
        if (fallbackInput) {
            fallbackInput.disabled = false;
            fallbackInput.value = '';
        }
        return;
    }

    if (wrapFallbackEl) wrapFallbackEl.classList.add('d-none');
    if (fallbackInput) {
        fallbackInput.disabled = true;
        fallbackInput.value = '';
    }
    if (acoesLoteEl) acoesLoteEl.classList.remove('d-none');
    if (wrapBuscaEl) {
        if (produtos.length > 6) {
            wrapBuscaEl.classList.remove('d-none');
        } else {
            wrapBuscaEl.classList.add('d-none');
        }
    }

    var autoMarcarUnico = (produtos.length === 1);
    var html = '<div class="row g-1.5">';
    produtos.forEach(function(prod) {
        var pid = parseInt(prod.id, 10) || 0;
        var cod = String(prod.codigo_interno || '');
        var desc = String(prod.descricao || '');
        var cat = String(prod.categoria_nome || 'Geral');
        var buscaStr = (cod + ' ' + desc + ' ' + cat).trim().toLowerCase();

        html += '<div class="col-12 col-md-6 item-produto-recibo" data-busca="' + escapeHtmlFornecedores(buscaStr) + '">' +
            '<div class="form-check bg-white border rounded px-2 py-1.5 m-0 d-flex align-items-center gap-2" style="border-color: #e2e8f0 !important;">' +
                '<input class="form-check-input check-produto-recibo m-0 flex-shrink-0" type="checkbox" name="produtos_ids[]" value="' + pid + '" id="recibo_prod_item_' + pid + '"' + (autoMarcarUnico ? ' checked' : '') + ' onchange="atualizarContadorProdutosRecibo()">' +
                '<label class="form-check-label w-100 d-flex flex-column" for="recibo_prod_item_' + pid + '" style="cursor: pointer; line-height: 1.25;">' +
                    '<span class="text-slate-900 fw-semibold" style="font-size: 12px;">' + escapeHtmlFornecedores(desc) + '</span>' +
                    '<span class="text-muted" style="font-size: 10.5px;">' +
                        '<code class="code-tag font-tabular" style="font-size: 10px; padding: 0 4px;">' + escapeHtmlFornecedores(cod) + '</code>' +
                        ' · ' + escapeHtmlFornecedores(cat) +
                    '</span>' +
                '</label>' +
            '</div>' +
        '</div>';
    });
    html += '</div>';

    listaEl.innerHTML = html;
    atualizarContadorProdutosRecibo();
}

function exibirFeedbackRecibo(mensagem, imprimirUrlOpcional) {
    var container = document.getElementById('feedbackReciboFornecedor');
    if (!container) return;

    var linkExtra = '';
    if (imprimirUrlOpcional) {
        linkExtra = ' <a href="' + escapeHtmlFornecedores(imprimirUrlOpcional) + '" target="_blank" rel="noopener noreferrer" class="btn btn-enterprise btn-secondary btn-sm ms-2">Abrir Recibo (Nova Aba)</a>';
    }

    container.innerHTML =
        '<div class="alert-enterprise alert-enterprise-success mb-3" role="status" aria-live="polite">' +
            '<div class="alert-enterprise-icon" aria-hidden="true">' +
                '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M13.78 4.22a.75.75 0 0 1 0 1.06l-7.25 7.25a.75.75 0 0 1-1.06 0L2.22 9.28a.751.751 0 0 1 .018-1.042.751.751 0 0 1 1.042-.018L6 10.94l6.72-6.72a.75.75 0 0 1 1.06 0Z"/></svg>' +
            '</div>' +
            '<div class="alert-enterprise-body">' +
                '<strong class="alert-enterprise-title">Sucesso:</strong> ' +
                '<span class="alert-enterprise-message">' + escapeHtmlFornecedores(mensagem) + '</span>' +
                linkExtra +
            '</div>' +
            '<button type="button" class="alert-enterprise-close" onclick="if(typeof fecharAlerta === \'function\'){fecharAlerta(this.closest(\'.alert-enterprise\'));}else{this.closest(\'.alert-enterprise\').remove();}" aria-label="Fechar alerta">' +
                '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M3.72 3.72a.75.75 0 0 1 1.06 0L8 6.94l3.22-3.22a.749.749 0 0 1 1.275.326.749.749 0 0 1-.215.734L9.06 8l3.22 3.22a.749.749 0 0 1-.326 1.275.749.749 0 0 1-.734-.215L8 9.06l-3.22 3.22a.751.751 0 0 1-1.042-.018.751.751 0 0 1-.018-1.042L6.94 8 3.72 4.78a.75.75 0 0 1 0-1.06Z"/></svg>' +
            '</button>' +
        '</div>';

    if (!imprimirUrlOpcional) {
        var alertaEl = container.querySelector('.alert-enterprise');
        setTimeout(function() {
            if (alertaEl && alertaEl.parentNode) {
                if (typeof fecharAlerta === 'function') {
                    fecharAlerta(alertaEl);
                } else {
                    alertaEl.remove();
                }
            }
        }, 6000);
    }
}

function abrirModalRecibo(fornecedorId, fornecedorNome) {
    var select = document.getElementById('recibo_fornecedor_id');
    if (select) {
        select.value = (fornecedorId > 0) ? String(fornecedorId) : '';
    }
    document.getElementById('recibo_data').value = '<?php echo date('Y-m-d'); ?>';
    document.getElementById('recibo_valor').value = '';
    document.getElementById('recibo_forma').value = 'pix';
    document.getElementById('recibo_observacoes').value = '';
    var imprimirChk = document.getElementById('recibo_imprimir_direto');
    if (imprimirChk) {
        imprimirChk.checked = true;
    }

    renderizarProdutosReciboFornecedor();

    var titleEl = document.getElementById('modalReciboLabel');
    if (titleEl) {
        titleEl.innerText = fornecedorNome ? 'Emitir Recibo de Pagamento — ' + fornecedorNome : 'Emitir Recibo de Pagamento a Fornecedor';
    }

    var modalEl = document.getElementById('modalReciboFornecedor');
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
    setTimeout(function() {
        var valInput = document.getElementById('recibo_valor');
        if (valInput) valInput.focus();
    }, 180);
}

(function inicializarEnvioReciboFornecedor() {
    var form = document.getElementById('formReciboFornecedor');
    if (!form || form.dataset.ajaxReciboInit === 'true') return;
    form.dataset.ajaxReciboInit = 'true';

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        var select = document.getElementById('recibo_fornecedor_id');
        var valorInput = document.getElementById('recibo_valor');
        var imprimirChk = document.getElementById('recibo_imprimir_direto');
        var btnSubmit = document.getElementById('btnSalvarEmitirRecibo');

        var fornId = select ? String(select.value || '').trim() : '';
        if (fornId === '') {
            if (typeof window.alertaAcao === 'function') {
                window.alertaAcao({
                    titulo: 'Fornecedor obrigatório',
                    mensagem: 'Selecione o fornecedor favorecido para emitir o recibo.',
                    tipo: 'warning'
                });
            }
            return;
        }

        var valorNum = valorInput ? parseValorMoedaRecibo(valorInput.value) : 0;
        if (valorNum <= 0) {
            if (typeof window.alertaAcao === 'function') {
                window.alertaAcao({
                    titulo: 'Valor inválido',
                    mensagem: 'Informe um valor de pagamento maior que zero.',
                    tipo: 'warning'
                });
            }
            return;
        }

        var produtosVinculados = mapaProdutosPorFornecedorRecibo[fornId] || [];
        if (produtosVinculados.length > 0) {
            var marcados = document.querySelectorAll('#listaProdutosReciboFornecedor .check-produto-recibo:checked').length;
            if (marcados === 0) {
                if (typeof window.alertaAcao === 'function') {
                    window.alertaAcao({
                        titulo: 'Selecione os produtos',
                        mensagem: 'Selecione ao menos um produto vinculado ao fornecedor para emitir o recibo.',
                        tipo: 'warning'
                    });
                }
                return;
            }
        }

        var deveImprimirDireto = !!(imprimirChk && imprimirChk.checked);
        var abaImpressao = null;
        if (deveImprimirDireto) {
            abaImpressao = window.open('about:blank', '_blank');
            if (abaImpressao) {
                abaImpressao.document.open();
                abaImpressao.document.write('<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Gerando Recibo...</title></head><body style="font-family:system-ui,-apple-system,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f1f5f9;color:#0f172a;margin:0;"><div style="text-align:center;background:#fff;padding:24px 32px;border-radius:8px;border:1px solid #e2e8f0;"><p style="font-size:15px;font-weight:700;margin:0 0 6px;">Emitindo recibo de pagamento...</p><p style="font-size:13px;color:#475569;margin:0;">Aguarde um instante, o espelho oficial A4 será carregado automaticamente.</p></div></body></html>');
                abaImpressao.document.close();
            }
        }

        var textoOriginalBtn = btnSubmit ? btnSubmit.textContent : 'Salvar e Emitir Recibo';
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Salvando...';
        }

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(form)
        })
        .then(function(res) {
            return res.json().catch(function() { return null; }).then(function(data) {
                return { ok: res.ok, data: data };
            });
        })
        .then(function(resp) {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginalBtn;
            }

            if (!resp.ok || !resp.data || !resp.data.sucesso) {
                if (abaImpressao && !abaImpressao.closed) {
                    abaImpressao.close();
                }
                if (typeof window.alertaAcao === 'function') {
                    window.alertaAcao({
                        titulo: 'Erro ao Emitir Recibo',
                        mensagem: (resp.data && resp.data.mensagem) ? resp.data.mensagem : 'Não foi possível salvar o recibo. Tente novamente.',
                        tipo: 'danger'
                    });
                }
                return;
            }

            var modalEl = document.getElementById('modalReciboFornecedor');
            if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }

            if (resp.data.imprimir_direto && resp.data.imprimir_url) {
                if (abaImpressao && !abaImpressao.closed) {
                    abaImpressao.location.href = resp.data.imprimir_url;
                    abaImpressao.focus();
                    exibirFeedbackRecibo(resp.data.mensagem, '');
                } else {
                    var novaAba = window.open(resp.data.imprimir_url, '_blank');
                    if (novaAba) {
                        novaAba.focus();
                        exibirFeedbackRecibo(resp.data.mensagem, '');
                    } else {
                        exibirFeedbackRecibo(resp.data.mensagem + ' Seu navegador bloqueou a nova aba automaticamente.', resp.data.imprimir_url);
                    }
                }
            } else {
                if (abaImpressao && !abaImpressao.closed) {
                    abaImpressao.close();
                }
                exibirFeedbackRecibo(resp.data.mensagem, '');
            }
        })
        .catch(function() {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginalBtn;
            }
            if (abaImpressao && !abaImpressao.closed) {
                abaImpressao.close();
            }
            if (typeof window.alertaAcao === 'function') {
                window.alertaAcao({
                    titulo: 'Falha de Comunicação',
                    mensagem: 'Não foi possível comunicar com o servidor ao emitir o recibo. Tente novamente.',
                    tipo: 'danger'
                });
            }
        });
    });
})();

function abrirModalHistoricoRecibos(fornecedorId) {
    var tbody = document.getElementById('tabelaHistoricoRecibosBody');
    if (tbody) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-secondary">Carregando recibos emitidos...</td></tr>';
    }

    var url = '<?php echo $baseUrl; ?>/admin/fornecedores/recibos/json';
    if (fornecedorId > 0) {
        url += '?fornecedor_id=' + fornecedorId;
    }

    fetch(url)
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (!tbody) return;
            if (!data.sucesso || !data.recibos || data.recibos.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Nenhum recibo de pagamento localizado.</td></tr>';
                return;
            }

            var html = '';
            data.recibos.forEach(function(r) {
                var valorFmt = parseFloat(r.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                var dataFmt = r.data_pagamento ? r.data_pagamento.split('-').reverse().join('/') : '—';
                var numReciboEsc = escapeHtmlFornecedores(r.numero_recibo || '—');
                var numReciboConfirmEsc = escapeHtmlFornecedores(r.numero_recibo || '');
                var fornecedorNomeEsc = escapeHtmlFornecedores(r.fornecedor_nome || '—');
                var descricaoEsc = escapeHtmlFornecedores(r.descricao || '—');
                var formaBadge = (r.forma_pagamento === 'pix') 
                    ? '<span class="status-indicator status-active"><span class="status-bullet"></span>Pix</span>'
                    : '<span class="status-indicator" style="color: #475569;"><span class="status-bullet" style="background-color: #64748b;"></span>Dinheiro</span>';

                html += '<tr>' +
                    '<td class="cell-center font-tabular" style="font-size: 11px; font-weight: 600; color: #1d4ed8;">' + numReciboEsc + '</td>' +
                    '<td class="cell-center font-tabular">' + escapeHtmlFornecedores(dataFmt) + '</td>' +
                    '<td class="cell-left font-weight-semibold">' + fornecedorNomeEsc + '</td>' +
                    '<td class="cell-left text-secondary" style="font-size: 12px;">' + descricaoEsc + '</td>' +
                    '<td class="cell-center">' + formaBadge + '</td>' +
                    '<td class="cell-right font-tabular font-weight-bold" style="font-size: 13px;">R$ ' + escapeHtmlFornecedores(valorFmt) + '</td>' +
                    '<td class="cell-center">' +
                        '<div class="d-inline-flex gap-1">' +
                            '<a href="<?php echo $baseUrl; ?>/admin/fornecedores/recibo/' + (parseInt(r.id, 10) || 0) + '/imprimir" target="_blank" class="btn-action text-primary" title="Imprimir / Salvar PDF">' +
                                '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>' +
                            '</a>' +
                            '<form action="<?php echo $baseUrl; ?>/admin/fornecedores/recibo/excluir" method="POST" class="d-inline m-0" data-confirm="Deseja realmente estornar/cancelar este recibo [' + numReciboConfirmEsc + '] de R$ ' + escapeHtmlFornecedores(valorFmt) + '?" data-confirm-title="Estornar Recibo" data-confirm-type="danger" data-confirm-btn="Sim, Estornar">' +
                                '<?php echo $csrfField; ?>' +
                                '<input type="hidden" name="id" value="' + (parseInt(r.id, 10) || 0) + '">' +
                                '<button type="submit" class="btn-action text-danger" title="Estornar recibo">' +
                                    '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
                                '</button>' +
                            '</form>' +
                        '</div>' +
                    '</td>' +
                '</tr>';
            });
            tbody.innerHTML = html;
        })
        .catch(function(err) {
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-danger">Falha ao consultar recibos. Tente novamente.</td></tr>';
            }
        });

    var modalEl = document.getElementById('modalHistoricoRecibos');
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}
</script>
