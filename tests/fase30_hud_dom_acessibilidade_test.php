<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes — Fase 30: Correções de HUD, DOM, Acessibilidade e Responsividade Mobile (HUD-01 a HUD-08)
 */

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

\App\Core\Session::start();

echo "======================================================================\n";
echo " FASE 30 — TESTES DE HUD, DOM, ACESSIBILIDADE E RESPONSIVIDADE MOBILE \n";
echo "======================================================================\n\n";

$passou = 0;
$total = 0;

$assertF30 = function (bool $condicao, string $mensagem) use (&$passou, &$total): void {
    $total++;
    if ($condicao) {
        $passou++;
        echo "  [PASS] {$mensagem}\n";
    } else {
        echo "  [FAIL] {$mensagem}\n";
    }
};

$root = dirname(__DIR__);
$pdvContent = file_get_contents($root . '/app/views/operacional/pdv.php');
$entradaContent = file_get_contents($root . '/app/views/estoque/entrada.php');
$adminCtrlContent = file_get_contents($root . '/app/controllers/AdminController.php');
$fornecedoresContent = file_get_contents($root . '/app/views/admin/fornecedores.php');
$extratoPortalContent = file_get_contents($root . '/app/views/portal/extrato.php');
$customCss = file_get_contents($root . '/assets/css/custom.css');
$controllerContent = file_get_contents($root . '/app/core/Controller.php');

// -------------------------------------------------------------------------
// HUD-01: Eliminar 404 de avatar-placeholder.png e vazamento de foto no PDV
// -------------------------------------------------------------------------
echo ">> 1. HUD-01: Avatar do Colaborador no PDV (sem 404 e sem vazamento)\n";
$assertF30(!str_contains($pdvContent, 'avatar-placeholder.png'), "pdv.php não referencia mais avatar-placeholder.png inexistente");
$assertF30(str_contains($pdvContent, 'id="colabSelFoto" src="data:image/svg+xml;charset=UTF-8,'), "pdv.php usa data-URI SVG neutro em #colabSelFoto");
$assertF30(str_contains($pdvContent, 'const COLAB_AVATAR_PLACEHOLDER ='), "pdv.php define constante COLAB_AVATAR_PLACEHOLDER no JS");
$assertF30(
    preg_match('/function selecionarColaborador\(colab\).*?elFoto\.src = colab\.foto_url \? `\$\{baseUrl\}\/\$\{colab\.foto_url\}` : COLAB_AVATAR_PLACEHOLDER;/s', $pdvContent) === 1,
    "selecionarColaborador() reseta para placeholder quando colaborador não possui foto_url"
);
$assertF30(
    preg_match('/function limparSelecaoColaborador\(\).*?elFoto\.src = COLAB_AVATAR_PLACEHOLDER;/s', $pdvContent) === 1,
    "limparSelecaoColaborador() reseta elFoto.src para COLAB_AVATAR_PLACEHOLDER"
);

// -------------------------------------------------------------------------
// HUD-02: Remover IDs DOM Duplicados (pdv.php e estoque/entrada.php)
// -------------------------------------------------------------------------
echo "\n>> 2. HUD-02: Unicidade de IDs DOM\n";
$assertF30(substr_count($pdvContent, 'id="mobilePdvCartBar"') === 1, "pdv.php possui exatamente 1 ocorrência de id=\"mobilePdvCartBar\"");
$assertF30(substr_count($pdvContent, 'id="mobilePdvCount"') === 1, "pdv.php possui exatamente 1 ocorrência de id=\"mobilePdvCount\"");
$assertF30(substr_count($pdvContent, 'id="mobilePdvTotal"') === 1, "pdv.php possui exatamente 1 ocorrência de id=\"mobilePdvTotal\"");
$assertF30(substr_count($entradaContent, 'id="linhaVaziaLote"') === 1, "estoque/entrada.php possui exatamente 1 ocorrência de id=\"linhaVaziaLote\"");
$assertF30(str_contains($entradaContent, "linhaVazia.classList.remove('d-none')") && str_contains($entradaContent, "linhaVazia.classList.add('d-none')"), "renderizarTabelaLote() alterna visibilidade da #linhaVaziaLote existente");

// -------------------------------------------------------------------------
// HUD-03: Eliminar Tags HTML Literais em Modais e Alertas
// -------------------------------------------------------------------------
echo "\n>> 3. HUD-03: Ausência de Tags HTML Literais em Modais e Alertas\n";
$assertF30(!str_contains($entradaContent, '<strong>\' + loteItens.length'), "entrada.php não passa <strong> literal para window.confirmarAcao()");
$assertF30(!str_contains($adminCtrlContent, "implode('<br>'"), "AdminController não concatena '<br>' literal em Session::setFlash()");
$assertF30(str_contains($adminCtrlContent, 'implode("\n", $previa[\'erros_estruturais\'])'), "AdminController usa quebra de linha \\n em Session::setFlash()");

