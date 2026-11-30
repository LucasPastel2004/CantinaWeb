<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes: Lançamento Automático de Despesa ao Emitir Recibo de Fornecedor,
 * Proteção Somente Leitura, Estorno Sincronizado, Anti-Duplicidade DRE/Livro Caixa
 * e Filtro de Competência por Ano + Mês.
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

use App\Core\RBAC;
use App\Core\Session;
use App\Controllers\DespesasController;
use App\Controllers\RelatoriosController;
use App\Models\DespesaOperacional;
use App\Models\Dre;
use App\Models\Fornecedor;
use App\Models\FornecedorRecibo;

class ReciboDespesaAutomaticaEFiltroTest
{
    private \PDO $pdo;
    private int $total = 0;
    private int $pass = 0;
    private int $adminId = 1;
    private array $reciboIds = [];
    private array $despesaIds = [];
    private array $fornIds = [];

    public function __construct()
    {
        $this->pdo = \Database::getInstance();
        $admin = $this->pdo->query("SELECT id FROM usuarios WHERE perfil = 'administrador' AND deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $this->adminId = $admin ? (int)$admin['id'] : 1;
    }

    private function assert(bool $condicao, string $mensagem): void
    {
        $this->total++;
        if ($condicao) {
            $this->pass++;
            echo "  [OK] {$mensagem}\n";
        } else {
            echo "  [FAIL] {$mensagem}\n";
        }
    }

    private function assertClose(float $atual, float $esperado, string $mensagem): void
    {
        $this->assert(abs($atual - $esperado) < 0.01, "{$mensagem} (atual={$atual}, esperado={$esperado})");
    }

    public function executar(): void
    {
        echo "====================================================================\n";
        echo "  TESTES: RECIBO -> DESPESA AUTOMÁTICA & FILTRO ANO / MÊS\n";
        echo "====================================================================\n\n";

        try {
            $this->testarSchema();
            $this->testarLancamentoAutomaticoETruncamento();
            $this->testarProtecaoSomenteLeitura();
            $this->testarZeroDuplaContagemDreELivroCaixa();
            $this->testarCancelamentoReciboExcluiDespesa();
            $this->testarFiltrosAnoMesEInterface();
        } finally {
            $this->teardown();
        }

        echo "\n--------------------------------------------------------------------\n";
        echo " RESULTADO FINAL: {$this->pass} / {$this->total} asserções aprovadas\n";
        echo "--------------------------------------------------------------------\n";

        if ($this->pass === $this->total) {
            echo "STATUS: [PASS] 100% DAS ASSERÇÕES APROVADAS!\n";
            exit(0);
        }

        echo "STATUS: [FAIL] Existem asserções com falha.\n";
        exit(1);
    }

    private function criarFornecedorTeste(string $sufixo): int
    {
        $id = Fornecedor::salvar([
            'nome_fantasia' => "Fornecedor AutoDesp {$sufixo}",
            'razao_social'  => "Fornecedor AutoDesp {$sufixo} Ltda",
            'cnpj_cpf'      => '12.345.678/0001-90',
            'ativo'         => 1,
        ], $this->adminId);
        $this->fornIds[] = $id;
        return $id;
    }

    private function testarSchema(): void
    {
        echo "[1] Validando schema (coluna fornecedor_recibo_id e FK)...\n";

        $col = $this->pdo->query("SHOW COLUMNS FROM `despesas_operacionais` LIKE 'fornecedor_recibo_id'")->fetch(\PDO::FETCH_ASSOC);
        $this->assert(is_array($col) && !empty($col), "Coluna 'fornecedor_recibo_id' existe em despesas_operacionais.");

        $stmtFk = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'despesas_operacionais'
              AND CONSTRAINT_NAME = 'fk_despesas_fornecedor_recibo'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ");
        $stmtFk->execute();
        $this->assert((int)$stmtFk->fetchColumn() === 1, "Chave estrangeira fk_despesas_fornecedor_recibo configurada.");
    }

    private function testarLancamentoAutomaticoETruncamento(): void
    {
        echo "\n[2] Validando lançamento automático de despesa ao emitir recibo (inclusive descrição > 200 chars)...\n";

        $fornId = $this->criarFornecedorTeste('T2_' . bin2hex(random_bytes(2)));
        $recId = FornecedorRecibo::criar([
            'fornecedor_id'   => $fornId,
            'valor'           => 5.00,
            'data_pagamento'  => '2030-03-15',
            'forma_pagamento' => 'pix',
            'descricao'       => 'Fornecimento de COXINHA DE FRANGO',
            'observacoes'     => 'Pagamento teste 5 reais',
        ], $this->adminId);
        $this->reciboIds[] = $recId;

        $recibo = FornecedorRecibo::buscarPorId($recId);
        $stmtDesp = $this->pdo->prepare("SELECT * FROM `despesas_operacionais` WHERE `fornecedor_recibo_id` = :rid AND `deleted_at` IS NULL LIMIT 1");
        $stmtDesp->execute([':rid' => $recId]);
        $desp = $stmtDesp->fetch(\PDO::FETCH_ASSOC);

        $this->assert(is_array($desp) && !empty($desp), "Despesa operacional gerada automaticamente para recibo #{$recId}.");
        $this->assert(($desp['categoria'] ?? '') === DespesaOperacional::CATEGORIA_PAGAMENTO_FORNECEDORES, "Categoria gravada como pagamento_fornecedores.");
        $this->assert(($desp['status'] ?? '') === DespesaOperacional::STATUS_PAGO, "Status gravado como pago.");
        $this->assertClose((float)($desp['valor'] ?? 0), 5.00, "Valor da despesa = 5.00.");
        $this->assert(($desp['competencia_mes_ano'] ?? '') === '2030-03', "Competência gravada a partir de data_pagamento (2030-03).");
        $this->assert(($desp['data_pagamento'] ?? '') === '2030-03-15', "data_pagamento espelhada corretamente.");
        $this->assert(($desp['forma_pagamento'] ?? '') === 'Pix', "forma_pagamento convertida para 'Pix'.");
        $this->assert(($desp['documento_referencia'] ?? '') === ($recibo['numero_recibo'] ?? ''), "documento_referencia preenchido com numero_recibo.");
        $this->assert(str_contains((string)($desp['subcategoria'] ?? ''), 'Fornecedor AutoDesp'), "subcategoria preenchida com nome do fornecedor.");

        // Teste com descrição > 200 caracteres
        $descLonga = str_repeat('Salgado Assado Integral Especial ', 8); // > 250 chars
        $recLongoId = FornecedorRecibo::criar([
            'fornecedor_id'   => $fornId,
            'valor'           => 42.50,
            'data_pagamento'  => '2030-03-18',
            'forma_pagamento' => 'dinheiro',
            'descricao'       => $descLonga,
        ], $this->adminId);
        $this->reciboIds[] = $recLongoId;

        $stmtDesp->execute([':rid' => $recLongoId]);
        $despLongo = $stmtDesp->fetch(\PDO::FETCH_ASSOC);
        $this->assert(is_array($despLongo) && !empty($despLongo), "Recibo com descrição > 200 chars não falha e gera despesa.");
        $this->assert(mb_strlen((string)($despLongo['descricao'] ?? '')) <= 150, "Descrição da despesa truncada com segurança até 150 caracteres.");
        $this->assert(str_contains((string)($despLongo['observacoes'] ?? ''), 'Descrição completa:'), "Descrição completa preservada em observacoes.");
        $this->assert(($despLongo['forma_pagamento'] ?? '') === 'Dinheiro', "forma_pagamento convertida para 'Dinheiro'.");
    }

    private function testarProtecaoSomenteLeitura(): void
    {
        echo "\n[3] Validando proteção somente leitura no Model e Controller...\n";

        $recId = $this->reciboIds[0];
        $stmt = $this->pdo->prepare("SELECT id FROM `despesas_operacionais` WHERE `fornecedor_recibo_id` = :rid AND `deleted_at` IS NULL LIMIT 1");
        $stmt->execute([':rid' => $recId]);
        $despId = (int)$stmt->fetchColumn();

        $model = new DespesaOperacional();
        $bloqueouAtualizar = false;
        try {
            $model->atualizar($despId, [
                'categoria'           => DespesaOperacional::CATEGORIA_EMBALAGENS,
                'descricao'           => 'Tentativa Alteracao',
                'valor'               => 99.00,
                'competencia_mes_ano' => '2030-03',
                'data_vencimento'     => '2030-03-15',
            ], $this->adminId);
        } catch (\DomainException $e) {
            $bloqueouAtualizar = true;
        }
        $this->assert($bloqueouAtualizar, "DespesaOperacional::atualizar() bloqueia edição com DomainException.");

        $bloqueouPagar = false;
        try {
            $model->marcarComoPaga($despId, '2030-03-15', 'Pix', $this->adminId);
        } catch (\DomainException $e) {
            $bloqueouPagar = true;
        }
        $this->assert($bloqueouPagar, "DespesaOperacional::marcarComoPaga() bloqueia mutação com DomainException.");

        $bloqueouExcluir = false;
        try {
            $model->excluir($despId, $this->adminId);
        } catch (\DomainException $e) {
            $bloqueouExcluir = true;
        }
        $this->assert($bloqueouExcluir, "DespesaOperacional::excluir() bloqueia remoção direta com DomainException.");

        // Testa endpoint JSON editarJson retornando HTTP 403
        Session::start();
        Session::set('_auth_user_id', $this->adminId);
        Session::set('_auth_role', RBAC::ROLE_ADMINISTRADOR);

        $ctrl = new DespesasController();
        ob_start();
        $ctrl->editarJson(['id' => $despId]);
        $jsonResp = ob_get_clean();
        $decoded = json_decode($jsonResp, true);

        $this->assert(
            is_array($decoded) && ($decoded['sucesso'] ?? true) === false && str_contains((string)($decoded['mensagem'] ?? ''), 'somente leitura'),
            "DespesasController::editarJson() bloqueia acesso de edição retornando sucesso=false e aviso somente leitura."
        );
    }

    private function testarZeroDuplaContagemDreELivroCaixa(): void
    {
        echo "\n[4] Validando zero dupla contagem no DRE e Livro Caixa Diário...\n";

        $fornId = $this->criarFornecedorTeste('T4_' . bin2hex(random_bytes(2)));
        // Mês isolado: 2030-04
        $recId = FornecedorRecibo::criar([
            'fornecedor_id'   => $fornId,
            'valor'           => 120.00,
            'data_pagamento'  => '2030-04-10',
            'forma_pagamento' => 'pix',
            'descricao'       => 'Fornecimento Teste DRE 2030-04',
        ], $this->adminId);
        $this->reciboIds[] = $recId;

        $despModel = new DespesaOperacional();
        $embId = $despModel->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_EMBALAGENS,
            'descricao'           => 'Embalagens 2030-04',
            'valor'               => 30.00,
            'competencia_mes_ano' => '2030-04',
            'data_vencimento'     => '2030-04-10',
            'data_pagamento'      => '2030-04-10',
            'status'              => DespesaOperacional::STATUS_PAGO,
            'forma_pagamento'     => 'Dinheiro',
        ], $this->adminId);
        $this->despesaIds[] = $embId;

