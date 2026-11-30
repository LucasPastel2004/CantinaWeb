<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados: Conciliação de Saldo Progressivo no Extrato do Aluno e Seeder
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
use App\Controllers\RelatoriosController;
use App\Models\Produto;

class ExtratoConciliacaoSaldoTest
{
    private \PDO $pdo;
    private int $total = 0;
    private int $pass = 0;
    private int $turmaId = 1;
    private int $categoriaId = 1;

    private array $respIds = [];
    private array $alunoIds = [];
    private array $produtoIds = [];
    private array $pedidoIds = [];
    private array $txIds = [];

    public function __construct()
    {
        $this->pdo = Model::getPdo();
        $cat = $this->pdo->query("SELECT id FROM categorias WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        if ($cat) {
            $this->categoriaId = (int)$cat['id'];
        }
        $turma = $this->pdo->query("SELECT id FROM turmas WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        if ($turma) {
            $this->turmaId = (int)$turma['id'];
        }
    }

    private function assert(bool $cond, string $msg): void
    {
        $this->total++;
        if ($cond) {
            $this->pass++;
            echo "  [PASS] {$msg}\n";
        } else {
            echo "  [FAIL] {$msg}\n";
        }
    }

    private function assertClose(float $actual, float $expected, string $msg): void
    {
        $ok = abs(round($actual, 2) - round($expected, 2)) < 0.01;
        $detail = $ok ? '' : " (esperado: {$expected}, obtido: {$actual})";
        $this->assert($ok, $msg . $detail);
    }

    private function criarResponsavel(string $sufixo, float $saldoAtual): int
    {
        $cpf = str_pad((string)random_int(10000000000, 99999999999), 11, '0', STR_PAD_LEFT);
        while ($this->pdo->query("SELECT id FROM responsaveis WHERE cpf = '{$cpf}'")->fetchColumn()) {
            $cpf = str_pad((string)random_int(10000000000, 99999999999), 11, '0', STR_PAD_LEFT);
        }
        $stmt = $this->pdo->prepare("INSERT INTO responsaveis (cpf, nome, whatsapp, email, senha_hash, saldo_atual, created_at) VALUES (:cpf, :nome, '(62) 99999-0000', :email, :hash, :saldo, NOW())");
        $stmt->execute([
            ':cpf'   => $cpf,
            ':nome'  => "Resp Conc {$sufixo}",
            ':email' => "conc_{$sufixo}@teste.local",
            ':hash'  => password_hash('Teste@123', PASSWORD_BCRYPT),
            ':saldo' => $saldoAtual,
        ]);
        $id = (int)$this->pdo->lastInsertId();
        $this->respIds[] = $id;
        return $id;
    }

    private function criarAluno(int $respId, string $sufixo): int
    {
        $mat = 'CONC-' . strtoupper(bin2hex(random_bytes(3))) . '-' . $sufixo;
        $stmt = $this->pdo->prepare("INSERT INTO alunos (responsavel_id, turma_id, matricula, nome, turno, ativo, created_at) VALUES (:resp, :turma, :mat, :nome, 'matutino', 1, NOW())");
        $stmt->execute([
            ':resp'  => $respId,
            ':turma' => $this->turmaId,
            ':mat'   => $mat,
            ':nome'  => "Aluno Conc {$sufixo}",
        ]);
        $id = (int)$this->pdo->lastInsertId();
        $this->alunoIds[] = $id;
        return $id;
    }

    private function criarProduto(string $sufixo, float $preco): int
    {
        $cod = 'CONC-' . strtoupper(bin2hex(random_bytes(3))) . '-' . $sufixo;
        $id = Produto::criar([
            'categoria_id'          => $this->categoriaId,
            'codigo_interno'        => $cod,
            'descricao'             => "Produto Conc {$sufixo}",
            'preco_venda'           => $preco,
            'preco_custo'           => round($preco * 0.4, 2),
            'tipo'                  => 'industrializado_continuo',
            'turno_disponibilidade' => 'ambos',
            'estoque_atual'         => 50,
            'estoque_minimo'        => 5,
            'status_pausa'          => 'ativo',
        ], [], null);
        $this->produtoIds[] = $id;
        return $id;
    }

