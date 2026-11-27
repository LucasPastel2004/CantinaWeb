<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Modelo: VendaBalcao (Ponto de Venda - PDV e Vendas de Balcão)
 * 
 * Responsável pelo processamento atômico de vendas avulsas e consumo de colaboradores,
 * cálculo de troco, baixa de estoque físico em tempo real e atualização de caixas.
 * 
 * Conforme docs/FSD.md (Área 4, Módulo 5, Seção 11.20) e Migration 020
 */

namespace App\Models;

use App\Core\Model;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

class VendaBalcao extends Model
{
    protected string $table = 'vendas_balcao';
    protected string $primaryKey = 'id';
    protected bool $timestamps = false; // Gerenciado por created_at
    protected bool $softDelete = false;

    public const TIPO_AVULSO_ALUNO        = 'avulso_aluno';
    public const TIPO_AVULSO_COLABORADOR  = 'avulso_colaborador';
    public const TIPO_DESCONTO_FOLHA      = 'desconto_folha';

    public const FORMA_DINHEIRO           = 'dinheiro';
    public const FORMA_PIX_BALCAO         = 'pix_balcao';
    public const FORMA_SALDO              = 'saldo';
    public const FORMA_DESCONTO_FOLHA     = 'desconto_folha';

    public const STATUS_CONCLUIDA = 'concluida';
    public const STATUS_ESTORNADA = 'estornada';

