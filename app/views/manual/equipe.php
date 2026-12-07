<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Central de Ajuda e Manual Interativo da Equipe da Cantina
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$modoImpressao = false;
?>

<div class="manual-page-shell container-fluid px-0 pb-5">
    <!-- Cabeçalho Executivo da Central de Ajuda -->
    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 pb-3 mb-4 border-bottom">
        <div>
            <span class="text-microcopy text-uppercase fw-semibold text-secondary d-block mb-1">Central de Ajuda &bull; Treinamento e Consulta Rápida</span>
            <h1 class="h5 fw-bold text-dark mb-1">Manual de Uso da Cantina (Equipe)</h1>
            <p class="text-secondary mb-0" style="font-size: 13px;">
                Aprenda do zero a rotina diária do balcão, aprovação de Pix, tickets, estoque e fechamento de caixa.
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/ajuda"
               target="_blank"
               rel="noopener"
               class="btn btn-enterprise btn-secondary d-inline-flex align-items-center gap-1.5"
               title="Abrir o guia dos pais em nova aba para enviar ou consultar">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Ver Guia dos Pais</span>
            </a>

            <a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/admin/manual/imprimir"
               target="_blank"
               rel="noopener"
               id="btnImprimirManualEquipe"
               class="btn btn-enterprise btn-primary d-inline-flex align-items-center gap-1.5"
               title="Abrir versão timbrada A4 para imprimir ou salvar como PDF">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                    <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                    <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
                </svg>
                <span>Imprimir / Salvar PDF (A4)</span>
            </a>
        </div>
    </div>

    <!-- Barra de Busca e Filtros por Assunto -->
    <div class="card-enterprise p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-6">
                <label for="manualSearchInput" class="visually-hidden">Pesquisar dúvida ou assunto no manual</label>
                <div class="manual-search-bar">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="manual-search-icon" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search"
                           id="manualSearchInput"
                           class="form-control manual-search-input"
                           placeholder="Digite uma dúvida (ex.: pix, troco, ticket, estorno, estoque, senha)..."
                           autocomplete="off">
                    <button type="button" id="manualSearchClear" class="manual-search-clear d-none" aria-label="Limpar busca">✕</button>
                </div>
            </div>
            <div class="col-12 col-lg-6 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                <span class="text-microcopy text-secondary font-tabular" id="manualResultCount" aria-live="polite">
                    Mostrando todo o guia
                </span>
                <button type="button" id="manualToggleFaqs" class="btn btn-enterprise btn-secondary btn-sm">
                    Abrir todas as dúvidas
                </button>
            </div>
        </div>

        <div class="manual-filter-pills mt-3" role="tablist" aria-label="Filtrar assuntos do manual">
            <button type="button" class="manual-pill is-active" data-filter="todos">Todos os Assuntos</button>
            <button type="button" class="manual-pill" data-filter="inicio">1. Primeiros Passos</button>
            <button type="button" class="manual-pill" data-filter="rotina">2. Rotina do Dia</button>
            <button type="button" class="manual-pill" data-filter="pdv">3. PDV &amp; Caixa</button>
            <button type="button" class="manual-pill" data-filter="estoque">4. Estoque</button>
            <button type="button" class="manual-pill" data-filter="admin">5. Admin &amp; Relatórios</button>
            <button type="button" class="manual-pill" data-filter="duvidas">6. E Se Acontecer...?</button>
        </div>
    </div>

    <!-- Layout Principal: Índice Lateral + Conteúdo Didático -->
    <div class="row g-4 align-items-start">
        <aside class="col-lg-3 d-none d-lg-block">
            <nav class="manual-toc" aria-label="Índice do manual">
                <div class="manual-toc-title">Neste Guia</div>
                <a href="#sec-inicio" class="manual-toc-link is-active" data-toc-target="sec-inicio">1. Primeiros Passos e Menu</a>
                <a href="#sec-rotina" class="manual-toc-link" data-toc-target="sec-rotina">2. Rotina de Um Dia Normal</a>
                <a href="#sec-pdv" class="manual-toc-link" data-toc-target="sec-pdv">3. Recreio, PDV e Caixa</a>
                <a href="#sec-estoque" class="manual-toc-link" data-toc-target="sec-estoque">4. Estoque e Mercadorias</a>
                <a href="#sec-admin" class="manual-toc-link" data-toc-target="sec-admin">5. Administração e PDFs</a>
                <a href="#sec-duvidas" class="manual-toc-link" data-toc-target="sec-duvidas">6. E Se Acontecer...?</a>
            </nav>
        </aside>

        <div class="col-12 col-lg-9">
            <div id="manualEmptyState" class="card-enterprise p-4 text-center d-none mb-3">
                <p class="fw-semibold text-dark mb-1" style="font-size: 14px;">Nenhum assunto encontrado para essa busca</p>
                <p class="text-secondary mb-3" style="font-size: 13px;">
                    Tente usar palavras mais curtas, como <strong>pix</strong>, <strong>caixa</strong>, <strong>ticket</strong>, <strong>corte</strong>, <strong>estorno</strong> ou <strong>estoque</strong>.
                </p>
                <button type="button" class="btn btn-enterprise btn-secondary btn-sm" id="manualEmptyReset">
                    Mostrar todo o manual novamente
                </button>
            </div>

            <div class="manual-sections-stack" id="manualContentRoot">
                <?php require __DIR__ . '/_conteudo_equipe.php'; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_script_busca.php'; ?>
