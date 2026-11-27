<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes — Fase 27: Integridade Financeira (Anti-Double Refund),
 * Estoque Transacional e Cruzamento Real de Alérgenos no PDV (LOG-01, LOG-05 e LOG-06)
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

use App\Core\Auth;
use App\Core\Model;
use App\Core\Session;
use App\Controllers\PdvController;
use App\Controllers\PortalController;
use App\Models\Aluno;
use App\Models\CalendarioEscolar;
use App\Models\Estoque;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\Responsavel;
use App\Models\RestricaoAlimentar;
use App\Models\SessaoCaixa;
use App\Models\Ticket;
use App\Models\TransacaoCarteira;
use App\Models\Usuario;
use App\Models\VendaBalcao;

Session::start();

$pdo = Model::getPdo();
$passed = 0;
$failed = 0;

function asserir(bool $cond, string $msg): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$msg}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$msg}\n";
    }
}

echo "======================================================================\n";
echo "  FASE 27 — AUDITORIA DE INTEGRIDADE FINANCEIRA, ESTOQUE E ALERGIAS\n";
echo "======================================================================\n\n";

// Fixtures e controle de limpeza (teardown)
$cleanupIds = [
    'tickets'      => [],
    'pedidos'      => [],
    'vendas'       => [],
    'produtos'     => [],
    'alunos'       => [],
    'responsaveis' => [],
    'sessoes'      => [],
    'datas_cal'    => [],
];

