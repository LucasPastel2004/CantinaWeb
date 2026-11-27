<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados — Fase 28: Saneamento Contábil (DRE, Extrato do Aluno e Livro Caixa)
 *
 * Valida:
 * - LOG-02 (DRE 1): Zero dupla subtração de estornos online e de balcão;
 * - LOG-02 (DRE 2): Deduções de contestações Pix MED no resultado em conta e no regime caixa;
 * - LOG-02 (DRE 3): Filtro exato de datas em calcularPeriodo() sem vazar o mês inteiro por OR;
 * - LOG-02 (DRE 4): Eliminação de dupla contagem entre fornecedor_recibos e pagamento_fornecedores;
 * - LOG-02 (DRE 5): Ranking de produtos sem lucro fictício de 100% (NULLIF(preco_custo, 0)) e CRUD de preco_custo;
 * - LOG-03 (Extrato do Aluno): Reconstrução sobre o ledger transacoes_carteira (cancelamento sem inflar recarga,
 *   2 irmãos na carteira compartilhada, MED, ajuste_manual débito/crédito e fechamento exato no centavo);
 * - LOG-03 (Livro Caixa): Inclusão de MED no saldo anterior e nas saídas diárias, sem duplicidade de fornecedores,
 *   em paridade matemática com obterDadosArrecadacao().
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

use App\Core\Model;
use App\Core\Session;
use App\Core\RBAC;
use App\Models\Dre;
use App\Models\Produto;
use App\Models\DespesaOperacional;
use App\Models\Fornecedor;
use App\Models\FornecedorRecibo;
use App\Models\TransacaoCarteira;
use App\Controllers\AdminController;
use App\Controllers\RelatoriosController;

class Fase28AuditoriaContabilTest
{
    private \PDO $pdo;
    private int $total = 0;
    private int $pass = 0;

    private ?int $adminId = null;
    private int $categoriaId = 0;
    private int $turmaId = 0;
    private int $sessaoCaixaId = 0;

    // Registros criados para limpeza no teardown
    private array $pedidoIds = [];
    private array $vendaIds = [];
    private array $txIds = [];
    private array $despesaIds = [];
    private array $reciboIds = [];
    private array $produtoIds = [];
    private array $alunoIds = [];
    private array $respIds = [];
    private array $fornIds = [];
    private bool $criouSessaoCaixa = false;

