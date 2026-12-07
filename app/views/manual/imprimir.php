<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Espelho A4 Timbrado de Impressão / Salvar PDF dos Manuais de Uso
 *
 * Segue o padrão oficial Print to PDF nativo do navegador (window.print())
 * com margens simétricas A4 anti-clipping (12mm 14mm 14mm 14mm).
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$tipo = $tipo ?? 'equipe';
$tituloDocumento = $tituloDocumento ?? 'Manual de Uso — Cantina Web';
$subtituloDocumento = $subtituloDocumento ?? 'Guia de Consulta Rápida';
$modoImpressao = true;
$emissao = date('d/m/Y \à\s H:i');
$logoDataUri = class_exists(\App\Services\PdfService::class)
    ? \App\Services\PdfService::getLogoDataUri(false)
    : ($baseUrl . '/assets/img/logo-colegio.png');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tituloDocumento, ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm 14mm 14mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        html, body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a;
            background: #cbd5e1;
            margin: 0;
            padding: 0;
            font-size: 9.5pt;
            line-height: 1.45;
        }
        .font-tabular {
            font-variant-numeric: tabular-nums;
            font-feature-settings: 'tnum' 1, 'zero' 1;
        }

        /* Barra flutuante no topo (oculta ao imprimir / salvar PDF) */
        .no-print-bar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #0f172a;
            color: #ffffff;
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25);
        }
        .no-print-bar-info {
            font-size: 12.5px;
            color: #cbd5e1;
        }
        .no-print-bar-info strong {
            color: #ffffff;
        }
        .no-print-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-print-primary {
            background: #1d4ed8;
            color: #ffffff;
            border: 1px solid #2563eb;
            border-radius: 6px;
            padding: 7px 14px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print-primary:hover {
            background: #1e40af;
        }
        .btn-print-secondary {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid #475569;
            border-radius: 6px;
            padding: 7px 12px;
            font-size: 12.5px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-print-secondary:hover {
            background: #334155;
        }

        /* Folha A4 simulada na tela */
        .print-sheet {
            max-width: 210mm;
            margin: 18px auto 32px auto;
            background: #ffffff;
            padding: 12mm 14mm;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18);
            border-radius: 4px;
        }

        /* Cabeçalho timbrado institucional */
        .print-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-bottom: 2px solid #0f172a;
        }
        .print-header-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .print-logo {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #cbd5e1;
        }
        .print-school-name {
            font-size: 11pt;
            font-weight: 800;
            letter-spacing: 0.02em;
            color: #0f172a;
            margin: 0;
        }
        .print-doc-title {
            font-size: 12.5pt;
            font-weight: 700;
            color: #1d4ed8;
            margin: 2px 0 0 0;
        }
        .print-doc-sub {
            font-size: 8.5pt;
            color: #475569;
            margin: 2px 0 0 0;
        }
        .print-meta {
            text-align: right;
            font-size: 8pt;
            color: #475569;
            white-space: nowrap;
        }

        /* Formatação das seções impressas */
        .manual-section-card {
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid #cbd5e1;
        }
        .manual-section-header {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #0f172a;
            padding: 8px 10px;
            margin-bottom: 10px;
            break-after: avoid;
        }
        .manual-section-eyebrow {
            display: block;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
        }
        .manual-section-title {
            font-size: 11pt;
            font-weight: 700;
            color: #0f172a;
            margin: 2px 0;
        }
        .manual-section-desc {
            font-size: 8.5pt;
            color: #334155;
            margin: 0;
        }
        .manual-block {
            margin-bottom: 10px;
        }
        .manual-block-title {
            font-size: 9.8pt;
            font-weight: 700;
            color: #0f172a;
            margin: 8px 0 5px 0;
            break-after: avoid;
        }
        .manual-text {
            margin: 0 0 6px 0;
            color: #1e293b;
        }
        .manual-step-list {
            list-style: none;
            padding: 0;
            margin: 0 0 8px 0;
        }
        .manual-step-list li {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 5px;
            break-inside: avoid;
        }
        .manual-step-num {
            width: 18px;
            height: 18px;
            min-width: 18px;
            border-radius: 50%;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-size: 8pt;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 1px;
        }
        .manual-bullet-list {
            margin: 4px 0 8px 18px;
            padding: 0;
        }
        .manual-bullet-list li {
            margin-bottom: 4px;
            break-inside: avoid;
        }
        .manual-callout {
            padding: 7px 10px;
            border-radius: 4px;
            margin: 6px 0 8px 0;
            font-size: 8.8pt;
            break-inside: avoid;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
        .manual-callout.is-warn {
            background: #fffbeb;
            border-color: #fcd34d;
            color: #78350f;
        }
        .manual-callout.is-tip {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #1e3a8a;
        }
        .manual-callout.is-success {
            background: #f0fdf4;
            border-color: #bbf7d0;
            color: #14532d;
        }
        .manual-role-tag {
            display: inline-block;
            font-size: 7.5pt;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        /* Tabelas e mapas no A4 */
        .table-responsive {
            width: 100%;
            margin: 6px 0 10px 0;
        }
        .table-enterprise {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .table-enterprise th {
            background: #f1f5f9;
            color: #334155;
            text-align: left;
            padding: 5px 7px;
            border: 1px solid #94a3b8;
            font-size: 8pt;
            text-transform: uppercase;
        }
        .table-enterprise td {
            padding: 5px 7px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .cell-center { text-align: center !important; }
        .cell-left { text-align: left !important; }

        .manual-dock-map {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            margin: 6px 0 8px 0;
        }
        .manual-dock-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px;
            break-inside: avoid;
        }
        .manual-dock-icon {
            width: 24px;
            height: 24px;
            min-width: 24px;
            border-radius: 4px;
            background: #0f172a;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .manual-dock-item strong {
            display: block;
            font-size: 8.5pt;
            color: #0f172a;
        }
        .manual-dock-item span {
            display: block;
            font-size: 8pt;
            color: #334155;
        }

        .manual-timeline-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin: 6px 0;
        }
        .manual-timeline-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 7px 9px;
            break-inside: avoid;
        }
        .manual-timeline-badge {
            font-size: 8.5pt;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
        }
        .manual-timeline-card ul {
            margin: 4px 0 0 16px;
            padding: 0;
            font-size: 8.3pt;
        }

        .manual-faq-item {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 9px;
            margin-bottom: 6px;
            break-inside: avoid;
        }
        .manual-faq-item summary {
            font-weight: 700;
            font-size: 9pt;
            color: #0f172a;
            list-style: none;
        }
        .manual-faq-body {
            margin-top: 4px;
            font-size: 8.5pt;
            color: #334155;
        }

        .print-footer {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 7.5pt;
            color: #64748b;
        }

        @media print {
            html, body {
                background: #ffffff !important;
            }
            .no-print-bar {
                display: none !important;
            }
            .print-sheet {
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print-bar">
    <div class="no-print-bar-info">
        <strong>Modo de Impressão / PDF (A4)</strong> &mdash;
        Para gerar arquivo PDF, clique no botão ao lado e escolha <strong>"Salvar como PDF"</strong> no destino da impressora.
    </div>
    <div class="no-print-actions">
        <button type="button" class="btn-print-primary" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
            </svg>
            Imprimir / Salvar PDF (A4)
        </button>
        <button type="button" class="btn-print-secondary" onclick="window.close()">Fechar</button>
    </div>
</div>

<div class="print-sheet">
    <header class="print-header">
        <div class="print-header-brand">
            <img src="<?php echo htmlspecialchars($logoDataUri, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo Colégio Monteiro Lobato" class="print-logo">
            <div>
                <p class="print-school-name">COLÉGIO MONTEIRO LOBATO &bull; CANTINA WEB</p>
                <h1 class="print-doc-title"><?php echo htmlspecialchars($tituloDocumento, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="print-doc-sub"><?php echo htmlspecialchars($subtituloDocumento, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
        <div class="print-meta font-tabular">
            <div><strong>Formato:</strong> A4 Retrato</div>
            <div><strong>Emitido em:</strong> <?php echo htmlspecialchars($emissao, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    </header>

    <?php
    if ($tipo === 'familia') {
        require __DIR__ . '/_conteudo_familia.php';
    } else {
        require __DIR__ . '/_conteudo_equipe.php';
    }
    ?>

    <footer class="print-footer font-tabular">
        <span>Colégio Monteiro Lobato &bull; Valores para o Futuro!</span>
        <span>Cantina Web &bull; Documento de Consulta e Treinamento</span>
    </footer>
</div>

</body>
</html>
