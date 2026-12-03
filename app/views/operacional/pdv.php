<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Interface: Ponto de Venda (PDV) e Operação de Balcão
 * 
 * Conforme docs/FSD.md (Área 4, Módulo 5), docs/DESIGN.md e skill design-taste-frontend
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$sessaoAberta = $sessaoAberta ?? null;
$turnoAtual = $turnoAtual ?? 'matutino';
$sessaoOutroTurno = $sessaoOutroTurno ?? null;
$outroTurnoNome = $outroTurnoNome ?? '';
$categorias = $categorias ?? [];
$produtos = $produtos ?? [];
$vendasRecentes = $vendasRecentes ?? [];
$metricas = $metricas ?? [
    'total_vendas'   => 0,
    'total_faturado' => 0.0,
    'total_dinheiro' => 0.0,
    'total_pix'      => 0.0,
    'total_folha'    => 0.0
];

$caixaAberto = ($sessaoAberta !== null);
$csrfToken = \App\Core\Session::generateCsrfToken();
?>

<style>
/* ==========================================================================
   Ponto de Venda (PDV) — Scoped Enterprise POS Styling
   ========================================================================== */
.pdv-wrapper {
    display: flex;
    flex-direction: column;
    width: 100%;
    height: 100%;
    min-height: 0;
}

.pdv-wrapper .stat-strip {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    background-color: #ffffff;
    border: 1px solid var(--border-hairline, #e2e8f0);
    border-radius: var(--radius-md, 12px);
    padding: 6px 12px;
    gap: 6px 10px;
    box-shadow: var(--shadow-sm);
    flex-shrink: 0;
    margin-bottom: 8px;
    overflow: visible !important;
}

.pdv-wrapper .stat-strip-item {
    display: flex;
    flex-direction: column;
    flex: 0 0 auto !important;
    min-width: 0 !important;
    padding: 2px 10px !important;
    border-right: 1px solid #f1f5f9;
    background-color: transparent !important;
}

.pdv-wrapper .stat-strip-item:last-child {
    border-right: none;
    margin-left: auto;
    padding: 2px 0 2px 8px !important;
    flex: 0 0 auto !important;
    min-width: 0 !important;
    flex-shrink: 0;
}

.pdv-wrapper .stat-actions-group {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 4px;
    flex-wrap: nowrap;
}

@media (max-width: 1240px) {
    .pdv-wrapper .stat-strip-item:last-child {
        margin-left: 0;
        width: 100%;
        border-top: 1px solid #f1f5f9;
        padding-top: 6px !important;
        justify-content: flex-end;
    }
}

.pdv-wrapper .stat-strip-label {
    font-size: 9.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #64748b;
    margin-bottom: 0;
}

.pdv-wrapper .stat-strip-value {
    font-size: 11.5px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.2;
}

/* Grid de 2 Colunas (Terminal POS - Caixa Ampliado para Máxima Visibilidade) */
.pdv-grid {
    display: grid;
    grid-template-columns: 1fr minmax(460px, 500px);
    gap: 12px;
    align-items: stretch;
    width: 100%;
    flex: 1;
    min-height: 0;
    height: calc(100% - 42px);
}

@media (min-width: 1440px) {
    .pdv-grid {
        grid-template-columns: 1fr 520px;
        gap: 14px;
    }
}

@media (min-width: 1680px) {
    .pdv-grid {
        grid-template-columns: 1fr 560px;
        gap: 16px;
    }
}

@media (max-width: 960px) {
    .pdv-grid {
        grid-template-columns: 1fr;
        height: auto;
    }
}

/* Coluna Esquerda: Catálogo */
.pdv-catalog {
    background-color: #ffffff;
    border: 1px solid var(--border-hairline, #e2e8f0);
    border-radius: var(--radius-md, 12px);
    padding: 12px;
    box-shadow: var(--shadow-sm);
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 0;
    overflow: hidden;
}

.pdv-catalog-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid rgba(15, 23, 42, 0.06);
    flex-shrink: 0;
}

.pdv-category-nav {
    display: flex;
    flex-wrap: nowrap;
    gap: 5px;
    overflow-x: auto;
    padding-bottom: 2px;
    scrollbar-width: thin;
}

.pdv-cat-btn {
    appearance: none;
    -webkit-appearance: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 11px;
    font-size: 11.5px;
    font-weight: 600;
    border-radius: 8px;
    border: 1px solid rgba(15, 23, 42, 0.12);
    background-color: #ffffff;
    color: #334155;
    cursor: pointer;
    touch-action: manipulation;
    white-space: nowrap;
    transition: all var(--duration-fast, 160ms) var(--ease-spring);
    user-select: none;
    line-height: 1.2;
}

.pdv-cat-btn:hover {
    background-color: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}

.pdv-cat-btn.active {
    background-color: #1d4ed8 !important;
    border-color: #1e40af !important;
    color: #ffffff !important;
    box-shadow: 0 2px 6px rgba(29, 78, 216, 0.25);
}

.pdv-products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 8px;
    flex: 1;
    min-height: 0;
    height: 100%;
    max-height: none;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding-right: 4px;
    scrollbar-width: thin;
}

