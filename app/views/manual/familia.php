<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Guia do Portal da Família (Autenticado no Portal ou Página Pública para Pais)
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$modoPublico = !empty($modoPublico);
$voltarUrl = $voltarUrl ?? ($baseUrl . '/login?tab=familia');
$voltarLabel = $voltarLabel ?? 'Voltar para o Login';
$assetVersion = $assetVersion ?? '8.1.0';
$modoImpressao = false;
?>
<?php if ($modoPublico): ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Guia do Portal da Família — Colégio Monteiro Lobato</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/css/custom.css?v=<?php echo htmlspecialchars($assetVersion, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/img/logo-colegio.png?v=<?php echo htmlspecialchars($assetVersion, ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body class="bg-surface d-flex flex-column min-vh-100">
<a href="#familiaManualMain" class="skip-to-content">Pular para o conteúdo principal</a>

<header class="portal-header">
    <div class="container-fluid px-3 px-md-4 d-flex align-items-center justify-content-between" style="max-width: 1140px;">
        <a href="<?php echo htmlspecialchars($voltarUrl, ENT_QUOTES, 'UTF-8'); ?>" class="d-flex align-items-center text-decoration-none">
            <img src="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/img/logo-colegio.png?v=<?php echo htmlspecialchars($assetVersion, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo Colégio Monteiro Lobato" width="38" height="38" loading="eager" decoding="async" class="header-logo" style="width: 38px; height: 38px; max-width: 38px; max-height: 38px; border-radius: 50%; object-fit: contain; background-color: transparent;">
            <div class="d-flex flex-column">
                <span class="portal-brand-title">Monteiro Lobato</span>
                <span class="text-microcopy">Portal da Família &bull; Ajuda</span>
            </div>
        </a>

        <div class="d-flex align-items-center gap-2">
            <a href="<?php echo htmlspecialchars($voltarUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-enterprise btn-secondary btn-portal-header btn-sm text-decoration-none">
                &larr; <?php echo htmlspecialchars($voltarLabel, ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </div>
    </div>
</header>

<main id="familiaManualMain" class="container-fluid px-3 px-md-4 my-4 flex-grow-1" style="max-width: 1140px;">
<?php endif; ?>

<div class="manual-page-shell pb-5">
    <!-- Cabeçalho do Guia da Família -->
    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 pb-3 mb-4 border-bottom">
        <div>
            <span class="text-microcopy text-uppercase fw-semibold text-secondary d-block mb-1">Portal da Família &bull; Passo a Passo</span>
            <h1 class="h5 fw-bold text-dark mb-1">Guia de Uso para Pais e Responsáveis</h1>
            <p class="text-secondary mb-0" style="font-size: 13px;">
                Aprenda como ativar o primeiro acesso, colocar saldo via Pix, agendar lanches e cadastrar alergias.
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if (!$modoPublico): ?>
                <a href="<?php echo htmlspecialchars($voltarUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-enterprise btn-secondary">
                    &larr; Voltar ao Início
                </a>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/primeiro-acesso" class="btn btn-enterprise btn-secondary">
                    Ativar Primeiro Acesso
                </a>
            <?php endif; ?>

            <a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/ajuda/imprimir"
               target="_blank"
               rel="noopener"
               id="btnImprimirManualFamilia"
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

    <!-- Barra de Busca e Filtros -->
    <div class="card-enterprise p-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-6">
                <label for="manualSearchInput" class="visually-hidden">Pesquisar dúvida no guia da família</label>
                <div class="manual-search-bar">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="manual-search-icon" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search"
                           id="manualSearchInput"
                           class="form-control manual-search-input"
                           placeholder="Qual é a sua dúvida? (ex.: senha, pix, agendar, cancelar, alergia)..."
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

        <div class="manual-filter-pills mt-3" role="tablist" aria-label="Filtrar assuntos do guia da família">
            <button type="button" class="manual-pill is-active" data-filter="todos">Todos os Assuntos</button>
            <button type="button" class="manual-pill" data-filter="inicio">1. Primeiro Acesso</button>
            <button type="button" class="manual-pill" data-filter="pix">2. Saldo e Pix</button>
            <button type="button" class="manual-pill" data-filter="agendar">3. Agendar Lanches</button>
            <button type="button" class="manual-pill" data-filter="alergias">4. Alergias</button>
            <button type="button" class="manual-pill" data-filter="conta">5. Extrato e Dados</button>
            <button type="button" class="manual-pill" data-filter="duvidas">6. Dúvidas</button>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <aside class="col-lg-3 d-none d-lg-block">
            <nav class="manual-toc" aria-label="Índice do guia da família">
                <div class="manual-toc-title">Neste Guia</div>
                <a href="#fam-inicio" class="manual-toc-link is-active" data-toc-target="fam-inicio">1. Primeiro Acesso e Menu</a>
                <a href="#fam-pix" class="manual-toc-link" data-toc-target="fam-pix">2. Colocar Saldo (Pix)</a>
                <a href="#fam-agendar" class="manual-toc-link" data-toc-target="fam-agendar">3. Agendar e Cancelar</a>
                <a href="#fam-alergias" class="manual-toc-link" data-toc-target="fam-alergias">4. Alergias Alimentares</a>
                <a href="#fam-conta" class="manual-toc-link" data-toc-target="fam-conta">5. Extrato e Meus Dados</a>
                <a href="#fam-duvidas" class="manual-toc-link" data-toc-target="fam-duvidas">6. Dúvidas Frequentes</a>
            </nav>
        </aside>

        <div class="col-12 col-lg-9">
            <div id="manualEmptyState" class="card-enterprise p-4 text-center d-none mb-3">
                <p class="fw-semibold text-dark mb-1" style="font-size: 14px;">Nenhum assunto encontrado para essa busca</p>
                <p class="text-secondary mb-3" style="font-size: 13px;">
                    Tente usar palavras mais simples, como <strong>pix</strong>, <strong>senha</strong>, <strong>agendar</strong>, <strong>cancelar</strong> ou <strong>alergia</strong>.
                </p>
                <button type="button" class="btn btn-enterprise btn-secondary btn-sm" id="manualEmptyReset">
                    Mostrar todo o guia novamente
                </button>
            </div>

            <div class="manual-sections-stack" id="manualContentRoot">
                <?php require __DIR__ . '/_conteudo_familia.php'; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_script_busca.php'; ?>

<?php if ($modoPublico): ?>
</main>

<footer class="portal-footer mt-auto py-3">
    <div class="container-fluid px-3 px-md-4 d-flex flex-column flex-md-row align-items-center justify-content-between text-muted font-tabular" style="max-width: 1140px; font-size: 12px;">
        <div class="d-flex align-items-center gap-2 mb-1 mb-md-0">
            <span class="fw-semibold">Colégio Monteiro Lobato</span>
            <span>&bull;</span>
            <span class="fst-italic">Valores para o Futuro!</span>
        </div>
        <div>
            <span>Cantina Web &bull; Guia do Portal da Família &copy; <?php echo date('Y'); ?></span>
        </div>
    </div>
</footer>

<script src="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/js/app.js?v=<?php echo htmlspecialchars($assetVersion, ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>
</html>
<?php endif; ?>
