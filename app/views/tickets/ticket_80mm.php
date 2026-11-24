<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Cupom Térmico 80mm — Tickets de Lanche de Alunos (Individual ou Lote)
 * 
 * Conforme docs/FSD.md (Área 3, Seção 10.16) e docs/DESIGN.md
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$tickets = $tickets ?? [];
if (isset($ticket) && !empty($ticket)) {
    $tickets = [$ticket];
}

$logoDataUri = \App\Services\PdfService::getLogoDataUri(true);
$totalTickets = count($tickets);
$dataConsumoFmt = !empty($parametros['data']) ? date('d/m/Y', strtotime($parametros['data'])) : date('d/m/Y');
$turnoFmt = ucfirst($parametros['turno'] ?? 'matutino');
$corteParam = strtolower(trim((string)($parametros['corte'] ?? ($_GET['corte'] ?? 'ficha'))));
$modoCorte = in_array($corteParam, ['ficha', 'continuo'], true) ? $corteParam : 'ficha';
$modoCorteLabel = ($modoCorte === 'continuo') ? 'Fita Contínua' : 'Corte Parcial por Ficha';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Tickets Térmicos 80mm — Cantina Web</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            font-weight: 700;
            color: #000000;
            background-color: #f1f5f9;
            margin: 0;
            padding: 0;
            width: 100%;
        }

        /* Barra de Controle Superior Padronizada (#1e293b) */
        .no-print-bar {
            background-color: #1e293b;
            color: #ffffff;
            padding: 8px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            width: 235mm;
            max-width: calc(100% - 32px);
            margin: 10px auto 12px auto;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            position: sticky;
            top: 10px;
            z-index: 1000;
        }
        .no-print-bar .cut-mode-switch {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            padding: 2px;
        }
        .no-print-bar .btn-cut-mode {
            background: transparent;
            color: #e2e8f0;
            border: none;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .no-print-bar .btn-cut-mode:hover {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .no-print-bar .btn-cut-mode.is-active {
            background: #ffffff;
            color: #0f172a;
            font-weight: 700;
        }

        /* Painel Recolhível de Orientação da Guilhotina */
        .guia-guilhotina-panel {
            display: none;
            width: 235mm;
            max-width: calc(100% - 32px);
            margin: 0 auto 14px auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #1d4ed8;
            border-radius: 6px;
            padding: 12px 16px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
            font-size: 12px;
            font-weight: 400;
            color: #1e293b;
            line-height: 1.45;
        }
        .guia-guilhotina-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }
        .guia-guilhotina-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
        }
        .btn-close-guia {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            color: #475569;
            width: 24px;
            height: 24px;
            cursor: pointer;
            font-size: 14px;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-close-guia:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .guia-guilhotina-list {
            margin: 0;
            padding-left: 18px;
        }
        .guia-guilhotina-list li {
            margin-bottom: 5px;
        }
        .guia-guilhotina-list li:last-child {
            margin-bottom: 0;
        }
        .no-print-bar .zoom-controls {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            padding: 2px 6px;
        }
        .no-print-bar .btn-zoom {
            background: transparent;
            color: #ffffff;
            border: none;
            width: 24px;
            height: 24px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            border-radius: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            transition: all 0.15s ease;
        }
        .no-print-bar .btn-zoom:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #93c5fd;
        }
        .no-print-bar .btn-zoom-val {
            background: transparent;
            color: #ffffff;
            border: none;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 3px;
            font-variant-numeric: tabular-nums;
            min-width: 44px;
            text-align: center;
            transition: all 0.15s ease;
        }
        .no-print-bar .btn-zoom-val:hover {
            background: rgba(255, 255, 255, 0.2);
            text-decoration: underline;
        }
        .no-print-bar .btn-action {
            background: #ffffff;
            color: #0f172a;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease-in-out;
        }
        .no-print-bar .btn-action:hover {
            background: #f1f5f9;
            color: #1d4ed8;
        }
        .no-print-bar .btn-primary {
            background: #1d4ed8;
            color: #ffffff;
            border: 1px solid #1e40af;
        }
        .no-print-bar .btn-primary:hover {
            background: #1e40af;
            color: #ffffff;
        }
        .document-zoom-area {
            zoom: var(--doc-zoom, 1);
            transform-origin: top center;
            transition: zoom 0.1s ease-out;
        }

        /* Bobina Contínua 80mm */
        .receipt-roll {
            width: 80mm;
            max-width: 80mm;
            margin: 24px auto 48px auto;
            background: #ffffff;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12), 0 1px 3px rgba(0, 0, 0, 0.06);
            border-radius: 4px;
            padding: 4mm 0 8mm 0;
        }

        .ticket-wrapper {
            width: 72mm;
            margin: 0 auto;
            padding: 3mm 2mm 2mm 2mm;
            font-weight: 700;
            color: #000000;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .header-center {
            text-align: center;
            margin-bottom: 3px;
        }
        .logo-img {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: block;
            margin: 0 auto 2px auto;
        }
        .school-name {
            font-size: 8.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            color: #000000;
        }
        .ticket-sub {
            font-size: 7.5pt;
            font-weight: 700;
            color: #000000;
        }
        .divider {
            border-top: 1.5px dashed #000000;
            margin: 3px 0;
        }
        .ticket-code {
            font-size: 9pt;
            font-weight: 800;
            text-align: center;
            font-family: monospace;
            letter-spacing: 0.5px;
            color: #000000;
        }
        .via-badge {
            display: inline-block;
            font-size: 6.5pt;
            font-weight: 800;
            padding: 1px 4px;
            border: 1.5px solid #000000;
            border-radius: 2px;
            text-transform: uppercase;
            margin-left: 4px;
            color: #000000;
        }
        .student-box {
            margin: 3px 0;
            padding: 2px 0;
        }
        .student-label {
            font-size: 6.5pt;
            font-weight: 700;
            text-transform: uppercase;
            color: #000000;
        }
        .student-name {
            font-size: 10pt;
            font-weight: 800;
            text-transform: uppercase;
            line-height: 1.15;
            color: #000000;
        }
        .student-turma {
            font-size: 8pt;
            font-weight: 700;
            color: #000000;
        }
        .product-box {
            background: #f4f4f4;
            border: 1.5px solid #000000;
            padding: 4px;
            margin: 4px 0;
            text-align: center;
        }
        .product-name {
            font-size: 9.5pt;
            font-weight: 800;
            text-transform: uppercase;
            line-height: 1.15;
            color: #000000;
        }
        .product-qty {
            font-size: 8.5pt;
            font-weight: 800;
            margin-top: 2px;
            color: #000000;
        }
        .alergeno-box {
            border: 1.5px solid #000000;
            padding: 2px 3px;
            margin: 3px 0;
            text-align: center;
            font-size: 7pt;
            font-weight: 800;
            text-transform: uppercase;
            background: #fff;
            color: #000000;
        }
        .footer-info {
            text-align: center;
            font-size: 6.5pt;
            font-weight: 700;
            color: #000000;
            margin-top: 3px;
        }
        .cut-separator {
            text-align: center;
            font-size: 7pt;
            color: #444444;
            margin: 6px 0 4px 0;
            letter-spacing: 1px;
            user-select: none;
        }
        .cut-guilhotina-badge {
            display: none;
            font-size: 6pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #1d4ed8;
            margin-top: 2px;
        }
        body.modo-corte-ficha .cut-separator {
            background: #f8fafc;
            border-top: 1px dashed #94a3b8;
            border-bottom: 1px dashed #94a3b8;
            padding: 3px 2px;
            margin: 7px -2mm 5px -2mm;
            color: #334155;
        }
        body.modo-corte-ficha .cut-guilhotina-badge {
            display: block;
        }
        body.modo-corte-continuo .cut-guilhotina-badge {
            display: none;
        }

        /* Configurações Estritas de Impressão (@media print) */
        @media print {
            .no-print-bar, .no-print, .guia-guilhotina-panel {
                display: none !important;
            }
            .document-zoom-area {
                display: block !important;
                overflow: visible !important;
                zoom: 1 !important;
                transform: none !important;
            }
            html, body {
                background-color: #ffffff !important;
                width: 80mm !important;
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                font-weight: 700 !important;
                color: #000000 !important;
            }
            body, .ticket-wrapper, div, span, p, strong {
                font-weight: 700 !important;
                color: #000000 !important;
            }
            .receipt-roll {
                display: block !important;
                overflow: visible !important;
                width: 80mm !important;
                max-width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                background: #ffffff !important;
            }
            .ticket-wrapper {
                display: block !important;
                width: 72mm !important;
                margin: 0 auto !important;
                padding: 2mm 2mm 3mm 2mm !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                font-weight: 700 !important;
                color: #000000 !important;
            }
            body.modo-corte-ficha .ticket-wrapper {
                padding-bottom: 4mm !important;
                page-break-after: always !important;
                break-after: page !important;
            }
            body.modo-corte-ficha .ticket-wrapper:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }
            body.modo-corte-ficha .cut-separator {
                display: none !important;
            }
            body.modo-corte-continuo .ticket-wrapper {
                page-break-after: auto !important;
                break-after: auto !important;
            }
            body.modo-corte-continuo .cut-separator {
                display: block !important;
                color: #000000 !important;
                border: none !important;
                background: transparent !important;
            }
            body.modo-corte-continuo .cut-guilhotina-badge {
                display: none !important;
            }
        }
    </style>