        $dre = new Dre();
        $comp = $dre->calcularCompetencia('2030-04');
        $per  = $dre->calcularPeriodo('2030-04-01', '2030-04-30');

        $this->assertClose((float)$comp['cmv'], 120.00, "DRE Competência: CMV apura 120.00 do recibo.");
        $this->assertClose((float)$comp['despesas_pagamento_fornecedores'], 0.00, "DRE Competência: despesa automática de recibo não duplica em despesas_pagamento_fornecedores.");
        $this->assertClose((float)$comp['total_despesas'], 30.00, "DRE Competência: total_despesas = 30.00 (somente embalagens).");

        $this->assertClose((float)$per['cmv'], 120.00, "DRE Período: CMV = 120.00.");
        $this->assertClose((float)$per['despesas_pagamento_fornecedores'], 0.00, "DRE Período: despesas_pagamento_fornecedores = 0.00.");
        $this->assertClose((float)$per['total_despesas'], 30.00, "DRE Período: total_despesas = 30.00.");

        $relCtrl = new RelatoriosController();
        $livro = $relCtrl->obterDadosLivroCaixa('2030-04-01', '2030-04-30');
        $this->assertClose((float)$livro['totais']['debito'], 150.00, "Livro Caixa Diário: débitos = 150.00 (120.00 recibo + 30.00 embalagens, sem duplicar).");
    }

    private function testarCancelamentoReciboExcluiDespesa(): void
    {
        echo "\n[5] Validando estorno sincronizado ao cancelar recibo...\n";

        $recId = $this->reciboIds[0];
        $ok = FornecedorRecibo::excluir($recId, $this->adminId, 'Teste cancelamento sincronizado');
        $this->assert($ok, "FornecedorRecibo::excluir() cancelou o recibo #{$recId}.");

        $stmt = $this->pdo->prepare("SELECT deleted_at FROM `despesas_operacionais` WHERE `fornecedor_recibo_id` = :rid LIMIT 1");
        $stmt->execute([':rid' => $recId]);
        $deletedAt = $stmt->fetchColumn();
        $this->assert(!empty($deletedAt), "Despesa vinculada recebeu soft delete (deleted_at preenchido) automaticamente.");
    }

    private function testarFiltrosAnoMesEInterface(): void
    {
        echo "\n[6] Validando filtros Ano + Mês, retrocompatibilidade e HTML da view...\n";

        $model = new DespesaOperacional();
        $dJan31 = $model->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_BEBIDAS,
            'descricao'           => 'Bebida Filtro Jan 2031',
            'valor'               => 80.00,
            'competencia_mes_ano' => '2031-01',
            'data_vencimento'     => '2031-01-10',
            'status'              => DespesaOperacional::STATUS_PENDENTE,
        ], $this->adminId);
        $this->despesaIds[] = $dJan31;

        $dFev31 = $model->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_COMPRA_MERCADO,
            'descricao'           => 'Mercado Filtro Fev 2031',
            'valor'               => 110.00,
            'competencia_mes_ano' => '2031-02',
            'data_vencimento'     => '2031-02-12',
            'status'              => DespesaOperacional::STATUS_PENDENTE,
        ], $this->adminId);
        $this->despesaIds[] = $dFev31;

        $soAno = $model->listar(['ano' => '2031'], 50, 0);
        $this->assert(count($soAno) === 2, "Filtro apenas por Ano ('2031') retorna 2 despesas.");

        $anoMes = $model->listar(['ano' => '2031', 'mes' => '01'], 50, 0);
        $this->assert(count($anoMes) === 1 && ($anoMes[0]['descricao'] ?? '') === 'Bebida Filtro Jan 2031', "Filtro Ano + Mês ('2031' + '01') retorna apenas Jan/2031.");

        $resumoAno = $model->obterResumoPeriodo('2031', null);
        $this->assertClose((float)$resumoAno['total_geral'], 190.00, "Resumo por Ano ('2031') soma 190.00.");

        $anosDisp = $model->obterAnosDisponiveis();
        $this->assert(in_array('2031', $anosDisp, true) && in_array(date('Y'), $anosDisp, true), "obterAnosDisponiveis() lista 2031 e ano corrente.");

        Session::start();
        Session::set('_auth_user_id', $this->adminId);
        Session::set('_auth_role', RBAC::ROLE_ADMINISTRADOR);

        $ctrl = new DespesasController();
        $_GET = ['filtrar' => '1', 'ano' => '2030', 'mes' => '04'];
        ob_start();
        $ctrl->index();
        $html = ob_get_clean();

        $this->assert(str_contains($html, 'name="ano"') && str_contains($html, 'name="mes"'), "View renderiza seletores independentes 'ano' e 'mes'.");
        $this->assert(str_contains($html, 'Abril/2030'), "Stat-strip exibe rótulo legível 'Abril/2030'.");
        $this->assert(str_contains($html, 'Origem: Recibo de Fornecedor (somente leitura)'), "Linha gerada por recibo exibe indicação somente leitura.");
        $this->assert(str_contains($html, 'Visualizar / Imprimir Recibo'), "Linha de recibo exibe botão para abrir espelho do recibo.");
        $this->assert(str_contains($html, 'Gerenciar / estornar recibo em Fornecedores'), "Linha de recibo exibe atalho para gerenciar em Fornecedores.");
        $this->assert(str_contains($html, 'id="despesaCompMes"') && str_contains($html, 'id="despesaCompAno"'), "Modal usa seletores Mês e Ano sincronizados.");

        // Retrocompatibilidade com ?competencia=2030-04
        $_GET = ['filtrar' => '1', 'competencia' => '2030-04'];
        ob_start();
        $ctrl->index();
        $htmlRetro = ob_get_clean();
        $this->assert(str_contains($htmlRetro, 'Fornecimento Teste DRE 2030-04'), "Retrocompatibilidade ?competencia=2030-04 mantém filtro funcional.");
    }

    private function teardown(): void
    {
        if (!empty($this->despesaIds)) {
            $in = implode(',', array_map('intval', $this->despesaIds));
            $this->pdo->exec("DELETE FROM `despesas_operacionais` WHERE `id` IN ({$in})");
        }
        if (!empty($this->reciboIds)) {
            $in = implode(',', array_map('intval', $this->reciboIds));
            $this->pdo->exec("DELETE FROM `despesas_operacionais` WHERE `fornecedor_recibo_id` IN ({$in})");
            $this->pdo->exec("DELETE FROM `fornecedor_recibos` WHERE `id` IN ({$in})");
        }
        if (!empty($this->fornIds)) {
            $in = implode(',', array_map('intval', $this->fornIds));
            $this->pdo->exec("DELETE FROM `fornecedores` WHERE `id` IN ({$in})");
        }
    }
}

$suite = new ReciboDespesaAutomaticaEFiltroTest();
$suite->executar();
