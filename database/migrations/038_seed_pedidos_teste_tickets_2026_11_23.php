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
        date_default_timezone_set('America/Sao_Paulo');

        // Trava de segurança: não semeia dados de teste caso o sistema já esteja oficialmente inaugurado
        $configFile = dirname(__DIR__, 2) . '/config/config.php';
        if (file_exists($configFile)) {
            $cfg = require $configFile;
            if (is_array($cfg) && (($cfg['app']['sistema_inaugurado'] ?? false) === true)) {
                return;
            }
        }

        $dataConsumo = '2026-11-23';
        $turno = 'vespertino';
        $prefixoPedido = 'PED-20261123-TK';
        $prefixoTicket = 'TCK-20261123-TK';
        $prefixoPix = 'PIX-20261123-TK';
        $momentoCriacao = '2026-11-23 12:30:00';
        $momentoRecarga = '2026-11-23 12:15:00';

        // Idempotência: evita duplicação caso a migração já tenha inserido o lote
        $stmtExiste = $pdo->prepare("SELECT COUNT(*) FROM `pedidos` WHERE `codigo_pedido` LIKE ?");
        $stmtExiste->execute([$prefixoPedido . '%']);
        if ((int)$stmtExiste->fetchColumn() > 0) {
            return;
        }

        // 1. Seleciona dinamicamente produtos ativos disponíveis no turno vespertino
        $produtos = $pdo->query("
            SELECT p.id, p.codigo_interno, p.descricao, p.preco_venda, p.tipo,
                   p.turno_disponibilidade, p.estoque_atual, p.estoque_reservado
            FROM `produtos` p
            WHERE p.deleted_at IS NULL
              AND p.status_pausa = 'ativo'
              AND p.turno_disponibilidade IN ('vespertino', 'ambos')
              AND p.codigo_interno NOT LIKE '%TEST%'
              AND p.descricao NOT LIKE '%Teste%'
              AND (
                  p.tipo = 'salgado_diario'
                  OR (p.tipo = 'industrializado_continuo' AND (p.estoque_atual - p.estoque_reservado) >= 5)
              )
            ORDER BY (p.tipo = 'salgado_diario') DESC, p.id ASC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($produtos)) {
            return;
        }

        // Mapeia alérgenos vinculados aos produtos
        $produtoAlergenos = [];
        $stmtProdAlerg = $pdo->query("
            SELECT pa.produto_id, ra.id AS restricao_id, ra.nome
            FROM `produto_alergenos` pa
            INNER JOIN `restricoes_alimentares` ra ON ra.id = pa.restricao_id
            ORDER BY ra.id ASC
        ");
        foreach ($stmtProdAlerg->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $produtoAlergenos[(int)$row['produto_id']][] = [
                'id'   => (int)$row['restricao_id'],
                'nome' => (string)$row['nome'],
            ];
        }

        // 2. Seleciona dinamicamente alunos reais do turno vespertino (compatível com ou sem titular_id)
        $temTitularId = (bool)$pdo->query("SHOW COLUMNS FROM `responsaveis` LIKE 'titular_id'")->fetch();
        $exprContaFamiliar = $temTitularId ? "COALESCE(NULLIF(r.titular_id, 0), r.id)" : "r.id";

        $alunos = $pdo->query("
            SELECT a.id AS aluno_id,
                   a.nome AS aluno_nome,
                   a.responsavel_id,
                   {$exprContaFamiliar} AS conta_familiar_id,
                   t.id AS turma_id,
                   t.nome_turma,
                   t.ordem_impressao
            FROM `alunos` a
            INNER JOIN `turmas` t ON t.id = a.turma_id
            INNER JOIN `responsaveis` r ON r.id = a.responsavel_id
            WHERE a.deleted_at IS NULL
              AND a.ativo = 1
              AND a.turno = 'vespertino'
              AND t.deleted_at IS NULL
              AND t.turno = 'vespertino'
              AND a.nome NOT LIKE '%Teste%'
              AND a.nome NOT LIKE '%Irmão%'
              AND a.nome NOT LIKE '%Fake%'
              AND a.nome NOT LIKE '%Ausente%'
              AND a.matricula NOT LIKE 'MAT-%'
              AND a.matricula NOT LIKE 'TEST%'
              AND a.matricula NOT LIKE 'ALU-%'
              AND t.nome_turma NOT LIKE '%Teste%'
              AND t.nome_turma NOT REGEXP '[0-9]{4}$'
            ORDER BY t.ordem_impressao ASC, a.nome ASC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($alunos)) {
            return;
        }

        // Mapeia restrições alimentares dos alunos
        $alunoAlergias = [];
        $stmtAlunoAlerg = $pdo->query("
            SELECT ar.aluno_id, ra.id AS restricao_id, ra.nome
            FROM `aluno_restricoes` ar
            INNER JOIN `restricoes_alimentares` ra ON ra.id = ar.restricao_id
            ORDER BY ra.id ASC
        ");
        foreach ($stmtAlunoAlerg->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $alunoAlergias[(int)$row['aluno_id']][] = [
                'id'   => (int)$row['restricao_id'],
                'nome' => (string)$row['nome'],
            ];
        }

        // 3. Monta lote de até 16 alunos distribuídos pelas turmas do vespertino
        $limiteAlunos = 16;
        $selecionados = [];
        $idsSelecionados = [];
        $contagemPorTurma = [];

        // Prioriza até 2 alunos com restrições alimentares para validar alertas nos tickets
        foreach ($alunos as $al) {
            $aid = (int)$al['aluno_id'];
            $tid = (int)$al['turma_id'];
            if (!empty($alunoAlergias[$aid]) && ($contagemPorTurma[$tid] ?? 0) < 2) {
                $selecionados[] = $al;
                $idsSelecionados[$aid] = true;
                $contagemPorTurma[$tid] = ($contagemPorTurma[$tid] ?? 0) + 1;
                if (count($selecionados) >= 2) {
                    break;
                }
            }
        }

        // Completa distribuindo em rodadas pelas turmas (até 2 alunos por turma)
        for ($rodada = 1; $rodada <= 2; $rodada++) {
            foreach ($alunos as $al) {
                if (count($selecionados) >= $limiteAlunos) {
                    break 2;
                }
                $aid = (int)$al['aluno_id'];
                $tid = (int)$al['turma_id'];
                if (isset($idsSelecionados[$aid])) {
                    continue;
                }
                if (($contagemPorTurma[$tid] ?? 0) < $rodada) {
                    $selecionados[] = $al;
                    $idsSelecionados[$aid] = true;
                    $contagemPorTurma[$tid] = ($contagemPorTurma[$tid] ?? 0) + 1;
                }
            }
        }

        // Ordena seleção final conforme regra oficial de impressão
        usort($selecionados, static function (array $a, array $b): int {
            $ord = ((int)$a['ordem_impressao']) <=> ((int)$b['ordem_impressao']);
            if ($ord !== 0) {
                return $ord;
            }
            return strcmp((string)$a['aluno_nome'], (string)$b['aluno_nome']);
        });

        // Controle em memória do estoque disponível de industrializados
        $estoqueDisp = [];
        foreach ($produtos as $p) {
            $pid = (int)$p['id'];
            if ($p['tipo'] === 'industrializado_continuo') {
                $estoqueDisp[$pid] = max(0, (int)$p['estoque_atual'] - (int)$p['estoque_reservado']);
            } else {
                $estoqueDisp[$pid] = PHP_INT_MAX;
            }
        }

        $temAutorRespId = (bool)$pdo->query("SHOW COLUMNS FROM `pedidos` LIKE 'autor_responsavel_id'")->fetch();

        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        try {
            $stmtCheckPedidoAtivo = $pdo->prepare("
                SELECT id
                FROM `pedidos`
                WHERE `aluno_id` = ?
                  AND `data_consumo` = ?
                  AND `turno_consumo` = ?
                  AND `status` NOT IN ('cancelado', 'estornado')
                LIMIT 1
                FOR UPDATE
            ");
            $stmtLockSaldo = $pdo->prepare("SELECT `saldo_atual` FROM `responsaveis` WHERE `id` = ? FOR UPDATE");
            $stmtUpdateSaldo = $pdo->prepare("UPDATE `responsaveis` SET `saldo_atual` = ? WHERE `id` = ?");
            $stmtInsTransacao = $pdo->prepare("
                INSERT INTO `transacoes_carteira` (
                    `responsavel_id`, `aluno_id`, `operador_id`, `tipo_transacao`,
                    `valor`, `saldo_anterior`, `saldo_resultante`, `referencia_id`,
                    `descricao`, `created_at`
                ) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?)
            ");

            if ($temAutorRespId) {
                $stmtInsPedido = $pdo->prepare("
                    INSERT INTO `pedidos` (
                        `codigo_pedido`, `responsavel_id`, `autor_responsavel_id`, `aluno_id`,
                        `data_consumo`, `turno_consumo`, `valor_total`, `status`,
                        `created_at`, `updated_at`
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'agendado', ?, ?)
                ");
            } else {
                $stmtInsPedido = $pdo->prepare("
                    INSERT INTO `pedidos` (
                        `codigo_pedido`, `responsavel_id`, `aluno_id`,
                        `data_consumo`, `turno_consumo`, `valor_total`, `status`,
                        `created_at`, `updated_at`
                    ) VALUES (?, ?, ?, ?, ?, ?, 'agendado', ?, ?)
                ");
            }

            $stmtInsItem = $pdo->prepare("
                INSERT INTO `itens_pedido` (
                    `pedido_id`, `produto_id`, `quantidade`, `preco_unitario`, `subtotal`
                ) VALUES (?, ?, ?, ?, ?)
            ");
            $stmtInsTicket = $pdo->prepare("
                INSERT INTO `tickets` (
                    `pedido_id`, `item_pedido_id`, `codigo_ticket`, `numero_via`,
                    `status`, `tag_alergenos`, `impresso_em`, `created_at`
                ) VALUES (?, ?, ?, 1, 'ativo', ?, NULL, ?)
            ");
            $stmtReservaEstoque = $pdo->prepare("
                UPDATE `produtos`
                SET `estoque_reservado` = `estoque_reservado` + ?, `updated_at` = NOW()
                WHERE `id` = ?
            ");

            $totalProdutos = count($produtos);
            $seqPedido = 0;
            $pedidosCriados = 0;
            $ticketsCriados = 0;

            foreach ($selecionados as $idx => $al) {
                $alunoId = (int)$al['aluno_id'];
                $respId = (int)$al['responsavel_id'];
                $contaFamiliarId = (int)$al['conta_familiar_id'];

                // Evita colisão caso o aluno já possua pedido ativo hoje à tarde
                $stmtCheckPedidoAtivo->execute([$alunoId, $dataConsumo, $turno]);
                if ($stmtCheckPedidoAtivo->fetch()) {
                    continue;
                }

                $alergiasDoAluno = $alunoAlergias[$alunoId] ?? [];
                $alergiaIdsAluno = array_column($alergiasDoAluno, 'id');
                $alergiaNomesAluno = array_column($alergiasDoAluno, 'nome');

                // Alterna entre 2 e 1 itens para gerar múltiplas páginas A4 (8 tickets por folha)
                $qtdItensDesejada = ($idx % 2 === 0 && $totalProdutos >= 2) ? 2 : 1;
                $itensEscolhidos = [];
                $produtosUsadosNoPedido = [];

                // Para aluno com restrição, prioriza um produto com alérgeno conflitante no 1º item se existir
                if (!empty($alergiaIdsAluno)) {
                    foreach ($produtos as $pCand) {
                        $pidCand = (int)$pCand['id'];
                        if (($estoqueDisp[$pidCand] ?? 0) < 1) {
                            continue;
                        }
                        foreach ($produtoAlergenos[$pidCand] ?? [] as $alProd) {
                            if (in_array($alProd['id'], $alergiaIdsAluno, true)) {
                                $itensEscolhidos[] = $pCand;
                                $produtosUsadosNoPedido[$pidCand] = true;
                                if ($pCand['tipo'] === 'industrializado_continuo') {
                                    $estoqueDisp[$pidCand]--;
                                }
                                break 2;
                            }
                        }
                    }
                }

                // Seleciona os itens restantes em rotação pelo catálogo disponível
                $ponteiroBase = ($idx * 2) % $totalProdutos;
                for ($tentativa = 0; $tentativa < $totalProdutos && count($itensEscolhidos) < $qtdItensDesejada; $tentativa++) {
                    $pCand = $produtos[($ponteiroBase + $tentativa) % $totalProdutos];
                    $pidCand = (int)$pCand['id'];
                    if (isset($produtosUsadosNoPedido[$pidCand]) || ($estoqueDisp[$pidCand] ?? 0) < 1) {
                        continue;
                    }
                    $itensEscolhidos[] = $pCand;
                    $produtosUsadosNoPedido[$pidCand] = true;
                    if ($pCand['tipo'] === 'industrializado_continuo') {
                        $estoqueDisp[$pidCand]--;
                    }
                }

                if (empty($itensEscolhidos)) {
                    continue;
                }

                $valorTotal = 0.00;
                $itensCalculados = [];
                foreach ($itensEscolhidos as $itemIdx => $prod) {
                    $pid = (int)$prod['id'];
                    $preco = round((float)$prod['preco_venda'], 2);
                    $valorTotal = round($valorTotal + $preco, 2);

                    // Define tag de alérgeno conforme conflito direto ou restrição cadastrada do aluno
                    $tagAlergenos = null;
                    if (!empty($alergiasDoAluno)) {
                        $conflitos = [];
                        foreach ($produtoAlergenos[$pid] ?? [] as $alProd) {
                            if (in_array($alProd['id'], $alergiaIdsAluno, true)) {
                                $conflitos[] = mb_strtoupper($alProd['nome'], 'UTF-8');
                            }
                        }
                        if (!empty($conflitos)) {
                            $tagAlergenos = '[ATENÇÃO: CONTÉM ' . implode(', ', $conflitos) . ']';
                        } elseif ($itemIdx === 0) {
                            $tagAlergenos = 'ATENÇÃO: ALÉRGICO A ' . mb_strtoupper(implode(', ', $alergiaNomesAluno), 'UTF-8');
                        }
                        if ($tagAlergenos !== null) {
                            $tagAlergenos = mb_substr($tagAlergenos, 0, 150, 'UTF-8');
                        }
                    }

                    $itensCalculados[] = [
                        'produto_id'    => $pid,
                        'tipo'          => (string)$prod['tipo'],
                        'preco'         => $preco,
                        'tag_alergenos' => $tagAlergenos,
                    ];
                }

                $seqPedido++;
                $codigoPedido = sprintf('%s%02d', $prefixoPedido, $seqPedido);
                $codigoPix = sprintf('%s%02d', $prefixoPix, $seqPedido);

                // Garante saldo suficiente na conta familiar antes do débito
                $stmtLockSaldo->execute([$contaFamiliarId]);
                $saldoAtual = round((float)$stmtLockSaldo->fetchColumn(), 2);

                if ($saldoAtual < $valorTotal) {
                    $recarga = (float)(ceil(($valorTotal - $saldoAtual + 20.00) / 10.0) * 10.0);
                    $saldoPosRecarga = round($saldoAtual + $recarga, 2);
                    $stmtInsTransacao->execute([
                        $contaFamiliarId,
                        $alunoId,
                        'recarga_pix',
                        $recarga,
                        $saldoAtual,
                        $saldoPosRecarga,
                        $codigoPix,
                        'Recarga Pix - Teste de Impressão de Tickets',
                        $momentoRecarga,
                    ]);
                    $saldoAtual = $saldoPosRecarga;
                }

                // Debita o pedido na carteira familiar
                $saldoPosDebito = round($saldoAtual - $valorTotal, 2);
                $stmtUpdateSaldo->execute([$saldoPosDebito, $contaFamiliarId]);
                $stmtInsTransacao->execute([
                    $contaFamiliarId,
                    $alunoId,
                    'debito_pedido',
                    $valorTotal,
                    $saldoAtual,
                    $saldoPosDebito,
                    $codigoPedido,
                    mb_substr("Agendamento do pedido #{$codigoPedido} para {$al['aluno_nome']}", 0, 255, 'UTF-8'),
                    $momentoCriacao,
                ]);

                // Insere cabeçalho do pedido
                if ($temAutorRespId) {
                    $stmtInsPedido->execute([
                        $codigoPedido,
                        $contaFamiliarId,
                        $respId,
                        $alunoId,
                        $dataConsumo,
                        $turno,
                        $valorTotal,
                        $momentoCriacao,
                        $momentoCriacao,
                    ]);
                } else {
                    $stmtInsPedido->execute([
                        $codigoPedido,
                        $contaFamiliarId,
                        $alunoId,
                        $dataConsumo,
                        $turno,
                        $valorTotal,
                        $momentoCriacao,
                        $momentoCriacao,
                    ]);
                }
                $pedidoId = (int)$pdo->lastInsertId();
                $pedidosCriados++;

                // Insere itens, tickets e reserva de estoque industrializado
                foreach ($itensCalculados as $itemIdx => $ic) {
                    $stmtInsItem->execute([
                        $pedidoId,
                        $ic['produto_id'],
                        1,
                        $ic['preco'],
                        $ic['preco'],
                    ]);
                    $itemPedidoId = (int)$pdo->lastInsertId();

                    $codigoTicket = sprintf('%s-%02d-%02d', $prefixoTicket, $seqPedido, $itemIdx + 1);
                    $stmtInsTicket->execute([
                        $pedidoId,
                        $itemPedidoId,
                        $codigoTicket,
                        $ic['tag_alergenos'],
                        $momentoCriacao,
                    ]);
                    $ticketsCriados++;

                    if ($ic['tipo'] === 'industrializado_continuo') {
                        $stmtReservaEstoque->execute([1, $ic['produto_id']]);
                    }
                }
            }

            if ($iniciouTransacao) {
                $pdo->commit();
            }

            echo "\n   -> {$pedidosCriados} pedidos e {$ticketsCriados} tickets criados para {$dataConsumo} ({$turno}).\n";
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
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
