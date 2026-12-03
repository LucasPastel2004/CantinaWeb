<?php
/**
 * Suíte de Testes V3 — Revisão Total de Frontend (Apple Enterprise Craft)
 * Valida a aplicação integrada das 3 skills globais:
 * - apple-design (física spring, materiais translúcidos, tipografia óptica, acessibilidade prefers-*)
 * - uiux-designer (contraste, alvos de toque, skip-link, foco em modais, toggle de senha, anti-zoom iOS)
 * - frontend-expert (cache-busting 8.0.0, zero CDN, CLS zero, unicidade de seletores, sintaxe limpa)
 */

declare(strict_types=1);

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../app/core/Sanitizer.php';
require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/core/Session.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Controller.php';

use App\Core\Controller;

$root = dirname(__DIR__);
$css = (string)file_get_contents($root . '/assets/css/custom.css');
$js  = (string)file_get_contents($root . '/assets/js/app.js');

$total = 0;
$passou = 0;
$falhou = 0;

$check = function (bool $condicao, string $descricao) use (&$total, &$passou, &$falhou): void {
    $total++;
    if ($condicao) {
        $passou++;
        echo "  [PASS] {$descricao}\n";
    } else {
        $falhou++;
        echo "  [FAIL] {$descricao}\n";
    }
};

echo "=================================================================\n";
echo " TESTE V3 — DESIGN SYSTEM & ENGENHARIA FRONTEND (3 SKILLS)       \n";
echo "=================================================================\n\n";

echo ">> 1. Apple Design: Física Spring, Materiais, Tipografia Óptica e Acessibilidade\n";
$check(str_contains($css, '--ease-spring:'), "Token --ease-spring definido");
$check(str_contains($css, '--ease-press:'), "Token --ease-press definido");
$check(str_contains($css, '--ease-exit:'), "Token --ease-exit definido");
$check(str_contains($css, 'backdrop-filter: saturate(180%) blur('), "Materiais translúcidos Apple com saturate(180%) e blur");
$check(str_contains($css, 'touch-action: manipulation'), "Resposta imediata ao toque sem tap-delay (touch-action: manipulation)");
$check(str_contains($css, 'clamp('), "Escala tipográfica fluida com clamp()");
$check(str_contains($css, 'font-optical-sizing: auto'), "Tipografia com optical sizing ativado");
$check(str_contains($css, 'font-variant-numeric: tabular-nums'), "Numerais tabulares obrigatórios preservados");
$check(str_contains($js, 'transformOrigin'), "Origem espacial (transformOrigin) aplicada dinamicamente nos flyouts");
$check(str_contains($css, '@media (prefers-reduced-motion: reduce)'), "Suporte completo a prefers-reduced-motion");
$check(str_contains($css, '@media (prefers-reduced-transparency: reduce)'), "Suporte completo a prefers-reduced-transparency");
$check(str_contains($css, '@media (prefers-contrast: more)'), "Suporte completo a prefers-contrast");

echo "\n>> 2. UI/UX Designer: Acessibilidade, Alvos de Toque e Microinterações\n";
$adminLayout  = (string)file_get_contents($root . '/app/views/layouts/admin.php');
$portalLayout = (string)file_get_contents($root . '/app/views/layouts/portal.php');
$authLayout   = (string)file_get_contents($root . '/app/views/layouts/auth.php');
$sidebarView  = (string)file_get_contents($root . '/app/views/layouts/sidebar.php');

$check(str_contains($css, '.skip-to-content'), "Estilo acessível .skip-to-content definido");
$check(str_contains($adminLayout, 'class="skip-to-content"'), "Skip link presente em layouts/admin.php");
$check(str_contains($portalLayout, 'class="skip-to-content"') && str_contains($portalLayout, 'id="portalMainContent"'), "Skip link e âncora principal presentes em layouts/portal.php");
$check(str_contains($authLayout, '<main class="auth-wrapper'), "Marco semântico <main> presente em layouts/auth.php");
$check(str_contains($css, 'font-size: 16px !important') && str_contains($css, 'min-height: 44px'), "Inputs mobile >= 44px e 16px (previne auto-zoom iOS)");
$check(str_contains($js, 'function initScrollChrome()'), "Elevação dinâmica de chrome no scroll via rAF implementada");
$check(str_contains($js, 'function initPasswordToggles()'), "Toggle acessível mostrar/ocultar senha implementado");
$check(str_contains($js, 'function initFormSubmitFeedback()'), "Feedback visual não-bloqueante de envio em formulários implementado");
$check(str_contains($js, 'modalEl._opener'), "Gerenciamento de foco e retorno ao elemento disparador em modais customizados");

