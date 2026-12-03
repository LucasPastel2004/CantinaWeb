<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados — Fase 31
 * Faxina de Código Morto, Arquivos Órfãos, CI/CD e Validação Final
 */

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function (string $class): void {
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

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ErrorHandler;
use App\Core\Model;
use App\Core\RBAC;
use App\Core\Router;
use App\Core\Session;
use App\Controllers\AdminController;
use App\Controllers\RelatoriosController;
use App\Models\Auditoria;
use App\Models\CobrancaPix;
use App\Models\Estoque;
use App\Models\FornecedorRecibo;
use App\Models\ItemPedido;
use App\Models\Produto;
use App\Models\Responsavel;
use App\Models\RestricaoAlimentar;
use App\Models\SessaoCaixa;
use App\Models\Usuario;
use App\Services\PdfService;
use App\Services\PixService;
use App\Services\QrCodeEngine;
use App\Services\QrCodeService;

$root = dirname(__DIR__);
$pass = 0;
$total = 0;

$assertF31 = function (bool $cond, string $msg) use (&$pass, &$total): void {
    $total++;
    if ($cond) {
        $pass++;
        echo "  [OK] {$msg}\n";
    } else {
        echo "  [FAIL] {$msg}\n";
    }
};

echo "======================================================================\n";
echo " TESTE FASE 31 — FAXINA DE CÓDIGO MORTO, CI/CD E PORTABILIDADE\n";
echo "======================================================================\n\n";

// 1. Arquivos órfãos removidos e preservação fundamentada de med_negativados_pdf.php
echo ">> 1. Arquivos Órfãos e Templates\n";
$arquivosRemovidos = [
    'app/services/WhatsAppService.php',
    'app/views/layouts/header.php',
    'app/views/layouts/footer.php',
    'app/views/partials/loading.php',
    'app/views/partials/modal.php',
    'app/views/relatorios/baixas_mercadorias.php',
    'app/views/relatorios/baixas_mercadorias_pdf.php',
    'app/views/relatorios/desconto_folha.php',
    'app/views/relatorios/desconto_folha_pdf.php',
    'app/views/relatorios/desconto_folha_individual_pdf.php',
];
foreach ($arquivosRemovidos as $rel) {
    $assertF31(!file_exists($root . '/' . $rel), "Arquivo órfão removido: {$rel}");
}

$indexContent = (string)file_get_contents($root . '/index.php');
$assertF31(file_exists($root . '/app/views/relatorios/med_negativados_pdf.php'), "View ativa med_negativados_pdf.php preservada");
$assertF31(
    str_contains($indexContent, "'/admin/contestacoes/imprimir'") && str_contains($indexContent, "'/admin/contestacoes/pdf'") && method_exists(AdminController::class, 'contestacoesImprimir'),
    "Rotas /admin/contestacoes/imprimir e /admin/contestacoes/pdf ativas com AdminController::contestacoesImprimir"
);

// 2. Rotas e actions descontinuadas removidas
echo "\n>> 2. Rotas e Actions Descontinuadas\n";
$rotasDesconto = [
    '/relatorios/desconto-folha',
    '/relatorios/desconto-folha/pdf',
    '/relatorios/desconto-folha/csv',
    '/relatorios/desconto-folha/detalhes-ajax',
    '/relatorios/desconto-folha/individual-pdf',
    '/relatorios/desconto-folha/individual-imprimir',
    '/relatorios/desconto-folha/lote-pdf',
];
foreach ($rotasDesconto as $rota) {
    $assertF31(!str_contains($indexContent, "'{$rota}'"), "Rota descontinuada removida de index.php: {$rota}");
}

$actionsDesconto = [
    'descontoFolha',
    'descontoFolhaPdf',
    'descontoFolhaCsv',
    'descontoFolhaDetalhesAjax',
    'descontoFolhaIndividualPdf',
    'descontoFolhaIndividualImprimir',
    'descontoFolhaLotePdf',
    'obterDadosBaixasMercadorias',
];
foreach ($actionsDesconto as $act) {
    $assertF31(!method_exists(RelatoriosController::class, $act), "Action/método removido de RelatoriosController: {$act}()");
}

// 3. Métodos mortos do Core removidos e callbacks críticos preservados
echo "\n>> 3. Métodos Mortos do Core\n";
$metodosCoreRemovidos = [
    [Auth::class, 'isOperador'],
    [Auth::class, 'isAdmin'],
    [Controller::class, 'getValidationErrors'],
    [Controller::class, 'hasValidationErrors'],
    [Model::class, 'setConnection'],
    [Model::class, 'update'],
    [RBAC::class, 'can'],
    [RBAC::class, 'requireGuest'],
    [Router::class, 'put'],
    [Session::class, 'flash'],
    [Session::class, 'hasFlash'],
];
foreach ($metodosCoreRemovidos as [$cls, $mtd]) {
    $assertF31(!method_exists($cls, $mtd), "Método morto do Core removido: {$cls}::{$mtd}()");
}
$assertF31(
    method_exists(ErrorHandler::class, 'handleError') && method_exists(ErrorHandler::class, 'handleException') && method_exists(ErrorHandler::class, 'handleShutdown'),
    "Callbacks dinâmicos de ErrorHandler preservados"
);

// 4. Métodos mortos de Models removidos e métodos ativos preservados
echo "\n>> 4. Métodos Mortos de Models\n";
$metodosModelsRemovidos = [
    [Auditoria::class, 'listarPorRegistro'],
    [CobrancaPix::class, 'resetarCacheTabela'],
    [Estoque::class, 'darEntradaManual'],
    [FornecedorRecibo::class, 'gerarNumeroRecibo'],
    [ItemPedido::class, 'criarItem'],
    [Produto::class, 'sincronizarAlergenos'],
    [Produto::class, 'contarAlertaEstoqueMinimo'],
    [Responsavel::class, 'buscarPorCpf'],
    [RestricaoAlimentar::class, 'listarPorProduto'],
    [RestricaoAlimentar::class, 'alunoTemRestricao'],
    [SessaoCaixa::class, 'isCaixaAberto'],
    [SessaoCaixa::class, 'registrarRecargaDinheiro'],
];
foreach ($metodosModelsRemovidos as [$cls, $mtd]) {
    $assertF31(!method_exists($cls, $mtd), "Método morto de Model removido: {$cls}::{$mtd}()");
}
$assertF31(
    method_exists(Usuario::class, 'findByPerfil') && method_exists(Usuario::class, 'createUsuario'),
    "Métodos ativos de gestão de equipe preservados em Usuario"
);

// 5. Métodos mortos de Services removidos e métodos internos preservados
echo "\n>> 5. Métodos Mortos de Services\n";
$metodosServicesRemovidos = [
    [PdfService::class, 'gerarRelatorioCortePdf'],
    [PdfService::class, 'gerarTicketIndividualPdf'],
    [PdfService::class, 'gerarEspelhoComprovanteRecargaDinheiroHtml'],
    [PdfService::class, 'gerarHtmlRelatorioFechamentoCaixa'],
    [PdfService::class, 'gerarRelatorioFechamentoCaixaPdf'],
    [PdfService::class, 'gerarRelatorioDescontoFolhaPdf'],
    [PdfService::class, 'gerarRelatorioDescontoFolhaIndividualPdf'],
    [PdfService::class, 'gerarRelatorioDescontoFolhaIndividualLotePdf'],
    [PdfService::class, 'gerarRelatorioMedNegativadosPdf'],
    [PdfService::class, 'gerarExtratoAlunoPdf'],
    [PixService::class, 'consultarStatusCobranca'],
    [QrCodeService::class, 'encodeToMatrix'],
];
foreach ($metodosServicesRemovidos as [$cls, $mtd]) {
    $assertF31(!method_exists($cls, $mtd), "Método morto de Service removido: {$cls}::{$mtd}()");
}
$assertF31(
    method_exists(QrCodeEngine::class, 'createSvgFormatted') && method_exists(QrCodeEngine::class, 'getEncodedMatrix'),
    "Métodos internos QrCodeEngine::createSvgFormatted() e getEncodedMatrix() preservados"
);

// 6. Limpeza de JS e CSS legados e Cache-Busting 7.8.0
echo "\n>> 6. JS/CSS Legados e Cache-Busting 7.8.0\n";
$js = (string)file_get_contents($root . '/assets/js/app.js');
$css = (string)file_get_contents($root . '/assets/css/custom.css');
$sidebar = (string)file_get_contents($root . '/app/views/layouts/sidebar.php');

$jsLegado = ['initSidebarAutoHide', '.nav-section-box', 'abrirSidebarPeek', 'fecharSidebarPeekComDelay', 'fecharSidebarPeek', 'toggleSidebarCollapse', 'handleSidebarToggle', 'toggleNavSection'];
foreach ($jsLegado as $token) {
    $assertF31(!str_contains($js, $token), "JS legado removido de assets/js/app.js: {$token}");
}
$assertF31(str_contains($js, 'function toggleSidebar()'), "Função ativa toggleSidebar() preservada em assets/js/app.js");

$cssLegado = ['.app-sidebar-legacy', '.app-admin-wrapper-legacy', '.nav-section-box', '.app-topbar', '.sidebar-collapsed', '.sidebar-peek-open', '.sidebar-edge-trigger'];
foreach ($cssLegado as $sel) {
    $assertF31(!str_contains($css, $sel), "Seletor CSS legado removido de assets/css/custom.css: {$sel}");
}
$assertF31(
    str_contains($css, '.nav-link') && str_contains($css, '.btn-sidebar-toggle') && str_contains($css, '.portal-nav-bar'),
    "Seletores CSS ativos (.nav-link, .btn-sidebar-toggle, .portal-nav-bar) preservados"
);
$assertF31(!str_contains($sidebar, 'sidebarEdgeTrigger') && !str_contains($sidebar, 'btn-sidebar-collapse'), "Elementos legados removidos de sidebar.php");
$versaoAtiva = Controller::ASSET_VERSION;
$assertF31(version_compare($versaoAtiva, '7.8.0', '>='), "Controller::ASSET_VERSION atualizado (>= 7.8.0, atual: {$versaoAtiva})");

foreach (['app/views/layouts/admin.php', 'app/views/layouts/portal.php', 'app/views/layouts/auth.php', 'app/views/home/index.php', 'app/views/errors/404.php', 'app/views/errors/500.php'] as $viewVer) {
    $cView = (string)file_get_contents($root . '/' . $viewVer);
    $assertF31(str_contains($cView, $versaoAtiva), "Cache-busting {$versaoAtiva} presente em {$viewVer}");
}

// 7. Preservação de tabelas históricas XML no MySQL
echo "\n>> 7. Tabelas Históricas XML no Banco\n";
$pdo = \Database::getInstance();
foreach (['notas_fiscais_xml', 'itens_nota_fiscal_xml'] as $tbl) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t");
    $st->execute(['t' => $tbl]);
    $assertF31((int)$st->fetchColumn() === 1, "Tabela histórica preservada no MySQL: {$tbl}");
}

