<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Teste Automatizado: Seletor Unificado de Impressão (Padrão DRE) e Corte Parcial 80mm
 */

declare(strict_types=1);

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

use App\Controllers\TicketsController;
use App\Core\Session;
use App\Models\Categoria;
use App\Services\PdfService;

class TicketsSeletorECorteTest
{
    private \PDO $pdo;
    private int $passou = 0;
    private int $falhou = 0;

    private string $dataTeste = '2026-11-28';
    private string $turnoTeste = 'matutino';
    private array $turmasCriadas = [];
    private array $responsaveisCriados = [];
    private array $alunosCriados = [];
    private array $produtosCriados = [];
    private array $pedidosCriados = [];
    private array $ticketsCriados = [];

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    private function assert(bool $condicao, string $mensagem): void
    {
        if ($condicao) {
            $this->passou++;
            echo "  [PASS] {$mensagem}\n";
        } else {
            $this->falhou++;
            echo "  [FAIL] {$mensagem}\n";
        }
    }

    private function setupFixtures(): void
    {
        $this->pdo->exec("DELETE FROM tickets WHERE codigo_ticket LIKE 'TCK-SELETOR-TEST-%'");
        $this->pdo->exec("DELETE FROM pedidos WHERE codigo_pedido LIKE 'PED-SELETOR-TEST-%'");
        $this->pdo->exec("DELETE FROM alunos WHERE matricula LIKE 'MAT-SEL-TEST-%'");
        $this->pdo->exec("DELETE FROM responsaveis WHERE cpf = '99887766551'");
        $this->pdo->exec("DELETE FROM produtos WHERE codigo_interno = 'PROD-SEL-TEST-01'");
        $this->pdo->exec("DELETE FROM turmas WHERE nome_turma = 'Turma Seletor Corte Teste'");

        $stmtTurma = $this->pdo->prepare("
            INSERT INTO turmas (nome_turma, serie, turno, ordem_impressao)
            VALUES ('Turma Seletor Corte Teste', '6º Ano', 'matutino', 1)
        ");
        $stmtTurma->execute();
        $turmaId = (int)$this->pdo->lastInsertId();
        $this->turmasCriadas[] = $turmaId;

        $stmtResp = $this->pdo->prepare("
            INSERT INTO responsaveis (nome, cpf, email, whatsapp, senha_hash, saldo_atual)
            VALUES ('Responsável Seletor Teste', '99887766551', 'resp.sel@monteiro.teste', '11977776666', 'hash', 200.00)
        ");
        $stmtResp->execute();
        $respId = (int)$this->pdo->lastInsertId();
        $this->responsaveisCriados[] = $respId;

        $stmtAluno = $this->pdo->prepare("
            INSERT INTO alunos (responsavel_id, turma_id, nome, matricula, turno, ativo)
            VALUES (:resp, :turma, :nome, :mat, 'matutino', 1)
        ");
        $stmtAluno->execute(['resp' => $respId, 'turma' => $turmaId, 'nome' => 'Alice Seletor Teste', 'mat' => 'MAT-SEL-TEST-01']);
        $aluno1Id = (int)$this->pdo->lastInsertId();
        $this->alunosCriados[] = $aluno1Id;

        $stmtAluno->execute(['resp' => $respId, 'turma' => $turmaId, 'nome' => 'Breno Seletor Teste', 'mat' => 'MAT-SEL-TEST-02']);
        $aluno2Id = (int)$this->pdo->lastInsertId();
        $this->alunosCriados[] = $aluno2Id;

        $cat = Categoria::fetchOne("SELECT id FROM categorias LIMIT 1");
        $catId = $cat ? (int)$cat['id'] : 1;
        $stmtProd = $this->pdo->prepare("
            INSERT INTO produtos (categoria_id, codigo_interno, descricao, tipo, preco_venda, estoque_atual, status_pausa)
            VALUES (:cat, 'PROD-SEL-TEST-01', 'Salgado Seletor Teste', 'salgado_diario', 7.00, 50, 'ativo')
        ");
        $stmtProd->execute(['cat' => $catId]);
        $prodId = (int)$this->pdo->lastInsertId();
        $this->produtosCriados[] = $prodId;

        $stmtPed = $this->pdo->prepare("
            INSERT INTO pedidos (responsavel_id, aluno_id, codigo_pedido, data_consumo, turno_consumo, valor_total, status)
            VALUES (:resp, :aluno, :cod, :data, 'matutino', 7.00, 'agendado')
        ");
        $stmtItem = $this->pdo->prepare("
            INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal)
            VALUES (:ped, :prod, 1, 7.00, 7.00)
        ");
        $stmtTck = $this->pdo->prepare("
            INSERT INTO tickets (pedido_id, item_pedido_id, codigo_ticket, numero_via, status, tag_alergenos)
            VALUES (:ped, :item, :cod, 1, 'ativo', NULL)
        ");

        foreach ([['aluno' => $aluno1Id, 'cod' => '01'], ['aluno' => $aluno2Id, 'cod' => '02']] as $row) {
            $stmtPed->execute([
                'resp' => $respId,
                'aluno' => $row['aluno'],
                'cod' => 'PED-SELETOR-TEST-' . $row['cod'],
                'data' => $this->dataTeste
            ]);
            $pedId = (int)$this->pdo->lastInsertId();
            $this->pedidosCriados[] = $pedId;

            $stmtItem->execute(['ped' => $pedId, 'prod' => $prodId]);
            $itemId = (int)$this->pdo->lastInsertId();

            $stmtTck->execute(['ped' => $pedId, 'item' => $itemId, 'cod' => 'TCK-SELETOR-TEST-' . $row['cod']]);
            $this->ticketsCriados[] = (int)$this->pdo->lastInsertId();
        }
    }

    private function teardownFixtures(): void
    {
        if (!empty($this->ticketsCriados)) {
            $this->pdo->exec("DELETE FROM tickets WHERE id IN (" . implode(',', $this->ticketsCriados) . ")");
        }
        if (!empty($this->pedidosCriados)) {
            $this->pdo->exec("DELETE FROM pedidos WHERE id IN (" . implode(',', $this->pedidosCriados) . ")");
        }
        if (!empty($this->produtosCriados)) {
            $this->pdo->exec("DELETE FROM produtos WHERE id IN (" . implode(',', $this->produtosCriados) . ")");
        }
        if (!empty($this->alunosCriados)) {
            $this->pdo->exec("DELETE FROM alunos WHERE id IN (" . implode(',', $this->alunosCriados) . ")");
        }
        if (!empty($this->responsaveisCriados)) {
            $this->pdo->exec("DELETE FROM responsaveis WHERE id IN (" . implode(',', $this->responsaveisCriados) . ")");
        }
        if (!empty($this->turmasCriadas)) {
            $this->pdo->exec("DELETE FROM turmas WHERE id IN (" . implode(',', $this->turmasCriadas) . ")");
        }
    }

    public function executar(): void
    {
        echo "=================================================================\n";
        echo " TESTES: SELETOR UNIFICADO DE IMPRESSÃO & CORTE PARCIAL 80MM\n";
        echo "=================================================================\n\n";

        try {
            $this->setupFixtures();

            $this->testarPainelUnificado();
            $this->testarTemplates80mmEA4();
            $this->testarRotasHttpSimuladas();
            $this->testarAusenciaDialogosNativos();
        } finally {
            $this->teardownFixtures();
        }

        echo "\n=================================================================\n";
        echo " RESULTADO: {$this->passou} aprovados, {$this->falhou} falhas.\n";
        echo "=================================================================\n\n";

        if ($this->falhou > 0) {
            exit(1);
        }
    }

    private function testarPainelUnificado(): void
    {
        echo "--- 1. Painel Unificado (/operacional/tickets) ---\n";

        Session::start();
        Session::set('_auth_logged', true);
        Session::set('_auth_type', 'usuario');
        Session::set('_auth_id', 1);
        Session::set('_auth_nome', 'Operador Teste');
        Session::set('_auth_role', 'operador');

        $_GET = [
            'data' => $this->dataTeste,
            'turno' => $this->turnoTeste
        ];
        $_POST = [];

        ob_start();
        $controller = new TicketsController();
        $controller->index();
        $html = ob_get_clean();

        $this->assert(str_contains($html, 'id="btnImprimirTickets"'), "Botão único #btnImprimirTickets presente no cabeçalho");
        $this->assert(str_contains($html, 'id="menuOpcoesTickets"'), "Menu popover #menuOpcoesTickets presente");
        $this->assert(str_contains($html, '.ticket-format-item'), "Estilo .ticket-format-item (padrão DRE) presente");
        $this->assert(str_contains($html, 'Bobina Térmica 80mm — Corte Parcial (Guilhotina)'), "Opção 1 (80mm Corte Parcial) presente");
        $this->assert(str_contains($html, 'Bobina Térmica 80mm — Fita Contínua'), "Opção 2 (80mm Fita Contínua) presente");
        $this->assert(str_contains($html, 'Folha A4 — Grade de 8 Fichas / Salvar PDF'), "Opção 3 (Folha A4 / PDF) presente");
        $this->assert(
            str_contains($html, "emitirTickets('80mm', 'ficha', event)")
            && str_contains($html, "emitirTickets('80mm', 'continuo', event)")
            && str_contains($html, "emitirTickets('a4', '', event)"),
            "Todas as 3 chamadas emitirTickets() configuradas no popover"
        );

        $this->assert(
            !str_contains($html, '>Imprimir / Salvar PDF (A4)<')
            && !str_contains($html, '>Bobina Térmica (80mm)<'),
            "Botões antigos separados removidos do cabeçalho"
        );
        $this->assert(
            !str_contains($html, '>Imprimir / PDF A4<')
            && !str_contains($html, '>80mm<'),
            "Links antigos separados removidos da coluna Ações da Turma"
        );

        $turmaId = $this->turmasCriadas[0];
        $this->assert(
            str_contains($html, 'btn-imprimir-turma-seletor')
            && str_contains($html, 'data-turma-id="' . $turmaId . '"')
            && str_contains($html, 'data-turma-nome="Turma Seletor Corte Teste"'),
            "Botão único por turma (.btn-imprimir-turma-seletor) renderizado com data-turma-id e data-turma-nome"
        );
    }

    private function testarTemplates80mmEA4(): void
    {
        echo "\n--- 2. Templates 80mm (Corte Parcial vs Contínuo) e A4 ---\n";

        $ticketsMock = [
            [
                'ticket_id' => 1,
                'codigo_ticket' => 'TCK-TEST-001',
                'aluno_nome' => 'Alice Teste',
                'nome_turma' => '6º Ano A',
                'produto_descricao' => 'Enroladinho de Queijo',
                'item_quantidade' => 1,
                'data_consumo' => $this->dataTeste,
                'turno_consumo' => 'matutino',
                'tag_alergenos' => '',
                'numero_via' => 1
            ],
            [
                'ticket_id' => 2,
                'codigo_ticket' => 'TCK-TEST-002',
                'aluno_nome' => 'Breno Teste',
                'nome_turma' => '6º Ano A',
                'produto_descricao' => 'Suco de Laranja',
                'item_quantidade' => 1,
                'data_consumo' => $this->dataTeste,
                'turno_consumo' => 'matutino',
                'tag_alergenos' => '',
                'numero_via' => 1
            ]
        ];

        // 2a. Padrão sem parâmetro 'corte' -> deve assumir 'ficha'
        $htmlDefault = PdfService::gerarEspelhoTicketsLoteHtml($ticketsMock, [
            'data' => $this->dataTeste,
            'turno' => 'matutino',
            'formato' => '80mm'
        ]);
        $this->assert(str_contains($htmlDefault, '<body class="modo-corte-ficha">'), "Default sem parâmetro 'corte' ativa classe modo-corte-ficha");

        // 2b. Explícito corte => 'ficha'
        $htmlFicha = PdfService::gerarEspelhoTicketsLoteHtml($ticketsMock, [
            'data' => $this->dataTeste,
            'turno' => 'matutino',
            'formato' => '80mm',
            'corte' => 'ficha'
        ]);
        $this->assert(str_contains($htmlFicha, '<body class="modo-corte-ficha">'), "corte='ficha' ativa modo-corte-ficha");
        $this->assert(str_contains($htmlFicha, 'size: 80mm auto'), "Mantém @page size: 80mm auto");
        $this->assert(str_contains($htmlFicha, 'page-break-after: always !important;') && str_contains($htmlFicha, 'break-after: page !important;'), "Regras CSS de quebra por página ativas no modo corte parcial");
        $this->assert(str_contains($htmlFicha, '.ticket-wrapper:last-child') && str_contains($htmlFicha, 'page-break-after: auto !important;') && str_contains($htmlFicha, 'break-after: auto !important;'), "Última ficha protegida contra página extra em branco");
        $this->assert(str_contains($htmlFicha, '✂ - - - - - - - - - - - - - - - - - - - -'), "Separador visual preservado no HTML");
        $this->assert(str_contains($htmlFicha, 'id="btnModoCorteFicha"') && str_contains($htmlFicha, 'id="btnModoCorteContinuo"'), "Botões alternadores de modo de corte presentes");
        $this->assert(str_contains($htmlFicha, 'id="guiaGuilhotinaPanel"'), "Painel de orientação Config. Guilhotina presente");

        // 2c. Explícito corte => 'continuo'
        $htmlContinuo = PdfService::gerarEspelhoTicketsLoteHtml($ticketsMock, [
            'data' => $this->dataTeste,
            'turno' => 'matutino',
            'formato' => '80mm',
            'corte' => 'continuo'
        ]);
        $this->assert(str_contains($htmlContinuo, '<body class="modo-corte-continuo">'), "corte='continuo' ativa modo-corte-continuo");

        // 2d. Ticket individual
        $htmlIndividual = PdfService::gerarEspelhoTicketIndividualHtml($ticketsMock[0], ['corte' => 'ficha']);
        $this->assert(str_contains($htmlIndividual, '<body class="modo-corte-ficha">'), "Ticket individual renderiza modo-corte-ficha");
        $this->assert(!str_contains($htmlIndividual, '<div class="cut-separator">'), "Ticket individual não exibe separador extra de múltiplas fichas");

        // 2e. Folha A4 preserva corte=ficha ao alternar para 80mm
        $htmlA4 = PdfService::gerarEspelhoTicketsLoteA4Html($ticketsMock, [
            'data' => $this->dataTeste,
            'turno' => 'matutino'
        ]);
        $this->assert(str_contains($htmlA4, 'corte=ficha'), "Link 'Alternar para Bobina 80mm' no espelho A4 inclui corte=ficha");
    }

    private function testarRotasHttpSimuladas(): void
    {
        echo "\n--- 3. Simulação HTTP no Router (/operacional/tickets/*) ---\n";

        $turmaId = $this->turmasCriadas[0];

        // 3a. corte=invalido deve normalizar para modo-corte-ficha
        $outInvalido = $this->executarRotaGet("/operacional/tickets/lote?formato=80mm&corte=invalido&data={$this->dataTeste}&turno={$this->turnoTeste}", [
            'formato' => '80mm',
            'corte' => 'invalido',
            'data' => $this->dataTeste,
            'turno' => $this->turnoTeste
        ]);
        $this->assert($outInvalido !== null && str_contains($outInvalido, '<body class="modo-corte-ficha">'), "Rota lote com corte=invalido normaliza para modo-corte-ficha");

        // 3b. corte=continuo na rota lote
        $outContinuo = $this->executarRotaGet("/operacional/tickets/lote?formato=80mm&corte=continuo&data={$this->dataTeste}&turno={$this->turnoTeste}", [
            'formato' => '80mm',
            'corte' => 'continuo',
            'data' => $this->dataTeste,
            'turno' => $this->turnoTeste
        ]);
        $this->assert($outContinuo !== null && str_contains($outContinuo, '<body class="modo-corte-continuo">'), "Rota lote com corte=continuo renderiza modo-corte-continuo");

        // 3c. rota por turma com corte=ficha
        $outTurma = $this->executarRotaGet("/operacional/tickets/turma/{$turmaId}?formato=80mm&corte=ficha&data={$this->dataTeste}&turno={$this->turnoTeste}", [
            'formato' => '80mm',
            'corte' => 'ficha',
            'data' => $this->dataTeste,
            'turno' => $this->turnoTeste
        ]);
        $this->assert($outTurma !== null && str_contains($outTurma, '<body class="modo-corte-ficha">') && str_contains($outTurma, 'TCK-SELETOR-TEST-01'), "Rota turma/{id} com corte=ficha renderiza tickets da turma");

        // 3d. redirect de lotePdf preserva corte=continuo
        $outLotePdf = $this->executarRotaGet("/operacional/tickets/lote/pdf?formato=80mm&corte=continuo&data={$this->dataTeste}&turno={$this->turnoTeste}", [
            'formato' => '80mm',
            'corte' => 'continuo',
            'data' => $this->dataTeste,
            'turno' => $this->turnoTeste
        ]);
        $this->assert($outLotePdf !== null && str_contains($outLotePdf, 'corte=continuo'), "Rota lote/pdf preserva parâmetro corte=continuo no redirecionamento");

        // 3e. redirect de turmaPdf preserva corte=continuo
        $outTurmaPdf = $this->executarRotaGet("/operacional/tickets/turma/{$turmaId}/pdf?formato=80mm&corte=continuo&data={$this->dataTeste}&turno={$this->turnoTeste}", [
            'formato' => '80mm',
            'corte' => 'continuo',
            'data' => $this->dataTeste,
            'turno' => $this->turnoTeste
        ]);
        $this->assert($outTurmaPdf !== null && str_contains($outTurmaPdf, 'corte=continuo'), "Rota turma/{id}/pdf preserva parâmetro corte=continuo no redirecionamento");
    }

    private function executarRotaGet(string $uri, array $getParams): ?string
    {
        $getExport = var_export($getParams, true);
        $uriEsc = var_export($uri, true);
        $code = <<<PHP
define("CANTINA_TEST_MODE", true);
\$_SERVER["REQUEST_METHOD"] = "GET";
\$_SERVER["REQUEST_URI"] = {$uriEsc};
\$_SERVER["SCRIPT_NAME"] = "/index.php";
\$_SERVER["REMOTE_ADDR"] = "127.0.0.1";
\$_GET = {$getExport};
session_start();
\$_SESSION["_auth_logged"] = true;
\$_SESSION["_auth_type"] = "usuario";
\$_SESSION["_auth_id"] = 1;
\$_SESSION["_auth_username"] = "operador-balcao";
\$_SESSION["_auth_nome"] = "Operador Teste";
\$_SESSION["_auth_role"] = "operador";
require "index.php";
PHP;
        return shell_exec("php -r " . escapeshellarg($code) . " 2>&1");
    }

    private function testarAusenciaDialogosNativos(): void
    {
        echo "\n--- 4. Auditoria de Ausência de alert()/confirm() Nativos ---\n";

        $arquivos = [
            'app/controllers/TicketsController.php',
            'app/views/operacional/tickets.php',
            'app/views/tickets/ticket_80mm.php',
            'app/views/tickets/ticket_a4.php'
        ];

        foreach ($arquivos as $arq) {
            $conteudo = file_get_contents(__DIR__ . '/../' . $arq);
            $temConfirm = (bool)preg_match('/(?<!\w)confirm\s*\(/i', $conteudo);
            $temAlert = (bool)preg_match('/(?<!\w)alert\s*\(/i', $conteudo);
            $this->assert(!$temConfirm && !$temAlert, "{$arq} livre de alert() e confirm() nativos");
        }
    }
}

$teste = new TicketsSeletorECorteTest();
$teste->executar();