echo "\n>> 3. Frontend Expert: Performance, Portabilidade, Versão 8.0.0 e Integridade CSS\n";
$check(Controller::ASSET_VERSION === '8.0.0', "Controller::ASSET_VERSION === '8.0.0'");
$viewsVersao = [
    'app/views/layouts/admin.php',
    'app/views/layouts/portal.php',
    'app/views/layouts/auth.php',
    'app/views/home/index.php',
    'app/views/errors/404.php',
    'app/views/errors/500.php',
];
foreach ($viewsVersao as $rel) {
    $conteudo = (string)file_get_contents($root . '/' . $rel);
    $hasCdn = str_contains($conteudo, 'cdn.jsdelivr') || str_contains($conteudo, 'cdnjs.cloudflare') || str_contains($conteudo, 'unpkg.com') || str_contains($conteudo, 'fonts.googleapis.com');
    $check(!$hasCdn, "{$rel} 100% local sem CDNs externas");
    $check(str_contains($conteudo, '8.0.0'), "{$rel} atualizado para cache-busting 8.0.0");
}
$check(str_contains($portalLayout, 'width="38" height="38"') && str_contains($portalLayout, 'loading="eager"'), "Logo do Portal com dimensões explícitas e eager loading (CLS zero)");
$check(str_contains($authLayout, 'width="84" height="84"') && str_contains($authLayout, 'loading="eager"'), "Logo de Auth com dimensões explícitas e eager loading (CLS zero)");
$check(str_contains($sidebarView, 'width="36" height="36"') && str_contains($sidebarView, 'loading="eager"'), "Logo do Dock com dimensões explícitas e eager loading (CLS zero)");

$check(preg_match_all('/^\.tag-alergeno\s*\{/m', $css) === 1, "Exatamente 1 definição top-level de .tag-alergeno");
$check(preg_match_all('/^\.auth-card-container\s*\{/m', $css) === 1, "Exatamente 1 definição top-level de .auth-card-container");
$check(preg_match_all('/^\.auth-card\s*\{/m', $css) === 1, "Exatamente 1 definição top-level de .auth-card");
$check(preg_match_all('/^\.input-qtd\s*[,\{]/m', $css) === 1, "Exatamente 1 definição top-level de .input-qtd");

echo "\n>> 4. Views Harmonizadas (Tokens V3 + Contratos Preservados)\n";
$portalIndex = (string)file_get_contents($root . '/app/views/portal/index.php');
$agendamento = (string)file_get_contents($root . '/app/views/portal/agendamento.php');
$alergias    = (string)file_get_contents($root . '/app/views/portal/alergias.php');
$adminIndex  = (string)file_get_contents($root . '/app/views/admin/index.php');
$dreView     = (string)file_get_contents($root . '/app/views/financeiro/dre.php');
$ticketsView = (string)file_get_contents($root . '/app/views/operacional/tickets.php');

$check(str_contains($portalIndex, 'var(--ease-spring)') && !str_contains($portalIndex, 'card-enterprise h-100'), "portal/index.php atualizado para tokens V3 sem quebrar box modular");
$check(str_contains($agendamento, 'dia-semana-card'), "portal/agendamento.php usa classe interativa .dia-semana-card");
$check(str_contains($alergias, 'alergeno-card'), "portal/alergias.php usa classe interativa .alergeno-card");
$check(str_contains($adminIndex, 'var(--ease-spring)'), "admin/index.php atualizado para tokens V3");
$check(str_contains($dreView, 'var(--shadow-float)') && str_contains($ticketsView, 'var(--shadow-float)'), "Popovers de DRE e Tickets atualizados com superfície translúcida e --shadow-float");

echo "\n=================================================================\n";
echo " RESULTADO V3: {$passou} / {$total} testes passaram!\n";
echo "=================================================================\n";

exit($falhou > 0 ? 1 : 0);