</head>
<body class="<?php echo $modoCorte === 'continuo' ? 'modo-corte-continuo' : 'modo-corte-ficha'; ?>">

<!-- Barra de Controle Superior Padronizada (#1e293b) -->
<div class="no-print-bar">
    <div style="font-size: 12px; font-weight: 600;">
        Bobina Térmica (80mm) &bull; <span id="labelModoCorteAtual"><?php echo htmlspecialchars($modoCorteLabel, ENT_QUOTES, 'UTF-8'); ?></span> &bull; <?php echo $totalTickets; ?> ticket(s) &bull; <?php echo htmlspecialchars($dataConsumoFmt, ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($turnoFmt, ENT_QUOTES, 'UTF-8'); ?>)
    </div>

    <!-- Controles de Zoom para Conferência -->
    <div class="zoom-controls" title="Ajuste o zoom para conferir detalhes e números antes de imprimir ou salvar">
        <span style="display: inline-flex; align-items: center; color: #cbd5e1; margin-right: 3px;" title="Zoom">
            <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
            </svg>
        </span>
        <button type="button" class="btn-zoom" id="btnZoomOut" title="Diminuir Zoom (Ctrl -)" onclick="alterarZoom(-0.15)">−</button>
        <button type="button" class="btn-zoom-val" id="btnZoomReset" title="Clique para redefinir para 100% (Ctrl 0)" onclick="resetarZoom()">100%</button>
        <button type="button" class="btn-zoom" id="btnZoomIn" title="Aumentar Zoom (Ctrl +)" onclick="alterarZoom(0.15)">+</button>
    </div>

    <!-- Seletor de Modo de Corte da Bobina 80mm -->
    <div class="cut-mode-switch" role="group" aria-label="Modo de corte na bobina 80mm">
        <button type="button"
                id="btnModoCorteFicha"
                class="btn-cut-mode <?php echo $modoCorte === 'ficha' ? 'is-active' : ''; ?>"
                aria-pressed="<?php echo $modoCorte === 'ficha' ? 'true' : 'false'; ?>"
                onclick="definirModoCorte('ficha')"
                title="Envia uma ficha por página para acionar o corte parcial (serrilhado) da guilhotina entre cada ticket">
            Corte por Ficha
        </button>
        <button type="button"
                id="btnModoCorteContinuo"
                class="btn-cut-mode <?php echo $modoCorte === 'continuo' ? 'is-active' : ''; ?>"
                aria-pressed="<?php echo $modoCorte === 'continuo' ? 'true' : 'false'; ?>"
                onclick="definirModoCorte('continuo')"
                title="Imprime todas as fichas em fita contínua sem quebra de página">
            Fita Contínua
        </button>
    </div>

    <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
        <button type="button"
                id="btnConfigGuilhotina"
                class="btn-action"
                aria-expanded="false"
                aria-controls="guiaGuilhotinaPanel"
                onclick="alternarGuiaGuilhotina()"
                title="Como ativar o meio corte (serrilhado) nas configurações da impressora no Windows">
            Config. Guilhotina
        </button>
        <?php
            $queryA4 = $_GET;
            $queryA4['formato'] = 'a4';
            $urlA4 = '?' . http_build_query($queryA4);
        ?>
        <a href="<?php echo htmlspecialchars($urlA4, ENT_QUOTES, 'UTF-8'); ?>" class="btn-action" title="Alternar para visualização em grade de 8 fichas por Folha A4">
            Alternar para Folha A4
        </a>
        <button type="button" class="btn-action btn-primary" onclick="window.print()" title="Imprimir na Bobina 80mm (Ctrl + P)">
            🖨 Imprimir na Bobina (80mm)
        </button>
        <button type="button" class="btn-action" onclick="fecharJanela()" title="Fechar Visualização">
            ✕ Fechar
        </button>
    </div>
</div>

<!-- Painel de Orientação Rápida para Corte Parcial / Serrilhado na Impressora Térmica -->
<div id="guiaGuilhotinaPanel" class="guia-guilhotina-panel no-print" role="region" aria-label="Configuração de Corte Parcial da Guilhotina">
    <div class="guia-guilhotina-header">
        <span class="guia-guilhotina-title">Como ativar o meio corte (serrilhado) automático entre cada ficha na impressora 80mm</span>
        <button type="button" class="btn-close-guia" onclick="alternarGuiaGuilhotina(false)" title="Fechar orientação">&times;</button>
    </div>
    <ol class="guia-guilhotina-list">
        <li>
            <strong>Configurar uma única vez no Windows:</strong> abra <em>Configurações &rarr; Bluetooth e dispositivos &rarr; Impressoras e scanners</em> (ou Painel de Controle &rarr; Dispositivos e Impressoras), clique na sua impressora térmica 80mm &rarr; <strong>Preferências de Impressão</strong>. Na aba de <strong>Alimentação e Corte / Corte de Papel</strong> (<em>Feed and Cut</em> / <em>Paper Cut</em>), selecione <strong>Corte Parcial por Página</strong> (<em>Page: Feed, Partial Cut</em> — e não "Fim do Documento") e ative <strong>Economizar Papel / Cortar espaço em branco</strong> (<em>Paper Reduction / Trim Bottom Whitespace</em>).
        </li>
        <li>
            <strong>Na janela de impressão do navegador (Firefox / Chrome / Edge):</strong> defina <strong>Margens: Nenhuma</strong>, <strong>Escala: 100%</strong> e desmarque <strong>Cabeçalhos e rodapés</strong> para não imprimir URL/data nem sobrar papel em branco entre as fichas.
        </li>
        <li>
            <strong>Observação de hardware:</strong> o meio corte automático depende de impressora térmica 80mm equipada com guilhotina física (ex.: Epson TM-T20/TM-T20X, Bematech MP-4200 TH, Elgin i7/i8/i9, Daruma DR800, Tanca, POS-80C). Caso a impressora não possua guilhotina ou corte apenas no fim do rolo, utilize o modo <strong>Fita Contínua</strong> acima.
        </li>
    </ol>
</div>

<div id="document-zoom-area" class="document-zoom-area">
<div class="receipt-roll">
<?php foreach ($tickets as $index => $t): ?>
    <?php
        $codigoTicket = $t['codigo_ticket'] ?? ('TCK-' . ($t['id'] ?? 0));
        $alunoNome = $t['aluno_nome'] ?? 'Aluno';
        $turma = $t['nome_turma'] ?? ($t['serie'] ?? 'Turma Regular');
        $produto = $t['produto_descricao'] ?? 'Lanche do Dia';
        $qtd = (int)($t['item_quantidade'] ?? 1);
        $dataConsumo = !empty($t['data_consumo']) ? date('d/m/Y', strtotime($t['data_consumo'])) : $dataConsumoFmt;
        $turno = ucfirst($t['turno_consumo'] ?? $turnoFmt);
        $alergenos = trim((string)($t['tag_alergenos'] ?? ''));
        $via = (int)($t['numero_via'] ?? 1);
    ?>
    <div class="ticket-wrapper">
        <div class="header-center">
            <?php if (!empty($logoDataUri)): ?>
                <img src="<?php echo $logoDataUri; ?>" alt="Logo" class="logo-img">
            <?php endif; ?>
            <div class="school-name">COLÉGIO MONTEIRO LOBATO</div>
            <div class="ticket-sub">Cantina Escolar &bull; <?php echo htmlspecialchars($dataConsumo, ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($turno, ENT_QUOTES, 'UTF-8'); ?>)</div>
        </div>

        <div class="divider"></div>

        <div class="ticket-code">
            <?php echo htmlspecialchars($codigoTicket, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($via > 1): ?>
                <span class="via-badge"><?php echo $via; ?>ª VIA</span>
            <?php endif; ?>
        </div>

        <div class="student-box">
            <div class="student-label">Estudante / Turma:</div>
            <div class="student-name"><?php echo htmlspecialchars($alunoNome, ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="student-turma"><?php echo htmlspecialchars($turma, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <div class="product-box">
            <div class="product-name"><?php echo htmlspecialchars($produto, ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="product-qty">QUANTIDADE: <?php echo $qtd; ?> UN</div>
        </div>

        <?php if (!empty($alergenos)): ?>
            <div class="alergeno-box">
                [ATENÇÃO: <?php echo htmlspecialchars($alergenos, ENT_QUOTES, 'UTF-8'); ?>]
            </div>
        <?php endif; ?>

        <div class="divider"></div>

        <div class="footer-info">
            Entregar no balcão da cantina no recreio.<br>
            Uso individual e intransferível. Descartar após o consumo.
        </div>

        <?php if ($index < $totalTickets - 1): ?>
            <div class="cut-separator">
                ✂ - - - - - - - - - - - - - - - - - - - - - - - -
                <div class="cut-guilhotina-badge no-print">Corte parcial automático (guilhotina)</div>
            </div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
</div>

<script>
// =====================================================================
// CONTROLE DE ZOOM PARA CONFERÊNCIA VISUAL DE IMPRESSÃO / SALVAR EM PDF
// =====================================================================
let currentZoom = 1.0;
const minZoom = 0.5;
const maxZoom = 2.5;

function aplicarZoom(novoZoom) {
    currentZoom = Math.min(Math.max(novoZoom, minZoom), maxZoom);
    currentZoom = Math.round(currentZoom * 100) / 100;
    
    const zoomArea = document.getElementById('document-zoom-area');
    const zoomValueBtn = document.getElementById('btnZoomReset');
    
    if (zoomArea) {
        zoomArea.style.zoom = currentZoom;
        zoomArea.style.setProperty('--doc-zoom', currentZoom);
    }
    
    if (zoomValueBtn) {
        zoomValueBtn.textContent = Math.round(currentZoom * 100) + '%';
    }

    try {
        localStorage.setItem('cantina_report_zoom', currentZoom);
    } catch(e) {}
}

function alterarZoom(delta) {
    aplicarZoom(currentZoom + delta);
}

function resetarZoom() {
    aplicarZoom(1.0);
}

// Restaura zoom preferido da sessão ao carregar
document.addEventListener('DOMContentLoaded', function() {
    try {
        const savedZoom = localStorage.getItem('cantina_report_zoom');
        if (savedZoom) {
            const z = parseFloat(savedZoom);
            if (!isNaN(z) && z >= minZoom && z <= maxZoom) {
                aplicarZoom(z);
            }
        }
    } catch(e) {}
});

// Atalhos de Teclado (Ctrl + / Ctrl - / Ctrl 0)
window.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === '+' || e.key === '=')) {
        e.preventDefault();
        alterarZoom(0.15);
    } else if ((e.ctrlKey || e.metaKey) && (e.key === '-' || e.key === '_')) {
        e.preventDefault();
        alterarZoom(-0.15);
    } else if ((e.ctrlKey || e.metaKey) && e.key === '0') {
        e.preventDefault();
        resetarZoom();
    } else if (e.key === 'Escape') {
        fecharJanela();
    }
});

// Atalho Ctrl + Roda do Mouse
window.addEventListener('wheel', function(e) {
    if (e.ctrlKey) {
        e.preventDefault();
        if (e.deltaY < 0) {
            alterarZoom(0.1);
        } else {
            alterarZoom(-0.1);
        }
    }
}, { passive: false });

// Proteção de Impressão: força 100% mandatória antes de abrir diálogo de impressão
window.addEventListener('beforeprint', function() {
    const zoomArea = document.getElementById('document-zoom-area');
    if (zoomArea) {
        zoomArea.style.zoom = 1;
    }
});
window.addEventListener('afterprint', function() {
    const zoomArea = document.getElementById('document-zoom-area');
    if (zoomArea) {
        zoomArea.style.zoom = currentZoom;
    }
});

function definirModoCorte(modo) {
    const modoNormalizado = (modo === 'continuo') ? 'continuo' : 'ficha';
    document.body.classList.remove('modo-corte-ficha', 'modo-corte-continuo');
    document.body.classList.add(modoNormalizado === 'continuo' ? 'modo-corte-continuo' : 'modo-corte-ficha');

    const btnFicha = document.getElementById('btnModoCorteFicha');
    const btnContinuo = document.getElementById('btnModoCorteContinuo');
    const labelModo = document.getElementById('labelModoCorteAtual');

    if (btnFicha) {
        btnFicha.classList.toggle('is-active', modoNormalizado === 'ficha');
        btnFicha.setAttribute('aria-pressed', modoNormalizado === 'ficha' ? 'true' : 'false');
    }
    if (btnContinuo) {
        btnContinuo.classList.toggle('is-active', modoNormalizado === 'continuo');
        btnContinuo.setAttribute('aria-pressed', modoNormalizado === 'continuo' ? 'true' : 'false');
    }
    if (labelModo) {
        labelModo.textContent = (modoNormalizado === 'continuo') ? 'Fita Contínua' : 'Corte Parcial por Ficha';
    }

    try {
        const url = new URL(window.location.href);
        url.searchParams.set('corte', modoNormalizado);
        window.history.replaceState({}, '', url.toString());
    } catch(e) {}
}

function alternarGuiaGuilhotina(forcarEstado) {
    const panel = document.getElementById('guiaGuilhotinaPanel');
    const btn = document.getElementById('btnConfigGuilhotina');
    if (!panel) return;
    const aberto = panel.style.display === 'block';
    const proximo = (typeof forcarEstado === 'boolean') ? forcarEstado : !aberto;
    panel.style.display = proximo ? 'block' : 'none';
    if (btn) {
        btn.setAttribute('aria-expanded', proximo ? 'true' : 'false');
    }
}

function fecharJanela() {
    window.close();
}
</script>
</body>
</html>