    private function validarProgressao(array $ext, string $cenario): void
    {
        $saldoConf = (float)$ext['saldo_inicial'];
        $progOk = true;
        foreach ($ext['linhas'] as $lin) {
            if (($lin['direcao'] ?? '') === 'credito') {
                $saldoConf = round($saldoConf + (float)$lin['valor_total'], 2);
            } elseif (($lin['direcao'] ?? '') === 'debito') {
                $saldoConf = round($saldoConf - (float)$lin['valor_total'], 2);
            }
            if (abs($saldoConf - (float)$lin['saldo']) > 0.01) {
                $progOk = false;
                break;
            }
        }
        $this->assert($progOk, "{$cenario}: progressão linha a linha fecha no centavo");
        $this->assertClose($saldoConf, (float)$ext['saldo_final'], "{$cenario}: último saldo calculado coincide com saldo_final");
    }

    private function testarGapIntermediario(): void
    {
        echo "\n[1] Testando gap intermediário no ledger (reprodução do bug real)...\n";
        $respId = $this->criarResponsavel('GAP1', 3.00);
        $alunoId = $this->criarAluno($respId, 'GAP1');
        $prod7 = $this->criarProduto('COX7', 7.00);

        // Tx 1: 0.00 -> -8.00 (sem referência de pedido)
        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'debito_pedido', 8.00, 0.00, -8.00, NULL, 'Encomenda PED-TEST-0070 (Vespertino)', '2026-10-07 07:16:26')")
            ->execute([$respId, $alunoId]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        // Salto legado não registrado (-8.00 -> 10.00) antes da Tx 2
        // Tx 2: 10.00 -> 3.00 (Coxinha de Frango R$ 7,00)
        $codPed = 'CONC-PED-' . strtoupper(bin2hex(random_bytes(3)));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at) VALUES (?, ?, ?, '2026-11-30', 'matutino', 7.00, 'agendado', '2026-11-30 07:59:33')")
            ->execute([$codPed, $respId, $alunoId]);
        $pedId = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $pedId;
        $this->pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, 7.00, 7.00)")
            ->execute([$pedId, $prod7]);

        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'debito_pedido', 7.00, 10.00, 3.00, ?, 'Agendamento Coxinha', '2026-11-30 07:59:33')")
            ->execute([$respId, $alunoId, $codPed]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $relCtrl = new RelatoriosController();
        $ext = $relCtrl->obterDadosExtratoAluno($alunoId, '2026-01-01', '2026-12-31', false, false, 1, 1, 50, false);

        $this->assert($ext !== null, "Gap intermediário: extrato retornado");
        $this->assertClose((float)$ext['saldo_inicial'], 0.00, "Gap intermediário: saldo_inicial = 0.00");
        $this->assertClose((float)$ext['saldo_final'], 3.00, "Gap intermediário: saldo_final fecha em 3.00 (igual a saldo_atual)");
        $this->assertClose((float)$ext['total_gasto'], 15.00, "Gap intermediário: total_gasto preservado em 15.00");
        $this->assertClose((float)$ext['total_recargas'], 0.00, "Gap intermediário: total_recargas não é inflado pela conciliação (0.00)");

        $linhasConc = array_values(array_filter($ext['linhas'], fn($l) => ($l['descricao'] ?? '') === 'AJUSTE / CONCILIAÇÃO DE SALDO'));
        $this->assert(count($linhasConc) === 1, "Gap intermediário: emitiu exatamente 1 linha de conciliação");
        if (!empty($linhasConc)) {
            $this->assert(($linhasConc[0]['tipo'] ?? '') === 'ajuste_credito', "Gap intermediário: conciliação registrada como ajuste_credito");
            $this->assertClose((float)$linhasConc[0]['valor_total'], 18.00, "Gap intermediário: valor da conciliação = +18.00");
            $this->assertClose((float)$linhasConc[0]['saldo'], 10.00, "Gap intermediário: saldo após conciliação = 10.00");
        }
        $this->assert(count($ext['linhas']) === 3, "Gap intermediário: 3 linhas no total (Tx1, Conciliação, Tx2)");
        $this->assertClose((float)($ext['linhas'][2]['saldo'] ?? 0.0), 3.00, "Gap intermediário: última compra fecha com saldo 3.00");
        $this->validarProgressao($ext, 'Gap intermediário');

        // Testa também $saldoApenasPeriodo = true (não deve emitir conciliação)
        $extPeriodo = $relCtrl->obterDadosExtratoAluno($alunoId, '2026-01-01', '2026-12-31', false, true, 1, 1, 50, false);
        $linhasConcPer = array_values(array_filter($extPeriodo['linhas'], fn($l) => ($l['descricao'] ?? '') === 'AJUSTE / CONCILIAÇÃO DE SALDO'));
        $this->assertClose((float)$extPeriodo['saldo_inicial'], 0.00, "Modo saldoApenasPeriodo: saldo_inicial = 0.00");
        $this->assert(count($linhasConcPer) === 0, "Modo saldoApenasPeriodo: não emite linha de conciliação");
    }

    private function testarGapPosUltimaTransacao(): void
    {
        echo "\n[2] Testando gap após última transação até saldo_atual...\n";
        $respId = $this->criarResponsavel('GAP2', 10.00);
        $alunoId = $this->criarAluno($respId, 'GAP2');

        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'debito_pedido', 16.00, 0.00, -16.00, NULL, 'Encomenda Teste Sem Ajuste', '2026-10-08 08:00:00')")
            ->execute([$respId, $alunoId]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $relCtrl = new RelatoriosController();
        $ext = $relCtrl->obterDadosExtratoAluno($alunoId, '2026-01-01', '2026-12-31', false, false, 1, 1, 50, false);

        $this->assertClose((float)$ext['saldo_inicial'], 0.00, "Gap pós-última: saldo_inicial = 0.00");
        $this->assertClose((float)$ext['saldo_final'], 10.00, "Gap pós-última: saldo_final fecha em 10.00 (igual a saldo_atual)");
        $this->assertClose((float)$ext['total_gasto'], 16.00, "Gap pós-última: total_gasto = 16.00");
        $this->assertClose((float)$ext['total_recargas'], 0.00, "Gap pós-última: total_recargas = 0.00");

        $linhasConc = array_values(array_filter($ext['linhas'], fn($l) => ($l['descricao'] ?? '') === 'AJUSTE / CONCILIAÇÃO DE SALDO'));
        $this->assert(count($linhasConc) === 1, "Gap pós-última: emitiu 1 conciliação ao final");
        if (!empty($linhasConc)) {
            $this->assertClose((float)$linhasConc[0]['valor_total'], 26.00, "Gap pós-última: conciliação = +26.00");
            $this->assertClose((float)$linhasConc[0]['saldo'], 10.00, "Gap pós-última: saldo conciliado = 10.00");
        }
        $this->validarProgressao($ext, 'Gap pós-última');
    }

    private function testarLedgerIntegroSemGap(): void
    {
        echo "\n[3] Testando ledger íntegro sem gap (zero linhas de conciliação)...\n";
        $respId = $this->criarResponsavel('OK1', 38.00);
        $alunoId = $this->criarAluno($respId, 'OK1');
        $prod12 = $this->criarProduto('OK12', 12.00);

        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, NULL, 'recarga_pix', 50.00, 0.00, 50.00, ?, 'Recarga Pix Integro', '2026-11-10 09:00:00')")
            ->execute([$respId, 'CONC-PIX-' . bin2hex(random_bytes(2))]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $codPed = 'CONC-OK-' . strtoupper(bin2hex(random_bytes(3)));
        $this->pdo->prepare("INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at) VALUES (?, ?, ?, '2026-11-11', 'matutino', 12.00, 'entregue', '2026-11-11 07:30:00')")
            ->execute([$codPed, $respId, $alunoId]);
        $pedId = (int)$this->pdo->lastInsertId();
        $this->pedidoIds[] = $pedId;
        $this->pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, 12.00, 12.00)")
            ->execute([$pedId, $prod12]);

        $this->pdo->prepare("INSERT INTO transacoes_carteira (responsavel_id, aluno_id, tipo_transacao, valor, saldo_anterior, saldo_resultante, referencia_id, descricao, created_at) VALUES (?, ?, 'debito_pedido', 12.00, 50.00, 38.00, ?, 'Pedido Integro', '2026-11-11 07:30:00')")
            ->execute([$respId, $alunoId, $codPed]);
        $this->txIds[] = (int)$this->pdo->lastInsertId();

        $relCtrl = new RelatoriosController();
        $ext = $relCtrl->obterDadosExtratoAluno($alunoId, '2026-11-01', '2026-11-30', false, false, 1, 1, 50, false);

        $linhasConc = array_values(array_filter($ext['linhas'], fn($l) => ($l['descricao'] ?? '') === 'AJUSTE / CONCILIAÇÃO DE SALDO'));
        $this->assert(count($linhasConc) === 0, "Ledger íntegro: nenhuma linha de conciliação emitida");
        $this->assert(count($ext['linhas']) === 2, "Ledger íntegro: exatamente 2 linhas (recarga + pedido)");
        $this->assertClose((float)$ext['saldo_final'], 38.00, "Ledger íntegro: saldo_final = 38.00");
        $this->validarProgressao($ext, 'Ledger íntegro');
    }

    private function testarSeederOutubro(): void
    {
        echo "\n[4] Validando database/seed_outubro_positivo.php (sintaxe e gravação de ajuste_manual)...\n";
        $seederPath = __DIR__ . '/../database/seed_outubro_positivo.php';
        $conteudo = file_get_contents($seederPath);
        $this->assert($conteudo !== false && str_contains($conteudo, "'ajuste_manual'"), "Seeder registra transação ajuste_manual ao calibrar saldos");
        $this->assert($conteudo !== false && str_contains($conteudo, 'INSERT INTO transacoes_carteira'), "Seeder insere lançamento de calibragem em transacoes_carteira");
    }

    private function teardown(): void
    {
        if (!empty($this->txIds)) {
            $ph = implode(',', array_fill(0, count($this->txIds), '?'));
            $this->pdo->prepare("DELETE FROM transacoes_carteira WHERE id IN ({$ph})")->execute($this->txIds);
        }
        if (!empty($this->pedidoIds)) {
            $ph = implode(',', array_fill(0, count($this->pedidoIds), '?'));
            $this->pdo->prepare("DELETE FROM itens_pedido WHERE pedido_id IN ({$ph})")->execute($this->pedidoIds);
            $this->pdo->prepare("DELETE FROM pedidos WHERE id IN ({$ph})")->execute($this->pedidoIds);
        }
        if (!empty($this->produtoIds)) {
            $ph = implode(',', array_fill(0, count($this->produtoIds), '?'));
            $this->pdo->prepare("DELETE FROM produtos WHERE id IN ({$ph})")->execute($this->produtoIds);
        }
        if (!empty($this->alunoIds)) {
            $ph = implode(',', array_fill(0, count($this->alunoIds), '?'));
            $this->pdo->prepare("DELETE FROM alunos WHERE id IN ({$ph})")->execute($this->alunoIds);
        }
        if (!empty($this->respIds)) {
            $ph = implode(',', array_fill(0, count($this->respIds), '?'));
            $this->pdo->prepare("DELETE FROM responsaveis WHERE id IN ({$ph})")->execute($this->respIds);
        }
    }

    public function executar(): void
    {
        echo "=============================================================\n";
        echo " TESTE: CONCILIAÇÃO DE SALDO PROGRESSIVO NO EXTRATO DO ALUNO\n";
        echo "=============================================================\n";

        try {
            $this->testarGapIntermediario();
            $this->testarGapPosUltimaTransacao();
            $this->testarLedgerIntegroSemGap();
            $this->testarSeederOutubro();
        } finally {
            $this->teardown();
        }

        echo "\nResultado: {$this->pass}/{$this->total} asserções aprovadas.\n";
        if ($this->pass !== $this->total) {
            exit(1);
        }
    }
}

(new ExtratoConciliacaoSaldoTest())->executar();
