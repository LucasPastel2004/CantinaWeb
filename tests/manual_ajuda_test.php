<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados: Central de Ajuda e Manuais Integrados
 */

define('CANTINA_SISTEMA', true);

require_once __DIR__ . '/../app/core/Sanitizer.php';
require_once __DIR__ . '/../app/core/Session.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/RBAC.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/models/Responsavel.php';
require_once __DIR__ . '/../app/services/PdfService.php';
require_once __DIR__ . '/../app/controllers/ManualController.php';

$passados = 0;
$falhos = 0;

function assertTrue(bool $condicao, string $mensagem): void
{
    global $passados, $falhos;
    if ($condicao) {
        $passados++;
        echo "[PASS] {$mensagem}\n";
    } else {
        $falhos++;
        echo "[FAIL] {$mensagem}\n";
    }
}

function capturarSaida(callable $fn): string
{
    ob_start();
    $fn();
    return (string)ob_get_clean();
}

echo "=== TESTE DA CENTRAL DE AJUDA E MANUAIS INTEGRADOS ===\n\n";

$arquivos = [
    __DIR__ . '/../app/controllers/ManualController.php',
    __DIR__ . '/../app/views/manual/equipe.php',
    __DIR__ . '/../app/views/manual/familia.php',
    __DIR__ . '/../app/views/manual/imprimir.php',
    __DIR__ . '/../app/views/manual/_conteudo_equipe.php',
    __DIR__ . '/../app/views/manual/_conteudo_familia.php',
    __DIR__ . '/../app/views/manual/_script_busca.php',
];

foreach ($arquivos as $arq) {
    assertTrue(file_exists($arq), 'Arquivo existe: ' . basename($arq));
    $conteudo = (string)file_get_contents($arq);
    assertTrue(str_contains($conteudo, "defined('CANTINA_SISTEMA')"), 'Proteção CANTINA_SISTEMA presente em ' . basename($arq));
}

// Verifica registro das rotas no index.php
$indexContent = (string)file_get_contents(__DIR__ . '/../index.php');
foreach ([
    "'/admin/manual'",
    "'/admin/manual/imprimir'",
    "'/portal/ajuda'",
    "'/portal/ajuda/imprimir'",
    "'/ajuda'",
    "'/ajuda/imprimir'",
] as $rota) {
    assertTrue(str_contains($indexContent, $rota), "Rota registrada em index.php: {$rota}");
}

// Verifica links de acesso nos layouts e views principais
assertTrue(str_contains((string)file_get_contents(__DIR__ . '/../app/views/layouts/sidebar.php'), '/admin/manual'), 'Botão do Manual presente em sidebar.php');
assertTrue(str_contains((string)file_get_contents(__DIR__ . '/../app/views/layouts/admin.php'), '/admin/manual'), 'Atalho mobile do Manual presente em admin.php');
assertTrue(str_contains((string)file_get_contents(__DIR__ . '/../app/views/admin/index.php'), '/admin/manual'), 'Action tile do Manual presente em admin/index.php');
assertTrue(str_contains((string)file_get_contents(__DIR__ . '/../app/views/layouts/portal.php'), '/portal/ajuda'), 'Botão Ajuda presente em portal.php');
assertTrue(str_contains((string)file_get_contents(__DIR__ . '/../app/views/auth/login.php'), '/ajuda'), 'Link do Guia da Família presente em login.php');

// Simula sessão e servidor para testar a renderização real via ManualController
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$controller = new \App\Controllers\ManualController();

// 1. Visitante acessa /ajuda (público)
$_SESSION = [];
$htmlFamiliaPublico = capturarSaida(fn() => $controller->familiaPublica());
assertTrue(str_contains($htmlFamiliaPublico, '<!DOCTYPE html>'), 'Rota pública /ajuda renderiza HTML5 completo');
assertTrue(str_contains($htmlFamiliaPublico, 'Guia de Uso para Pais e Responsáveis'), 'Rota pública /ajuda exibe título do Guia da Família');
assertTrue(str_contains($htmlFamiliaPublico, 'manualSearchInput'), 'Rota pública /ajuda possui barra de busca');
assertTrue(str_contains($htmlFamiliaPublico, 'Imprimir / Salvar PDF (A4)'), 'Rota pública /ajuda possui botão Print to PDF A4');
assertTrue(str_contains($htmlFamiliaPublico, 'Já fiz o Pix'), 'Guia da Família explica fluxo Pix manual ("Já fiz o Pix")');
assertTrue(str_contains($htmlFamiliaPublico, 'sexta-feira às'), 'Guia da Família informa liberação sexta-feira 18:00');
assertTrue(str_contains($htmlFamiliaPublico, 'e-mail'), 'Guia da Família informa código de primeiro acesso por e-mail');