// Teste real de renderização do partial alert.php (nl2br pós-escape, bloqueando XSS)
\App\Core\Session::setFlash('danger', "Linha 1\nLinha <script>alert(1)</script> 2");
ob_start();
require $root . '/app/views/partials/alert.php';
$alertHtml = ob_get_clean();

$assertF30(str_contains($alertHtml, "Linha 1<br>\nLinha &lt;script&gt;alert(1)&lt;/script&gt; 2") || str_contains($alertHtml, "Linha 1<br>"), "alert.php converte \\n em <br> após escape seguro");
$assertF30(!str_contains($alertHtml, '<script>alert(1)</script>'), "alert.php continua bloqueando XSS com htmlspecialchars()");

// -------------------------------------------------------------------------
// HUD-04: Seletores Mobile do Flyout e Altura 100dvh
// -------------------------------------------------------------------------
echo "\n>> 4. HUD-04: Seletores Mobile do Flyout e 100dvh\n";
$assertF30(!str_contains($customCss, '.flyout-body'), "custom.css removeu seletor inexistente .flyout-body");
$assertF30(!str_contains($customCss, '.flyout-link'), "custom.css removeu seletor inexistente .flyout-link");
$assertF30(str_contains($customCss, '.sidebar-flyout .flyout-list'), "custom.css estiliza seletor real .sidebar-flyout .flyout-list no mobile");
$assertF30(str_contains($customCss, '.sidebar-flyout .nav-link'), "custom.css estiliza seletor real .sidebar-flyout .nav-link no mobile");
$assertF30(str_contains($customCss, 'max-height: calc(100dvh - 74px)'), "custom.css aplica 100dvh no .flyout-list com fallback 100vh");
$assertF30(str_contains($customCss, 'env(safe-area-inset-bottom, 16px)'), "custom.css aplica respiro safe-area-inset-bottom no flyout mobile");

// -------------------------------------------------------------------------
// HUD-05: Cascata .sidebar-nav no Dock 60px e Consolidação CSS
// -------------------------------------------------------------------------
echo "\n>> 5. HUD-05: Dock 60px e Consolidação de Regras CSS Duplicadas\n";
$assertF30(!str_contains($customCss, 'padding: 12px 10px;'), "custom.css removeu sobrescrita legada .sidebar-nav com padding: 12px 10px");
$assertF30(preg_match_all('/^\.tag-alergeno\s*\{/m', $customCss) === 1, "custom.css possui exatamente 1 definição global de .tag-alergeno");
$assertF30(!preg_match('/^\.tag-alergeno\s*\{/m', $pdvContent), "pdv.php não sobrescreve regra global .tag-alergeno");
$assertF30(str_contains($pdvContent, '.pdv-prod-card .tag-alergeno {'), "pdv.php usa regra escopada .pdv-prod-card .tag-alergeno");
$assertF30(preg_match_all('/^\.auth-card-container\s*\{/m', $customCss) === 1, "custom.css possui exatamente 1 definição de .auth-card-container");
$assertF30(preg_match_all('/^\.auth-card\s*\{/m', $customCss) === 1, "custom.css possui exatamente 1 definição de .auth-card");
$assertF30(preg_match_all('/^\.input-qtd\s*[,\{]/m', $customCss) === 1, "custom.css possui exatamente 1 definição base de .input-qtd (fora de @media)");
$partesMobile = explode('@media (max-width: 767.98px)', $customCss);
$mobileCssBloco = end($partesMobile) ?: '';
$assertF30(!str_contains($mobileCssBloco, '.portal-nav-bar'), "custom.css removeu regra mobile morta .portal-nav-bar (risco branco-sobre-branco)");

// -------------------------------------------------------------------------
// HUD-06: Indicador de Status Visível em Fornecedores
// -------------------------------------------------------------------------
echo "\n>> 6. HUD-06: Indicadores de Status em Fornecedores\n";
$assertF30(!str_contains($fornecedoresContent, 'status-bullet'), "fornecedores.php não usa mais classe inexistente .status-bullet");
$assertF30(substr_count($fornecedoresContent, '<span class="bullet">●</span>') >= 4, "fornecedores.php usa <span class=\"bullet\">●</span> na tabela e no modal de recibos");

// -------------------------------------------------------------------------
// HUD-07: Menu Relatórios Filtrado para Operador na Sidebar
// -------------------------------------------------------------------------
echo "\n>> 7. HUD-07: Menu Relatórios Filtrado para Operador\n";
$baseUrl = '';
$activeMenu = 'extrato_aluno';
$user = [
    'nome'   => 'Operadora Caixa',
    'usuario'=> 'operador-maria',
    'perfil' => 'operador',
    'role'   => 'operador',
];
ob_start();
require $root . '/app/views/layouts/sidebar.php';
$htmlSidebarOp = ob_get_clean();

