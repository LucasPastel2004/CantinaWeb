<?php
/**
 * Migration 046 — Vínculo automático entre Recibos de Fornecedores e Despesas Operacionais
 *
 * Cantina Web — Colégio Monteiro Lobato
 * Adiciona coluna fornecedor_recibo_id em despesas_operacionais (com índice único e FK CASCADE)
 * e executa backfill idempotente dos recibos ativos já emitidos anteriormente.
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        $colunas = $pdo->query("SHOW COLUMNS FROM `despesas_operacionais` LIKE 'fornecedor_recibo_id'")->fetchAll();
        if (empty($colunas)) {
            $pdo->exec("
                ALTER TABLE `despesas_operacionais`
                ADD COLUMN `fornecedor_recibo_id` INT UNSIGNED NULL AFTER `documento_referencia`,
                ADD UNIQUE KEY `uq_despesas_fornecedor_recibo_id` (`fornecedor_recibo_id`),
                ADD CONSTRAINT `fk_despesas_fornecedor_recibo`
                    FOREIGN KEY (`fornecedor_recibo_id`) REFERENCES `fornecedor_recibos` (`id`) ON DELETE CASCADE
            ");
        }

        // Backfill automático e idempotente para todos os recibos ativos ainda sem despesa vinculada
        $recibosPendentes = $pdo->query("
            SELECT r.id,
                   r.numero_recibo,
                   r.valor,
                   r.data_pagamento,
                   r.forma_pagamento,
                   r.descricao,
                   r.observacoes,
                   u.id AS created_by_valido,
                   f.nome_fantasia AS fornecedor_nome
            FROM `fornecedor_recibos` r
            LEFT JOIN `fornecedores` f ON f.id = r.fornecedor_id
            LEFT JOIN `usuarios` u ON u.id = r.created_by
            LEFT JOIN `despesas_operacionais` d ON d.fornecedor_recibo_id = r.id
            WHERE r.deleted_at IS NULL
              AND d.id IS NULL
            ORDER BY r.id ASC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        if (!empty($recibosPendentes)) {
            $stmtInsert = $pdo->prepare("
                INSERT INTO `despesas_operacionais` (
                    `categoria`, `subcategoria`, `descricao`, `valor`, `competencia_mes_ano`,
                    `data_vencimento`, `data_pagamento`, `status`, `forma_pagamento`,
                    `documento_referencia`, `fornecedor_recibo_id`, `observacoes`, `created_by`
                ) VALUES (
                    'pagamento_fornecedores', :subcategoria, :descricao, :valor, :competencia,
                    :data_vencimento, :data_pagamento, 'pago', :forma_pagamento,
                    :documento_referencia, :fornecedor_recibo_id, :observacoes, :created_by
                )
            ");

            foreach ($recibosPendentes as $rec) {
                $numeroRecibo = trim((string)($rec['numero_recibo'] ?? ''));
                $fornecedorNome = trim((string)($rec['fornecedor_nome'] ?? ''));
                $subcategoria = $fornecedorNome !== '' ? mb_substr($fornecedorNome, 0, 60) : null;

                $descOriginal = trim((string)($rec['descricao'] ?? ''));
                $observacoesPartes = [];
                if (mb_strlen($descOriginal) > 150) {
                    $descricao = mb_substr($descOriginal, 0, 147) . '...';
                    $observacoesPartes[] = 'Descrição completa: ' . $descOriginal;
                } elseif (mb_strlen($descOriginal) < 3) {
                    $descricao = $numeroRecibo !== '' ? "Recibo {$numeroRecibo}" : 'Pagamento a Fornecedor';
                } else {
                    $descricao = $descOriginal;
                }

                $obsOriginal = trim((string)($rec['observacoes'] ?? ''));
                if ($obsOriginal !== '') {
                    $observacoesPartes[] = $obsOriginal;
                }
                $observacoes = !empty($observacoesPartes) ? implode("\n", $observacoesPartes) : null;

                $dataPagamento = trim((string)($rec['data_pagamento'] ?? date('Y-m-d')));
                $competencia = preg_match('/^\d{4}-\d{2}/', $dataPagamento)
                    ? substr($dataPagamento, 0, 7)
                    : date('Y-m');
                $formaPagamento = strtolower(trim((string)($rec['forma_pagamento'] ?? 'pix'))) === 'dinheiro'
                    ? 'Dinheiro'
                    : 'Pix';

                $stmtInsert->execute([
                    ':subcategoria'         => $subcategoria,
                    ':descricao'            => $descricao,
                    ':valor'                => (float)$rec['valor'],
                    ':competencia'          => $competencia,
                    ':data_vencimento'      => $dataPagamento,
                    ':data_pagamento'       => $dataPagamento,
                    ':forma_pagamento'      => $formaPagamento,
                    ':documento_referencia' => $numeroRecibo !== '' ? mb_substr($numeroRecibo, 0, 100) : null,
                    ':fornecedor_recibo_id' => (int)$rec['id'],
                    ':observacoes'          => $observacoes,
                    ':created_by'           => $rec['created_by_valido'] !== null ? (int)$rec['created_by_valido'] : null,
                ]);
            }
        }
    }

    public function down(\PDO $pdo): void
    {
        $colunas = $pdo->query("SHOW COLUMNS FROM `despesas_operacionais` LIKE 'fornecedor_recibo_id'")->fetchAll();
        if (!empty($colunas)) {
            $pdo->exec("DELETE FROM `despesas_operacionais` WHERE `fornecedor_recibo_id` IS NOT NULL");

            $stmtFk = $pdo->prepare("
                SELECT COUNT(*)
                FROM information_schema.TABLE_CONSTRAINTS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'despesas_operacionais'
                  AND CONSTRAINT_NAME = 'fk_despesas_fornecedor_recibo'
            ");
            $stmtFk->execute();
            if ((int)$stmtFk->fetchColumn() > 0) {
                $pdo->exec("ALTER TABLE `despesas_operacionais` DROP FOREIGN KEY `fk_despesas_fornecedor_recibo`");
            }

            $stmtIdx = $pdo->prepare("
                SELECT COUNT(*)
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'despesas_operacionais'
                  AND INDEX_NAME = 'uq_despesas_fornecedor_recibo_id'
            ");
            $stmtIdx->execute();
            if ((int)$stmtIdx->fetchColumn() > 0) {
                $pdo->exec("ALTER TABLE `despesas_operacionais` DROP INDEX `uq_despesas_fornecedor_recibo_id`");
            }

            $pdo->exec("ALTER TABLE `despesas_operacionais` DROP COLUMN `fornecedor_recibo_id`");
        }
    }
};
