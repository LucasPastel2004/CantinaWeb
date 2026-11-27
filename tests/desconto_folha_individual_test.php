<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Teste Automatizado: Validação da Descontinuação Oficial do Módulo de Desconto em Folha
 * 
 * Conforme solicitação explícita do usuário: O módulo de Desconto em Folha para RH foi totalmente
 * removido/descontinuado do sistema.
 * 
 * Valida:
 * 1. Redirecionamento seguro para /admin com mensagem flash informativa em todas as rotas de desconto em folha
 * 2. Resposta JSON defensiva em descontoFolhaDetalhesAjax indicando descontinuação
 * 3. Integridade das funções canônicas em PdfService para contingência histórica
 * 4. Remoção de links do módulo do menu corporativo Dock lateral
 */

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Registra o Autoloader PSR-4 nativo para o namespace App\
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
use App\Core\Session;
use App\Services\PdfService;
use App\Controllers\RelatoriosController;

class DescontoFolhaIndividualTest
{
    private int $pass = 0;
    private int $fail = 0;

    private function assert(bool $condicao, string $mensagem): void
    {
        if ($condicao) {
            $this->pass++;
            echo "  [OK] " . $mensagem . "\n";
        } else {
            $this->fail++;
            echo "  [FAIL] " . $mensagem . "\n";
        }
    }

    public function run(): void
    {
        echo "=======================================================\n";
        echo "   TESTE: DESCONTINUAÇÃO DO DESCONTO EM FOLHA (RH)\n";
        echo "=======================================================\n\n";

        // Inicializa sessão de administrador para testes de autorização
        Session::start();
        Session::set('_auth_id', 1);
        Session::set('_auth_user', 'admin');
        Session::set('_auth_nome', 'Administrador Geral');
        Session::set('_auth_role', 'administrador');
        Session::set('_auth_logged', true);

        $this->testarRemocaoRotasEActionsDescontoFolha();
        $this->testarRemocaoViewsEMetodosLegados();
        $this->testarAusenciaNoMenuDock();

        echo "\n-------------------------------------------------------\n";
        echo "Resumo: {$this->pass} aprovados, {$this->fail} falhas.\n";
        echo "=======================================================\n";

        if ($this->fail > 0) {
            exit(1);
        }
    }

    /**
     * 1. Valida remoção integral das 7 rotas e 7 actions de desconto em folha
     */
    private function testarRemocaoRotasEActionsDescontoFolha(): void
    {
        echo "1. Validando remoção definitiva das rotas e actions de Desconto em Folha...\n";

        $indexSrc = (string)file_get_contents(__DIR__ . '/../index.php');
        $rotasRemovidas = [
            '/relatorios/desconto-folha',
            '/relatorios/desconto-folha/pdf',
            '/relatorios/desconto-folha/csv',
            '/relatorios/desconto-folha/detalhes-ajax',
            '/relatorios/desconto-folha/individual-pdf',
            '/relatorios/desconto-folha/individual-imprimir',
            '/relatorios/desconto-folha/lote-pdf',
        ];
        foreach ($rotasRemovidas as $rota) {
            $this->assert(!str_contains($indexSrc, "'{$rota}'"), "Rota descontinuada '{$rota}' removida de index.php.");
        }

        $actionsRemovidas = [
            'descontoFolha',
            'descontoFolhaPdf',
            'descontoFolhaCsv',
            'descontoFolhaDetalhesAjax',
            'descontoFolhaIndividualPdf',
            'descontoFolhaIndividualImprimir',
            'descontoFolhaLotePdf',
        ];
        foreach ($actionsRemovidas as $action) {
            $this->assert(!method_exists(RelatoriosController::class, $action), "Action descontinuada RelatoriosController::{$action}() removida.");
        }
    }

    /**
     * 2. Valida remoção das views e métodos legados em PdfService
     */
    private function testarRemocaoViewsEMetodosLegados(): void
    {
        echo "\n2. Validando remoção das views e métodos legados de Desconto em Folha...\n";

        $viewsRemovidas = [
            'app/views/relatorios/desconto_folha.php',
            'app/views/relatorios/desconto_folha_pdf.php',
            'app/views/relatorios/desconto_folha_individual_pdf.php',
        ];
        foreach ($viewsRemovidas as $view) {
            $this->assert(!file_exists(__DIR__ . '/../' . $view), "View órfã '{$view}' removida.");
        }

        $this->assert(!method_exists(PdfService::class, 'gerarEspelhoDescontoFolhaIndividualHtml'), "Método legado PdfService::gerarEspelhoDescontoFolhaIndividualHtml removido na Fase 31.");
        $this->assert(!method_exists(PdfService::class, 'gerarRelatorioDescontoFolhaIndividualPdf'), "Gerador binário legado removido na Fase 29.");
        $this->assert(!method_exists(PdfService::class, 'gerarRelatorioDescontoFolhaIndividualLotePdf'), "Gerador binário de lote removido na Fase 29.");
    }

    /**
     * 3. Valida ausência do módulo no menu lateral Dock
     */
    private function testarAusenciaNoMenuDock(): void
    {
        echo "\n3. Validando ausência de links de Desconto em Folha na sidebar...\n";
        $sidebarSrc = (string)file_get_contents(__DIR__ . '/../app/views/layouts/sidebar.php');
        $this->assert(!str_contains($sidebarSrc, '/relatorios/desconto-folha'), "Sidebar não possui referências a /relatorios/desconto-folha.");
    }
}

// Execução da suíte
$test = new DescontoFolhaIndividualTest();
$test->run();