$assertF30(str_contains($htmlSidebarOp, 'id="btnCategoryRelatorios"'), "Dock do Operador exibe botão #btnCategoryRelatorios");
$assertF30(str_contains($htmlSidebarOp, 'id="flyoutRelatorios"'), "Sidebar do Operador renderiza #flyoutRelatorios");
$flyoutRelOp = explode('</ul>', explode('id="flyoutRelatorios"', $htmlSidebarOp)[1] ?? '')[0] ?? '';
$assertF30(str_contains($flyoutRelOp, '/relatorios/extrato-aluno'), "Operador visualiza Extrato do Aluno em Relatórios");
$assertF30(str_contains($flyoutRelOp, '/relatorios/corte'), "Operador visualiza Corte do Turno em Relatórios");
$assertF30(!str_contains($flyoutRelOp, '/relatorios/vendas-filtros'), "Operador NÃO visualiza Vendas por Alimento");
$assertF30(!str_contains($flyoutRelOp, '/relatorios/devedores'), "Operador NÃO visualiza Estornos, MED & Quitações");

$user = [
    'nome'   => 'Administrador Geral',
    'usuario'=> 'admin',
    'perfil' => 'administrador',
    'role'   => 'administrador',
];
ob_start();
require $root . '/app/views/layouts/sidebar.php';
$htmlSidebarAdm = ob_get_clean();
$flyoutRelAdm = explode('</ul>', explode('id="flyoutRelatorios"', $htmlSidebarAdm)[1] ?? '')[0] ?? '';
$assertF30(
    str_contains($flyoutRelAdm, '/relatorios/extrato-aluno') &&
    str_contains($flyoutRelAdm, '/relatorios/vendas-filtros') &&
    str_contains($flyoutRelAdm, '/relatorios/devedores') &&
    str_contains($flyoutRelAdm, '/relatorios/corte'),
    "Administrador visualiza todos os 4 itens em Relatórios"
);

// -------------------------------------------------------------------------
// HUD-08: Botões Neutros Anti-Slop e Cache Busting 7.7.0
// -------------------------------------------------------------------------
echo "\n>> 8. HUD-08: Botões Neutros e Cache Busting 7.7.0\n";
$assertF30(
    preg_match('/href="[^"]*\/operacional\/caixa[^"]*"[^>]*class="btn btn-enterprise btn-secondary/s', $pdvContent) === 1 &&
    preg_match('/href="[^"]*\/operacional\/estornos[^"]*"[^>]*class="btn btn-enterprise btn-secondary/s', $pdvContent) === 1 &&
    preg_match('/href="[^"]*\/estoque\/perdas[^"]*"[^>]*class="btn btn-enterprise btn-secondary/s', $pdvContent) === 1,
    "Atalhos Caixa F7, Estorno F8 e Sobras F9 no PDV seguem padrão neutro btn-secondary"
);
$assertF30(
    preg_match('/class="btn btn-enterprise btn-primary btn-sm" id="btnConfirmarPixBalcao"/', $pdvContent) === 1,
    "#btnConfirmarPixBalcao usa acento único institucional btn-primary"
);
$assertF30(!str_contains($extratoPortalContent, '#f0fdf4'), "portal/extrato.php não utiliza fundo verde #f0fdf4 nas linhas");
$assertF30(preg_match("/public const ASSET_VERSION = '(\d+\.\d+\.\d+)';/", $controllerContent, $mVer) === 1 && version_compare($mVer[1], '7.7.0', '>='), "Controller::ASSET_VERSION >= 7.7.0");
$versaoAtual = $mVer[1] ?? '7.8.0';

$arquivosVersao = [
    '/app/views/layouts/admin.php',
    '/app/views/layouts/portal.php',
    '/app/views/layouts/auth.php',
    '/app/views/home/index.php',
    '/app/views/errors/404.php',
    '/app/views/errors/500.php',
];
$todosAtualizados = true;
foreach ($arquivosVersao as $arq) {
    $conteudo = file_get_contents($root . $arq);
    $usaConstante = str_contains($conteudo, '$assetVersion');
    if ((!$usaConstante && !str_contains($conteudo, $versaoAtual)) || str_contains($conteudo, '7.6.2')) {
        $todosAtualizados = false;
    }
}
$assertF30($todosAtualizados, "Todos os layouts e views de erro atualizados para cache busting {$versaoAtual}");

echo "\n=======================================================\n";
echo " RESULTADO FASE 30: {$passou} / {$total} testes passaram!\n";
echo "=======================================================\n";

exit($passou === $total ? 0 : 1);