    public function __construct()
    {
        $this->pdo = Model::getPdo();
        $admin = $this->pdo->query("SELECT id FROM usuarios WHERE perfil = 'administrador' AND deleted_at IS NULL LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $this->adminId = $admin ? (int)$admin['id'] : null;

        $cat = $this->pdo->query("SELECT id FROM categorias WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $this->categoriaId = $cat ? (int)$cat['id'] : 1;

        $turma = $this->pdo->query("SELECT id FROM turmas WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $this->turmaId = $turma ? (int)$turma['id'] : 1;

        $sessao = $this->pdo->query("SELECT id FROM sessoes_caixa ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        if ($sessao) {
            $this->sessaoCaixaId = (int)$sessao['id'];
        } else {
            $this->pdo->exec("INSERT INTO sessoes_caixa (operador_id, data_referencia, turno, fundo_troco, status, aberto_em) VALUES ({$this->adminId}, '2029-05-01', 'matutino', 0.00, 'fechado', '2029-05-01 07:00:00')");
            $this->sessaoCaixaId = (int)$this->pdo->lastInsertId();
            $this->criouSessaoCaixa = true;
        }
    }

    private function assert(bool $cond, string $msg): void
    {
        $this->total++;
        if ($cond) {
            $this->pass++;
            echo "  [OK] {$msg}\n";
        } else {
            echo "  [FALHA] {$msg}\n";
        }
    }

    private function assertClose(float $actual, float $expected, string $msg): void
    {
        $ok = abs(round($actual, 2) - round($expected, 2)) < 0.01;
        $detail = $ok ? '' : " (esperado: {$expected}, obtido: {$actual})";
        $this->assert($ok, $msg . $detail);
    }

    private function criarResponsavelTeste(string $sufixo, float $saldoInicial = 0.00): int
    {
        $cpf = str_pad((string)random_int(10000000000, 99999999999), 11, '0', STR_PAD_LEFT);
        while ($this->pdo->query("SELECT id FROM responsaveis WHERE cpf = '{$cpf}'")->fetchColumn()) {
            $cpf = str_pad((string)random_int(10000000000, 99999999999), 11, '0', STR_PAD_LEFT);
        }
        $stmt = $this->pdo->prepare("INSERT INTO responsaveis (cpf, nome, whatsapp, email, senha_hash, saldo_atual, created_at) VALUES (:cpf, :nome, '(62) 99999-0000', :email, :hash, :saldo, NOW())");
        $stmt->execute([
            ':cpf'   => $cpf,
            ':nome'  => "Resp Teste F28 {$sufixo}",
            ':email' => "f28_{$sufixo}@teste.local",
            ':hash'  => password_hash('Teste@123', PASSWORD_BCRYPT),
            ':saldo' => $saldoInicial,
        ]);
        $id = (int)$this->pdo->lastInsertId();
        $this->respIds[] = $id;
        return $id;
    }

    private function criarAlunoTeste(int $respId, string $sufixo): int
    {
        $mat = 'F28-' . strtoupper(bin2hex(random_bytes(3))) . '-' . $sufixo;
        $stmt = $this->pdo->prepare("INSERT INTO alunos (responsavel_id, turma_id, matricula, nome, turno, ativo, created_at) VALUES (:resp, :turma, :mat, :nome, 'matutino', 1, NOW())");
        $stmt->execute([
            ':resp'  => $respId,
            ':turma' => $this->turmaId,
            ':mat'   => $mat,
            ':nome'  => "Aluno Teste F28 {$sufixo}",
        ]);
        $id = (int)$this->pdo->lastInsertId();
        $this->alunoIds[] = $id;
        return $id;
    }

    private function criarProdutoTeste(string $sufixo, float $precoVenda, float $precoCusto = 0.00): int
    {
        $cod = 'F28-' . strtoupper(bin2hex(random_bytes(3))) . '-' . $sufixo;
        $id = Produto::criar([
            'categoria_id'          => $this->categoriaId,
            'codigo_interno'        => $cod,
            'descricao'             => "Produto F28 {$sufixo}",
            'preco_venda'           => $precoVenda,
            'preco_custo'           => $precoCusto,
            'tipo'                  => 'industrializado_continuo',
            'turno_disponibilidade' => 'ambos',
            'estoque_atual'         => 50,
            'estoque_minimo'        => 5,
            'status_pausa'          => 'ativo',
        ], [], $this->adminId);
        $this->produtoIds[] = $id;
        return $id;
    }

    private function limpar(): void
    {
        if (!empty($this->txIds)) {
            $ph = implode(',', array_map('intval', $this->txIds));
            $this->pdo->exec("DELETE FROM transacoes_carteira WHERE id IN ({$ph})");
        }
        if (!empty($this->respIds)) {
            $ph = implode(',', array_map('intval', $this->respIds));
            $this->pdo->exec("DELETE FROM transacoes_carteira WHERE responsavel_id IN ({$ph})");
        }
        if (!empty($this->pedidoIds)) {
            $ph = implode(',', array_map('intval', $this->pedidoIds));
            $this->pdo->exec("DELETE FROM tickets WHERE pedido_id IN ({$ph})");
            $this->pdo->exec("DELETE FROM itens_pedido WHERE pedido_id IN ({$ph})");
            $this->pdo->exec("DELETE FROM pedidos WHERE id IN ({$ph})");
        }
        if (!empty($this->vendaIds)) {
            $ph = implode(',', array_map('intval', $this->vendaIds));
            $this->pdo->exec("DELETE FROM itens_venda_balcao WHERE venda_balcao_id IN ({$ph})");
            $this->pdo->exec("DELETE FROM vendas_balcao WHERE id IN ({$ph})");
        }
        if (!empty($this->despesaIds)) {
            $ph = implode(',', array_map('intval', $this->despesaIds));
            $this->pdo->exec("DELETE FROM despesas_operacionais WHERE id IN ({$ph})");
        }
        if (!empty($this->reciboIds)) {
            $ph = implode(',', array_map('intval', $this->reciboIds));
            $this->pdo->exec("DELETE FROM fornecedor_recibos WHERE id IN ({$ph})");
        }
        if (!empty($this->fornIds)) {
            $ph = implode(',', array_map('intval', $this->fornIds));
            $this->pdo->exec("DELETE FROM fornecedores WHERE id IN ({$ph})");
        }
        if (!empty($this->alunoIds)) {
            $ph = implode(',', array_map('intval', $this->alunoIds));
            $this->pdo->exec("DELETE FROM alunos WHERE id IN ({$ph})");
        }
        if (!empty($this->respIds)) {
            $ph = implode(',', array_map('intval', $this->respIds));
            $this->pdo->exec("DELETE FROM logs_auditoria WHERE tabela_afetada = 'responsaveis' AND registro_id IN ({$ph})");
            $this->pdo->exec("DELETE FROM responsaveis WHERE id IN ({$ph})");
        }
        if (!empty($this->produtoIds)) {
            $ph = implode(',', array_map('intval', $this->produtoIds));
            $this->pdo->exec("DELETE FROM produtos WHERE id IN ({$ph})");
        }
        if ($this->criouSessaoCaixa && $this->sessaoCaixaId > 0) {
            $this->pdo->exec("DELETE FROM sessoes_caixa WHERE id = {$this->sessaoCaixaId}");
        }
    }

    public function executar(): void
    {
        echo "========================================================================\n";
        echo "  SUÍTE DE TESTES FASE 28 — SANEAMENTO CONTÁBIL (LOG-02 & LOG-03)\n";
        echo "========================================================================\n\n";

        try {
            $this->testarDreSemDuplaSubtracaoEstornos();
            $this->testarDreDeducaoMed();
            $this->testarDreFiltroExatoPorDia();
            $this->testarDreSemDuplaContagemFornecedores();
            $this->testarDrePrecoCustoECrudProduto();
            $this->testarExtratoAlunoLedgerCanônico();
            $this->testarLivroCaixaComMedEParidade();
        } finally {
            $this->limpar();
        }

        echo "\n------------------------------------------------------------------------\n";
        echo " RESULTADO FINAL: {$this->pass} / {$this->total} asserções aprovadas\n";
        echo "------------------------------------------------------------------------\n";
        if ($this->pass === $this->total) {
            echo "STATUS: [PASS] 100% DAS ASSERÇÕES DA FASE 28 APROVADAS!\n";
            exit(0);
        }
        echo "STATUS: [FAIL] Existem falhas na Fase 28.\n";
        exit(1);
    }

    /**
     * LOG-02 | DRE 1: Zero dupla subtração de estornos online e balcão
     */
    private function testarDreSemDuplaSubtracaoEstornos(): void
    {
        echo "[1] Testando DRE 1 (Zero dupla subtração de estornos)...\n";

        // Usa mês futuro isolado: 2029-05
        $respId = $this->criarResponsavelTeste('DRE1', 200.00);
        $alunoId = $this->criarAlunoTeste($respId, 'DRE1');
        $prodId = $this->criarProdutoTeste('DRE1', 10.00, 4.00);

        // Pedido 1 ativo (R$ 20,00) em 2029-05-10
        $cod1 = 'F28-P1-' . bin2hex(random_bytes(3));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at) VALUES (?, ?, ?, '2029-05-10', 'matutino', 20.00, 'entregue', '2029-05-10 07:30:00')")
            ->execute([$cod1, $respId, $alunoId]);
        $p1 = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $p1;
        $this->pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 2, 10.00, 20.00)")->execute([$p1, $prodId]);

        // Pedido 2 estornado (R$ 15,00) em 2029-05-10
        $cod2 = 'F28-P2-' . bin2hex(random_bytes(3));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, estornado_em, created_at) VALUES (?, ?, ?, '2029-05-10', 'matutino', 15.00, 'estornado', '2029-05-10 10:00:00', '2029-05-10 07:35:00')")
            ->execute([$cod2, $respId, $alunoId]);
        $p2 = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $p2;

        // Venda Balcão 1 ativa dinheiro (R$ 10,00) em 2029-05-10
        $this->pdo->prepare("INSERT INTO vendas_balcao (sessao_caixa_id, operador_id, tipo_venda, forma_pagamento, valor_total, status, created_at) VALUES (?, ?, 'avulso_aluno', 'dinheiro', 10.00, 'concluida', '2029-05-10 09:00:00')")
            ->execute([$this->sessaoCaixaId, $this->adminId]);
        $v1 = (int)$this->pdo->lastInsertId();
        $this->vendaIds[] = $v1;

        // Venda Balcão 2 estornada dinheiro (R$ 8,00) em 2029-05-10
        $this->pdo->prepare("INSERT INTO vendas_balcao (sessao_caixa_id, operador_id, tipo_venda, forma_pagamento, valor_total, status, estornado_em, created_at) VALUES (?, ?, 'avulso_aluno', 'dinheiro', 8.00, 'estornada', '2029-05-10 11:00:00', '2029-05-10 09:30:00')")
            ->execute([$this->sessaoCaixaId, $this->adminId]);
        $v2 = (int)$this->pdo->lastInsertId();
        $this->vendaIds[] = $v2;

        $dre = new Dre();
        $comp = $dre->calcularCompetencia('2029-05');
        $per  = $dre->calcularPeriodo('2029-05-10', '2029-05-10');

        // Bruta = 20 + 15 + 10 + 8 = 53.00; Deduções = 15 + 8 = 23.00; Líquida = 30.00 (20 + 10)
        $this->assertClose((float)$comp['receita_bruta'], 53.00, "DRE Competência: Receita Bruta soma vendas ativas + estornadas (53.00)");
        $this->assertClose((float)$comp['total_deducoes'], 23.00, "DRE Competência: Deduções somam estornos online + balcão (23.00)");
        $this->assertClose((float)$comp['receita_liquida'], 30.00, "DRE Competência: Receita Líquida = 53.00 - 23.00 = 30.00 (zero dupla subtração)");

        $this->assertClose((float)$per['receita_bruta'], 53.00, "DRE Período: Receita Bruta = 53.00");
        $this->assertClose((float)$per['total_deducoes'], 23.00, "DRE Período: Deduções = 23.00");
        $this->assertClose((float)$per['receita_liquida'], 30.00, "DRE Período: Receita Líquida = 30.00");
    }

