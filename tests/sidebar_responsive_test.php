<?php
/**
 * Teste automatizado para a responsividade da barra lateral (contração e esticamento),
 * mecanismo de trava/destrava pelas setinhas, remoção de botão excessivo na topbar,
 * abertura por hover na borda esquerda e visibilidade do dropdown de busca.
 */
define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

echo "=================================================================\n";
echo " TESTES DE SIDEBAR: TRAVA, HOVER PEEK E LAYOUT RESPONSIVO\n";
echo "=================================================================\n\n";

$passou = 0;
$total = 0;

$assertCustom = function(bool $condicao, string $msg) use (&$passou, &$total) {
    $total++;
    if ($condicao) {
        $passou++;
        echo "  [PASS] {$msg}\n";
    } else {
        echo "  [FAIL] {$msg}\n";
    }
};

$css = file_get_contents(__DIR__ . '/../assets/css/custom.css');
$js = file_get_contents(__DIR__ . '/../assets/js/app.js');
$viewContestacoes = file_get_contents(__DIR__ . '/../app/views/admin/contestacoes.php');
$viewSidebar = file_get_contents(__DIR__ . '/../app/views/layouts/sidebar.php');
$viewAdmin = file_get_contents(__DIR__ . '/../app/views/layouts/admin.php');

// 1. Validação de overflow visível para dropdown
$assertCustom(str_contains($css, '.card-overflow-visible') && str_contains($css, 'overflow: visible !important;'), "custom.css define classe .card-overflow-visible com overflow: visible !important");
$assertCustom(str_contains($viewContestacoes, 'card-overflow-visible') && str_contains($viewContestacoes, 'style="overflow: visible !important;"'), "Card de busca em contestacoes.php configurado com overflow visível");
$assertCustom(str_contains($viewContestacoes, 'top: calc(100% + 4px);'), "Dropdown #buscaSugestoesDropdown posicionado abaixo do input com top: calc(100% + 4px)");

// 2. Validação do Dock de Ícones Fixo de 60px e Flyouts no Desktop (>= 768px)
$assertCustom(str_contains($css, '@media (min-width: 768px)'), "Breakpoint da sidebar configurado para 768px (suporte a notebooks com scaling)");
$assertCustom(str_contains($css, 'width: 60px !important;') && str_contains($css, 'margin-left: 60px !important;') && str_contains($css, 'width: calc(100% - 60px) !important;'), "No desktop: Dock fixo de 60px ajusta área principal com margin-left: 60px");
$assertCustom(str_contains($viewSidebar, 'app-sidebar-dock') && str_contains($viewSidebar, 'sidebar-flyout'), "sidebar.php utiliza arquitetura oficial Dock + Flyouts");

// 3. Validação da Limpeza de CSS/JS Legados da Sidebar Antiga de 240px (Fase 31)
$assertCustom(!str_contains($css, '.app-sidebar-legacy'), "custom.css removeu seletores legados .app-sidebar-legacy");
$assertCustom(!str_contains($css, '.app-admin-wrapper-legacy'), "custom.css removeu seletores legados .app-admin-wrapper-legacy");
$assertCustom(!str_contains($css, '.sidebar-edge-trigger'), "custom.css removeu seletor legado .sidebar-edge-trigger");
$assertCustom(!str_contains($css, '.nav-section-box'), "custom.css removeu seletor legado .nav-section-box");
$assertCustom(!str_contains($viewSidebar, 'id="sidebarEdgeTrigger"'), "sidebar.php removeu elemento morto #sidebarEdgeTrigger");

// 4. Validação do JavaScript Ativo de Dock/Flyout e Toggle Mobile em app.js
$assertCustom(str_contains($js, 'function toggleSidebar()'), "app.js mantém toggleSidebar() para offcanvas mobile");
$assertCustom(str_contains($js, 'function inicializarHoverDockSidebar()'), "app.js possui lógica de hover/clique do Dock e Flyouts");
$assertCustom(!str_contains($js, 'function abrirSidebarPeek()') && !str_contains($js, 'function fecharSidebarPeekComDelay()'), "app.js removeu funções legadas abrirSidebarPeek/fecharSidebarPeekComDelay");
$assertCustom(!str_contains($js, 'function toggleSidebarCollapse()') && !str_contains($js, 'function handleSidebarToggle()') && !str_contains($js, 'function toggleNavSection('), "app.js removeu funções legadas toggleSidebarCollapse/handleSidebarToggle/toggleNavSection");
$assertCustom(str_contains($viewAdmin, 'onclick="toggleSidebar()"'), "admin.php preserva botão mobile onclick=toggleSidebar()");
$assertCustom(str_contains($css, '.btn-sidebar-toggle'), "custom.css preserva .btn-sidebar-toggle para o cabeçalho mobile");

echo "\n=======================================================\n";
echo " RESULTADO: {$passou} / {$total} testes passaram!\n";
echo "=======================================================\n\n";

if ($passou === $total) {
    echo ">>> TODOS OS TESTES PASSARAM COM SUCESSO! <<<\n";
    exit(0);
} else {
    echo ">>> ALGUNS TESTES FALHARAM! <<<\n";
    exit(1);
}