.pdv-prod-card {
    background-color: #ffffff;
    border: 1px solid var(--border-hairline, #e2e8f0);
    border-radius: 10px;
    padding: 8px;
    cursor: pointer;
    touch-action: manipulation;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 145px;
    position: relative;
    box-shadow: var(--shadow-xs);
    transition: border-color var(--duration-fast, 160ms) var(--ease-spring),
                box-shadow var(--duration-fast, 160ms) var(--ease-spring),
                transform var(--duration-press, 90ms) var(--ease-press);
    user-select: none;
}

.pdv-prod-card:hover:not(.disabled) {
    border-color: #94a3b8;
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.pdv-prod-card:active:not(.disabled) {
    transform: translateY(0) scale(0.975);
}

.pdv-prod-card.disabled {
    opacity: 0.45;
    cursor: not-allowed;
    background-color: #f8fafc;
    border-style: dashed;
}

.pdv-prod-card .prod-thumb-box {
    width: 100%;
    height: 65px;
    border-radius: 6px;
    background-color: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-bottom: 6px;
    border: 1px solid #f1f5f9;
}

.pdv-prod-card .prod-thumb-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pdv-prod-title {
    font-size: 12px;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.25;
    margin-bottom: 2px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    height: 30px;
}

.pdv-prod-card .tag-alergeno {
    font-size: 9.5px;
    padding: 1px 4px;
    margin-bottom: 3px;
}

.pdv-prod-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 4px;
    padding-top: 4px;
    border-top: 1px solid #f8fafc;
}

.pdv-prod-price {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
}

.pdv-prod-stock {
    font-size: 10.5px;
    color: #64748b;
    font-weight: 500;
}

/* Coluna Direita: Cupom de Venda / Painel do Caixa Ampliado */
.pdv-cart-panel {
    background-color: #ffffff;
    border: 1px solid var(--border-hairline, #e2e8f0);
    border-radius: var(--radius-md, 12px);
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 0;
    max-height: 100%;
    position: static;
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}

@media (max-width: 960px) {
    .pdv-cart-panel {
        height: auto;
        min-height: 520px;
    }
}

.pdv-cart-header {
    padding: 11px 14px;
    border-bottom: 1px solid rgba(15, 23, 42, 0.06);
    background-color: #fafbfd;
    border-radius: var(--radius-md, 12px) var(--radius-md, 12px) 0 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
}

.pdv-cart-body {
    flex: 1 1 auto;
    min-height: 140px;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 8px 14px;
    scrollbar-width: thin;
}

.pdv-cart-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 0;
    border-bottom: 1px solid #f1f5f9;
    gap: 8px;
    min-height: 46px;
}

.pdv-cart-item:last-child {
    border-bottom: none;
}

.pdv-cart-item-title {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.3;
    word-break: break-word;
}

.pdv-cart-item-desc {
    font-size: 11.5px;
    color: #64748b;
    margin-top: 2px;
}

.pdv-cart-controls {
    display: flex;
    align-items: center;
    gap: 6px;
}

.pdv-qty-btn {
    width: 28px;
    height: 28px;
    border: 1px solid #cbd5e1;
    background-color: #ffffff;
    border-radius: 6px;
    font-weight: 700;
    font-size: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #1e293b;
    user-select: none;
    transition: all 0.1s ease;
    padding: 0;
    line-height: 1;
}

.pdv-qty-btn:hover {
    background-color: #f1f5f9;
    border-color: #94a3b8;
}

.pdv-qty-btn:active {
    transform: scale(0.95);
}

.pdv-cart-footer {
    border-top: 1px solid #e2e8f0;
    padding: 10px 14px;
    background-color: #ffffff;
    border-radius: 0 0 8px 8px;
    flex-shrink: 0;
}

.pdv-total-row {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 8px;
}

.pdv-total-label {
    font-size: 12px;
    font-weight: 800;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.pdv-total-val {
    font-size: 26px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
}

.pdv-pay-methods {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 6px;
    margin-bottom: 8px;
}

.pdv-pay-methods.has-saldo {
    grid-template-columns: repeat(3, 1fr);
}

.pdv-pay-btn {
    border: 1px solid #cbd5e1;
    background-color: #ffffff;
    padding: 7px 6px;
    border-radius: 6px;
    text-align: center;
    cursor: pointer;
    transition: all 0.15s ease;
    user-select: none;
    font-size: 12px;
    color: #1e293b;
    line-height: 1.2;
}

.pdv-pay-btn:hover {
    background-color: #f8fafc;
    border-color: #94a3b8;
}

.pdv-pay-btn.active {
    border-color: #1d4ed8;
    background-color: #eff6ff;
    color: #1d4ed8;
    font-weight: 700;
    box-shadow: 0 0 0 1px #1d4ed8;
}

.pdv-shortcut-tag {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 1px 4px;
    font-size: 9.5px;
    font-weight: 700;
    color: #475569;
    font-family: monospace;
    margin-left: 3px;
    line-height: 1.2;
}

/* Modais Customizados do PDV */
.modal-backdrop-custom {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1060;
    padding: 16px;
}

.modal-backdrop-custom.d-none {
    display: none !important;
}

.modal-card-custom {
    background-color: #ffffff;
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25);
    border: 1px solid #cbd5e1;
    width: 100%;
    max-width: 520px;
    overflow: hidden;
    animation: modalScaleIn 0.15s ease-out;
}

@keyframes modalScaleIn {
    from { opacity: 0; transform: scale(0.96); }
    to { opacity: 1; transform: scale(1); }
}

.modal-header-custom {
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background-color: #f8fafc;
}

.modal-title-custom {
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

.modal-close-custom {
    background: none;
    border: none;
    color: #64748b;
    font-size: 16px;
    cursor: pointer;
    padding: 4px;
    line-height: 1;
}

.modal-close-custom:hover {
    color: #0f172a;
}

.modal-body-custom {
    padding: 16px;
}

.modal-footer-custom {
    padding: 10px 16px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    background-color: #f8fafc;
}
</style>

<div class="pdv-wrapper">
    <!-- Stat-Strip Executiva & Status do Caixa -->
    <div class="stat-strip mb-3">
        <div class="stat-strip-item">
            <span class="stat-strip-label">Sessão</span>
            <span class="stat-strip-value" style="font-size: 11.5px;">
                <?php if ($caixaAberto): ?>
                    <span class="status-indicator status-active"><span class="bullet">●</span> Aberto (<?php echo ($sessaoAberta['turno'] === 'matutino') ? 'Manhã' : 'Tarde'; ?> #<?php echo (int)$sessaoAberta['id']; ?>)</span>
                <?php else: ?>
                    <span class="status-indicator status-inactive"><span class="bullet">●</span> Fechado (<?php echo ($turnoAtual === 'matutino') ? 'Manhã' : 'Tarde'; ?>)</span>
                <?php endif; ?>
            </span>
        </div>
        <div class="stat-strip-item">
            <span class="stat-strip-label">Fundo</span>
            <span class="stat-strip-value font-tabular">
                R$ <?php echo number_format((float)($sessaoAberta['fundo_troco_inicial'] ?? 0.0), 2, ',', '.'); ?>
            </span>
        </div>
        <div class="stat-strip-item">
            <span class="stat-strip-label">Vendas</span>
            <span class="stat-strip-value font-tabular">
                <?php echo (int)$metricas['total_vendas']; ?> ped. (R$ <?php echo number_format((float)$metricas['total_faturado'], 2, ',', '.'); ?>)
            </span>
        </div>
        <div class="stat-strip-item">
            <span class="stat-strip-label">Dinheiro</span>
            <span class="stat-strip-value font-tabular">
                R$ <?php echo number_format((float)$metricas['total_dinheiro'], 2, ',', '.'); ?>
            </span>
        </div>
        <div class="stat-strip-item">
            <span class="stat-strip-label">Pix</span>
            <span class="stat-strip-value font-tabular">
                R$ <?php echo number_format((float)$metricas['total_pix'], 2, ',', '.'); ?>
            </span>
        </div>
        <div class="stat-strip-item">
            <span class="stat-strip-label">Saldo</span>
            <span class="stat-strip-value font-tabular">
                R$ <?php echo number_format((float)($metricas['total_saldo'] ?? 0), 2, ',', '.'); ?>
            </span>
        </div>
        <div class="stat-strip-item">
            <div class="stat-actions-group">
                <!-- Alternador de Turno -->
                <div class="btn-group btn-group-sm me-1" role="group" aria-label="Seletor de Turno PDV">
                    <a href="<?php echo $baseUrl; ?>/operacional/pdv?turno=matutino" class="btn btn-enterprise <?php echo ($turnoAtual === 'matutino') ? 'btn-primary' : 'btn-outline-primary'; ?> text-nowrap" style="font-size: 10.5px; padding: 3px 6px;">Manhã</a>
                    <a href="<?php echo $baseUrl; ?>/operacional/pdv?turno=vespertino" class="btn btn-enterprise <?php echo ($turnoAtual === 'vespertino') ? 'btn-primary' : 'btn-outline-primary'; ?> text-nowrap" style="font-size: 10.5px; padding: 3px 6px;">Tarde</a>
                </div>
                <a href="<?php echo $baseUrl; ?>/operacional/caixa?turno=<?php echo urlencode($turnoAtual); ?>" class="btn btn-enterprise btn-secondary btn-sm px-2 py-1 text-nowrap" style="font-size: 11px;" title="Gestão e Fechamento de Caixa [F7]">
                    Caixa <span class="pdv-shortcut-tag" style="font-size: 9.5px; padding: 1px 3px;">F7</span>
                </a>
                <a href="<?php echo $baseUrl; ?>/operacional/estornos" class="btn btn-enterprise btn-secondary btn-sm px-2 py-1 text-nowrap" style="font-size: 11px;" title="Estornos de Vendas e Tickets [F8]">
                    Estorno <span class="pdv-shortcut-tag" style="font-size: 9.5px; padding: 1px 3px;">F8</span>
                </a>
                <a href="<?php echo $baseUrl; ?>/estoque/perdas" class="btn btn-enterprise btn-secondary btn-sm px-2 py-1 text-nowrap" style="font-size: 11px;" title="Lançamento de Perdas e Sobras [F9]">
                    Sobras <span class="pdv-shortcut-tag" style="font-size: 9.5px; padding: 1px 3px;">F9</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Alerta Operacional: Sessão do Outro Turno ainda Aberta -->
    <?php if ($sessaoOutroTurno): ?>
        <div class="alert alert-warning d-flex align-items-center justify-content-between mb-3 py-2 px-3" style="font-size: 12px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 6px;">
            <div class="d-flex align-items-center gap-2">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" style="flex-shrink: 0;"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>
                <span><strong>Atenção:</strong> A sessão de caixa do turno <strong><?php echo $outroTurnoNome; ?> (Sessão #<?php echo (int)$sessaoOutroTurno['id']; ?>)</strong> ainda está aberta. O sistema não permite abrir dois caixas simultaneamente. É obrigatório fechar a sessão do turno anterior antes de iniciar o novo turno.</span>
            </div>
            <a href="<?php echo $baseUrl; ?>/operacional/caixa?turno=<?php echo strtolower($outroTurnoNome); ?>" class="btn btn-enterprise btn-primary btn-sm font-semibold" style="font-size: 11px;">
                Fechar Caixa <?php echo $outroTurnoNome; ?> →
            </a>
        </div>
    <?php endif; ?>

    <!-- Alerta de Caixa Fechado para o Turno Atual -->
    <?php if (!$caixaAberto): ?>
        <div class="alert alert-enterprise alert-warning d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-2">
                <svg width="18" height="18" viewBox="0 0 16 16" fill="currentColor"><path d="M7.938 2.016A.13.13 0 0 1 8.002 2a.13.13 0 0 1 .063.016.15.15 0 0 1 .054.057l6.857 11.667c.036.06.035.124.002.183a.2.2 0 0 1-.054.06.17.17 0 0 1-.066.017H1.146a.17.17 0 0 1-.066-.017.2.2 0 0 1-.054-.06.18.18 0 0 1 .002-.183L7.884 2.073a.15.15 0 0 1 .054-.057zm1.044-.45a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>
                <span><strong>Atenção:</strong> A sessão de caixa do turno <strong><?php echo ucfirst($turnoAtual); ?></strong> está fechada. Vendas em dinheiro físico exigem a abertura prévia da sessão de caixa.</span>
            </div>
            <?php if ($sessaoOutroTurno): ?>
                <a href="<?php echo $baseUrl; ?>/operacional/caixa?turno=<?php echo strtolower($outroTurnoNome); ?>" class="btn btn-enterprise btn-primary btn-sm font-semibold">
                    Fechar Caixa <?php echo $outroTurnoNome; ?> Primeiro
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-enterprise btn-primary btn-sm" onclick="abrirModal('modalAbrirCaixa')">
                    Abrir Caixa do Turno <?php echo ucfirst($turnoAtual); ?>
                </button>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Grid Principal do PDV -->
    <div class="pdv-grid">
        <!-- Coluna Esquerda: Catálogo e Seleção Rápida -->
        <div class="pdv-catalog">
            <div class="pdv-catalog-header">
                <!-- Filtro por Categoria -->
                <div class="pdv-category-nav" id="pdvCategoryNav">
                    <button type="button" class="pdv-cat-btn active" data-cat="todas" onclick="filtrarCategoria('todas', this)">
                        Todas as Categorias
                    </button>
                    <?php foreach ($categorias as $cat): ?>
                        <button type="button" class="pdv-cat-btn" data-cat="<?php echo (int)$cat['id']; ?>" onclick="filtrarCategoria(<?php echo (int)$cat['id']; ?>, this)">
                            <?php echo htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Campo de Busca Rápida -->
                <div style="min-width: 240px;">
                    <div class="search-input-wrapper">
                        <span class="search-icon">
                            <svg width="13" height="13" viewBox="0 0 16 16" fill="#64748b"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/></svg>
                        </span>
                        <input type="text" id="pdvBuscaInput" class="form-control form-control-sm" style="padding-left: 46px !important;" autocomplete="off" oninput="filtrarTexto(this.value)">
                    </div>
                </div>
            </div>

            <!-- Grade de Produtos -->
            <div class="pdv-products-grid" id="pdvProductsGrid">
                <?php foreach ($produtos as $prod): ?>
                    <?php 
                    $esgotado = (bool)$prod['esgotado'];
                    $estoque = isset($prod['estoque_disponivel'])
                        ? (int)$prod['estoque_disponivel']
                        : max(0, (int)$prod['estoque_atual'] - (int)($prod['estoque_reservado'] ?? 0));
                    $precoFormatado = number_format((float)$prod['preco_venda'], 2, ',', '.');
                    $descProdutoLimpa = $prod['descricao'];
                    $alergenosNomesLimpos = $prod['alergenos_nomes'] ?? '';
                    $alergenosJson = json_encode($prod['alergenos'] ?? [], JSON_UNESCAPED_UNICODE);
                    ?>
                    <div class="pdv-prod-card <?php echo $esgotado ? 'disabled' : ''; ?>"
                         data-id="<?php echo (int)$prod['id']; ?>"
                         data-codigo="<?php echo htmlspecialchars($prod['codigo_interno'], ENT_QUOTES, 'UTF-8'); ?>"
                         data-nome="<?php echo htmlspecialchars($descProdutoLimpa, ENT_QUOTES, 'UTF-8'); ?>"
                         data-preco="<?php echo (float)$prod['preco_venda']; ?>"
                         data-categoria="<?php echo (int)$prod['categoria_id']; ?>"
                         data-estoque="<?php echo $estoque; ?>"
                         data-alergenos="<?php echo htmlspecialchars($prod['alergenos_ids'] ? implode(',', $prod['alergenos_ids']) : '', ENT_QUOTES, 'UTF-8'); ?>"
                         data-alergenos-nomes="<?php echo htmlspecialchars($alergenosNomesLimpos, ENT_QUOTES, 'UTF-8'); ?>"
                         data-alergenos-json="<?php echo htmlspecialchars($alergenosJson !== false ? $alergenosJson : '[]', ENT_QUOTES, 'UTF-8'); ?>"
                         onclick="adicionarAoCarrinho(<?php echo (int)$prod['id']; ?>)">
                        
                        <div class="prod-thumb-box">
                            <?php if (!empty($prod['foto_url'])): ?>
                                <img src="<?php echo $baseUrl . '/' . htmlspecialchars($prod['foto_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($descProdutoLimpa, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                            <?php else: ?>
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                            <?php endif; ?>
                        </div>

                        <div>
                            <div class="pdv-prod-title" title="<?php echo htmlspecialchars($descProdutoLimpa, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($descProdutoLimpa, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <?php if (!empty($alergenosNomesLimpos)): ?>
                                <span class="tag-alergeno" title="Contém alérgenos"><?php echo htmlspecialchars($alergenosNomesLimpos, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="pdv-prod-footer">
                            <span class="pdv-prod-price font-tabular">R$ <?php echo $precoFormatado; ?></span>
                            <span class="pdv-prod-stock font-tabular">
                                <?php if ($esgotado): ?>
                                    <span class="text-danger font-semibold">0 un (Esgotado)</span>
                                <?php else: ?>
                                    <?php echo $estoque; ?> un
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Coluna Direita: Cupom de Venda Ativo -->
        <div class="pdv-cart-panel" id="pdvCartPanel">
            <div class="pdv-cart-header">
                <div>
                    <strong style="font-size: 14px; color: #0f172a;">Cupom de Venda</strong>
                    <span class="badge bg-secondary font-tabular ms-1" id="cartItemCount">0 itens</span>
                </div>
                <button type="button" class="btn btn-link text-danger p-0 font-12" onclick="limparCarrinho()" title="Limpar Cesta [F2]">
                    Limpar <span class="pdv-shortcut-tag">F2</span>
                </button>
            </div>

            <!-- Identificação do Cliente (Venda Avulsa / Aluno / Colaborador) -->
            <div class="px-2 py-1 bg-light border-bottom" style="flex-shrink: 0;">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="font-10 text-uppercase text-secondary font-semibold">Cliente</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="clienteTipo" id="tipoAnonimo" value="anonimo" checked onchange="trocarTipoCliente('anonimo')">
                        <label class="btn btn-outline-primary py-0 px-2 font-11 text-nowrap" for="tipoAnonimo">Venda Avulsa</label>

                        <input type="radio" class="btn-check" name="clienteTipo" id="tipoAluno" value="aluno" onchange="trocarTipoCliente('aluno')">
                        <label class="btn btn-outline-primary py-0 px-2 font-11 text-nowrap" for="tipoAluno">Aluno</label>

                        <input type="radio" class="btn-check" name="clienteTipo" id="tipoColaborador" value="colaborador" onchange="trocarTipoCliente('colaborador')">
                        <label class="btn btn-outline-primary py-0 px-2 font-11 text-nowrap" for="tipoColaborador">Colaborador</label>
                    </div>
                </div>

                <!-- Painel Aluno -->
                <div id="boxClienteAluno" class="d-none mt-1 position-relative">
                    <div class="input-group input-group-sm" id="wrapBuscaAluno">
                        <input type="text" id="buscaAlunoPdv" class="form-control py-1 font-12" aria-label="Buscar aluno por nome ou matrícula" autocomplete="off" oninput="buscarAlunosLive(this.value)" onkeydown="tratarTeclaBuscaCliente(event, 'aluno')">
                        <button type="button" class="btn btn-enterprise btn-secondary py-1" onclick="limparSelecaoAluno()">✕</button>
                    </div>
                    <div id="listaSugestoesAluno" class="list-group position-absolute shadow-sm d-none" style="z-index: 1050; top: 100%; left: 0; right: 0; max-height: 260px; overflow-y: auto;"></div>
                    
                    <!-- Card Compacto do Aluno Selecionado -->
                    <div id="alunoSelecionadoCard" class="d-none mt-1 px-2 py-1 bg-white border rounded">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-1 text-truncate" style="max-width: 82%;">
                                <strong id="alunoSelNome" class="font-12 text-truncate"></strong>
                                <span id="alunoSelTurma" class="code-tag font-10" style="padding: 1px 4px;"></span>
                            </div>
                            <button type="button" class="btn btn-link text-danger p-0 font-12" onclick="limparSelecaoAluno()" title="Trocar Aluno">✕</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top font-11">
                            <span>Saldo: <strong class="font-tabular font-bold text-dark" id="alunoSelSaldo">R$ 0,00</strong></span>
                            <span id="alunoSelAlergias" class="font-10 text-truncate" style="max-width: 55%;"></span>
                        </div>
                    </div>
                </div>

                <!-- Painel Colaborador -->
                <div id="boxClienteColaborador" class="d-none mt-1 position-relative">
                    <div class="input-group input-group-sm" id="wrapBuscaColab">
                        <input type="text" id="buscaColabPdv" class="form-control py-1 font-12" aria-label="Buscar professor ou funcionário" autocomplete="off" oninput="buscarColaboradoresLive(this.value)" onkeydown="tratarTeclaBuscaCliente(event, 'colaborador')">
                        <button type="button" class="btn btn-enterprise btn-secondary py-1" onclick="limparSelecaoColaborador()">✕</button>
                    </div>
                    <div id="listaSugestoesColab" class="list-group position-absolute shadow-sm d-none" style="z-index: 1050; top: 100%; left: 0; right: 0; max-height: 260px; overflow-y: auto;"></div>
                    
                    <!-- Card Compacto do Colaborador Selecionado -->
                    <div id="colabSelecionadoCard" class="d-none mt-1 px-2 py-1 bg-white border rounded">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2 text-truncate" style="max-width: 85%;">
                                <img id="colabSelFoto" src="data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20viewBox%3D%270%200%2028%2028%27%3E%3Crect%20width%3D%2728%27%20height%3D%2728%27%20rx%3D%274%27%20fill%3D%27%23f1f5f9%27%2F%3E%3Ccircle%20cx%3D%2714%27%20cy%3D%2710.5%27%20r%3D%274.5%27%20fill%3D%27%2394a3b8%27%2F%3E%3Cpath%20d%3D%27M6%2024c0-4.2%203.6-7%208-7s8%202.8%208%207%27%20fill%3D%27%2394a3b8%27%2F%3E%3C%2Fsvg%3E" alt="Foto do colaborador" width="28" height="28" class="rounded border" style="object-fit: cover; flex-shrink: 0;">
                                <div class="text-truncate">
                                    <div id="colabSelNome" class="font-12 font-semibold text-truncate"></div>
                                    <div class="font-10 text-secondary text-truncate"><span id="colabSelCargo"></span> • Mat: <span id="colabSelMat" class="font-tabular"></span></div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-link text-danger p-0 font-12" onclick="limparSelecaoColaborador()" title="Trocar Colaborador">✕</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de Itens do Carrinho -->
            <div class="pdv-cart-body" id="pdvCartBody">
                <div id="cartEmptyState" class="text-center py-4 text-muted">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" class="mb-1">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <div class="font-12 font-semibold text-secondary">Cesta de compras vazia</div>
                    <div class="font-11 text-muted">Selecione os produtos ao lado para iniciar.</div>
                </div>
                <div id="cartItemsList"></div>
            </div>

            <!-- Rodapé e Pagamento -->
            <div class="pdv-cart-footer">
                <div class="pdv-total-row">
                    <span class="pdv-total-label">Total a Pagar</span>
                    <span class="pdv-total-val font-tabular" id="cartTotalDisplay">R$ 0,00</span>
                </div>

                <!-- Botões de Forma de Pagamento -->
                <div class="pdv-pay-methods" id="pdvPayMethodsContainer">
                    <div class="pdv-pay-btn active" id="btnPayDinheiro" onclick="selecionarFormaPagamento('dinheiro')">
                        <div><strong>Dinheiro</strong></div>
                        <span class="font-10 text-muted">Troco auto</span>
                    </div>
                    <div class="pdv-pay-btn" id="btnPayPix" onclick="selecionarFormaPagamento('pix_balcao')">
                        <div><strong>Pix Balcão</strong></div>
                        <span class="font-10 text-muted">QR Code</span>
                    </div>
                    <div class="pdv-pay-btn d-none" id="btnPaySaldo" onclick="selecionarFormaPagamento('saldo')">
                        <div><strong>Saldo</strong></div>
                        <span class="font-10 text-muted">Carteira Aluno</span>
                    </div>
                </div>

                <!-- Detalhes de Pagamento em Dinheiro -->
                <div id="payDetailsDinheiro" class="mb-2">
                    <div class="d-flex align-items-center gap-2 mb-1.5 pdv-recebido-row">
                        <label class="font-11 text-secondary text-uppercase font-bold mb-0" style="min-width: 68px; flex-shrink: 0;">Recebido:</label>
                        <input type="text" id="inputValorRecebido" class="form-control form-control-sm font-tabular text-end input-money py-1.5 font-13 font-bold" oninput="calcularTroco()" style="max-width: 125px;">
                        <div class="btn-group btn-group-sm flex-grow-1" role="group">
                            <button type="button" class="btn btn-enterprise btn-secondary py-1.5 px-2 font-12 font-semibold" onclick="definirRecebidoExato()" title="Valor Exato">Exato</button>
                            <button type="button" class="btn btn-enterprise btn-secondary py-1.5 px-2 font-12 font-tabular font-semibold" onclick="somarRecebido(10)">+10</button>
                            <button type="button" class="btn btn-enterprise btn-secondary py-1.5 px-2 font-12 font-tabular font-semibold" onclick="somarRecebido(20)">+20</button>
                            <button type="button" class="btn btn-enterprise btn-secondary py-1.5 px-2 font-12 font-tabular font-semibold" onclick="somarRecebido(50)">+50</button>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between px-2.5 py-1.5 rounded bg-light border">
                        <span class="font-12 font-semibold text-secondary">Troco Sugerido:</span>
                        <span class="font-15 font-tabular font-bold text-dark" id="displayTroco">R$ 0,00</span>
                    </div>
                </div>

                <!-- Detalhes de Pagamento com Saldo da Carteira (Apenas Aba Aluno) -->
                <div id="payDetailsSaldo" class="mb-2 d-none">
                    <div class="px-2 py-1 rounded bg-light border">
                        <div class="d-flex justify-content-between align-items-center font-11">
                            <span class="text-secondary">Debitar: <strong class="font-tabular font-bold text-dark" id="displaySaldoDebito">R$ 0,00</strong></span>
                            <span><span id="lblSaldoRestante">Restante:</span> <strong class="font-tabular font-bold text-dark" id="displaySaldoRestante">R$ 0,00</strong></span>
                        </div>
                    </div>
                    <!-- Manter elemento de saldo disponível para compatibilidade com JS -->
                    <span id="displaySaldoDisponivel" class="d-none"></span>
                    <div id="alertaSaldoInsuficiente" class="alert alert-danger py-1 px-2 font-11 mt-1 mb-0 d-none">
                        Saldo insuficiente na carteira para realizar esta compra.
                    </div>
                </div>

                <!-- Botão Principal de Conclusão -->
                <button type="button" id="btnFinalizarVenda" class="btn btn-enterprise btn-primary w-100 py-2.5 font-14 font-semibold mt-1.5" onclick="processarFinalizacaoVenda()" <?php echo !$caixaAberto ? 'disabled' : ''; ?>>
                    Concluir Venda <span class="pdv-shortcut-tag">F4</span>
                </button>
            </div>
        </div>
    </div>
    <!-- Barra Flutuante Mobile do PDV (Atalho rapido para o Cupom em Telas <= 960px) -->
    <div id="mobilePdvCartBar" class="mobile-comanda-sticky d-none">
        <div class="d-flex align-items-center justify-content-between gap-2 w-100">
            <div class="d-flex flex-column" onclick="document.getElementById('pdvCartPanel').scrollIntoView({behavior: 'smooth', block: 'start'})" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-1.5">
                    <span class="badge bg-primary font-tabular" id="mobilePdvCount" style="font-size: 10.5px;">0 itens</span>
                    <span class="text-white-50" style="font-size: 11px;">Cupom ativo</span>
                </div>
                <strong class="font-tabular text-white" id="mobilePdvTotal" style="font-size: 16px; line-height: 1.2;">R$ 0,00</strong>
            </div>
            <button type="button" class="btn btn-enterprise btn-primary btn-sm px-3 py-1.5 fw-semibold" onclick="document.getElementById('pdvCartPanel').scrollIntoView({behavior: 'smooth', block: 'start'})" style="font-size: 12px;">
                Ir ao Caixa &darr;
            </button>
        </div>
    </div>
</div>

<!-- ========================================================================
     MODAIS OPERACIONAIS DO PDV
     ======================================================================== -->

<!-- Modal: Abertura Rápida de Caixa -->
<div class="modal-backdrop-custom d-none" id="modalAbrirCaixa">
    <div class="modal-card-custom" style="max-width: 420px;">
        <div class="modal-header-custom">
            <h2 class="modal-title-custom">Abertura de Caixa do Turno</h2>
            <button type="button" class="modal-close-custom" onclick="fecharModal('modalAbrirCaixa')">✕</button>
        </div>
        <?php if ($sessaoOutroTurno): ?>
            <div class="modal-body-custom">
                <div class="alert alert-warning mb-0" style="font-size: 12px; line-height: 1.5;">
                    <div class="d-flex align-items-center gap-2 mb-2 font-semibold text-dark">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" style="flex-shrink: 0;"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>
                        Abertura Bloqueada
                    </div>
                    O caixa do turno <strong><?php echo $outroTurnoNome; ?> (Sessão #<?php echo (int)$sessaoOutroTurno['id']; ?>)</strong> ainda está aberto. O sistema não permite abrir dois caixas simultaneamente.<br><br>
                    Para abrir o turno <?php echo ucfirst($turnoAtual); ?>, é obrigatório realizar o fechamento do caixa do turno anterior na tela de Caixa.
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn btn-enterprise btn-secondary btn-sm" onclick="fecharModal('modalAbrirCaixa')">Cancelar</button>
                <a href="<?php echo $baseUrl; ?>/operacional/caixa?turno=<?php echo strtolower($outroTurnoNome); ?>" class="btn btn-enterprise btn-primary btn-sm font-semibold">
                    Ir para Fechamento do Caixa <?php echo $outroTurnoNome; ?> →
                </a>
            </div>
        <?php else: ?>
            <form action="<?php echo $baseUrl; ?>/operacional/pdv/caixa/abrir" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-body-custom">
                    <div class="mb-3">
                        <label class="form-label font-12 font-semibold">Turno de Operação</label>
                        <select name="turno" class="form-select form-select-sm">
                            <option value="matutino" <?php echo ($turnoAtual === 'matutino') ? 'selected' : ''; ?>>Matutino (Manhã)</option>
                            <option value="vespertino" <?php echo ($turnoAtual === 'vespertino') ? 'selected' : ''; ?>>Vespertino (Tarde)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-12 font-semibold">Fundo de Troco Inicial (Gaveta)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">R$</span>
                            <input type="text" name="fundo_troco_inicial" class="form-control font-tabular input-money" value="50,00" required>
                        </div>
                        <div class="form-text font-11 text-muted">Informe o valor físico em dinheiro alocado na gaveta no início do turno.</div>
                    </div>
                </div>
                <div class="modal-footer-custom">
                    <button type="button" class="btn btn-enterprise btn-secondary btn-sm" onclick="fecharModal('modalAbrirCaixa')">Cancelar</button>
                    <button type="submit" class="btn btn-enterprise btn-primary btn-sm">Confirmar Abertura</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Pix Dinâmico no Balcão -->
<div class="modal-backdrop-custom d-none" id="modalPixBalcao">
    <div class="modal-card-custom text-center" style="max-width: 400px;">
        <div class="modal-header-custom">
            <h2 class="modal-title-custom text-primary">Pagamento Pix Balcão</h2>
            <button type="button" class="modal-close-custom" onclick="cancelarModalPixBalcao()">✕</button>
        </div>
        <div class="modal-body-custom">
            <div class="font-12 text-secondary mb-2">Apresente o QR Code abaixo ao cliente:</div>
            <div id="pixContaInfo" class="font-11 text-secondary mb-2 d-none"></div>
            <div class="p-2 border rounded bg-white d-inline-block mb-2">
                <img id="pixQrCodeImg" src="" alt="QR Code Pix" width="200" height="200" style="object-fit: contain;">
            </div>
            <div class="d-flex align-items-center justify-content-center gap-3 mb-2">
                <div class="font-18 font-bold text-dark font-tabular" id="pixValorDisplay">R$ 0,00</div>
                <span class="code-tag font-tabular" id="pixTimerPdv" style="font-size: 11px;">30:00</span>
            </div>
            <div class="input-group input-group-sm mb-2">
                <input type="text" id="pixBrcodeInput" class="form-control font-monospace font-11" readonly>
                <button type="button" class="btn btn-enterprise btn-secondary" onclick="copiarPixBrcode()">Copiar</button>
            </div>
            <div class="d-flex align-items-center justify-content-center gap-2 font-11 text-muted" id="pixStatusContainer">
                <span class="spinner-grow spinner-grow-sm text-primary" id="pixStatusSpinner" role="status" aria-hidden="true" style="width: 9px; height: 9px;"></span>
                <span id="pixStatusMsg">Aguardando liquidação bancária...</span>
            </div>
        </div>
        <div class="modal-footer-custom justify-content-center">
            <button type="button" class="btn btn-enterprise btn-secondary btn-sm" onclick="cancelarModalPixBalcao()">Cancelar</button>
            <button type="button" class="btn btn-enterprise btn-primary btn-sm" id="btnConfirmarPixBalcao" onclick="confirmarVendaPixAposPagamento()">Confirmar e Finalizar Venda</button>
        </div>
    </div>
</div>

<!-- Modal: Pós-Venda (Sucesso e Comprovante) -->
<div class="modal-backdrop-custom d-none" id="modalPosVenda">
    <div class="modal-card-custom text-center" style="max-width: 380px;">
        <div class="modal-header-custom">
            <h2 class="modal-title-custom text-success">✓ Venda Concluída!</h2>
            <button type="button" class="modal-close-custom" onclick="fecharModal('modalPosVenda')">✕</button>
        </div>
        <div class="modal-body-custom py-3">
            <div class="font-13 text-secondary mb-1">Venda <span id="posVendaId" class="code-tag font-semibold">#0</span></div>
            <div class="font-22 font-bold text-dark font-tabular mb-2" id="posVendaTotal">R$ 0,00</div>
            
            <div id="posVendaTrocoBox" class="p-2 bg-light border rounded mb-3 d-none">
                <div class="font-11 text-secondary">Troco a Devolver:</div>
                <div class="font-20 font-bold text-dark font-tabular" id="posVendaTroco">R$ 0,00</div>
            </div>

            <div class="d-flex flex-column gap-2">
                <button type="button" id="btnImprimirComprovante" class="btn btn-enterprise btn-primary btn-sm py-2" onclick="imprimirComprovanteIframe()">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" class="me-1"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1"/></svg>
                    Imprimir / Salvar PDF (80mm)
                </button>
                <div class="d-flex justify-content-center gap-3 font-11 mt-1">
                    <a id="btnComprovanteAba" href="#" target="_blank" class="text-secondary text-decoration-none" title="Visualizar comprovante em tela cheia">
                        ↗ Visualizar comprovante em tela cheia
                    </a>
                </div>
                <button type="button" class="btn btn-enterprise btn-primary btn-sm py-2 mt-2" onclick="fecharModal('modalPosVenda')">
                    Nova Venda (F2)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================
     SCRIPTS JAVASCRIPT REATIVOS DO PDV
     ======================================================================== -->
<script>
const COLAB_AVATAR_PLACEHOLDER = "data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20viewBox%3D%270%200%2028%2028%27%3E%3Crect%20width%3D%2728%27%20height%3D%2728%27%20rx%3D%274%27%20fill%3D%27%23f1f5f9%27%2F%3E%3Ccircle%20cx%3D%2714%27%20cy%3D%2710.5%27%20r%3D%274.5%27%20fill%3D%27%2394a3b8%27%2F%3E%3Cpath%20d%3D%27M6%2024c0-4.2%203.6-7%208-7s8%202.8%208%207%27%20fill%3D%27%2394a3b8%27%2F%3E%3C%2Fsvg%3E";
let carrinho = [];
let formaPagamentoAtual = 'dinheiro';
let clienteTipoAtual = 'anonimo';
let alunoSelecionado = null;
let colaboradorSelecionado = null;
let sessaoCaixaId = <?php echo (int)($sessaoAberta['id'] ?? 0); ?>;
let caixaAberto = <?php echo $caixaAberto ? 'true' : 'false'; ?>;
let csrfToken = "<?php echo $csrfToken; ?>";
let baseUrl = "<?php echo $baseUrl; ?>";
let ultimaVendaIdConcluida = null;
let pdvPixTxidAtual = null;
let pdvPixProvedor = 'mock';
let pdvPixConfirmado = false;
let pdvPixConfirmacaoManual = false;
let pdvPixPollingInterval = null;
let pdvPixTimerInterval = null;
let pdvPixSegundosRestantes = 900;

/**
 * Dispara a impressão do comprovante térmico sem abrir novas abas ou bloquear o operador
 */
function imprimirComprovanteIframe(vendaId = null) {
    const id = vendaId || ultimaVendaIdConcluida;
    if (!id) return;

    const url = `${baseUrl}/operacional/pdv/comprovante/${id}?autoprint=1`;

    const btnPrint = document.getElementById('btnImprimirComprovante');
    const originalHtml = btnPrint ? btnPrint.innerHTML : '';
    if (btnPrint) {
        btnPrint.disabled = true;
        btnPrint.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Abrindo Impressão...';
    }

    const restaurarBotao = () => {
        if (btnPrint) {
            btnPrint.disabled = false;
            btnPrint.innerHTML = originalHtml;
        }
    };

    let iframe = document.getElementById('iframeImpressaoPdv');
    if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'iframeImpressaoPdv';
        iframe.style.position = 'fixed';
        iframe.style.top = '-9999px';
        iframe.style.left = '-9999px';
        iframe.style.width = '1px';
        iframe.style.height = '1px';
        iframe.style.border = 'none';
        iframe.style.opacity = '0';
        document.body.appendChild(iframe);
    }

    iframe.onload = function() {
        setTimeout(function() {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (err) {
                console.warn('Impressão direta via iframe não permitida pelo navegador, abrindo janela:', err);
                window.open(url, '_blank');
            } finally {
                restaurarBotao();
            }
        }, 300);
    };

    iframe.onerror = function() {
        restaurarBotao();
        window.open(url, '_blank');
    };

    iframe.src = url;
}

// Inicia escutas de atalhos de teclado (F2, F3, F4, F8, F9, F10, Esc)
document.addEventListener('keydown', function(e) {
    if (e.key === 'F2') {
        e.preventDefault();
        fecharModal('modalPosVenda');
        limparCarrinho();
        const inp = document.getElementById('pdvBuscaInput');
        if (inp) {
            inp.focus();
            inp.select();
        }
    } else if (e.key === 'F3') {
        e.preventDefault();
        const inp = document.getElementById('pdvBuscaInput');
        if (inp) {
            inp.focus();
            inp.select();
        }
    } else if (e.key === 'F4' || e.key === 'F10') {
        e.preventDefault();
        processarFinalizacaoVenda();
    } else if (e.key === 'F7') {
        e.preventDefault();
        window.location.href = `${baseUrl}/operacional/caixa?turno=<?php echo urlencode($turnoAtual); ?>`;
    } else if (e.key === 'F8') {
        e.preventDefault();
        window.location.href = `${baseUrl}/operacional/estornos`;
    } else if (e.key === 'F9') {
        e.preventDefault();
        window.location.href = `${baseUrl}/estoque/perdas`;
    } else if (e.key === 'Escape') {
        fecharTodosModais();
    }
});

function fecharTodosModais() {
    pararMonitoramentoPixPdv();
    document.querySelectorAll('.modal-backdrop-custom').forEach(m => m.classList.add('d-none'));
}

function fecharModal(modalId) {
    if (modalId === 'modalPixBalcao') {
        pararMonitoramentoPixPdv();
    }
    const modal = document.getElementById(modalId);
    if (!modal) return;
    if (modal.classList.contains('modal-backdrop-custom') || !modal.classList.contains('modal')) {
        modal.classList.add('d-none');
        return;
    }
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const m = bootstrap.Modal.getInstance(modal);
        if (m) m.hide();
    }
}
window.fecharModal = fecharModal;

function abrirModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    if (modal.classList.contains('modal-backdrop-custom') || !modal.classList.contains('modal')) {
        modal.classList.remove('d-none');
        return;
    }
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
}
window.abrirModal = abrirModal;

function filtrarCategoria(catId, btn) {
    document.querySelectorAll('.pdv-cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const cards = document.querySelectorAll('.pdv-prod-card');
    cards.forEach(c => {
        if (catId === 'todas' || c.getAttribute('data-categoria') == catId) {
            c.style.display = 'flex';
        } else {
            c.style.display = 'none';
        }
    });
}

function filtrarTexto(termo) {
    termo = termo.toLowerCase().trim();
    const cards = document.querySelectorAll('.pdv-prod-card');
    cards.forEach(c => {
        const nome = (c.getAttribute('data-nome') || '').toLowerCase();
        const codigo = (c.getAttribute('data-codigo') || '').toLowerCase();
        if (!termo || nome.includes(termo) || codigo.includes(termo)) {
            c.style.display = 'flex';
        } else {
            c.style.display = 'none';
        }
    });
}

function adicionarAoCarrinho(prodId) {
    const card = document.querySelector(`.pdv-prod-card[data-id="${prodId}"]`);
    if (!card || card.classList.contains('disabled')) return;

    const nome = card.getAttribute('data-nome');
    const preco = parseFloat(card.getAttribute('data-preco'));
    const estoque = parseInt(card.getAttribute('data-estoque'), 10);
    const alergenos = card.getAttribute('data-alergenos') || '';
    const alergenoIds = alergenos
        .split(',')
        .map(v => parseInt(v, 10))
        .filter(v => Number.isInteger(v) && v > 0);
    let alergenosLista = [];
    try {
        const brutoJson = card.getAttribute('data-alergenos-json') || '[]';
        const parsed = JSON.parse(brutoJson);
        if (Array.isArray(parsed)) {
            alergenosLista = parsed;
        }
    } catch (e) {
        alergenosLista = [];
    }

    let itemAdicionado = null;
    const index = carrinho.findIndex(it => it.produto_id === prodId);
    if (index >= 0) {
        if (carrinho[index].quantidade + 1 > estoque) {
            window.alertaAcao({ titulo: 'Estoque Insuficiente', mensagem: `Apenas ${estoque} unidades disponíveis em estoque.`, tipo: 'warning' });
            return;
        }
        carrinho[index].quantidade += 1;
        itemAdicionado = carrinho[index];
    } else {
        if (estoque < 1) {
            window.alertaAcao({ titulo: 'Produto Esgotado', mensagem: 'Item sem saldo disponível no momento.', tipo: 'warning' });
            return;
        }
        itemAdicionado = {
            produto_id: prodId,
            descricao: nome,
            preco_unitario: preco,
            quantidade: 1,
            estoque_max: estoque,
            alergenos: alergenos,
            alergeno_ids: alergenoIds,
            alergenos_lista: alergenosLista
        };
        carrinho.push(itemAdicionado);
    }

    renderizarCarrinho();
    verificarAlergenosComAluno(itemAdicionado);
}

function alterarQuantidadeItem(prodId, delta) {
    const index = carrinho.findIndex(it => it.produto_id === prodId);
    if (index < 0) return;

    const novaQtd = carrinho[index].quantidade + delta;
    if (novaQtd <= 0) {
        carrinho.splice(index, 1);
    } else if (novaQtd > carrinho[index].estoque_max) {
        window.alertaAcao({ titulo: 'Estoque Insuficiente', mensagem: `Apenas ${carrinho[index].estoque_max} unidades disponíveis em estoque.`, tipo: 'warning' });
        return;
    } else {
        carrinho[index].quantidade = novaQtd;
    }

    renderizarCarrinho();
}

function removerItemCarrinho(prodId) {
    carrinho = carrinho.filter(it => it.produto_id !== prodId);
    renderizarCarrinho();
}

function limparCarrinho() {
    carrinho = [];
    renderizarCarrinho();
}

function renderizarCarrinho() {
    const itemsList = document.getElementById('cartItemsList');
    const emptyState = document.getElementById('cartEmptyState');
    const countBadge = document.getElementById('cartItemCount');
    const totalDisplay = document.getElementById('cartTotalDisplay');

    if (carrinho.length === 0) {
        itemsList.innerHTML = '';
        emptyState.classList.remove('d-none');
        countBadge.innerText = '0 itens';
        totalDisplay.innerText = 'R$ 0,00';
        const mobBar = document.getElementById('mobilePdvCartBar');
        if (mobBar) mobBar.classList.add('d-none');
        calcularTroco();
        return;
    }

    emptyState.classList.add('d-none');
    let total = 0;
    let html = '';

    carrinho.forEach(it => {
        const subtotal = it.quantidade * it.preco_unitario;
        total += subtotal;

        html += `
            <div class="pdv-cart-item">
                <div style="flex: 1; padding-right: 8px; min-width: 0;">
                    <div class="pdv-cart-item-title" title="${escapeHtmlPdv(it.descricao)}">${escapeHtmlPdv(it.descricao)}</div>
                    <div class="pdv-cart-item-desc font-tabular">R$ ${it.preco_unitario.toFixed(2).replace('.', ',')} un</div>
                </div>
                <div class="pdv-cart-controls">
                    <button type="button" class="pdv-qty-btn" onclick="alterarQuantidadeItem(${it.produto_id}, -1)">-</button>
                    <span class="font-tabular font-bold px-1.5 font-13" style="min-width: 24px; text-align: center;">${it.quantidade}</span>
                    <button type="button" class="pdv-qty-btn" onclick="alterarQuantidadeItem(${it.produto_id}, 1)">+</button>
                    <span class="font-tabular font-bold font-14 text-dark ms-2" style="min-width: 72px; text-align: right;">
                        R$ ${subtotal.toFixed(2).replace('.', ',')}
                    </span>
                    <button type="button" class="btn btn-link text-danger p-0 ms-1 font-14" onclick="removerItemCarrinho(${it.produto_id})" title="Remover">✕</button>
                </div>
            </div>
        `;
    });

    itemsList.innerHTML = html;
    countBadge.innerText = `${carrinho.length} item(ns)`;
    totalDisplay.innerText = `R$ ${total.toFixed(2).replace('.', ',')}`;
    const mobBar = document.getElementById('mobilePdvCartBar');
    const mobCount = document.getElementById('mobilePdvCount');
    const mobTotal = document.getElementById('mobilePdvTotal');
    if (mobBar && mobCount && mobTotal) {
        const qtdTotal = carrinho.reduce((acc, cur) => acc + cur.quantidade, 0);
        mobCount.innerText = `${qtdTotal} item(ns)`;
        mobTotal.innerText = `R$ ${total.toFixed(2).replace('.', ',')}`;
        if (window.innerWidth <= 960 && carrinho.length > 0) {
            mobBar.classList.remove('d-none');
        } else {
            mobBar.classList.add('d-none');
        }
    }
    calcularTroco();
    atualizarDemonstrativoSaldo();
}

function trocarTipoCliente(tipo) {
    if (tipo === 'avulso' || tipo === 'venda_avulsa' || tipo === 'avulsa') {
        tipo = 'anonimo';
    }
    clienteTipoAtual = tipo;
    let rad = document.getElementById('tipo' + tipo.charAt(0).toUpperCase() + tipo.slice(1));
    if (!rad && tipo === 'anonimo') {
        rad = document.getElementById('tipoAnonimo') || document.getElementById('tipoAvulso');
    }
    if (rad) rad.checked = true;

    document.getElementById('boxClienteAluno').classList.toggle('d-none', tipo !== 'aluno');
    document.getElementById('boxClienteColaborador').classList.toggle('d-none', tipo !== 'colaborador');

    const btnSaldo = document.getElementById('btnPaySaldo');
    const payMethodsContainer = document.getElementById('pdvPayMethodsContainer');

    if (tipo === 'aluno') {
        if (btnSaldo) btnSaldo.classList.remove('d-none');
        if (payMethodsContainer) payMethodsContainer.classList.add('has-saldo');
    } else {
        if (btnSaldo) btnSaldo.classList.add('d-none');
        if (payMethodsContainer) payMethodsContainer.classList.remove('has-saldo');
        if (formaPagamentoAtual === 'saldo') {
            selecionarFormaPagamento('dinheiro');
        }
    }
}

function selecionarFormaPagamento(forma) {
    formaPagamentoAtual = forma;
    document.querySelectorAll('.pdv-pay-btn').forEach(b => b.classList.remove('active'));

    const detailsDinheiro = document.getElementById('payDetailsDinheiro');
    const detailsSaldo = document.getElementById('payDetailsSaldo');

    if (forma === 'dinheiro') {
        document.getElementById('btnPayDinheiro')?.classList.add('active');
        if (detailsDinheiro) detailsDinheiro.classList.remove('d-none');
        if (detailsSaldo) detailsSaldo.classList.add('d-none');
    } else if (forma === 'pix_balcao') {
        document.getElementById('btnPayPix')?.classList.add('active');
        if (detailsDinheiro) detailsDinheiro.classList.add('d-none');
        if (detailsSaldo) detailsSaldo.classList.add('d-none');
    } else if (forma === 'saldo') {
        document.getElementById('btnPaySaldo')?.classList.add('active');
        if (detailsDinheiro) detailsDinheiro.classList.add('d-none');
        if (detailsSaldo) detailsSaldo.classList.remove('d-none');
        atualizarDemonstrativoSaldo();
    }
}

function atualizarDemonstrativoSaldo() {
    const saldoDisponivel = alunoSelecionado ? (parseFloat(alunoSelecionado.saldo_atual) || 0) : 0;
    const total = carrinho.reduce((acc, it) => acc + (it.quantidade * it.preco_unitario), 0);
    const restante = saldoDisponivel - total;

    const dispDisp = document.getElementById('displaySaldoDisponivel');
    const dispDeb = document.getElementById('displaySaldoDebito');
    const dispRest = document.getElementById('displaySaldoRestante');
    const alertInsuf = document.getElementById('alertaSaldoInsuficiente');
    const lblRest = document.getElementById('lblSaldoRestante');

    if (dispDisp) dispDisp.innerText = `R$ ${saldoDisponivel.toFixed(2).replace('.', ',')}`;
    if (dispDeb) dispDeb.innerText = `R$ ${total.toFixed(2).replace('.', ',')}`;

    if (dispRest) {
        dispRest.innerText = `R$ ${Math.abs(restante).toFixed(2).replace('.', ',')}`;
        if (restante < 0) {
            dispRest.className = 'font-13 font-tabular font-bold text-danger';
            if (lblRest) lblRest.innerText = 'Faltam:';
            if (alertInsuf) alertInsuf.classList.remove('d-none');
        } else {
            dispRest.className = 'font-13 font-tabular font-bold text-dark';
            if (lblRest) lblRest.innerText = 'Saldo Restante:';
            if (alertInsuf) alertInsuf.classList.add('d-none');
        }
    }
}

function calcularTroco() {
    const total = carrinho.reduce((acc, it) => acc + (it.quantidade * it.preco_unitario), 0);
    const recInput = document.getElementById('inputValorRecebido');
    const displayTroco = document.getElementById('displayTroco');

    if (!recInput) return;
    
    let recValor = 0;
    const raw = (recInput.value || '').trim();
    if (typeof converterMoedaParaFloat === 'function') {
        recValor = converterMoedaParaFloat(raw);
    } else {
        const digits = raw.replace(/\D/g, '');
        recValor = digits ? (parseInt(digits, 10) / 100) : 0;
    }

    if (recValor >= total && total > 0) {
        const troco = recValor - total;
        displayTroco.innerText = `R$ ${troco.toFixed(2).replace('.', ',')}`;
        displayTroco.className = 'font-14 font-tabular font-bold text-dark';
    } else if (recValor > 0 && recValor < total) {
        const falta = total - recValor;
        displayTroco.innerText = `Falta R$ ${falta.toFixed(2).replace('.', ',')}`;
        displayTroco.className = 'font-14 font-tabular font-bold text-danger';
    } else {
        displayTroco.innerText = 'R$ 0,00';
        displayTroco.className = 'font-14 font-tabular font-bold text-muted';
    }
}

function definirRecebidoExato() {
    const total = carrinho.reduce((acc, it) => acc + (it.quantidade * it.preco_unitario), 0);
    const recInput = document.getElementById('inputValorRecebido');
    if (recInput) {
        recInput.value = total.toFixed(2).replace('.', ',');
        calcularTroco();
    }
}

function somarRecebido(valor) {
    const recInput = document.getElementById('inputValorRecebido');
    if (!recInput) return;
    const raw = (recInput.value || '').trim();
    let atual = 0;
    if (typeof converterMoedaParaFloat === 'function') {
        atual = converterMoedaParaFloat(raw);
    } else {
        const digits = raw.replace(/\D/g, '');
        atual = digits ? (parseInt(digits, 10) / 100) : 0;
    }
    recInput.value = (atual + valor).toFixed(2).replace('.', ',');
    calcularTroco();
}

// Utilitários e Estado da Busca de Clientes no PDV (escopo global)
function escapeHtmlPdv(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

let _ultimosColabsPdv = [];
let _ultimosAlunosPdv = [];
let timerBuscaColab = null;
let timerBuscaAluno = null;
let reqSeqColab = 0;
let reqSeqAluno = 0;

function selecionarColaboradorPorIndice(idx) {
    if (_ultimosColabsPdv[idx]) {
        selecionarColaborador(_ultimosColabsPdv[idx]);
    }
}

function selecionarAlunoPorIndice(idx) {
    if (_ultimosAlunosPdv[idx]) {
        selecionarAluno(_ultimosAlunosPdv[idx]);
    }
}

function tratarTeclaBuscaCliente(event, tipo) {
    if (!event) return;
    const listaId = tipo === 'aluno' ? 'listaSugestoesAluno' : 'listaSugestoesColab';
    const lista = document.getElementById(listaId);

    if (event.key === 'Escape') {
        if (lista) lista.classList.add('d-none');
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        if (!lista || lista.classList.contains('d-none')) {
            return;
        }
        if (tipo === 'aluno' && _ultimosAlunosPdv.length > 0) {
            selecionarAlunoPorIndice(0);
        } else if (tipo === 'colaborador' && _ultimosColabsPdv.length > 0) {
            selecionarColaboradorPorIndice(0);
        }
    }
}

document.addEventListener('click', function(e) {
    const boxAluno = document.getElementById('boxClienteAluno');
    const listaAluno = document.getElementById('listaSugestoesAluno');
    if (boxAluno && listaAluno && !boxAluno.contains(e.target)) {
        listaAluno.classList.add('d-none');
    }

    const boxColab = document.getElementById('boxClienteColaborador');
    const listaColab = document.getElementById('listaSugestoesColab');
    if (boxColab && listaColab && !boxColab.contains(e.target)) {
        listaColab.classList.add('d-none');
    }
});

// Busca Live de Colaboradores
function buscarColaboradoresLive(termo) {
    clearTimeout(timerBuscaColab);
    const reqId = ++reqSeqColab;
    const lista = document.getElementById('listaSugestoesColab');
    if (!lista) return;

    const termoLimpo = (termo || '').trim();
    if (termoLimpo.length < 2) {
        _ultimosColabsPdv = [];
        lista.classList.add('d-none');
        return;
    }

    timerBuscaColab = setTimeout(() => {
        fetch(`${baseUrl}/operacional/pdv/colaborador/buscar?busca=${encodeURIComponent(termoLimpo)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(data => {
                if (reqId !== reqSeqColab) return;
                if (!data.sucesso || !data.dados || data.dados.length === 0) {
                    _ultimosColabsPdv = [];
                    lista.innerHTML = '<div class="list-group-item font-11 text-muted">Nenhum colaborador localizado.</div>';
                    lista.classList.remove('d-none');
                    return;
                }

                _ultimosColabsPdv = data.dados;
                let html = '';
                data.dados.forEach((c, idx) => {
                    html += `
                        <a href="javascript:void(0)" class="list-group-item list-group-item-action py-2" onclick="selecionarColaboradorPorIndice(${idx})">
                            <div class="d-flex align-items-center justify-content-between">
                                <strong class="font-12">${escapeHtmlPdv(c.nome)}</strong>
                                <span class="badge bg-light text-dark font-10">${escapeHtmlPdv(c.cargo || 'Funcionário')}</span>
                            </div>
                            <div class="font-10 text-muted">Mat: ${escapeHtmlPdv(c.matricula_funcional)}</div>
                        </a>
                    `;
                });
                lista.innerHTML = html;
                lista.classList.remove('d-none');
            })
            .catch(() => {
                if (reqId !== reqSeqColab) return;
                _ultimosColabsPdv = [];
                lista.innerHTML = '<div class="list-group-item font-11 text-danger">Erro ao buscar colaborador. Tente novamente.</div>';
                lista.classList.remove('d-none');
            });
    }, 250);
}

function selecionarColaborador(colab) {
    colaboradorSelecionado = colab;
    document.getElementById('listaSugestoesColab')?.classList.add('d-none');
    const buscaInp = document.getElementById('buscaColabPdv');
    if (buscaInp) buscaInp.value = colab.nome;

    const elNome = document.getElementById('colabSelNome');
    if (elNome) elNome.innerText = colab.nome;
    const elCargo = document.getElementById('colabSelCargo');
    if (elCargo) elCargo.innerText = colab.cargo || 'Funcionário';
    const elMat = document.getElementById('colabSelMat');
    if (elMat) elMat.innerText = colab.matricula_funcional;
    const elFoto = document.getElementById('colabSelFoto');
    if (elFoto) {
        elFoto.onerror = function() {
            this.onerror = null;
            this.src = COLAB_AVATAR_PLACEHOLDER;
        };
        elFoto.src = colab.foto_url ? `${baseUrl}/${colab.foto_url}` : COLAB_AVATAR_PLACEHOLDER;
        elFoto.alt = colab.nome || 'Foto do colaborador';
    }
    document.getElementById('wrapBuscaColab')?.classList.add('d-none');
    document.getElementById('colabSelecionadoCard')?.classList.remove('d-none');
}

function limparSelecaoColaborador() {
    clearTimeout(timerBuscaColab);
    reqSeqColab++;
    _ultimosColabsPdv = [];
    colaboradorSelecionado = null;
    const buscaInp = document.getElementById('buscaColabPdv');
    if (buscaInp) buscaInp.value = '';
    const elNome = document.getElementById('colabSelNome');
    if (elNome) elNome.innerText = '';
    const elCargo = document.getElementById('colabSelCargo');
    if (elCargo) elCargo.innerText = '';
    const elMat = document.getElementById('colabSelMat');
    if (elMat) elMat.innerText = '';
    const elFoto = document.getElementById('colabSelFoto');
    if (elFoto) {
        elFoto.onerror = null;
        elFoto.src = COLAB_AVATAR_PLACEHOLDER;
        elFoto.alt = 'Foto do colaborador';
    }
    document.getElementById('wrapBuscaColab')?.classList.remove('d-none');
    document.getElementById('colabSelecionadoCard')?.classList.add('d-none');
    document.getElementById('listaSugestoesColab')?.classList.add('d-none');
    if (buscaInp) buscaInp.focus();
}

// Busca Live de Alunos
function buscarAlunosLive(termo) {
    clearTimeout(timerBuscaAluno);
    const reqId = ++reqSeqAluno;
    const lista = document.getElementById('listaSugestoesAluno');
    if (!lista) return;

    const termoLimpo = (termo || '').trim();
    if (termoLimpo.length < 2) {
        _ultimosAlunosPdv = [];
        lista.classList.add('d-none');
        return;
    }

    timerBuscaAluno = setTimeout(() => {
        fetch(`${baseUrl}/operacional/pdv/aluno/buscar?busca=${encodeURIComponent(termoLimpo)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(data => {
                if (reqId !== reqSeqAluno) return;
                if (!data.sucesso || !data.dados || data.dados.length === 0) {
                    _ultimosAlunosPdv = [];
                    lista.innerHTML = '<div class="list-group-item font-11 text-muted">Nenhum aluno localizado.</div>';
                    lista.classList.remove('d-none');
                    return;
                }

                _ultimosAlunosPdv = data.dados;
                let html = '';
                data.dados.forEach((a, idx) => {
                    html += `
                        <a href="javascript:void(0)" class="list-group-item list-group-item-action py-2" onclick="selecionarAlunoPorIndice(${idx})">
                            <div class="d-flex align-items-center justify-content-between">
                                <strong class="font-12">${escapeHtmlPdv(a.nome)}</strong>
                                <span class="badge bg-light text-dark font-10">${escapeHtmlPdv(a.nome_turma || '')}</span>
                            </div>
                            <div class="font-10 text-muted">Matrícula: ${escapeHtmlPdv(a.matricula)}</div>
                        </a>
                    `;
                });
                lista.innerHTML = html;
                lista.classList.remove('d-none');
            })
            .catch(() => {
                if (reqId !== reqSeqAluno) return;
                _ultimosAlunosPdv = [];
                lista.innerHTML = '<div class="list-group-item font-11 text-danger">Erro ao buscar aluno. Tente novamente.</div>';
                lista.classList.remove('d-none');
            });
    }, 250);
}

let _avisoRestricaoLivreAlunoId = null;

function selecionarAluno(aluno) {
    alunoSelecionado = aluno;
    _avisoRestricaoLivreAlunoId = null;
    document.getElementById('listaSugestoesAluno')?.classList.add('d-none');
    const buscaInp = document.getElementById('buscaAlunoPdv');
    if (buscaInp) buscaInp.value = aluno.nome;

    const elNome = document.getElementById('alunoSelNome');
    if (elNome) elNome.innerText = aluno.nome;
    const elTurma = document.getElementById('alunoSelTurma');
    if (elTurma) elTurma.innerText = aluno.nome_turma || 'Geral';

    const saldoEl = document.getElementById('alunoSelSaldo');
    if (saldoEl) {
        saldoEl.innerText = `R$ ${(parseFloat(aluno.saldo_atual) || 0).toFixed(2).replace('.', ',')}`;
    }

    const restricoes = (aluno.restricoes_nomes || aluno.alergenos_resumo || '').trim();
    const alergiasDiv = document.getElementById('alunoSelAlergias');
    if (alergiasDiv) {
        if (restricoes) {
            alergiasDiv.innerText = `Alergia: ${restricoes}`;
            alergiasDiv.className = 'font-10 text-danger font-semibold text-truncate';
            alergiasDiv.title = `Alergias: ${restricoes}`;
        } else {
            alergiasDiv.innerText = 'Sem restrições';
            alergiasDiv.className = 'font-10 text-success text-truncate';
            alergiasDiv.title = 'Sem restrições alimentares';
        }
    }

    document.getElementById('wrapBuscaAluno')?.classList.add('d-none');
    document.getElementById('alunoSelecionadoCard')?.classList.remove('d-none');
    atualizarDemonstrativoSaldo();
    verificarAlergenosComAluno();
}

function limparSelecaoAluno() {
    clearTimeout(timerBuscaAluno);
    reqSeqAluno++;
    _ultimosAlunosPdv = [];
    _avisoRestricaoLivreAlunoId = null;
    alunoSelecionado = null;
    const buscaInp = document.getElementById('buscaAlunoPdv');
    if (buscaInp) buscaInp.value = '';
    document.getElementById('wrapBuscaAluno')?.classList.remove('d-none');
    document.getElementById('alunoSelecionadoCard')?.classList.add('d-none');
    document.getElementById('listaSugestoesAluno')?.classList.add('d-none');
    if (formaPagamentoAtual === 'saldo') {
        selecionarFormaPagamento('dinheiro');
    }
    atualizarDemonstrativoSaldo();
    if (buscaInp) buscaInp.focus();
}

function verificarAlergenosComAluno(itemFoco = null) {
    if (!alunoSelecionado) return;

    const itensParaAnalise = itemFoco ? [itemFoco] : carrinho;
    if (!Array.isArray(itensParaAnalise) || itensParaAnalise.length === 0) return;

    const brutoIds = Array.isArray(alunoSelecionado.restricao_ids)
        ? alunoSelecionado.restricao_ids
        : (Array.isArray(alunoSelecionado.alergenos_ids) ? alunoSelecionado.alergenos_ids : []);
    const restricaoIds = new Set(
        brutoIds.map(v => parseInt(v, 10)).filter(v => Number.isInteger(v) && v > 0)
    );
    const restricoesTexto = (alunoSelecionado.restricoes_nomes || alunoSelecionado.alergenos_resumo || '').trim();

    if (restricaoIds.size > 0) {
        const conflitosCriticos = [];

        itensParaAnalise.forEach(it => {
            const prodIds = Array.isArray(it.alergeno_ids)
                ? it.alergeno_ids.map(v => parseInt(v, 10)).filter(v => Number.isInteger(v) && v > 0)
                : (it.alergenos || '').split(',').map(v => parseInt(v, 10)).filter(v => Number.isInteger(v) && v > 0);

            const idsConflito = prodIds.filter(id => restricaoIds.has(id));
            if (idsConflito.length > 0) {
                const listaNomes = Array.isArray(it.alergenos_lista) ? it.alergenos_lista : [];
                const nomesConflito = idsConflito.map(id => {
                    const encontrado = listaNomes.find(a => parseInt(a.id, 10) === id);
                    return encontrado && encontrado.nome ? encontrado.nome : `Alérgeno #${id}`;
                });
                conflitosCriticos.push(`${it.descricao} (${nomesConflito.join(', ')})`);
            }
        });

        if (conflitosCriticos.length > 0) {
            window.alertaAcao({
                titulo: 'Alerta Crítico de Alergia',
                mensagem: `Atenção: o aluno ${alunoSelecionado.nome} possui restrição alimentar conflitante com item(ns) do pedido: ${conflitosCriticos.join('; ')}.`,
                tipo: 'danger'
            });
        }
        return;
    }

    if (restricoesTexto !== '' && _avisoRestricaoLivreAlunoId !== alunoSelecionado.id) {
        _avisoRestricaoLivreAlunoId = alunoSelecionado.id;
        window.alertaAcao({
            titulo: 'Aviso de Restrição Alimentar (Conferência Manual)',
            mensagem: `O aluno ${alunoSelecionado.nome} possui restrição textual registrada (${restricoesTexto}) sem vínculo estruturado por ingrediente. Confira os itens antes de concluir.`,
            tipo: 'info'
        });
    }
}

// Finalização da Venda
function processarFinalizacaoVenda() {
    if (!caixaAberto) {
        window.alertaAcao({ titulo: 'Caixa Fechado', mensagem: 'O caixa do turno está fechado. Abra a sessão de caixa antes de realizar vendas.', tipo: 'warning' });
        abrirModal('modalAbrirCaixa');
        return;
    }

    if (carrinho.length === 0) {
        window.alertaAcao({ titulo: 'Cesta Vazia', mensagem: 'Adicione itens à cesta de compras antes de finalizar.', tipo: 'warning' });
        return;
    }

    const total = carrinho.reduce((acc, it) => acc + (it.quantidade * it.preco_unitario), 0);

    if (formaPagamentoAtual === 'dinheiro') {
        const recInput = document.getElementById('inputValorRecebido');
        const recValor = parseFloat(recInput ? recInput.value.replace(/\./g, '').replace(',', '.') : '0') || 0;
        if (recValor < total) {
            window.alertaAcao({ titulo: 'Valor Insuficiente', mensagem: `O valor recebido em dinheiro (R$ ${recValor.toFixed(2).replace('.', ',')}) é menor que o total da venda (R$ ${total.toFixed(2).replace('.', ',')}).`, tipo: 'warning' });
            return;
        }
        submeterVendaServidor(recValor);
    } else if (formaPagamentoAtual === 'pix_balcao') {
        abrirModalPixBalcao(total);
    } else if (formaPagamentoAtual === 'saldo') {
        if (!alunoSelecionado) {
            window.alertaAcao({ titulo: 'Aluno não Selecionado', mensagem: 'Para pagar com saldo da carteira, selecione um aluno na aba Aluno.', tipo: 'warning' });
            return;
        }
        const saldoDisponivel = parseFloat(alunoSelecionado.saldo_atual) || 0;
        if (saldoDisponivel < total) {
            window.alertaAcao({ titulo: 'Saldo Insuficiente', mensagem: `Saldo insuficiente na carteira (Saldo atual: R$ ${saldoDisponivel.toFixed(2).replace('.', ',')}, Total da compra: R$ ${total.toFixed(2).replace('.', ',')}).`, tipo: 'warning' });
            return;
        }
        submeterVendaServidor(0.0);
    }
}

function submeterVendaServidor(valorRecebido) {
    const btn = document.getElementById('btnFinalizarVenda');
    btn.disabled = true;
    btn.innerText = 'Processando venda...';

    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('sessao_caixa_id', sessaoCaixaId);
    formData.append('forma_pagamento', formaPagamentoAtual);

    let tipoVenda = 'avulso_aluno';
    if (clienteTipoAtual === 'colaborador') {
        tipoVenda = 'avulso_colaborador';
    }
    formData.append('tipo_venda', tipoVenda);
    formData.append('aluno_id', alunoSelecionado ? alunoSelecionado.id : '');
    formData.append('colaborador_id', colaboradorSelecionado ? colaboradorSelecionado.id : '');
    formData.append('valor_dinheiro_recebido', valorRecebido);
    formData.append('itens', JSON.stringify(carrinho));
    if (formaPagamentoAtual === 'pix_balcao' && pdvPixTxidAtual) {
        formData.append('pix_txid', pdvPixTxidAtual);
        if (pdvPixConfirmacaoManual) {
            formData.append('pix_confirmacao_manual', '1');
        }
    }

    fetch(`${baseUrl}/operacional/pdv/finalizar`, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerText = 'Concluir Venda (F4)';

        if (!data.sucesso) {
            window.alertaAcao({ titulo: 'Erro na Venda', mensagem: 'Erro ao finalizar venda: ' + (data.mensagem || 'Falha desconhecida.'), tipo: 'danger' });
            return;
        }

        // Exibe modal pós-venda com segurança defensiva total
        const elPosId = document.getElementById('posVendaId');
        if (elPosId) elPosId.innerText = `#${data.venda_id}`;

        const elPosTotal = document.getElementById('posVendaTotal');
        if (elPosTotal) elPosTotal.innerText = `R$ ${parseFloat(data.total).toFixed(2).replace('.', ',')}`;

        const trocoBox = document.getElementById('posVendaTrocoBox');
        if (trocoBox) {
            if (formaPagamentoAtual === 'dinheiro' && parseFloat(data.troco) > 0) {
                const elTroco = document.getElementById('posVendaTroco');
                if (elTroco) elTroco.innerText = `R$ ${parseFloat(data.troco).toFixed(2).replace('.', ',')}`;
                trocoBox.classList.remove('d-none');
            } else {
                trocoBox.classList.add('d-none');
            }
        }

        ultimaVendaIdConcluida = data.venda_id;

        const elBtnAba = document.getElementById('btnComprovanteAba');
        if (elBtnAba) {
            elBtnAba.href = `${baseUrl}/operacional/pdv/comprovante/${data.venda_id}`;
        }
        
        // Atualiza o estoque em tempo real nos cards do catálogo sem necessidade de F5
        carrinho.forEach(it => {
            const card = document.querySelector(`.pdv-prod-card[data-id="${it.produto_id}"]`);
            if (card) {
                const estoqueAtual = parseInt(card.getAttribute('data-estoque'), 10) || 0;
                const novoEstoque = Math.max(0, estoqueAtual - it.quantidade);
                card.setAttribute('data-estoque', novoEstoque);

                const stockSpan = card.querySelector('.pdv-prod-stock');
                if (stockSpan) {
                    if (novoEstoque <= 0) {
                        card.classList.add('disabled');
                        stockSpan.innerHTML = '<span class="text-danger font-semibold">0 un (Esgotado)</span>';
                    } else {
                        stockSpan.innerText = `${novoEstoque} un`;
                    }
                }
            }
        });

        pararMonitoramentoPixPdv();
        pdvPixTxidAtual = null;
        pdvPixConfirmado = false;
        pdvPixConfirmacaoManual = false;

        limparCarrinho();
        limparSelecaoColaborador();
        limparSelecaoAluno();
        trocarTipoCliente('anonimo');

        // Abre o modal diretamente pela classe d-none sem risco de dependências externas
        const modalPos = document.getElementById('modalPosVenda');
        if (modalPos) {
            modalPos.classList.remove('d-none');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerText = 'Concluir Venda (F4)';
        console.error('Falha na venda:', err);
        window.alertaAcao({ titulo: 'Falha na Comunicação', mensagem: 'Falha na comunicação com o servidor: ' + err.message, tipo: 'danger' });
    });
}

function pararMonitoramentoPixPdv() {
    if (pdvPixPollingInterval) {
        clearInterval(pdvPixPollingInterval);
        pdvPixPollingInterval = null;
    }
    if (pdvPixTimerInterval) {
        clearInterval(pdvPixTimerInterval);
        pdvPixTimerInterval = null;
    }
}

function iniciarTimerPixPdv() {
    if (pdvPixTimerInterval) clearInterval(pdvPixTimerInterval);
    const elTimer = document.getElementById('pixTimerPdv');
    const atualizar = () => {
        if (!elTimer) return;
        if (pdvPixSegundosRestantes <= 0) {
            elTimer.innerText = 'EXPIRADO';
            pararMonitoramentoPixPdv();
            const msgEl = document.getElementById('pixStatusMsg');
            const spinEl = document.getElementById('pixStatusSpinner');
            if (spinEl) spinEl.classList.add('d-none');
            if (msgEl) {
                msgEl.innerText = 'O tempo para pagamento deste Pix expirou.';
                msgEl.style.color = '#b91c1c';
            }
            return;
        }
        const m = Math.floor(pdvPixSegundosRestantes / 60);
        const s = pdvPixSegundosRestantes % 60;
        elTimer.innerText = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
    };

    atualizar();
    pdvPixTimerInterval = setInterval(() => {
        pdvPixSegundosRestantes--;
        atualizar();
    }, 1000);
}

function iniciarPollingPixPdv(txid) {
    if (pdvPixPollingInterval) clearInterval(pdvPixPollingInterval);

    pdvPixPollingInterval = setInterval(async () => {
        try {
            const res = await fetch(`${baseUrl}/operacional/pdv/pix/status/${encodeURIComponent(txid)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();

            if (data.status === 'pago' || data.pago === true) {
                pararMonitoramentoPixPdv();
                pdvPixConfirmado = true;
                pdvPixConfirmacaoManual = false;

                const spinEl = document.getElementById('pixStatusSpinner');
                const msgEl = document.getElementById('pixStatusMsg');
                if (spinEl) spinEl.classList.add('d-none');
                if (msgEl) {
                    msgEl.innerText = 'Pagamento Pix confirmado pelo banco! Finalizando venda...';
                    msgEl.style.color = '#15803d';
                    msgEl.style.fontWeight = '600';
                }

                setTimeout(() => {
                    fecharModal('modalPixBalcao');
                    submeterVendaServidor(0.0);
                }, 350);
            } else if (data.status === 'expirado' || data.status === 'cancelado' || data.status === 'rejeitado') {
                pararMonitoramentoPixPdv();
                const spinEl = document.getElementById('pixStatusSpinner');
                const msgEl = document.getElementById('pixStatusMsg');
                if (spinEl) spinEl.classList.add('d-none');
                if (msgEl) {
                    msgEl.innerText = data.mensagem || 'Cobrança Pix encerrada.';
                    msgEl.style.color = '#b91c1c';
                }
            }
        } catch (err) {
            // Erros transitórios de rede não interrompem o polling
        }
    }, 2500);
}

function abrirModalPixBalcao(valor) {
    pararMonitoramentoPixPdv();
    pdvPixTxidAtual = null;
    pdvPixConfirmado = false;
    pdvPixConfirmacaoManual = false;

    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('valor', valor);

    fetch(`${baseUrl}/operacional/pdv/pix/gerar`, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (!data.sucesso) {
            window.alertaAcao({ titulo: 'Erro ao Gerar Pix', mensagem: 'Erro ao gerar Pix balcão: ' + data.mensagem, tipo: 'danger' });
            return;
        }

        pdvPixTxidAtual = data.txid;
        pdvPixProvedor = data.provedor || 'manual';
        const pdvPixModoManual = Boolean(data.modo_manual);
        pdvPixSegundosRestantes = parseInt(data.expira_em_segundos, 10) || 900;

        document.getElementById('pixQrCodeImg').src = data.qr_code_uri;
        document.getElementById('pixValorDisplay').innerText = `R$ ${data.valor_formatado}`;
        document.getElementById('pixBrcodeInput').value = data.brcode;

        const infoEl = document.getElementById('pixContaInfo');
        if (infoEl) {
            if (data.chave_pix) {
                const bancoTxt = data.pix_banco || 'Nubank';
                infoEl.innerText = `${bancoTxt} • Chave: ${data.chave_pix}`;
                infoEl.classList.remove('d-none');
            } else {
                infoEl.innerText = '';
                infoEl.classList.add('d-none');
            }
        }

        const spinEl = document.getElementById('pixStatusSpinner');
        const msgEl = document.getElementById('pixStatusMsg');
        if (pdvPixModoManual) {
            if (spinEl) spinEl.classList.add('d-none');
            if (msgEl) {
                msgEl.innerText = 'Confira o recebimento no aplicativo do banco e clique em Confirmar Recebimento Pix.';
                msgEl.style.color = '#475569';
                msgEl.style.fontWeight = '600';
            }
        } else {
            if (spinEl) spinEl.classList.remove('d-none');
            if (msgEl) {
                msgEl.innerText = 'Aguardando liquidação bancária...';
                msgEl.style.color = '';
                msgEl.style.fontWeight = '';
            }
        }

        const btnConfirmar = document.getElementById('btnConfirmarPixBalcao');
        if (btnConfirmar) {
            btnConfirmar.innerText = pdvPixModoManual
                ? 'Confirmar Recebimento Pix'
                : 'Confirmar e Finalizar Venda';
        }

        abrirModal('modalPixBalcao');
        iniciarTimerPixPdv();
        if (pdvPixTxidAtual && !pdvPixModoManual) {
            iniciarPollingPixPdv(pdvPixTxidAtual);
        }
    });
}

function copiarPixBrcode() {
    const input = document.getElementById('pixBrcodeInput');
    input.select();
    navigator.clipboard.writeText(input.value);
    window.alertaAcao({ titulo: 'Código Copiado', mensagem: 'Código Pix Copia e Cola copiado para a área de transferência!', tipo: 'success' });
}

async function confirmarVendaPixAposPagamento() {
    pdvPixConfirmacaoManual = true;
    fecharModal('modalPixBalcao');
    submeterVendaServidor(0.0);
}

function cancelarModalPixBalcao() {
    pararMonitoramentoPixPdv();
    const txidCancelar = pdvPixTxidAtual;
    pdvPixTxidAtual = null;
    pdvPixConfirmado = false;
    pdvPixConfirmacaoManual = false;
    fecharModal('modalPixBalcao');

    if (txidCancelar) {
        const formData = new FormData();
        formData.append('csrf_token', csrfToken);
        formData.append('txid', txidCancelar);
        fetch(`${baseUrl}/operacional/pdv/pix/cancelar`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        }).catch(() => {});
    }
}
</script>