try {
    // Autentica administrador válido para ações operacionais e controllers
    $admin = $pdo->query("SELECT * FROM usuarios WHERE perfil = 'administrador' AND deleted_at IS NULL LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
    if (!$admin) {
        $admin = Usuario::listarTodos()[0] ?? ['id' => 1, 'nome' => 'Admin Teste', 'usuario' => 'admin', 'perfil' => 'administrador'];
    }
    $adminId = (int)$admin['id'];
    Auth::loginUsuario($admin);

    $catId = (int)$pdo->query("SELECT id FROM categorias WHERE ativo = 1 AND deleted_at IS NULL LIMIT 1")->fetchColumn();
    $turmaId = (int)$pdo->query("SELECT id FROM turmas WHERE deleted_at IS NULL LIMIT 1")->fetchColumn();

    // Cria responsável de teste com saldo inicial
    $cpfUnico = sprintf('99%09d', random_int(100000000, 999999999));
    $stmtResp = $pdo->prepare("
        INSERT INTO responsaveis (nome, cpf, email, whatsapp, senha_hash, saldo_atual, termos_aceitos_em, created_at, updated_at)
        VALUES ('Responsavel Fase27', :cpf, :email, '11999990027', 'hash_teste', 200.00, NOW(), NOW(), NOW())
    ");
    $stmtResp->execute([
        'cpf'   => $cpfUnico,
        'email' => "resp27_{$cpfUnico}@teste.local"
    ]);
    $respId = (int)$pdo->lastInsertId();
    $cleanupIds['responsaveis'][] = $respId;

    // Cria aluno vinculado ao responsável (com alergia ID 2 - Lactose)
    $matUnica = 'F27-' . strtoupper(bin2hex(random_bytes(4)));
    $alunoId = Aluno::criar([
        'responsavel_id' => $respId,
        'turma_id'       => $turmaId,
        'matricula'      => $matUnica,
        'nome'           => 'Aluno Teste Fase27 ' . substr($matUnica, -4),
        'turno'          => 'matutino',
        'ativo'          => 1,
    ], $adminId);
    $cleanupIds['alunos'][] = $alunoId;
    RestricaoAlimentar::sincronizarAluno($alunoId, [2]); // Lactose

    // Cria dois produtos industrializados de teste
    $codProdA = 'F27A-' . strtoupper(bin2hex(random_bytes(3)));
    $prodAId = Produto::criar([
        'categoria_id'          => $catId,
        'codigo_interno'        => $codProdA,
        'descricao'             => 'Suco Fase27 A',
        'preco_venda'           => 6.00,
        'tipo'                  => 'industrializado_continuo',
        'turno_disponibilidade' => 'ambos',
        'estoque_atual'         => 20,
        'estoque_reservado'     => 0,
        'estoque_minimo'        => 2,
        'status_pausa'          => 'ativo',
    ], [1], $adminId); // Glúten (não conflita com Lactose)
    $cleanupIds['produtos'][] = $prodAId;

    $codProdB = 'F27B-' . strtoupper(bin2hex(random_bytes(3)));
    $prodBId = Produto::criar([
        'categoria_id'          => $catId,
        'codigo_interno'        => $codProdB,
        'descricao'             => 'Iogurte Fase27 B',
        'preco_venda'           => 8.00,
        'tipo'                  => 'industrializado_continuo',
        'turno_disponibilidade' => 'ambos',
        'estoque_atual'         => 15,
        'estoque_reservado'     => 0,
        'estoque_minimo'        => 2,
        'status_pausa'          => 'ativo',
    ], [1, 2], $adminId); // Glúten e Lactose (conflita com Lactose)
    $cleanupIds['produtos'][] = $prodBId;

    // Descobre uma segunda-feira futura letiva garantida para agendamentos
    $dtBase = new \DateTimeImmutable('next monday +1 week');
    $dataFutura1 = $dtBase->format('Y-m-d');
    $dataFutura2 = $dtBase->modify('+1 day')->format('Y-m-d');
    CalendarioEscolar::removerExcecao($dataFutura1);
    CalendarioEscolar::removerExcecao($dataFutura2);
    $cleanupIds['datas_cal'][] = $dataFutura1;
    $cleanupIds['datas_cal'][] = $dataFutura2;
    $agoraAntesCorte = new \DateTimeImmutable($dataFutura1 . ' 07:00:00');

    // =========================================================================
    // BLOCO 1: LOG-01 Vetor A — Bloquear cancelamento/edição após estorno
    // =========================================================================
    echo "[1] LOG-01 Vetor A: Bloqueio no Portal para pedidos já estornados...\n";

    $saldoInicial = Responsavel::consultarSaldo($respId);
    $pedVetorA = Pedido::criarPedido(
        $respId,
        $alunoId,
        $dataFutura1,
        [['produto_id' => $prodAId, 'quantidade' => 2]],
        $agoraAntesCorte
    );
    $pedAId = (int)$pedVetorA['id'];
    $cleanupIds['pedidos'][] = $pedAId;

    $saldoAposPedidoA = Responsavel::consultarSaldo($respId);
    asserir(abs($saldoAposPedidoA - ($saldoInicial - 12.00)) < 0.01, "Pedido Vetor A debitou R$ 12,00 corretamente");

    // Cantina estorna o pedido (antes do corte)
    $estornoA = Pedido::estornarPedido($pedAId, $adminId, 'Estorno administrativo Vetor A', '127.0.0.1', false);
    asserir(($estornoA['status'] ?? '') === 'estornado', "Pedido Vetor A marcado como 'estornado'");

    $saldoAposEstornoA = Responsavel::consultarSaldo($respId);
    asserir(abs($saldoAposEstornoA - $saldoInicial) < 0.01, "Saldo restaurado exatamente para R$ {$saldoInicial} após estorno da cantina");

    // Tenta cancelar pelo Portal (antes do corte) -> DEVE BLOQUEAR
    $bloqueouCancelPosEstorno = false;
    try {
        Pedido::cancelarPedido($pedAId, $respId, $agoraAntesCorte);
    } catch (\DomainException $e) {
        $bloqueouCancelPosEstorno = str_contains(mb_strtolower($e->getMessage(), 'UTF-8'), 'estornado');
    }
    asserir($bloqueouCancelPosEstorno, "Pedido::cancelarPedido() bloqueia pedido já estornado sem segundo reembolso");

    // Tenta editar pelo Portal (antes do corte) -> DEVE BLOQUEAR
    $bloqueouEdicaoPosEstorno = false;
    try {
        Pedido::editarPedido($pedAId, $respId, [['produto_id' => $prodAId, 'quantidade' => 1]], $agoraAntesCorte);
    } catch (\DomainException $e) {
        $bloqueouEdicaoPosEstorno = str_contains(mb_strtolower($e->getMessage(), 'UTF-8'), 'estornado');
    }
    asserir($bloqueouEdicaoPosEstorno, "Pedido::editarPedido() bloqueia pedido já estornado");

    $saldoFinalVetorA = Responsavel::consultarSaldo($respId);
    $prodADepoisA = Produto::buscarPorId($prodAId);
    asserir(abs($saldoFinalVetorA - $saldoInicial) < 0.01, "Carteira não sofreu duplo crédito após tentativas de cancelamento/edição");
    asserir((int)$prodADepoisA['estoque_reservado'] === 0, "estoque_reservado de ProdA permaneceu em 0 sem subfluxo/dupla baixa");

    // Valida PortalController::pedidoEditar recusando pedido estornado
    Session::set('_auth_logged', true);
    Session::set('_auth_type', 'responsavel');
    Session::set('_auth_id', $respId);
    Session::set('_auth_nome', 'Responsavel Fase27');
    Session::set('_auth_role', 'responsavel');
    $_SERVER['REQUEST_URI'] = "/portal/pedidos/editar/{$pedAId}";

    ob_start();
    $portalCtrl = new PortalController();
    $portalCtrl->pedidoEditar(['id' => $pedAId]);
    $outPortalEdit = ob_get_clean();
    $flashWarn = Session::getFlash('warning');
    asserir(!empty($flashWarn) && !str_contains($outPortalEdit, 'Editar Pedido'), "PortalController::pedidoEditar() recusa abrir tela de edição de pedido estornado");

    // Reautentica admin
    Auth::loginUsuario($admin);

    // =========================================================================
    // BLOCO 2: LOG-01 Vetor B — Conciliação Ticket Balcão x Pedido
    // =========================================================================
    echo "\n[2] LOG-01 Vetor B: Conciliação Ticket::estornarNoBalcao() x Pedido::estornarPedido()...\n";

    // Caso B1: Pedido com 1 ticket estornado no balcão
    $pedB1 = Pedido::criarPedido(
        $respId,
        $alunoId,
        $dataFutura1,
        [['produto_id' => $prodAId, 'quantidade' => 1]],
        $agoraAntesCorte,
        true
    );
    $pedB1Id = (int)$pedB1['id'];
    $cleanupIds['pedidos'][] = $pedB1Id;
    $stmtTktsB1 = $pdo->prepare("SELECT id FROM tickets WHERE pedido_id = ? ORDER BY id ASC");
    $stmtTktsB1->execute([$pedB1Id]);
    $tktB1Id = (int)$stmtTktsB1->fetchColumn();

    $saldoAntesB1 = Responsavel::consultarSaldo($respId);
    $resTktB1 = Ticket::estornarNoBalcao($tktB1Id, $adminId, 'Falta de produto', 'Item acabou no balcão');
    asserir(($resTktB1['ticket_status'] ?? '') === 'estornado', "Ticket único B1 estornado no balcão");

    $pedB1Check = Pedido::buscarPorId($pedB1Id);
    asserir(($pedB1Check['status'] ?? '') === 'estornado', "Pedido pai B1 atualizado para 'estornado' ao estornar seu único ticket");

    $bloqueouDuploB1 = false;
    try {
        Pedido::estornarPedido($pedB1Id, $adminId, 'Tentativa dupla após ticket');
    } catch (\DomainException $e) {
        $bloqueouDuploB1 = true;
    }
    asserir($bloqueouDuploB1, "Pedido::estornarPedido() bloqueia pedido B1 já estornado via ticket único");
    asserir(abs(Responsavel::consultarSaldo($respId) - ($saldoAntesB1 + 6.00)) < 0.01, "Saldo creditado exatamente 1x (R$ 6,00) no caso B1");

    // Caso B2: Pedido com 2 itens (R$ 6,00 + R$ 8,00 = R$ 14,00): estorna 1 ticket e depois estorna pedido inteiro
    $saldoAntesPedidoB2 = Responsavel::consultarSaldo($respId);
    $pedB2 = Pedido::criarPedido(
        $respId,
        $alunoId,
        $dataFutura1,
        [
            ['produto_id' => $prodAId, 'quantidade' => 1], // R$ 6,00
            ['produto_id' => $prodBId, 'quantidade' => 1], // R$ 8,00
        ],
        $agoraAntesCorte,
        true
    );
    $pedB2Id = (int)$pedB2['id'];
    $cleanupIds['pedidos'][] = $pedB2Id;
    $stmtTktsB2 = $pdo->prepare("SELECT id FROM tickets WHERE pedido_id = ? ORDER BY id ASC");
    $stmtTktsB2->execute([$pedB2Id]);
    $tktsB2Ids = $stmtTktsB2->fetchAll(\PDO::FETCH_COLUMN);
    $tktB2Item1Id = (int)($tktsB2Ids[0] ?? 0);
    $tktB2Item2Id = (int)($tktsB2Ids[1] ?? 0);

    // Estorna apenas o 1º ticket no balcão (R$ 6,00)
    Ticket::estornarNoBalcao($tktB2Item1Id, $adminId, 'Recusa item 1', 'Aluno não quis o suco');
    $pedB2Parcial = Pedido::buscarPorId($pedB2Id);
    asserir(($pedB2Parcial['status'] ?? '') === 'agendado', "Pedido B2 permanece ativo enquanto ainda há 1 ticket pendente");
    asserir(abs(Responsavel::consultarSaldo($respId) - ($saldoAntesPedidoB2 - 8.00)) < 0.01, "Após estorno de 1 ticket, saldo líquido debitado é R$ 8,00");

    // Edição deve ser bloqueada quando existe ticket estornado
    $bloqueouEdicaoComTicketEst = false;
    try {
        Pedido::editarPedido($pedB2Id, $respId, [['produto_id' => $prodBId, 'quantidade' => 2]], $agoraAntesCorte);
    } catch (\DomainException $e) {
        $bloqueouEdicaoComTicketEst = str_contains(mb_strtolower($e->getMessage(), 'UTF-8'), 'estornado');
    }
    asserir($bloqueouEdicaoComTicketEst, "Pedido::editarPedido() bloqueia edição quando há ticket já estornado no balcão");

    // Caso B3: Pedido com 2 itens onde 1 ticket foi estornado no balcão e o responsável cancela no Portal -> credita apenas o remanescente
    $saldoAntesPedidoB3 = Responsavel::consultarSaldo($respId);
    $pedB3 = Pedido::criarPedido(
        $respId,
        $alunoId,
        $dataFutura1,
        [
            ['produto_id' => $prodAId, 'quantidade' => 1], // R$ 6,00
            ['produto_id' => $prodBId, 'quantidade' => 1], // R$ 8,00
        ],
        $agoraAntesCorte,
        true
    );
    $pedB3Id = (int)$pedB3['id'];
    $cleanupIds['pedidos'][] = $pedB3Id;
    $stmtTktsB3 = $pdo->prepare("SELECT id FROM tickets WHERE pedido_id = ? ORDER BY id ASC");
    $stmtTktsB3->execute([$pedB3Id]);
    $tktB3Item1Id = (int)$stmtTktsB3->fetchColumn();
    Ticket::estornarNoBalcao($tktB3Item1Id, $adminId, 'Recusa parcial', 'Item 1 estornado no balcão');
    $resCancelB3 = Pedido::cancelarPedido($pedB3Id, $respId, $agoraAntesCorte);
    asserir(abs((float)($resCancelB3['valor_estorno'] ?? 0) - 8.00) < 0.01, "Pedido::cancelarPedido() com 1 ticket já estornado credita apenas o remanescente (R$ 8,00)");
    asserir(abs(Responsavel::consultarSaldo($respId) - $saldoAntesPedidoB3) < 0.01, "Saldo após estorno parcial + cancelamento no Portal volta exatamente ao original");

    // Agora estorna o pedido completo B2 -> deve creditar APENAS o restante (R$ 8,00)
    $resEstB2 = Pedido::estornarPedido($pedB2Id, $adminId, 'Estorno restante do pedido B2');
    asserir(abs((float)($resEstB2['valor_estornado'] ?? 0) - 8.00) < 0.01, "Pedido::estornarPedido() creditou apenas o saldo líquido remanescente (R$ 8,00)");
    asserir(abs(Responsavel::consultarSaldo($respId) - $saldoAntesPedidoB2) < 0.01, "Saldo após estorno parcial + estorno do pedido volta exatamente ao original (zero double refund)");

    $statusTkt1 = (string)$pdo->query("SELECT status FROM tickets WHERE id = {$tktB2Item1Id}")->fetchColumn();
    $statusTkt2 = (string)$pdo->query("SELECT status FROM tickets WHERE id = {$tktB2Item2Id}")->fetchColumn();
    asserir($statusTkt1 === 'estornado' && $statusTkt2 === 'cancelado', "Ticket já estornado preservado ('estornado') e pendente invalidado ('cancelado')");

    // =========================================================================
    // BLOCO 3: LOG-01 Vetor C — CalendarioEscolar::cancelamentoEmergencial()
    // =========================================================================
    echo "\n[3] LOG-01 Vetor C: Filtro estrito no cancelamento emergencial do calendário...\n";

    $agoraDia2 = new \DateTimeImmutable($dataFutura2 . ' 07:00:00');
    $pAgendado = Pedido::criarPedido($respId, $alunoId, $dataFutura2, [['produto_id' => $prodAId, 'quantidade' => 1]], $agoraDia2, true);
    $pEstornado = Pedido::criarPedido($respId, $alunoId, $dataFutura2, [['produto_id' => $prodAId, 'quantidade' => 1]], $agoraDia2, true);
    $pEntregue = Pedido::criarPedido($respId, $alunoId, $dataFutura2, [['produto_id' => $prodAId, 'quantidade' => 1]], $agoraDia2, true);

    $pAgId = (int)$pAgendado['id'];
    $pEstId = (int)$pEstornado['id'];
    $pEntId = (int)$pEntregue['id'];
    $cleanupIds['pedidos'][] = $pAgId;
    $cleanupIds['pedidos'][] = $pEstId;
    $cleanupIds['pedidos'][] = $pEntId;

    Pedido::estornarPedido($pEstId, $adminId, 'Estornado antes do cancelamento emergencial');
    $pdo->exec("UPDATE pedidos SET status = 'entregue' WHERE id = {$pEntId}");

    $saldoAntesEmerg = Responsavel::consultarSaldo($respId);
    $resEmerg = CalendarioEscolar::cancelamentoEmergencial($dataFutura2, 'Chuva forte Fase27', $adminId, '127.0.0.1');
    $saldoDepoisEmerg = Responsavel::consultarSaldo($respId);

    asserir((int)($resEmerg['pedidos_cancelados'] ?? 0) === 1, "Cancelamento emergencial cancelou exclusivamente 1 pedido ('agendado')");
    asserir(abs((float)($resEmerg['total_estornado'] ?? 0) - 6.00) < 0.01, "Cancelamento emergencial estornou apenas R$ 6,00 do pedido ativo");
    asserir(abs($saldoDepoisEmerg - ($saldoAntesEmerg + 6.00)) < 0.01, "Carteira recebeu apenas R$ 6,00 sem reembolsar pedidos já estornado ou entregue");

    $stEstCheck = (string)$pdo->query("SELECT status FROM pedidos WHERE id = {$pEstId}")->fetchColumn();
    $stEntCheck = (string)$pdo->query("SELECT status FROM pedidos WHERE id = {$pEntId}")->fetchColumn();
    asserir($stEstCheck === 'estornado' && $stEntCheck === 'entregue', "Pedidos 'estornado' e 'entregue' permaneceram intactos após suspensão letiva");

    // =========================================================================
    // BLOCO 4: LOG-05 — Estoque no Estorno (zero inflação e zero perda dupla)
    // =========================================================================
    echo "\n[4] LOG-05: Integridade de estoque físico/reservado e movimentações no estorno...\n";

    // 4.1 Estorno de pedido online do dia NÃO consumido: não deve somar estoque_atual nem criar entrada_estorno
    $pdo->prepare("UPDATE produtos SET estoque_atual = 10, estoque_reservado = 3 WHERE id = ?")->execute([$prodAId]);
    $hoje = date('Y-m-d');
    $codPedHoje = 'PED-F27H-' . strtoupper(bin2hex(random_bytes(3)));
    $stmtPedHoje = $pdo->prepare("
        INSERT INTO pedidos (codigo_pedido, responsavel_id, aluno_id, data_consumo, turno_consumo, valor_total, status, created_at, updated_at)
        VALUES (:cod, :resp, :al, :dt, 'matutino', 18.00, 'agendado', NOW(), NOW())
    ");
    $stmtPedHoje->execute(['cod' => $codPedHoje, 'resp' => $respId, 'al' => $alunoId, 'dt' => $hoje]);
    $pedHojeId = (int)$pdo->lastInsertId();
    $cleanupIds['pedidos'][] = $pedHojeId;

    $pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, 3, 6.00, 18.00)")
        ->execute([$pedHojeId, $prodAId]);
    $itemHojeId = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO tickets (pedido_id, item_pedido_id, codigo_ticket, numero_via, status, created_at) VALUES (?, ?, ?, 1, 'ativo', NOW())")
        ->execute([$pedHojeId, $itemHojeId, 'TCK-F27H-' . strtoupper(bin2hex(random_bytes(3)))]);

    Pedido::estornarPedido($pedHojeId, $adminId, 'Estorno hoje não consumido', '127.0.0.1', false);

    $prodAHojeDepois = Produto::buscarPorId($prodAId);
    asserir((int)$prodAHojeDepois['estoque_atual'] === 10, "Estorno online não consumido manteve estoque_atual em 10 (sem inflação fantasma)");
    asserir((int)$prodAHojeDepois['estoque_reservado'] === 0, "Estorno online não consumido liberou estoque_reservado para 0");

    $stmtEntEst = $pdo->prepare("SELECT COUNT(*) FROM estoque_movimentacoes WHERE produto_id = ? AND tipo_movimentacao = 'entrada_estorno' AND justificativa LIKE ?");
    $stmtEntEst->execute([$prodAId, "%{$codPedHoje}%"]);
    asserir((int)$stmtEntEst->fetchColumn() === 0, "Nenhuma 'entrada_estorno' fictícia criada para pedido online");

    // 4.2 Venda balcão + estorno consumido = true: zero duplicidade de saída
    $sessaoAberta = SessaoCaixa::obterSessaoAberta('matutino');
    if (!$sessaoAberta) {
        $sessaoId = SessaoCaixa::abrir($adminId, 'matutino', 50.00, 'Caixa Teste Fase 27');
        $cleanupIds['sessoes'][] = $sessaoId;
    } else {
        $sessaoId = (int)$sessaoAberta['id'];
    }

    $pdo->prepare("UPDATE produtos SET estoque_atual = 10, estoque_reservado = 0 WHERE id = ?")->execute([$prodAId]);
    $vendaCons = VendaBalcao::criarVenda([
        'tipo_venda'              => 'avulso_aluno',
        'forma_pagamento'         => 'dinheiro',
        'valor_dinheiro_recebido' => 15.00
    ], [
        ['produto_id' => $prodAId, 'quantidade' => 2, 'preco_unitario' => 6.00]
    ], $adminId, $sessaoId);
    $vendaConsId = (int)$vendaCons['id'];
    $cleanupIds['vendas'][] = $vendaConsId;

    VendaBalcao::estornarVenda($vendaConsId, $adminId, 'Lanche já consumido no balcão', '127.0.0.1', true);

    $prodAPosVendaCons = Produto::buscarPorId($prodAId);
    asserir((int)$prodAPosVendaCons['estoque_atual'] === 8, "Estoque físico permanece baixado em 2 un (10 -> 8) após estorno de item consumido");

    $stmtSaidasVenda = $pdo->prepare("
        SELECT tipo_movimentacao, quantidade
        FROM estoque_movimentacoes
        WHERE produto_id = ?
          AND tipo_movimentacao IN ('saida_venda_avulsa', 'saida_perda')
          AND (justificativa LIKE ? OR justificativa LIKE ?)
    ");
    $stmtSaidasVenda->execute([$prodAId, "%#{$vendaConsId}%", "%Venda #{$vendaConsId}%"]);
    $movsSaida = $stmtSaidasVenda->fetchAll(\PDO::FETCH_ASSOC);
    $somaSaidas = array_sum(array_map(static fn($m) => (int)$m['quantidade'], $movsSaida));
    asserir(count($movsSaida) === 1 && $movsSaida[0]['tipo_movimentacao'] === 'saida_perda' && $somaSaidas === 2, "Estorno de venda consumida reclassifica saída para 1 único registro 'saida_perda' de 2 un (zero duplicidade)");

    // =========================================================================
    // BLOCO 5: LOG-05 — Estoque Livre (estoque_atual - estoque_reservado) e CRUD
    // =========================================================================
    echo "\n[5] LOG-05: Estoque livre no PDV, perdas e proteção de estoque_atual no CRUD...\n";

    $pdo->prepare("UPDATE produtos SET estoque_atual = 5, estoque_reservado = 4 WHERE id = ?")->execute([$prodAId]);

    $listaPdv = Produto::listarParaPdv();
    $itemPdvA = null;
    foreach ($listaPdv as $lp) {
        if ((int)$lp['id'] === $prodAId) {
            $itemPdvA = $lp;
            break;
        }
    }
    asserir($itemPdvA !== null && (int)$itemPdvA['estoque_disponivel'] === 1 && $itemPdvA['esgotado'] === false, "Produto::listarParaPdv() expõe estoque_disponivel = 1 (5 físico - 4 reservado)");

    // Tentar vender 2 no PDV quando livre = 1 -> DEVE BLOQUEAR
    $bloqueouPdvReserva = false;
    try {
        VendaBalcao::criarVenda([
            'tipo_venda'              => 'avulso_aluno',
            'forma_pagamento'         => 'dinheiro',
            'valor_dinheiro_recebido' => 20.00
        ], [
            ['produto_id' => $prodAId, 'quantidade' => 2, 'preco_unitario' => 6.00]
        ], $adminId, $sessaoId);
    } catch (\DomainException $e) {
        $bloqueouPdvReserva = str_contains(mb_strtolower($e->getMessage(), 'UTF-8'), 'insuficiente');
    }
    asserir($bloqueouPdvReserva, "VendaBalcao::criarVenda() bloqueia venda de 2 un quando apenas 1 un está livre");

    // Vender exatamente 1 un livre -> DEVE PERMITIR e deixar livre = 0
    $vendaLivre = VendaBalcao::criarVenda([
        'tipo_venda'              => 'avulso_aluno',
        'forma_pagamento'         => 'dinheiro',
        'valor_dinheiro_recebido' => 10.00
    ], [
        ['produto_id' => $prodAId, 'quantidade' => 1, 'preco_unitario' => 6.00]
    ], $adminId, $sessaoId);
    $cleanupIds['vendas'][] = (int)$vendaLivre['id'];
    asserir((int)$vendaLivre['id'] > 0, "VendaBalcao::criarVenda() permite vender exatamente 1 un livre");

    $listaPdvDepois = Produto::listarParaPdv();
    $itemPdvADepois = null;
    foreach ($listaPdvDepois as $lp) {
        if ((int)$lp['id'] === $prodAId) {
            $itemPdvADepois = $lp;
            break;
        }
    }
    asserir($itemPdvADepois !== null && (int)$itemPdvADepois['estoque_disponivel'] === 0 && $itemPdvADepois['esgotado'] === true, "Com estoque_atual=4 e estoque_reservado=4, PDV marca item como esgotado (livre = 0)");

    // Estoque::registrarPerda respeita estoque livre
    $pdo->prepare("UPDATE produtos SET estoque_atual = 5, estoque_reservado = 4 WHERE id = ?")->execute([$prodAId]);
    $bloqueouPerdaReserva = false;
    try {
        Estoque::registrarPerda($prodAId, 2, Estoque::MOTIVO_AVARIA, 'Tentativa em cima de reserva', $adminId);
    } catch (\DomainException $e) {
        $bloqueouPerdaReserva = str_contains(mb_strtolower($e->getMessage(), 'UTF-8'), 'livre');
    }
    asserir($bloqueouPerdaReserva, "Estoque::registrarPerda() bloqueia baixa de 2 un quando apenas 1 un está livre");

    $okPerdaLivre = Estoque::registrarPerda($prodAId, 1, Estoque::MOTIVO_AVARIA, 'Avaria válida em unidade livre', $adminId);
    asserir($okPerdaLivre === true, "Estoque::registrarPerda() permite baixar 1 un livre sem invadir reserva");

    // Produto::atualizar NÃO sobrescreve estoque_atual
    $estoqueAntesCrud = (int)Produto::buscarPorId($prodAId)['estoque_atual'];
    Produto::atualizar($prodAId, [
        'categoria_id'          => $catId,
        'codigo_interno'        => $codProdA,
        'descricao'             => 'Suco Fase27 A Editado',
        'preco_venda'           => 6.50,
        'tipo'                  => 'industrializado_continuo',
        'turno_disponibilidade' => 'ambos',
        'estoque_atual'         => 999,
        'estoque_minimo'        => 3,
        'status_pausa'          => 'ativo',
    ], [1], $adminId);
    $prodAposCrud = Produto::buscarPorId($prodAId);
    asserir((int)$prodAposCrud['estoque_atual'] === $estoqueAntesCrud, "Produto::atualizar() não sobrescreve estoque_atual (mantido em {$estoqueAntesCrud} un)");

    // =========================================================================
    // BLOCO 6: LOG-06 — Cruzamento Real de Alérgenos no PDV
    // =========================================================================
    echo "\n[6] LOG-06: Cruzamento estruturado de alérgenos por IDs no PDV...\n";

    $_GET['busca'] = $matUnica;
    ob_start();
    $pdvCtrl = new PdvController();
    $pdvCtrl->buscarAluno();
    $jsonAluno = ob_get_clean();
    $respAlunoJson = json_decode($jsonAluno, true);

    $alunoRetornado = $respAlunoJson['dados'][0] ?? null;
    asserir(
        is_array($alunoRetornado) && isset($alunoRetornado['restricao_ids']) && $alunoRetornado['restricao_ids'] === [2],
        "PdvController::buscarAluno() retorna restricao_ids estruturados ([2] Lactose)"
    );

    // Extrai a função verificarAlergenosComAluno de pdv.php e executa cenários reais no Node.js
    $pdvView = file_get_contents(__DIR__ . '/../app/views/operacional/pdv.php');
    asserir(str_contains($pdvView, 'data-alergenos-json='), "View pdv.php expõe data-alergenos-json nos cards do catálogo");

    preg_match('/function verificarAlergenosComAluno\s*\([^\)]*\)\s*\{.*?\n\}/s', $pdvView, $mFunc);
    $funcJs = $mFunc[0] ?? '';
    asserir($funcJs !== '', "Função verificarAlergenosComAluno extraída de pdv.php");
    asserir(
        str_contains($funcJs, 'alunoSelecionado.restricao_ids')
        && str_contains($funcJs, 'restricaoIds.has(id)')
        && str_contains($funcJs, "tipo: 'danger'")
        && str_contains($funcJs, "tipo: 'info'")
        && !str_contains($funcJs, 'if (prodAlerg.length > 0)'),
        "verificarAlergenosComAluno implementa interseção real de IDs, alerta crítico 'danger' e fallback informativo 'info'"
    );

    $temNodeNoContainer = trim((string)shell_exec('command -v node 2>/dev/null')) !== '';
    if ($funcJs !== '' && $temNodeNoContainer) {
        $scriptNode = <<<JS
let alunoSelecionado = null;
let carrinho = [];
let _avisoRestricaoLivreAlunoId = null;
const alertasDisparados = [];
const window = {
    alertaAcao: function(opts) {
        alertasDisparados.push(opts);
    }
};
{$funcJs}

// Cenário 1: Aluno com Lactose [2] + Produto com Glúten [1] -> ZERO alerta
alunoSelecionado = { id: 10, nome: 'Maria', restricao_ids: [2], restricoes_nomes: 'Lactose' };
const itemSeguro = { produto_id: 1, descricao: 'Biscoito', alergeno_ids: [1], alergenos: '1', alergenos_lista: [{id: 1, nome: 'Glúten'}] };
carrinho = [itemSeguro];
verificarAlergenosComAluno(itemSeguro);
const qtdCenario1 = alertasDisparados.length;

// Cenário 2: Aluno com Lactose [2] + Produto com Glúten e Lactose [1, 2] -> Alerta crítico mencionando Lactose
const itemRisco = { produto_id: 2, descricao: 'Iogurte', alergeno_ids: [1, 2], alergenos: '1,2', alergenos_lista: [{id: 1, nome: 'Glúten'}, {id: 2, nome: 'Lactose'}] };
carrinho.push(itemRisco);
verificarAlergenosComAluno(itemRisco);
const alertaCenario2 = alertasDisparados[alertasDisparados.length - 1] || null;

// Cenário 3: Aluno sem restricao_ids estruturado mas com texto livre -> Alerta informativo único
_avisoRestricaoLivreAlunoId = null;
alunoSelecionado = { id: 11, nome: 'João', restricao_ids: [], restricoes_nomes: 'Corante artificial' };
verificarAlergenosComAluno(itemSeguro);
const qtdAntesRepeticao = alertasDisparados.length;
verificarAlergenosComAluno(itemRisco);
const qtdAposRepeticao = alertasDisparados.length;
const alertaCenario3 = alertasDisparados[alertasDisparados.length - 1] || null;

console.log(JSON.stringify({
    qtdCenario1,
    alertaCenario2,
    alertaCenario3,
    naoRepetiuCenario3: qtdAntesRepeticao === qtdAposRepeticao
}));
JS;
        $tmpJs = tempnam(sys_get_temp_dir(), 'pdv_alerg_');
        file_put_contents($tmpJs, $scriptNode);
        $outNode = shell_exec('node ' . escapeshellarg($tmpJs) . ' 2>&1');
        @unlink($tmpJs);

        $resNode = json_decode(trim((string)$outNode), true);
        asserir(is_array($resNode), "Simulação JS de verificarAlergenosComAluno executada no Node.js");
        if (is_array($resNode)) {
            asserir((int)($resNode['qtdCenario1'] ?? -1) === 0, "Sem interseção real ([2] vs [1]): ZERO falso positivo disparado");
            asserir(
                ($resNode['alertaCenario2']['tipo'] ?? '') === 'danger'
                && str_contains((string)($resNode['alertaCenario2']['mensagem'] ?? ''), 'Lactose')
                && !str_contains((string)($resNode['alertaCenario2']['mensagem'] ?? ''), 'Glúten'),
                "Com interseção real ([2] vs [1, 2]): alerta crítico 'danger' lista exclusivamente 'Lactose'"
            );
            asserir(
                ($resNode['alertaCenario3']['tipo'] ?? '') === 'info' && !empty($resNode['naoRepetiuCenario3']),
                "Restrição textual sem IDs estruturados dispara aviso informativo ('info') sem repetição"
            );
        }
    }
} finally {
    // Teardown completo preservando integridade do banco
    foreach ($cleanupIds['datas_cal'] as $dt) {
        CalendarioEscolar::removerExcecao($dt);
    }
    if (!empty($cleanupIds['vendas'])) {
        $inVendas = implode(',', array_map('intval', $cleanupIds['vendas']));
        $pdo->exec("DELETE FROM itens_venda_balcao WHERE venda_balcao_id IN ({$inVendas})");
        $pdo->exec("DELETE FROM vendas_balcao WHERE id IN ({$inVendas})");
    }
    if (!empty($cleanupIds['pedidos'])) {
        $inPed = implode(',', array_map('intval', $cleanupIds['pedidos']));
        $pdo->exec("DELETE FROM tickets WHERE pedido_id IN ({$inPed})");
        $pdo->exec("DELETE FROM itens_pedido WHERE pedido_id IN ({$inPed})");
        $pdo->exec("DELETE FROM pedidos WHERE id IN ({$inPed})");
    }
    if (!empty($cleanupIds['produtos'])) {
        $inProd = implode(',', array_map('intval', $cleanupIds['produtos']));
        $pdo->exec("DELETE FROM estoque_movimentacoes WHERE produto_id IN ({$inProd})");
        $pdo->exec("DELETE FROM produto_alergenos WHERE produto_id IN ({$inProd})");
        $pdo->exec("DELETE FROM fornecedor_produtos WHERE produto_id IN ({$inProd})");
        $pdo->exec("DELETE FROM logs_auditoria WHERE tabela_afetada = 'produtos' AND registro_id IN ({$inProd})");
        $pdo->exec("DELETE FROM produtos WHERE id IN ({$inProd})");
    }
    if (!empty($cleanupIds['responsaveis'])) {
        $inResp = implode(',', array_map('intval', $cleanupIds['responsaveis']));
        $pdo->exec("DELETE FROM transacoes_carteira WHERE responsavel_id IN ({$inResp})");
    }
    if (!empty($cleanupIds['alunos'])) {
        $inAl = implode(',', array_map('intval', $cleanupIds['alunos']));
        $pdo->exec("DELETE FROM aluno_restricoes WHERE aluno_id IN ({$inAl})");
        $pdo->exec("DELETE FROM alunos WHERE id IN ({$inAl})");
    }
    if (!empty($cleanupIds['responsaveis'])) {
        $inResp = implode(',', array_map('intval', $cleanupIds['responsaveis']));
        $pdo->exec("DELETE FROM responsaveis WHERE id IN ({$inResp})");
    }
    if (!empty($cleanupIds['sessoes'])) {
        $inSess = implode(',', array_map('intval', $cleanupIds['sessoes']));
        $pdo->exec("DELETE FROM sessoes_caixa WHERE id IN ({$inSess})");
    }
}

echo "\n======================================================================\n";
echo " RESUMO FASE 27: {$passed} passaram, {$failed} falharam.\n";
echo "======================================================================\n";

exit($failed > 0 ? 1 : 0);