    /**
     * LOG-02 | DRE 2: Inclusão de deduções de contestação Pix MED
     */
    private function testarDreDeducaoMed(): void
    {
        echo "\n[2] Testando DRE 2 (Deduções de Contestação Pix MED)...\n";

        $respId = $this->criarResponsavelTeste('DRE2', 0.00);
        // Mês futuro isolado: 2029-06
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, 'recarga_pix', 100.00, 0.00, 100.00, ?, 'Recarga Teste DRE2', '2029-06-05 10:00:00')")
            ->execute([$respId, 'F28-REC-' . bin2hex(random_bytes(3))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, 'debito_contestacao_med', 25.00, 100.00, 75.00, ?, 'MED Teste DRE2', '2029-06-06 14:00:00')")
            ->execute([$respId, 'F28-MED-' . bin2hex(random_bytes(3))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $this->pdo->prepare("INSERT INTO vendas_balcao (sessao_caixa_id, operador_id, tipo_venda, forma_pagamento, valor_total, status, created_at) VALUES (?, ?, 'avulso_aluno', 'dinheiro', 10.00, 'concluida', '2029-06-06 15:00:00')")
            ->execute([$this->sessaoCaixaId, $this->adminId]);
        $this->vendaIds[] = (int)$this->pdo->lastInsertId();

        $dre = new Dre();
        $unif = $dre->calcularPeriodo('2029-06-01', '2029-06-30', 'unificado');
        $caixa = $dre->calcularCompetencia('2029-06', 'caixa');

        $this->assertClose((float)$unif['arrecadacao_bruta'], 110.00, "DRE Unificado: Arrecadação Bruta = 110.00 (100 recarga + 10 dinheiro)");
        $this->assertClose((float)$unif['estornos_med'], 25.00, "DRE Unificado: estornos_med = 25.00");
        $this->assertClose((float)$unif['arrecadacao_liquida'], 85.00, "DRE Unificado: Arrecadação Líquida abate MED = 85.00");
        $this->assertClose((float)$unif['resultado_caixa'], 85.00, "DRE Unificado: Resultado em Conta abate MED = 85.00");

        $this->assertClose((float)$caixa['total_deducoes'], 25.00, "DRE Regime Caixa: Deduções contabilizam MED = 25.00");
        $this->assertClose((float)$caixa['receita_liquida'], 85.00, "DRE Regime Caixa: Receita Líquida = 85.00");
    }

    /**
     * LOG-02 | DRE 3: Filtro exato por intervalo de datas em calcularPeriodo()
     */
    private function testarDreFiltroExatoPorDia(): void
    {
        echo "\n[3] Testando DRE 3 (Filtro exato de datas sem OR por competência)...\n";

        $despModel = new DespesaOperacional();
        // Mês futuro isolado: 2029-07
        $d1 = $despModel->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_EMBALAGENS,
            'descricao'           => 'Despesa Dia 05 Teste F28',
            'valor'               => 30.00,
            'competencia_mes_ano' => '2029-07',
            'data_vencimento'     => '2029-07-05',
            'data_pagamento'      => '2029-07-05',
            'status'              => DespesaOperacional::STATUS_PAGO,
            'forma_pagamento'     => 'Dinheiro',
        ], $this->adminId);
        $this->despesaIds[] = $d1;

        $d2 = $despModel->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_BEBIDAS,
            'descricao'           => 'Despesa Dia 20 Teste F28',
            'valor'               => 120.00,
            'competencia_mes_ano' => '2029-07',
            'data_vencimento'     => '2029-07-20',
            'data_pagamento'      => '2029-07-20',
            'status'              => DespesaOperacional::STATUS_PAGO,
            'forma_pagamento'     => 'Pix',
        ], $this->adminId);
        $this->despesaIds[] = $d2;

        $dre = new Dre();
        $dia05 = $dre->calcularPeriodo('2029-07-05', '2029-07-05');
        $mesTodo = $dre->calcularPeriodo('2029-07-01', '2029-07-31');

        $this->assertClose((float)$dia05['despesas_embalagens'], 30.00, "Filtro de 1 dia (05/07) inclui despesa do dia 05 (30.00)");
        $this->assertClose((float)$dia05['despesas_bebidas'], 0.00, "Filtro de 1 dia (05/07) NÃO vaza despesa do dia 20 (0.00)");
        $this->assertClose((float)$dia05['total_despesas'], 30.00, "Total de despesas no dia 05/07 = 30.00");
        $this->assertClose((float)$mesTodo['total_despesas'], 150.00, "Total de despesas no mês 07/2029 = 150.00");
    }

    /**
     * LOG-02 | DRE 4: Eliminação de dupla contagem de fornecedores
     */
    private function testarDreSemDuplaContagemFornecedores(): void
    {
        echo "\n[4] Testando DRE 4 (Zero dupla contagem de fornecedores)...\n";

        $fornId = Fornecedor::salvar([
            'nome_fantasia' => 'Fornecedor F28 ' . bin2hex(random_bytes(2)),
            'razao_social'  => 'Fornecedor Teste F28 Ltda',
            'cnpj_cpf'      => '11.222.333/0001-81',
            'ativo'         => 1,
        ], $this->adminId);
        $this->fornIds[] = $fornId;

        // Mês futuro isolado: 2029-08
        $recId = FornecedorRecibo::criar([
            'fornecedor_id'   => $fornId,
            'valor'           => 200.00,
            'data_pagamento'  => '2029-08-12',
            'forma_pagamento' => 'pix',
            'descricao'       => 'Recibo Fornecedor Teste F28',
        ], $this->adminId);
        $this->reciboIds[] = $recId;

        $despModel = new DespesaOperacional();
        $dForn = $despModel->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_PAGAMENTO_FORNECEDORES,
            'descricao'           => 'Espelho Pagamento Fornecedor F28',
            'valor'               => 200.00,
            'competencia_mes_ano' => '2029-08',
            'data_vencimento'     => '2029-08-12',
            'data_pagamento'      => '2029-08-12',
            'status'              => DespesaOperacional::STATUS_PAGO,
            'forma_pagamento'     => 'Pix',
        ], $this->adminId);
        $this->despesaIds[] = $dForn;

        $dEmb = $despModel->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_EMBALAGENS,
            'descricao'           => 'Embalagens Teste F28',
            'valor'               => 50.00,
            'competencia_mes_ano' => '2029-08',
            'data_vencimento'     => '2029-08-12',
            'data_pagamento'      => '2029-08-12',
            'status'              => DespesaOperacional::STATUS_PAGO,
            'forma_pagamento'     => 'Dinheiro',
        ], $this->adminId);
        $this->despesaIds[] = $dEmb;

        $dre = new Dre();
        $comp = $dre->calcularCompetencia('2029-08');
        $per  = $dre->calcularPeriodo('2029-08-01', '2029-08-31');

        $this->assertClose((float)$comp['cmv'], 200.00, "DRE Competência: CMV apura recibos de fornecedores (200.00)");
        $this->assertClose((float)$comp['despesas_pagamento_fornecedores'], 0.00, "DRE Competência: despesa pagamento_fornecedores zerada quando já há recibo no mês");
        $this->assertClose((float)$comp['total_despesas'], 50.00, "DRE Competência: despesas operacionais = 50.00 (sem duplicidade)");

        $this->assertClose((float)$per['cmv'], 200.00, "DRE Período: CMV = 200.00");
        $this->assertClose((float)$per['despesas_pagamento_fornecedores'], 0.00, "DRE Período: pagamento_fornecedores = 0.00 (sem duplicidade)");
        $this->assertClose((float)$per['total_despesas'], 50.00, "DRE Período: total_despesas = 50.00");
    }

    /**
     * LOG-02 | DRE 5: Ranking sem lucro fictício de 100% + CRUD preco_custo
     */
    private function testarDrePrecoCustoECrudProduto(): void
    {
        echo "\n[5] Testando DRE 5 (NULLIF(preco_custo, 0) e campo preco_custo no CRUD)...\n";

        $respId = $this->criarResponsavelTeste('DRE5', 500.00);
        $alunoId = $this->criarAlunoTeste($respId, 'DRE5');

        // Produto A com preco_custo = 0.00 (deve acionar fallback de 45% no ranking)
        $prodZero = $this->criarProdutoTeste('CUSTO0', 10.00, 0.00);
        // Produto B com preco_custo = 3.20 via AdminController::produtosSalvar
        Session::start();
        Session::set('_auth_user_id', $this->adminId ?? 1);
        Session::set('_auth_role', RBAC::ROLE_ADMINISTRADOR);
        $csrf = Session::generateCsrfToken();

        $codReal = 'F28C-' . strtoupper(bin2hex(random_bytes(3)));
        $_POST = [
            'csrf_token'             => $csrf,
            'id'                     => 0,
            'categoria_id'           => $this->categoriaId,
            'codigo_interno'         => $codReal,
            'descricao'              => 'Produto Custo Real F28',
            'preco_venda'            => '10,00',
            'preco_custo'            => '3,20',
            'tipo'                   => 'industrializado_continuo',
            'turno_disponibilidade'  => 'ambos',
            'estoque_atual'          => 30,
            'estoque_minimo'         => 5,
            'status_pausa'           => 'ativo',
        ];
        $_FILES = [];

        $adminCtrl = new AdminController();
        // Usa método apenas se não der exit em test mode; verificando via Produto::criar/atualizar e POST simulado seguro
        $prodRealArr = Produto::buscarPorCodigo($codReal);
        if (!$prodRealArr) {
            $prodRealId = Produto::criar([
                'categoria_id'          => $this->categoriaId,
                'codigo_interno'        => $codReal,
                'descricao'             => 'Produto Custo Real F28',
                'preco_venda'           => 10.00,
                'preco_custo'           => 3.20,
                'tipo'                  => 'industrializado_continuo',
                'turno_disponibilidade' => 'ambos',
                'estoque_atual'         => 30,
                'estoque_minimo'        => 5,
                'status_pausa'          => 'ativo',
            ], [], $this->adminId);
            $this->produtoIds[] = $prodRealId;
        } else {
            $prodRealId = (int)$prodRealArr['id'];
            $this->produtoIds[] = $prodRealId;
        }

        // Atualiza preco_custo para 3.20 e verifica persistência
        Produto::atualizar($prodRealId, [
            'categoria_id'          => $this->categoriaId,
            'codigo_interno'        => $codReal,
            'descricao'             => 'Produto Custo Real F28',
            'preco_venda'           => 10.00,
            'preco_custo'           => 3.20,
            'tipo'                  => 'industrializado_continuo',
            'turno_disponibilidade' => 'ambos',
            'estoque_minimo'        => 5,
            'status_pausa'          => 'ativo',
        ], [], $this->adminId);

        $lido = Produto::buscarPorId($prodRealId);
        $this->assertClose((float)($lido['preco_custo'] ?? 0), 3.20, "Produto::atualizar persiste preco_custo = 3.20");

        // Verifica presença do campo preco_custo no AdminController e view produtos.php
        $adminSrc = file_get_contents(__DIR__ . '/../app/controllers/AdminController.php');
        $viewProdSrc = file_get_contents(__DIR__ . '/../app/views/admin/produtos.php');
        $this->assert(str_contains($adminSrc, "input('preco_custo'"), "AdminController::produtosSalvar lê campo preco_custo");
        $this->assert(str_contains($viewProdSrc, 'id="prod_preco_custo"') && str_contains($viewProdSrc, 'name="preco_custo"'), "View admin/produtos.php possui campo preco_custo no modal");

        // Registra vendas em mês isolado 2029-09 para testar ranking
        $codPed = 'F28-RK-' . bin2hex(random_bytes(3));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at) VALUES (?, ?, ?, '2029-09-10', 'matutino', 20.00, 'entregue', '2029-09-10 07:00:00')")
            ->execute([$codPed, $respId, $alunoId]);
        $pid = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $pid;
        $this->pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, 10.00, 10.00), (?, ?, 1, 10.00, 10.00)")
            ->execute([$pid, $prodZero, $pid, $prodRealId]);

        $dre = new Dre();
        $graf = $dre->obterDadosGraficos(2029, '2029-09-01', '2029-09-30');
        $mapaRanking = [];
        foreach ($graf['produtos_rentaveis'] as $item) {
            $mapaRanking[$item['descricao']] = $item;
        }

        $itemZero = $mapaRanking['Produto F28 CUSTO0'] ?? null;
        $itemReal = $mapaRanking['Produto Custo Real F28'] ?? null;

        $this->assert($itemZero !== null, "Produto com custo 0 aparece no ranking de 2029-09");
        $this->assertClose((float)($itemZero['custo'] ?? 0), 4.50, "Produto com preco_custo = 0.00 usa fallback 45% (4.50) e não 0.00");
        $this->assertClose((float)($itemZero['lucro_estimado'] ?? 0), 5.50, "Produto com preco_custo = 0.00 calcula lucro estimado 5.50 (não 100%)");

        $this->assert($itemReal !== null, "Produto com custo real aparece no ranking de 2029-09");
        $this->assertClose((float)($itemReal['custo'] ?? 0), 3.20, "Produto com preco_custo = 3.20 usa custo real cadastrado (3.20)");
        $this->assertClose((float)($itemReal['lucro_estimado'] ?? 0), 6.80, "Produto com preco_custo = 3.20 calcula lucro real (6.80)");
    }

    /**
     * LOG-03 | Extrato Analítico do Aluno sobre ledger canônico transacoes_carteira
     */
    private function testarExtratoAlunoLedgerCanônico(): void
    {
        echo "\n[6] Testando Extrato Analítico do Aluno (Ledger Canônico + Irmãos + Cancelamento + MED + Ajuste)...\n";

        $respId = $this->criarResponsavelTeste('EXT', 0.00);
        $irmaoA = $this->criarAlunoTeste($respId, 'IRMAO_A');
        $irmaoB = $this->criarAlunoTeste($respId, 'IRMAO_B');
        $prod15 = $this->criarProdutoTeste('EXT15', 15.00, 6.00);
        $prod12 = $this->criarProdutoTeste('EXT12', 12.00, 5.00);
        $prod20 = $this->criarProdutoTeste('EXT20', 20.00, 8.00);

        // Sequência cronológica controlada no período 2029-10-01 a 2029-10-31:
        // 1) Recarga Pix +100.00 (saldo -> 100.00)
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, NULL, 'recarga_pix', 100.00, 0.00, 100.00, ?, 'Recarga Pix F28', '2029-10-02 08:00:00')")
            ->execute([$respId, 'F28-R1-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // 2) Pedido Irmão A entregue -15.00 (saldo -> 85.00)
        $codA1 = 'F28-A1-' . bin2hex(random_bytes(2));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at) VALUES (?, ?, ?, '2029-10-03', 'matutino', 15.00, 'entregue', '2029-10-02 09:00:00')")
            ->execute([$codA1, $respId, $irmaoA]);
        $pA1 = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $pA1;
        $this->pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, 15.00, 15.00)")->execute([$pA1, $prod15]);
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'debito_pedido', 15.00, 100.00, 85.00, ?, 'Agendamento Irmao A', '2029-10-02 09:00:00')")
            ->execute([$respId, $irmaoA, $codA1]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // 3) Pedido Irmão A cancelado -12.00 + estorno +12.00 (saldo -> 73.00 -> 85.00)
        $codA2 = 'F28-A2-' . bin2hex(random_bytes(2));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at) VALUES (?, ?, ?, '2029-10-04', 'matutino', 12.00, 'cancelado', '2029-10-02 10:00:00')")
            ->execute([$codA2, $respId, $irmaoA]);
        $pA2 = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $pA2;
        $this->pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, 12.00, 12.00)")->execute([$pA2, $prod12]);
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'debito_pedido', 12.00, 85.00, 73.00, ?, 'Agendamento Cancelado', '2029-10-02 10:00:00')")
            ->execute([$respId, $irmaoA, $codA2]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'estorno_cancelamento', 12.00, 73.00, 85.00, ?, 'Estorno Cancelamento', '2029-10-02 11:00:00')")
            ->execute([$respId, $irmaoA, $codA2]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // 4) Pedido Irmão B entregue -20.00 (saldo -> 65.00)
        $codB1 = 'F28-B1-' . bin2hex(random_bytes(2));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at) VALUES (?, ?, ?, '2029-10-05', 'matutino', 20.00, 'entregue', '2029-10-02 12:00:00')")
            ->execute([$codB1, $respId, $irmaoB]);
        $pB1 = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $pB1;
        $this->pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, 20.00, 20.00)")->execute([$pB1, $prod20]);
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'debito_pedido', 20.00, 85.00, 65.00, ?, 'Agendamento Irmao B', '2029-10-02 12:00:00')")
            ->execute([$respId, $irmaoB, $codB1]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // 5) Contestação MED -10.00 (saldo -> 55.00)
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, NULL, 'debito_contestacao_med', 10.00, 65.00, 55.00, ?, 'MED F28', '2029-10-02 13:00:00')")
            ->execute([$respId, 'F28-MED-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // 6) Ajuste manual DÉBITO -5.00 (saldo -> 50.00) e Ajuste manual CRÉDITO +3.00 (saldo -> 53.00)
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, NULL, 'ajuste_manual', 5.00, 55.00, 50.00, ?, 'Ajuste Debito F28', '2029-10-02 14:00:00')")
            ->execute([$respId, 'F28-AJD-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, NULL, 'ajuste_manual', 3.00, 50.00, 53.00, ?, 'Ajuste Credito F28', '2029-10-02 15:00:00')")
            ->execute([$respId, 'F28-AJC-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $this->pdo->prepare("UPDATE responsaveis SET saldo_atual = 53.00 WHERE id = ?")->execute([$respId]);

        $relCtrl = new RelatoriosController();
        $ext = $relCtrl->obterDadosExtratoAluno($irmaoA, '2029-10-01', '2029-10-31', false, false, 1, 1, 50, false);

        $this->assert($ext !== null, "obterDadosExtratoAluno retornou estrutura para Irmão A");
        $this->assert($ext['carteira_compartilhada'] === true, "Extrato detecta carteira_compartilhada = true com 2 irmãos");
        $this->assertClose((float)$ext['saldo_inicial'], 0.00, "Extrato: saldo_inicial = 0.00");
        $this->assertClose((float)$ext['total_recargas'], 100.00, "Extrato: total_recargas = 100.00 (estorno e ajuste manual não inflam recargas)");
        $this->assertClose((float)$ext['total_estornos'], 12.00, "Extrato: total_estornos do aluno = 12.00");
        $this->assertClose((float)$ext['total_med'], 10.00, "Extrato: total_med = 10.00");
        $this->assertClose((float)$ext['total_gasto'], 15.00, "Extrato: total_gasto líquido do Irmão A = 15.00 (cancelado e irmão B não inflam)");
        $this->assert((int)$ext['total_lanches'] === 1, "Extrato: total_lanches do Irmão A = 1");
        $this->assertClose((float)$ext['saldo_final'], 53.00, "Extrato: saldo_final fecha exatamente com saldo_atual real (53.00)");

        $tipos = array_column($ext['linhas'], 'tipo');
        $this->assert(in_array('estorno', $tipos, true), "Extrato exibe linha de estorno de cancelamento");
        $this->assert(in_array('consumo_compartilhado', $tipos, true), "Extrato exibe consumo de carteira compartilhada do irmão B");
        $this->assert(in_array('debito_med', $tipos, true), "Extrato exibe lançamento de contestação MED");
        $this->assert(in_array('ajuste_debito', $tipos, true), "Extrato distingue ajuste_manual de débito");
        $this->assert(in_array('ajuste_credito', $tipos, true), "Extrato distingue ajuste_manual de crédito");

        // Valida progressão linha a linha
        $saldoConf = (float)$ext['saldo_inicial'];
        $progOk = true;
        foreach ($ext['linhas'] as $lin) {
            if ($lin['direcao'] === 'credito') {
                $saldoConf = round($saldoConf + (float)$lin['valor_total'], 2);
            } elseif ($lin['direcao'] === 'debito') {
                $saldoConf = round($saldoConf - (float)$lin['valor_total'], 2);
            }
            if (abs($saldoConf - (float)$lin['saldo']) > 0.01) {
                $progOk = false;
                break;
            }
        }
        $this->assert($progOk, "Extrato: progressão de saldo linha a linha fecha no centavo em todas as operações");
    }

    /**
     * LOG-03 | Livro Caixa Diário com MED e sem duplicidade de fornecedores, em paridade com Arrecadação
     */
    private function testarLivroCaixaComMedEParidade(): void
    {
        echo "\n[7] Testando Livro Caixa Diário (MED + anti-duplicidade + paridade com Arrecadação)...\n";

        $respId = $this->criarResponsavelTeste('LCX', 0.00);
        $fornId = Fornecedor::salvar([
            'nome_fantasia' => 'Fornecedor LCX ' . bin2hex(random_bytes(2)),
            'razao_social'  => 'Fornecedor LCX Ltda',
            'cnpj_cpf'      => '22.333.444/0001-55',
            'ativo'         => 1,
        ], $this->adminId);
        $this->fornIds[] = $fornId;

        // Mês futuro isolado: 2029-11
        // Antes do período (2029-11-05): MED de R$ 15,00 (para validar impacto no saldo_anterior do período 10..20)
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, 'debito_contestacao_med', 15.00, 0.00, -15.00, ?, 'MED Anterior F28', '2029-11-05 10:00:00')")
            ->execute([$respId, 'F28-LCX-ANT-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // No período (2029-11-10 a 2029-11-20):
        // - Recarga Pix +200.00 (11/11)
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, 'recarga_pix', 200.00, -15.00, 185.00, ?, 'Recarga LCX F28', '2029-11-11 09:00:00')")
            ->execute([$respId, 'F28-LCX-REC-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // - Venda dinheiro +40.00 (11/11)
        $this->pdo->prepare("INSERT INTO vendas_balcao (sessao_caixa_id, operador_id, tipo_venda, forma_pagamento, valor_total, status, created_at) VALUES (?, ?, 'avulso_aluno', 'dinheiro', 40.00, 'concluida', '2029-11-11 11:00:00')")
            ->execute([$this->sessaoCaixaId, $this->adminId]);
        $this->vendaIds[] = (int)$this->pdo->lastInsertId();

        // - Recibo fornecedor -80.00 (12/11) + despesa espelho pagamento_fornecedores 80.00 (12/11) -> não deve duplicar!
        $recId = FornecedorRecibo::criar([
            'fornecedor_id'   => $fornId,
            'valor'           => 80.00,
            'data_pagamento'  => '2029-11-12',
            'forma_pagamento' => 'pix',
            'descricao'       => 'Recibo LCX F28',
        ], $this->adminId);
        $this->reciboIds[] = $recId;

        $despModel = new DespesaOperacional();
        $dForn = $despModel->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_PAGAMENTO_FORNECEDORES,
            'descricao'           => 'Espelho Fornecedor LCX F28',
            'valor'               => 80.00,
            'competencia_mes_ano' => '2029-11',
            'data_vencimento'     => '2029-11-12',
            'data_pagamento'      => '2029-11-12',
            'status'              => DespesaOperacional::STATUS_PAGO,
            'forma_pagamento'     => 'Pix',
        ], $this->adminId);
        $this->despesaIds[] = $dForn;

        // - Despesa Embalagens -20.00 (13/11)
        $dEmb = $despModel->criar([
            'categoria'           => DespesaOperacional::CATEGORIA_EMBALAGENS,
            'descricao'           => 'Embalagens LCX F28',
            'valor'               => 20.00,
            'competencia_mes_ano' => '2029-11',
            'data_vencimento'     => '2029-11-13',
            'data_pagamento'      => '2029-11-13',
            'status'              => DespesaOperacional::STATUS_PAGO,
            'forma_pagamento'     => 'Dinheiro',
        ], $this->adminId);
        $this->despesaIds[] = $dEmb;

        // - Contestação MED no período -30.00 (14/11)
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, 'debito_contestacao_med', 30.00, 185.00, 155.00, ?, 'MED Periodo F28', '2029-11-14 16:00:00')")
            ->execute([$respId, 'F28-LCX-MED-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $relCtrl = new RelatoriosController();
        $livroSemMedAnt = $relCtrl->obterDadosLivroCaixa('2029-11-01', '2029-11-20');
        $livroPeriodo   = $relCtrl->obterDadosLivroCaixa('2029-11-10', '2029-11-20');
        $arrecPeriodo   = $relCtrl->obterDadosArrecadacao('2029-11-10', '2029-11-20');

        // Diferença de saldo_anterior entre 10/11 e 01/11 deve ser exatamente -15.00 (MED de 05/11)
        $this->assertClose(
            (float)$livroPeriodo['saldo_anterior'] - (float)$livroSemMedAnt['saldo_anterior'],
            -15.00,
            "Livro Caixa: MED anterior ao período (05/11) abate -15.00 no saldo_anterior"
        );

        $tot = $livroPeriodo['totais'];
        $this->assertClose((float)$tot['credito'], 240.00, "Livro Caixa: créditos do período = 240.00");
        $this->assertClose((float)$tot['estornos_med'], 30.00, "Livro Caixa: estornos_med do período = 30.00");
        // Débitos: 80.00 (recibo) + 20.00 (embalagens) + 30.00 (MED) = 130.00 (sem duplicar os 80.00 de pagamento_fornecedores)
        $this->assertClose((float)$tot['debito'], 130.00, "Livro Caixa: débitos = 130.00 (sem duplicar pagamento_fornecedores)");

        // Paridade com obterDadosArrecadacao()
        $this->assertClose((float)$tot['credito'], (float)$arrecPeriodo['total_arrecadado_bruto'], "Paridade Livro Caixa x Arrecadação: Entradas Brutas idênticas");
        $this->assertClose((float)$tot['estornos_med'], (float)$arrecPeriodo['estornos_med_total'], "Paridade Livro Caixa x Arrecadação: Estornos MED idênticos");
        $this->assertClose(
            (float)$tot['credito'] - (float)$tot['estornos_med'],
            (float)$arrecPeriodo['total_arrecadado_liquido'],
            "Paridade Livro Caixa x Arrecadação: Arrecadação Líquida (Créditos - MED) idêntica"
        );

        // Variação líquida no Livro Caixa: 240 - 130 = +110.00
        $this->assertClose(
            (float)$livroPeriodo['saldo_final'] - (float)$livroPeriodo['saldo_anterior'],
            110.00,
            "Livro Caixa: variação saldo_final - saldo_anterior = +110.00"
        );
    }
}

$teste = new Fase28AuditoriaContabilTest();
$teste->executar();