    /**
     * Cria e processa atomicamente uma venda no PDV de balcão
     * 
     * @param array $dadosVenda Cabeçalho da venda (tipo_venda, forma_pagamento, aluno_id, colaborador_id, valor_dinheiro_recebido)
     * @param array $itens Lista de itens [{produto_id, quantidade, preco_unitario}]
     * @param int $operadorId ID do operador autenticado
     * @param int $sessaoCaixaId ID da sessão de caixa do turno
     * @return array Detalhes consolidados da venda concluída
     * @throws \InvalidArgumentException|\DomainException|\PDOException
     */
    public static function criarVenda(
        array $dadosVenda,
        array $itens,
        int $operadorId,
        int $sessaoCaixaId
    ): array {
        if (empty($itens)) {
            throw new \InvalidArgumentException('A cesta de compras do PDV não pode estar vazia.');
        }

        $tipoVenda = $dadosVenda['tipo_venda'] ?? self::TIPO_AVULSO_ALUNO;
        $formaPagamento = $dadosVenda['forma_pagamento'] ?? self::FORMA_DINHEIRO;
        $alunoId = !empty($dadosVenda['aluno_id']) ? (int)$dadosVenda['aluno_id'] : null;
        $colaboradorId = !empty($dadosVenda['colaborador_id']) ? (int)$dadosVenda['colaborador_id'] : null;

        if ($formaPagamento === self::FORMA_DESCONTO_FOLHA) {
            throw new \DomainException('A opção de pagamento em folha não está mais disponível no sistema.');
        }

        if ($formaPagamento === self::FORMA_SALDO && !$alunoId) {
            throw new \InvalidArgumentException('Para pagamentos com saldo da carteira, é obrigatório selecionar o aluno.');
        }

        // Agrega itens e valida quantidades antes de abrir a transação
        $itensSolicitados = [];
        $quantidadesPorProduto = [];
        foreach ($itens as $item) {
            $prodId = (int)($item['produto_id'] ?? 0);
            $qtd = (int)($item['quantidade'] ?? 0);
            $precoUnitInformado = (float)($item['preco_unitario'] ?? 0.0);

            if ($prodId <= 0 || $qtd <= 0) {
                throw new \InvalidArgumentException('Item inválido na cesta de compras.');
            }

            $itensSolicitados[] = [
                'produto_id'     => $prodId,
                'quantidade'     => $qtd,
                'preco_unitario' => $precoUnitInformado,
            ];
            $quantidadesPorProduto[$prodId] = ($quantidadesPorProduto[$prodId] ?? 0) + $qtd;
        }
        ksort($quantidadesPorProduto);

        $pdo = self::getPdo();
        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        try {
            // 1. Valida sessão de caixa aberta com bloqueio pessimista
            $stmtSessao = $pdo->prepare("SELECT id, status, turno FROM sessoes_caixa WHERE id = :id FOR UPDATE");
            $stmtSessao->execute(['id' => $sessaoCaixaId]);
            $sessao = $stmtSessao->fetch(\PDO::FETCH_ASSOC);
            if (!$sessao || $sessao['status'] !== SessaoCaixa::STATUS_ABERTO) {
                throw new \DomainException('A sessão de caixa informada não existe ou já está fechada. Abra o caixa antes de operar o PDV.');
            }

            // 2. Valida colaborador (quando informado)
            if ($colaboradorId) {
                $colaborador = Colaborador::buscarPorId($colaboradorId);
                if (!$colaborador || (int)$colaborador['ativo'] !== 1) {
                    throw new \DomainException('Colaborador não localizado ou inativo.');
                }
                if ($tipoVenda !== self::TIPO_DESCONTO_FOLHA) {
                    $tipoVenda = self::TIPO_AVULSO_COLABORADOR;
                }
            }

            // 3. Bloqueia produtos em ordem determinística e valida estoque livre (estoque_atual - estoque_reservado)
            $produtosLockados = [];
            $stmtProdLock = $pdo->prepare("
                SELECT id, descricao, preco_venda, estoque_atual, estoque_reservado, status_pausa
                FROM produtos
                WHERE id = :id AND deleted_at IS NULL
                FOR UPDATE
            ");
            foreach ($quantidadesPorProduto as $prodId => $qtdTotalProduto) {
                $stmtProdLock->execute(['id' => $prodId]);
                $produto = $stmtProdLock->fetch(\PDO::FETCH_ASSOC);

                if (!$produto) {
                    throw new \DomainException("Produto ID #{$prodId} não localizado.");
                }

                if ($produto['status_pausa'] === 'pausado') {
                    throw new \DomainException("O produto '{$produto['descricao']}' está pausado no cardápio.");
                }

                $estoqueAtual = (int)$produto['estoque_atual'];
                $estoqueReservado = (int)($produto['estoque_reservado'] ?? 0);
                $estoqueLivre = max(0, $estoqueAtual - $estoqueReservado);

                if ($estoqueLivre < $qtdTotalProduto) {
                    $detalheReserva = $estoqueReservado > 0
                        ? " ({$estoqueAtual} un física(s), sendo {$estoqueReservado} un reservada(s) para encomendas)"
                        : "";
                    throw new \DomainException(sprintf(
                        "Estoque insuficiente para '%s'. Solicitado: %d un, Disponível para balcão: %d un%s.",
                        $produto['descricao'],
                        $qtdTotalProduto,
                        $estoqueLivre,
                        $detalheReserva
                    ));
                }

                $produtosLockados[$prodId] = $produto;
            }

            // 4. Normaliza itens e calcula o total da venda usando dados lockados
            $valorTotal = 0.0;
            $itensNormalizados = [];
            foreach ($itensSolicitados as $itemSol) {
                $prodId = $itemSol['produto_id'];
                $qtd = $itemSol['quantidade'];
                $produto = $produtosLockados[$prodId];
                $precoUnit = $itemSol['preco_unitario'] > 0
                    ? $itemSol['preco_unitario']
                    : (float)($produto['preco_venda'] ?? 0.0);

                if ($precoUnit <= 0) {
                    throw new \InvalidArgumentException("Preço unitário inválido para o produto '{$produto['descricao']}'.");
                }

                $subtotal = round($qtd * $precoUnit, 2);
                $valorTotal = round($valorTotal + $subtotal, 2);

                $itensNormalizados[] = [
                    'produto_id'     => $prodId,
                    'descricao'      => $produto['descricao'],
                    'quantidade'     => $qtd,
                    'preco_unitario' => $precoUnit,
                    'subtotal'       => $subtotal
                ];
            }

            // 5. Valida aluno, responsável titular e saldo familiar com lock FOR UPDATE
            $responsavelId = null;
            $contaFamiliarId = null;
            $aluno = null;
            if ($formaPagamento === self::FORMA_SALDO) {
                if (!class_exists(Aluno::class)) {
                    require_once __DIR__ . '/Aluno.php';
                }
                if (!class_exists(Responsavel::class)) {
                    require_once __DIR__ . '/Responsavel.php';
                }
                if (!class_exists(TransacaoCarteira::class)) {
                    require_once __DIR__ . '/TransacaoCarteira.php';
                }

                $aluno = Aluno::buscarPorId($alunoId);
                if (!$aluno) {
                    throw new \DomainException('Aluno não localizado.');
                }
                $responsavelId = (int)($aluno['responsavel_id'] ?? 0);
                if (!$responsavelId) {
                    throw new \DomainException("O aluno '{$aluno['nome']}' não possui responsável financeiro cadastrado.");
                }

                $contaFamiliarId = (new Responsavel())->getContaFamiliarId($responsavelId);
                $stmtRespLock = $pdo->prepare("
                    SELECT id, saldo_atual, bloqueado_med, nome
                    FROM responsaveis
                    WHERE id = :id
                    FOR UPDATE
                ");
                $stmtRespLock->execute(['id' => $contaFamiliarId]);
                $resp = $stmtRespLock->fetch(\PDO::FETCH_ASSOC);

                if (!$resp) {
                    throw new \DomainException('Responsável financeiro da família não localizado.');
                }
                if ((int)($resp['bloqueado_med'] ?? 0) === 1) {
                    throw new \DomainException('Conta suspensa preventivamente devido a pendência financeira ou estorno Pix (MED). Operação bloqueada.');
                }

                $saldoDisponivel = (float)($resp['saldo_atual'] ?? 0.0);
                if ($saldoDisponivel < $valorTotal) {
                    throw new \DomainException(sprintf(
                        "Saldo insuficiente na carteira familiar. Saldo disponível: R$ %s. Total da venda: R$ %s.",
                        number_format($saldoDisponivel, 2, ',', '.'),
                        number_format($valorTotal, 2, ',', '.')
                    ));
                }
            }

            // 6. Tratamento financeiro de troco para dinheiro
            $valorRecebido = null;
            $troco = null;

            if ($formaPagamento === self::FORMA_DINHEIRO) {
                $valorRecebido = (float)($dadosVenda['valor_dinheiro_recebido'] ?? $valorTotal);
                $valorRecebido = round($valorRecebido, 2);

                if ($valorRecebido < $valorTotal) {
                    throw new \DomainException(sprintf(
                        "Valor recebido (R$ %s) é insuficiente para cobrir o total da venda (R$ %s).",
                        number_format($valorRecebido, 2, ',', '.'),
                        number_format($valorTotal, 2, ',', '.')
                    ));
                }

                $troco = round($valorRecebido - $valorTotal, 2);
            }

            // 7. Inserir cabeçalho da venda em vendas_balcao
            $stmtVenda = $pdo->prepare("
                INSERT INTO vendas_balcao (
                    sessao_caixa_id, operador_id, tipo_venda, aluno_id, colaborador_id,
                    forma_pagamento, valor_total, valor_dinheiro_recebido, troco_devolvido,
                    created_at
                ) VALUES (
                    :sessao_caixa_id, :operador_id, :tipo_venda, :aluno_id, :colaborador_id,
                    :forma_pagamento, :valor_total, :valor_recebido, :troco,
                    NOW()
                )
            ");

            $stmtVenda->execute([
                'sessao_caixa_id' => $sessaoCaixaId,
                'operador_id'     => $operadorId,
                'tipo_venda'      => $tipoVenda,
                'aluno_id'        => $alunoId,
                'colaborador_id'  => $colaboradorId,
                'forma_pagamento' => $formaPagamento,
                'valor_total'     => $valorTotal,
                'valor_recebido'  => $valorRecebido,
                'troco'           => $troco
            ]);

            $vendaId = (int)$pdo->lastInsertId();

            // 8. Inserir itens em itens_venda_balcao, baixar estoque físico e registrar movimentação
            $stmtItem = $pdo->prepare("
                INSERT INTO itens_venda_balcao (
                    venda_balcao_id, produto_id, quantidade, preco_unitario, subtotal
                ) VALUES (
                    :venda_id, :produto_id, :quantidade, :preco_unitario, :subtotal
                )
            ");

            $stmtBaixaEstoque = $pdo->prepare("
                UPDATE produtos
                SET estoque_atual = estoque_atual - :quantidade
                WHERE id = :produto_id
            ");

            $stmtMovEstoque = $pdo->prepare("
                INSERT INTO estoque_movimentacoes (
                    produto_id, tipo_movimentacao, quantidade, motivo_perda,
                    nota_fiscal_id, operador_id, justificativa, created_at
                ) VALUES (
                    :produto_id, 'saida_venda_avulsa', :quantidade, NULL,
                    NULL, :operador_id, :justificativa, NOW()
                )
            ");

            foreach ($itensNormalizados as $item) {
                $stmtItem->execute([
                    'venda_id'       => $vendaId,
                    'produto_id'     => $item['produto_id'],
                    'quantidade'     => $item['quantidade'],
                    'preco_unitario' => $item['preco_unitario'],
                    'subtotal'       => $item['subtotal']
                ]);

                $stmtBaixaEstoque->execute([
                    'quantidade' => $item['quantidade'],
                    'produto_id' => $item['produto_id']
                ]);

                $stmtMovEstoque->execute([
                    'produto_id'    => $item['produto_id'],
                    'quantidade'    => $item['quantidade'],
                    'operador_id'   => $operadorId,
                    'justificativa' => "Venda no PDV de Balcão #{$vendaId}"
                ]);
            }

            // 9. Se forma de pagamento for saldo, debita atomicamente da carteira familiar
            if ($formaPagamento === self::FORMA_SALDO && $alunoId && $contaFamiliarId) {
                TransacaoCarteira::debitar(
                    $contaFamiliarId,
                    $valorTotal,
                    TransacaoCarteira::TIPO_DEBITO_BALCAO,
                    "Compra no Balcão (PDV) #{$vendaId} - Aluno: {$aluno['nome']}",
                    "PDV-{$vendaId}",
                    $alunoId,
                    $operadorId
                );
            }

            // 10. Atualizar totalizadores na sessão de caixa correspondente
            if ($formaPagamento === self::FORMA_DINHEIRO) {
                SessaoCaixa::incrementarTotais($sessaoCaixaId, $valorTotal, 0.0, 0.0);
            } elseif ($formaPagamento === self::FORMA_PIX_BALCAO) {
                SessaoCaixa::incrementarTotais($sessaoCaixaId, 0.0, $valorTotal, 0.0);
            }

            if ($iniciouTransacao) {
                $pdo->commit();
            }

            return self::buscarPorId($vendaId);
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Busca os dados detalhados de uma venda de balcão por ID
     * 
     * @param int $id
     * @return array|null
     */
    public static function buscarPorId(int $id): ?array
    {
        $venda = self::fetchOne("
            SELECT 
                vb.*,
                u.nome AS operador_nome,
                u.usuario AS operador_login,
                c.nome AS colaborador_nome,
                c.matricula_funcional AS colaborador_matricula,
                c.cargo AS colaborador_cargo,
                c.foto_url AS colaborador_foto,
                a.nome AS aluno_nome,
                a.matricula AS aluno_matricula,
                tur.nome_turma AS aluno_turma,
                sc.turno AS sessao_turno,
                sc.aberto_em AS sessao_aberto_em
            FROM vendas_balcao vb
            INNER JOIN usuarios u ON u.id = vb.operador_id
            INNER JOIN sessoes_caixa sc ON sc.id = vb.sessao_caixa_id
            LEFT JOIN colaboradores c ON c.id = vb.colaborador_id
            LEFT JOIN alunos a ON a.id = vb.aluno_id
            LEFT JOIN turmas tur ON tur.id = a.turma_id
            WHERE vb.id = :id
            LIMIT 1
        ", ['id' => $id]);

        if (!$venda) {
            return null;
        }

        $venda['itens'] = ItemVendaBalcao::listarPorVenda($id);

        return $venda;
    }

    /**
     * Lista as vendas recentes realizadas no PDV
     * 
     * @param int $limite
     * @param int|null $sessaoCaixaId
     * @return array
     */
    public static function listarRecentes(int $limite = 20, ?int $sessaoCaixaId = null): array
    {
        $sql = "
            SELECT 
                vb.*,
                u.nome AS operador_nome,
                c.nome AS colaborador_nome,
                c.cargo AS colaborador_cargo,
                a.nome AS aluno_nome,
                (SELECT COUNT(*) FROM itens_venda_balcao ivb WHERE ivb.venda_balcao_id = vb.id) AS total_itens
            FROM vendas_balcao vb
            INNER JOIN usuarios u ON u.id = vb.operador_id
            LEFT JOIN colaboradores c ON c.id = vb.colaborador_id
            LEFT JOIN alunos a ON a.id = vb.aluno_id
            WHERE (vb.status IS NULL OR vb.status = 'concluida')
        ";

        $params = [];
        if ($sessaoCaixaId !== null) {
            $sql .= " AND vb.sessao_caixa_id = :sessao_id";
            $params['sessao_id'] = $sessaoCaixaId;
        }

        $limiteSeguro = max(1, min(500, $limite));
        $sql .= "
            ORDER BY vb.id DESC
            LIMIT {$limiteSeguro}
        ";

        return self::fetchAll($sql, $params);
    }

    /**
     * Retorna métricas resumidas de vendas de hoje para exibição na stat-strip do PDV
     * 
     * @param int|null $sessaoCaixaId
     * @return array
     */
    public static function obterMetricasHoje(?int $sessaoCaixaId = null): array
    {
        $sql = "
            SELECT 
                COUNT(vb.id) AS total_vendas,
                COALESCE(SUM(vb.valor_total), 0.00) AS total_faturado,
                COALESCE(SUM(CASE WHEN vb.forma_pagamento = 'dinheiro' THEN vb.valor_total ELSE 0 END), 0.00) AS total_dinheiro,
                COALESCE(SUM(CASE WHEN vb.forma_pagamento = 'pix_balcao' THEN vb.valor_total ELSE 0 END), 0.00) AS total_pix,
                COALESCE(SUM(CASE WHEN vb.forma_pagamento = 'saldo' THEN vb.valor_total ELSE 0 END), 0.00) AS total_saldo,
                COALESCE(SUM(CASE WHEN vb.forma_pagamento = 'desconto_folha' THEN vb.valor_total ELSE 0 END), 0.00) AS total_folha
            FROM vendas_balcao vb
            WHERE DATE(vb.created_at) = CURDATE()
              AND (vb.status IS NULL OR vb.status = 'concluida')
        ";

        $params = [];
        if ($sessaoCaixaId !== null) {
            $sql .= " AND vb.sessao_caixa_id = :sessao_id";
            $params['sessao_id'] = $sessaoCaixaId;
        }

        $row = self::fetchOne($sql, $params);

        return [
            'total_vendas'    => (int)($row['total_vendas'] ?? 0),
            'total_faturado'  => (float)($row['total_faturado'] ?? 0.00),
            'total_dinheiro'  => (float)($row['total_dinheiro'] ?? 0.00),
            'total_pix'       => (float)($row['total_pix'] ?? 0.00),
            'total_saldo'     => (float)($row['total_saldo'] ?? 0.00),
            'total_folha'     => (float)($row['total_folha'] ?? 0.00)
        ];
    }

    /**
     * Lista vendas de balcão elegíveis para estorno conforme filtros informados
     * 
     * @param array $filtros [data_inicio, data_fim, filtrar_por, aluno_id, colaborador_id, status]
     * @return array
     */
    public static function listarParaEstorno(array $filtros = []): array
    {
        $whereClauses = ["(vb.status IS NULL OR vb.status = 'concluida')"];
        $params = [];

        if (!empty($filtros['data_inicio'])) {
            $whereClauses[] = "DATE(vb.created_at) >= :data_inicio";
            $params['data_inicio'] = $filtros['data_inicio'];
        }

        if (!empty($filtros['data_fim'])) {
            $whereClauses[] = "DATE(vb.created_at) <= :data_fim";
            $params['data_fim'] = $filtros['data_fim'];
        }

        $filtrarPor = $filtros['filtrar_por'] ?? '';
        $vendaAvulsa = $filtros['venda_avulsa'] ?? '';

        if ($vendaAvulsa === 'sim') {
            // Venda avulsa de balcão: pessoas de fora da escola, anonimato ou compra de sobra de estoque
            $whereClauses[] = "(vb.aluno_id IS NULL AND vb.colaborador_id IS NULL)";
        } else {
            // Membros cadastrados da comunidade escolar: Alunos ou Colaboradores
            if ($filtrarPor === 'colaborador') {
                if (!empty($filtros['colaborador_id'])) {
                    $whereClauses[] = "vb.colaborador_id = :colaborador_id";
                    $params['colaborador_id'] = (int)$filtros['colaborador_id'];
                } else {
                    $whereClauses[] = "vb.colaborador_id IS NOT NULL";
                }
            } elseif ($filtrarPor === 'aluno') {
                if (!empty($filtros['aluno_id'])) {
                    $whereClauses[] = "vb.aluno_id = :aluno_id";
                    $params['aluno_id'] = (int)$filtros['aluno_id'];
                } else {
                    $whereClauses[] = "vb.aluno_id IS NOT NULL";
                }
            }
        }

        $whereSql = implode(' AND ', $whereClauses);

        $sql = "
            SELECT 
                vb.id,
                vb.created_at,
                DATE(vb.created_at) AS data_venda,
                TIME_FORMAT(vb.created_at, '%H:%i') AS hora_venda,
                vb.valor_total,
                vb.forma_pagamento,
                vb.tipo_venda,
                vb.status,
                'balcao' AS tipo_origem,
                vb.aluno_id,
                a.nome AS aluno_nome,
                a.matricula AS aluno_matricula,
                tur.nome_turma AS aluno_turma,
                vb.colaborador_id,
                c.nome AS colaborador_nome,
                c.cargo AS colaborador_cargo,
                c.matricula_funcional AS colaborador_matricula,
                u.nome AS operador_nome,
                CASE 
                    WHEN c.nome IS NOT NULL THEN c.nome
                    WHEN a.nome IS NOT NULL THEN a.nome
                    ELSE 'Consumidor Geral'
                END AS pessoa_nome,
                CASE 
                    WHEN c.nome IS NOT NULL THEN CONCAT('Colaborador • Matrícula: ', COALESCE(c.matricula_funcional, 'S/M'), ' • ', COALESCE(c.cargo, ''))
                    WHEN a.nome IS NOT NULL THEN CONCAT('Aluno • Matrícula: ', COALESCE(a.matricula, 'S/M'), ' • ', COALESCE(tur.nome_turma, 'Geral'))
                    ELSE 'Venda Avulsa de Balcão'
                END AS pessoa_detalhe,
                (SELECT COUNT(*) FROM itens_venda_balcao ivb WHERE ivb.venda_balcao_id = vb.id) AS total_itens
            FROM vendas_balcao vb
            INNER JOIN usuarios u ON u.id = vb.operador_id
            LEFT JOIN alunos a ON a.id = vb.aluno_id
            LEFT JOIN turmas tur ON tur.id = a.turma_id
            LEFT JOIN colaboradores c ON c.id = vb.colaborador_id
            WHERE {$whereSql}
            ORDER BY vb.created_at DESC, vb.id DESC
        ";

        return self::fetchAll($sql, $params);
    }

    /**
     * Executa o estorno atômico de uma venda de balcão
     * 
     * @param int $vendaId
     * @param int $operadorId
     * @param string $motivo
     * @param string $ipOrigem
     * @return array Dados da venda estornada
     * @throws \DomainException|\InvalidArgumentException|\Throwable
     */
    public static function estornarVenda(
        int $vendaId,
        int $operadorId,
        string $motivo,
        string $ipOrigem = '127.0.0.1',
        bool $produtoConsumido = false
    ): array {
        $motivoLimpo = trim($motivo);
        if (mb_strlen($motivoLimpo) < 5) {
            throw new \InvalidArgumentException('O motivo do estorno deve conter no mínimo 5 caracteres.');
        }

        $pdo = self::getPdo();
        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        try {
            // 1. Busca venda com bloqueio pessimista
            $stmt = $pdo->prepare("
                SELECT vb.*, a.nome AS aluno_nome, c.nome AS colaborador_nome
                FROM vendas_balcao vb
                LEFT JOIN alunos a ON a.id = vb.aluno_id
                LEFT JOIN colaboradores c ON c.id = vb.colaborador_id
                WHERE vb.id = :id
                FOR UPDATE
            ");
            $stmt->execute(['id' => $vendaId]);
            $venda = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$venda) {
                throw new \DomainException("Venda de balcão #{$vendaId} não foi localizada.");
            }

            if (!empty($venda['status']) && $venda['status'] === self::STATUS_ESTORNADA) {
                throw new \DomainException("A venda #{$vendaId} já se encontra estornada.");
            }

            // 2. Atualiza status da venda para estornada
            $stmtUp = $pdo->prepare("
                UPDATE vendas_balcao
                SET status = :status,
                    estornado_em = NOW(),
                    estornado_por = :operador_id,
                    motivo_estorno = :motivo
                WHERE id = :id
            ");
            $stmtUp->execute([
                'status'      => self::STATUS_ESTORNADA,
                'operador_id' => $operadorId,
                'motivo'      => mb_substr($motivoLimpo, 0, 255),
                'id'          => $vendaId
            ]);

            // 3. Reintegração ou Registro de Perda de Estoque
            // Regra de Negócio:
            // - Se for venda de HOJE e o produto NÃO foi consumido (cancelou antes de pegar em mãos): devolve ao estoque físico atual.
            // - Se o produto já foi consumido HOJE ou a venda é de DATA ANTERIOR: NÃO devolve ao estoque físico e registra como perda de estoque.
            $itens = ItemVendaBalcao::listarPorVenda($vendaId);
            $dataVenda = !empty($venda['created_at']) ? date('Y-m-d', strtotime($venda['created_at'])) : date('Y-m-d');
            $ehVendaHoje = ($dataVenda === date('Y-m-d'));

            if ($ehVendaHoje && !$produtoConsumido) {
                $stmtLockProd = $pdo->prepare("SELECT id FROM produtos WHERE id = :produto_id FOR UPDATE");
                $stmtEstoque = $pdo->prepare("
                    UPDATE produtos
                    SET estoque_atual = estoque_atual + :qtd,
                        updated_at = NOW()
                    WHERE id = :produto_id
                ");

                $stmtMovEstoque = $pdo->prepare("
                    INSERT INTO estoque_movimentacoes (
                        produto_id, tipo_movimentacao, quantidade, motivo_perda,
                        nota_fiscal_id, operador_id, justificativa, created_at
                    ) VALUES (
                        :produto_id, 'entrada_estorno', :quantidade, NULL,
                        NULL, :operador_id, :justificativa, NOW()
                    )
                ");

                foreach ($itens as $item) {
                    $prodId = (int)$item['produto_id'];
                    $qtd = (int)$item['quantidade'];

                    $stmtLockProd->execute(['produto_id' => $prodId]);

                    // Devolve ao saldo físico do dia
                    $stmtEstoque->execute([
                        'qtd'        => $qtd,
                        'produto_id' => $prodId
                    ]);

                    // Registra movimentação de devolução por estorno do mesmo dia
                    $stmtMovEstoque->execute([
                        'produto_id'    => $prodId,
                        'quantidade'    => $qtd,
                        'operador_id'   => $operadorId,
                        'justificativa' => "Reintegração por estorno da Venda de Balcão #{$vendaId} (venda de hoje não consumida): {$motivoLimpo}"
                    ]);
                }
            } else {
                // Passou do dia da venda OU produto já consumido hoje: não adiciona ao estoque físico atual.
                // Para não duplicar saídas nos relatórios, reclassifica a saida_venda_avulsa original para saida_perda quando existir.
                $stmtBuscaSaidaOrigem = $pdo->prepare("
                    SELECT id, quantidade
                    FROM estoque_movimentacoes
                    WHERE produto_id = :produto_id
                      AND tipo_movimentacao = 'saida_venda_avulsa'
                      AND justificativa = :just_origem
                    ORDER BY id DESC
                    LIMIT 1
                    FOR UPDATE
                ");

                $stmtReclassificarSaida = $pdo->prepare("
                    UPDATE estoque_movimentacoes
                    SET tipo_movimentacao = 'saida_perda',
                        motivo_perda = 'sobra_producao',
                        operador_id = :operador_id,
                        justificativa = :justificativa
                    WHERE id = :mov_id
                ");

                $stmtPerdaEstoque = $pdo->prepare("
                    INSERT INTO estoque_movimentacoes (
                        produto_id, tipo_movimentacao, quantidade, motivo_perda,
                        nota_fiscal_id, operador_id, justificativa, created_at
                    ) VALUES (
                        :produto_id, 'saida_perda', :quantidade, 'sobra_producao',
                        NULL, :operador_id, :justificativa, NOW()
                    )
                ");

                $dataVendaFmt = date('d/m/Y', strtotime($venda['created_at']));
                $motivoPerdaTexto = ($ehVendaHoje && $produtoConsumido) 
                    ? "produto consumido hoje antes do estorno" 
                    : "item não reintegrado fisicamente por decurso de prazo/consumo";

                foreach ($itens as $item) {
                    $prodId = (int)$item['produto_id'];
                    $qtd = (int)$item['quantidade'];
                    $justificativaPerda = "Perda por estorno da Venda #{$vendaId} ({$dataVendaFmt}): {$motivoPerdaTexto}. Motivo: {$motivoLimpo}";

                    $stmtBuscaSaidaOrigem->execute([
                        'produto_id'  => $prodId,
                        'just_origem' => "Venda no PDV de Balcão #{$vendaId}"
                    ]);
                    $movOrigem = $stmtBuscaSaidaOrigem->fetch(\PDO::FETCH_ASSOC);

                    if ($movOrigem && (int)$movOrigem['quantidade'] === $qtd) {
                        $stmtReclassificarSaida->execute([
                            'operador_id'   => $operadorId,
                            'justificativa' => $justificativaPerda,
                            'mov_id'        => (int)$movOrigem['id']
                        ]);
                    } else {
                        $stmtPerdaEstoque->execute([
                            'produto_id'    => $prodId,
                            'quantidade'    => $qtd,
                            'operador_id'   => $operadorId,
                            'justificativa' => $justificativaPerda
                        ]);
                    }
                }
            }

            // 4. Ajuste contábil da sessão de caixa (se a sessão ainda estiver aberta)
            $sessaoId = (int)$venda['sessao_caixa_id'];
            $valorTotal = (float)$venda['valor_total'];

            if ($venda['forma_pagamento'] === self::FORMA_DINHEIRO) {
                $stmtCaixa = $pdo->prepare("
                    UPDATE sessoes_caixa
                    SET total_dinheiro_avulso = GREATEST(0.00, total_dinheiro_avulso - :valor)
                    WHERE id = :id AND status = 'aberto'
                ");
                $stmtCaixa->execute(['valor' => $valorTotal, 'id' => $sessaoId]);
            } elseif ($venda['forma_pagamento'] === self::FORMA_PIX_BALCAO) {
                $stmtCaixa = $pdo->prepare("
                    UPDATE sessoes_caixa
                    SET total_pix_balcao = GREATEST(0.00, total_pix_balcao - :valor)
                    WHERE id = :id AND status = 'aberto'
                ");
                $stmtCaixa->execute(['valor' => $valorTotal, 'id' => $sessaoId]);
            }

            // 5. Se a venda foi paga com saldo, credita de volta na carteira familiar
            if ($venda['forma_pagamento'] === self::FORMA_SALDO && !empty($venda['aluno_id'])) {
                $alunoEstorno = Aluno::buscarPorId((int)$venda['aluno_id']);
                if ($alunoEstorno && !empty($alunoEstorno['responsavel_id'])) {
                    TransacaoCarteira::creditar(
                        (int)$alunoEstorno['responsavel_id'],
                        $valorTotal,
                        TransacaoCarteira::TIPO_ESTORNO_BALCAO,
                        "Estorno da Compra no Balcão #{$vendaId} - Aluno: {$alunoEstorno['nome']}. Motivo: {$motivoLimpo}",
                        "EST-PDV-{$vendaId}",
                        (int)$venda['aluno_id'],
                        $operadorId
                    );
                }
            }

            // 6. Trilha obrigatória de auditoria (logs_auditoria)
            $identificacaoPessoa = $venda['colaborador_nome'] 
                ? "Colaborador: {$venda['colaborador_nome']}" 
                : ($venda['aluno_nome'] ? "Aluno: {$venda['aluno_nome']}" : "Consumidor Avulso");

            $complementoEstoque = ($ehVendaHoje && !$produtoConsumido)
                ? "Estoque físico reintegrado."
                : ($ehVendaHoje && $produtoConsumido 
                    ? "Produto consumido hoje: estoque físico não alterado (registrado como perda de estoque)." 
                    : "Estorno retroativo: estoque físico não alterado (registrado como perda de estoque).");

            Auditoria::registrar(
                $operadorId,
                Auditoria::ACAO_ESTORNO_BALCAO,
                'vendas_balcao',
                $vendaId,
                sprintf(
                    "Estorno de venda balcão #%d (%s, Valor: R$ %s, Pagto: %s). %s Motivo: %s",
                    $vendaId,
                    $identificacaoPessoa,
                    number_format($valorTotal, 2, ',', '.'),
                    $venda['forma_pagamento'],
                    $complementoEstoque,
                    $motivoLimpo
                ),
                $ipOrigem
            );

            if ($iniciouTransacao) {
                $pdo->commit();
            }

            return self::buscarPorId($vendaId);
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

