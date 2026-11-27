<?php
/**
 * Migration 038 — Pedidos vespertinos de teste para impressão de tickets (23/11/2026)
 *
 * Gera pedidos e tickets térmicos reais no turno vespertino da data 2026-11-23,
 * distribuídos por múltiplas turmas (incluindo alunos com restrições alimentares),
 * para validação da tela e dos espelhos de impressão A4 e bobina 80mm.
 *
 * Cantina Web — Colégio Monteiro Lobato
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        // [LOG-07 | Fase 29] Seed de teste de 23/11/2026 neutralizado como no-op seguro.
        // Evita injeção automática de recargas Pix e pedidos/tickets fictícios em novas implantações.
        return;
    }

    public function down(\PDO $pdo): void
    {
        $prefixoPedido = 'PED-20261123-TK';
        $prefixoPix = 'PIX-20261123-TK';

        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        try {
            $stmtPedidos = $pdo->prepare("SELECT `id` FROM `pedidos` WHERE `codigo_pedido` LIKE ?");
            $stmtPedidos->execute([$prefixoPedido . '%']);
            $pedidoIds = array_map('intval', $stmtPedidos->fetchAll(\PDO::FETCH_COLUMN));

            if (!empty($pedidoIds)) {
                $placeholders = implode(',', array_fill(0, count($pedidoIds), '?'));

                // Libera reservas de industrializados associadas a estes pedidos
                $stmtInd = $pdo->prepare("
                    SELECT ip.produto_id, SUM(ip.quantidade) AS qtd_total
                    FROM `itens_pedido` ip
                    INNER JOIN `produtos` pr ON pr.id = ip.produto_id
                    WHERE ip.pedido_id IN ({$placeholders})
                      AND pr.tipo = 'industrializado_continuo'
                    GROUP BY ip.produto_id
                ");
                $stmtInd->execute($pedidoIds);
                $stmtLibera = $pdo->prepare("
                    UPDATE `produtos`
                    SET `estoque_reservado` = GREATEST(0, `estoque_reservado` - ?), `updated_at` = NOW()
                    WHERE `id` = ?
                ");
                foreach ($stmtInd->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                    $stmtLibera->execute([(int)$row['qtd_total'], (int)$row['produto_id']]);
                }

                // Remove tickets, itens e pedidos
                $pdo->prepare("DELETE FROM `tickets` WHERE `pedido_id` IN ({$placeholders})")->execute($pedidoIds);
                $pdo->prepare("DELETE FROM `itens_pedido` WHERE `pedido_id` IN ({$placeholders})")->execute($pedidoIds);
                $pdo->prepare("DELETE FROM `pedidos` WHERE `id` IN ({$placeholders})")->execute($pedidoIds);
            }

            // Reverte transações da carteira e ajusta saldos dos responsáveis afetados
            $stmtTrans = $pdo->prepare("
                SELECT `responsavel_id`, `tipo_transacao`, `valor`
                FROM `transacoes_carteira`
                WHERE `referencia_id` LIKE ? OR `referencia_id` LIKE ?
            ");
            $stmtTrans->execute([$prefixoPedido . '%', $prefixoPix . '%']);
            $deltas = [];
            foreach ($stmtTrans->fetchAll(\PDO::FETCH_ASSOC) as $tx) {
                $rid = (int)$tx['responsavel_id'];
                $val = (float)$tx['valor'];
                $deltas[$rid] = ($deltas[$rid] ?? 0.0) + ($tx['tipo_transacao'] === 'recarga_pix' ? -$val : $val);
            }

            $stmtAjusteSaldo = $pdo->prepare("
                UPDATE `responsaveis`
                SET `saldo_atual` = GREATEST(0, ROUND(`saldo_atual` + ?, 2))
                WHERE `id` = ?
            ");
            foreach ($deltas as $rid => $delta) {
                $stmtAjusteSaldo->execute([round($delta, 2), $rid]);
            }

            $pdo->prepare("
                DELETE FROM `transacoes_carteira`
                WHERE `referencia_id` LIKE ? OR `referencia_id` LIKE ?
            ")->execute([$prefixoPedido . '%', $prefixoPix . '%']);

            if ($iniciouTransacao) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
};