// 8. Endurecimento CI/CD (SEC-11), .htaccess e .gitignore (LOG-12)
echo "\n>> 8. CI/CD (SEC-11), .htaccess e .gitignore (LOG-12)\n";
$workflow = (string)file_get_contents($root . '/.github/workflows/deploy-hostnet.yml');
$deployExclude = (string)file_get_contents($root . '/deploy-exclude.txt');
$htaccess = (string)file_get_contents($root . '/.htaccess');
$gitignore = (string)file_get_contents($root . '/.gitignore');

$assertF31(!str_contains($workflow, 'ssh-keyscan'), "deploy-hostnet.yml não usa ssh-keyscan dinâmico");
$assertF31(str_contains($workflow, 'HOSTNET_KNOWN_HOSTS'), "deploy-hostnet.yml exige secret pinado HOSTNET_KNOWN_HOSTS");
$assertF31(str_contains($workflow, 'StrictHostKeyChecking=yes'), "deploy-hostnet.yml usa StrictHostKeyChecking=yes");
$assertF31(
    str_contains($workflow, 'rsync -avz --delete') &&
    !str_contains($workflow, '--delete-excluded') &&
    str_contains($workflow, "--filter='P config/config.php'") &&
    str_contains($workflow, "--filter='P storage/uploads/**'"),
    "deploy-hostnet.yml ativa rsync --delete seguro protegendo config.php e uploads"
);
$assertF31(
    str_contains($deployExclude, 'storage/uploads/private/**') && str_contains($deployExclude, 'storage/uploads/public/**'),
    "deploy-exclude.txt protege recursivamente diretórios de uploads"
);
$assertF31(!preg_match('/^\s*RewriteBase\s+\//mi', $htaccess), ".htaccess não fixa RewriteBase / (suporte a subdiretórios)");
$assertF31(
    str_contains($gitignore, '!docs/FSD.md') &&
    str_contains($gitignore, '!docs/STATUS.md') &&
    str_contains($gitignore, 'docs/*'),
    ".gitignore libera documentação oficial em docs/ e mantém dados internos ignorados"
);

echo "\n======================================================================\n";
echo " RESULTADO FASE 31: {$pass}/{$total} asserções aprovadas.\n";
echo "======================================================================\n";

exit($pass === $total ? 0 : 1);