// 2. Visitante acessa /ajuda/imprimir
$htmlFamiliaPrint = capturarSaida(fn() => $controller->familiaImprimir());
assertTrue(str_contains($htmlFamiliaPrint, '@page') && str_contains($htmlFamiliaPrint, 'window.print()'), 'Espelho A4 da família usa Print to PDF nativo');
assertTrue(str_contains($htmlFamiliaPrint, 'COLÉGIO MONTEIRO LOBATO'), 'Espelho A4 da família contém cabeçalho institucional');

// 3. Operador acessa /admin/manual e /admin/manual/imprimir
$_SESSION['_auth_id'] = 2;
$_SESSION['_auth_role'] = \App\Core\RBAC::ROLE_OPERADOR;
$_SESSION['_auth_nome'] = 'Operador Teste';
$_SESSION['_auth_user'] = 'operador-teste';

$htmlEquipeOp = capturarSaida(fn() => $controller->equipe());
assertTrue(str_contains($htmlEquipeOp, 'Manual de Uso da Cantina (Equipe)'), 'Operador renderiza /admin/manual');
assertTrue(str_contains($htmlEquipeOp, 'Aprovar Recargas Pix'), 'Manual da equipe explica aprovação manual de Pix');
assertTrue(str_contains($htmlEquipeOp, '08:00') && str_contains($htmlEquipeOp, '13:30'), 'Manual da equipe informa cortes 08:00 e 13:30');
assertTrue(str_contains($htmlEquipeOp, '11:00') && str_contains($htmlEquipeOp, '16:00'), 'Manual da equipe informa fechamentos 11:00 e 16:00');
assertTrue(str_contains($htmlEquipeOp, 'Produto consumido?'), 'Manual da equipe explica estorno com controle de consumo');
assertTrue(str_contains($htmlEquipeOp, 'Entrada de Mercadorias'), 'Manual da equipe explica entrada manual de mercadorias');

// 4. Administrador acessa /admin/manual/imprimir
$_SESSION['_auth_role'] = \App\Core\RBAC::ROLE_ADMINISTRADOR;
$htmlEquipePrint = capturarSaida(fn() => $controller->equipeImprimir());
assertTrue(str_contains($htmlEquipePrint, 'Manual de Uso — Equipe da Cantina'), 'Espelho A4 da equipe renderiza título oficial');
assertTrue(str_contains($htmlEquipePrint, 'window.print()'), 'Espelho A4 da equipe usa window.print()');

// 5. Responsável acessa /portal/ajuda
$_SESSION['_auth_id'] = 1;
$_SESSION['_auth_role'] = \App\Core\RBAC::ROLE_RESPONSAVEL;
$_SESSION['_auth_nome'] = 'Responsável Teste';
$_SESSION['_auth_saldo'] = 42.50;

$htmlPortalAjuda = capturarSaida(fn() => $controller->familiaPortal());
assertTrue(str_contains($htmlPortalAjuda, 'portal-header'), 'Responsável renderiza /portal/ajuda dentro do layout do portal');
assertTrue(str_contains($htmlPortalAjuda, 'Guia de Uso para Pais e Responsáveis'), 'Conteúdo do Guia da Família aparece em /portal/ajuda');

// 6. Garante ausência de instruções obsoletas/proibidas
$todosConteudos = $htmlEquipeOp . $htmlEquipePrint . $htmlFamiliaPublico . $htmlFamiliaPrint;
assertTrue(!str_contains($todosConteudos, 'Baixar PDF'), 'Sem botão ou termo proibido "Baixar PDF"');
assertTrue(!str_contains($todosConteudos, 'Gotenberg'), 'Sem referência obsoleta a Gotenberg');
assertTrue(!str_contains($todosConteudos, 'XML de NF-e'), 'Sem referência obsoleta a importação XML de NF-e');
assertTrue(!str_contains($todosConteudos, 'enviado por WhatsApp'), 'Sem instrução obsoleta de código de primeiro acesso via WhatsApp');

echo "\n=== RESUMO: {$passados} PASSOU | {$falhos} FALHOU ===\n";
exit($falhos > 0 ? 1 : 0);
