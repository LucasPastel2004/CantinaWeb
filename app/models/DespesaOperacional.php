<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Model: DespesaOperacional
 * 
 * Gestão de despesas operacionais da cantina escolar (pagamento a fornecedores, repasse escola,
 * embalagens, compra mercado e bebidas) com rastreabilidade, competência contábil mensal, soft delete e auditoria.
 * 
 * Fase 24 — Módulo Financeiro de Despesas, DRE Gerencial Completo e Painel de Gráficos Interativos
 * Conforme docs/FSD.md, docs/DESIGN.md e Planilha_DRE_Modelo_Aethos_Sistemas.pdf
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Model;

class DespesaOperacional extends Model
{
    protected string $table = 'despesas_operacionais';

    public const CATEGORIA_PAGAMENTO_FORNECEDORES = 'pagamento_fornecedores';
    public const CATEGORIA_REPASSE_ESCOLA         = 'repasse_escola';
    public const CATEGORIA_EMBALAGENS             = 'embalagens';
    public const CATEGORIA_COMPRA_MERCADO         = 'compra_mercado';
    public const CATEGORIA_BEBIDAS                = 'bebidas';

    public const STATUS_PENDENTE  = 'pendente';
    public const STATUS_PAGO      = 'pago';
    public const STATUS_CANCELADO = 'cancelado';

    /**
     * Retorna o mapa de categorias operacionais reais da cantina.
     */
    public static function getCategorias(): array
    {
        return [
            self::CATEGORIA_PAGAMENTO_FORNECEDORES => 'Pagamento Fornecedores',
            self::CATEGORIA_REPASSE_ESCOLA         => 'Repasse Escola',
            self::CATEGORIA_EMBALAGENS             => 'Embalagens',
            self::CATEGORIA_COMPRA_MERCADO         => 'Compra Mercado',
            self::CATEGORIA_BEBIDAS                => 'Bebidas',
        ];
    }

    /**
     * Retorna o nome oficial de exibição de uma categoria.
     */
    public static function getNomeCategoria(string $categoria): string
    {
        $map = self::getCategorias();

        return $map[$categoria] ?? ucfirst(str_replace('_', ' ', $categoria));
    }

    /**
     * Retorna o mapa oficial de meses do ano (01 a 12).
     */
    public static function getMeses(): array
    {
        return [
            '01' => 'Janeiro',
            '02' => 'Fevereiro',
            '03' => 'Março',
            '04' => 'Abril',
            '05' => 'Maio',
            '06' => 'Junho',
            '07' => 'Julho',
            '08' => 'Agosto',
            '09' => 'Setembro',
            '10' => 'Outubro',
            '11' => 'Novembro',
            '12' => 'Dezembro',
        ];
    }

    /**
     * Retorna o mapa de status de pagamento.
     */
    public static function getStatusList(): array
    {
        return [
            self::STATUS_PENDENTE  => 'Pendente',
            self::STATUS_PAGO      => 'Pago',
            self::STATUS_CANCELADO => 'Cancelado',
        ];
    }

    /**
     * Cria um novo lançamento de despesa operacional com validações.
     */
    public function criar(array $dados, ?int $usuarioId = null): int
    {
        $this->validarDados($dados);
        $usuarioId = self::validarUsuarioId($usuarioId, false);

        $pdo = self::getConnection();
        $sql = "INSERT INTO `despesas_operacionais` (
            `categoria`, `subcategoria`, `descricao`, `valor`, `competencia_mes_ano`,
            `data_vencimento`, `data_pagamento`, `status`, `forma_pagamento`,
            `documento_referencia`, `observacoes`, `created_by`
        ) VALUES (
            :categoria, :subcategoria, :descricao, :valor, :competencia,
            :data_vencimento, :data_pagamento, :status, :forma_pagamento,
            :documento_referencia, :observacoes, :created_by
        )";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':categoria'            => $dados['categoria'],
            ':subcategoria'         => !empty($dados['subcategoria']) ? trim($dados['subcategoria']) : null,
            ':descricao'            => trim($dados['descricao']),
            ':valor'                => (float)$dados['valor'],
            ':competencia'          => $dados['competencia_mes_ano'],
            ':data_vencimento'      => $dados['data_vencimento'],
            ':data_pagamento'       => !empty($dados['data_pagamento']) ? $dados['data_pagamento'] : null,
            ':status'               => $dados['status'] ?? self::STATUS_PENDENTE,
            ':forma_pagamento'      => !empty($dados['forma_pagamento']) ? trim($dados['forma_pagamento']) : null,
            ':documento_referencia' => !empty($dados['documento_referencia']) ? trim($dados['documento_referencia']) : null,
            ':observacoes'          => !empty($dados['observacoes']) ? trim($dados['observacoes']) : null,
            ':created_by'           => $usuarioId,
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Atualiza uma despesa operacional existente.
     */
    public function atualizar(int $id, array $dados, ?int $usuarioId = null): bool
    {
        $existente = $this->buscarPorId($id);
        if ($existente && !empty($existente['fornecedor_recibo_id'])) {
            throw new \DomainException('Esta despesa foi lançada automaticamente por um Recibo de Fornecedor e é somente leitura. Para cancelar, estorne o recibo em Estoque → Fornecedores.');
        }

        $this->validarDados($dados, true);
        $usuarioId = self::validarUsuarioId($usuarioId, false);

        $pdo = self::getConnection();
        $sql = "UPDATE `despesas_operacionais` SET
            `categoria`            = :categoria,
            `subcategoria`         = :subcategoria,
            `descricao`            = :descricao,
            `valor`                = :valor,
            `competencia_mes_ano`  = :competencia,
            `data_vencimento`      = :data_vencimento,
            `data_pagamento`       = :data_pagamento,
            `status`               = :status,
            `forma_pagamento`      = :forma_pagamento,
            `documento_referencia` = :documento_referencia,
            `observacoes`          = :observacoes,
            `updated_by`           = :updated_by
        WHERE `id` = :id AND `deleted_at` IS NULL";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':id'                   => $id,
            ':categoria'            => $dados['categoria'],
            ':subcategoria'         => !empty($dados['subcategoria']) ? trim($dados['subcategoria']) : null,
            ':descricao'            => trim($dados['descricao']),
            ':valor'                => (float)$dados['valor'],
            ':competencia'          => $dados['competencia_mes_ano'],
            ':data_vencimento'      => $dados['data_vencimento'],
            ':data_pagamento'       => !empty($dados['data_pagamento']) ? $dados['data_pagamento'] : null,
            ':status'               => $dados['status'] ?? self::STATUS_PENDENTE,
            ':forma_pagamento'      => !empty($dados['forma_pagamento']) ? trim($dados['forma_pagamento']) : null,
            ':documento_referencia' => !empty($dados['documento_referencia']) ? trim($dados['documento_referencia']) : null,
            ':observacoes'          => !empty($dados['observacoes']) ? trim($dados['observacoes']) : null,
            ':updated_by'           => $usuarioId,
        ]);
    }

    /**
     * Realiza soft delete de uma despesa.
     */
    public function excluir(int $id, ?int $usuarioId = null): bool
    {
        $existente = $this->buscarPorId($id);
        if ($existente && !empty($existente['fornecedor_recibo_id'])) {
            throw new \DomainException('Esta despesa foi lançada automaticamente por um Recibo de Fornecedor e é somente leitura. Para cancelar, estorne o recibo em Estoque → Fornecedores.');
        }

        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("UPDATE `despesas_operacionais` SET `deleted_at` = NOW(), `updated_by` = :uid WHERE `id` = :id AND `deleted_at` IS NULL");
        return $stmt->execute([
            ':id'  => $id,
            ':uid' => $usuarioId,
        ]);
    }

    /**
     * Busca uma despesa específica por ID.
     */
    public function buscarPorId(int $id): ?array
    {
        $pdo = self::getConnection();
        $sql = "SELECT d.*, u.nome AS criado_por_nome
                FROM `despesas_operacionais` d
                LEFT JOIN `usuarios` u ON d.created_by = u.id
                WHERE d.id = :id AND d.deleted_at IS NULL";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Marca uma despesa como paga diretamente.
     */
    public function marcarComoPaga(int $id, ?string $dataPagamento = null, ?string $formaPagamento = null, ?int $usuarioId = null): bool
    {
        $existente = $this->buscarPorId($id);
        if ($existente && !empty($existente['fornecedor_recibo_id'])) {
            throw new \DomainException('Esta despesa foi lançada automaticamente por um Recibo de Fornecedor e já consta como quitada em modo somente leitura.');
        }

        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $pdo = self::getConnection();
        $dataPagamento = $dataPagamento ?: date('Y-m-d');
        
        $sql = "UPDATE `despesas_operacionais` SET
            `status` = :status,
            `data_pagamento` = :data_pagamento,
            `forma_pagamento` = COALESCE(:forma_pagamento, `forma_pagamento`),
            `updated_by` = :updated_by
        WHERE `id` = :id AND `deleted_at` IS NULL";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':id'              => $id,
            ':status'          => self::STATUS_PAGO,
            ':data_pagamento'  => $dataPagamento,
            ':forma_pagamento' => $formaPagamento,
            ':updated_by'      => $usuarioId,
        ]);
    }

    /**
     * Cria (de forma idempotente) a despesa operacional vinculada a um recibo de fornecedor.
     * Participa da conexão/transação ativa no PDO.
     */
    public function criarDeReciboFornecedor(array $recibo, ?int $usuarioId = null): int
    {
        $reciboId = (int)($recibo['id'] ?? 0);
        if ($reciboId <= 0) {
            throw new \InvalidArgumentException('Identificador do recibo de fornecedor inválido para lançamento de despesa.');
        }

        $pdo = self::getConnection();
        $stmtExist = $pdo->prepare("SELECT `id` FROM `despesas_operacionais` WHERE `fornecedor_recibo_id` = :rid AND `deleted_at` IS NULL LIMIT 1");
        $stmtExist->execute([':rid' => $reciboId]);
        $existenteId = $stmtExist->fetchColumn();
        if ($existenteId) {
            return (int)$existenteId;
        }

        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $numeroRecibo = trim((string)($recibo['numero_recibo'] ?? ''));
        $fornecedorNome = trim((string)($recibo['fornecedor_nome'] ?? ''));
        $subcategoria = $fornecedorNome !== '' ? mb_substr($fornecedorNome, 0, 60) : null;

        $descOriginal = trim((string)($recibo['descricao'] ?? ''));
        $observacoesPartes = [];
        if (mb_strlen($descOriginal) > 150) {
            $descricao = mb_substr($descOriginal, 0, 147) . '...';
            $observacoesPartes[] = 'Descrição completa: ' . $descOriginal;
        } elseif (mb_strlen($descOriginal) < 3) {
            $descricao = $numeroRecibo !== '' ? "Recibo {$numeroRecibo}" : 'Pagamento a Fornecedor';
        } else {
            $descricao = $descOriginal;
        }

        $obsOriginal = trim((string)($recibo['observacoes'] ?? ''));
        if ($obsOriginal !== '') {
            $observacoesPartes[] = $obsOriginal;
        }
        $observacoes = !empty($observacoesPartes) ? implode("\n", $observacoesPartes) : null;

        $dataPagamento = trim((string)($recibo['data_pagamento'] ?? date('Y-m-d')));
        $competencia = preg_match('/^\d{4}-\d{2}/', $dataPagamento)
            ? substr($dataPagamento, 0, 7)
            : date('Y-m');
        $formaPagamento = strtolower(trim((string)($recibo['forma_pagamento'] ?? 'pix'))) === 'dinheiro'
            ? 'Dinheiro'
            : 'Pix';

        $sql = "INSERT INTO `despesas_operacionais` (
            `categoria`, `subcategoria`, `descricao`, `valor`, `competencia_mes_ano`,
            `data_vencimento`, `data_pagamento`, `status`, `forma_pagamento`,
            `documento_referencia`, `fornecedor_recibo_id`, `observacoes`, `created_by`
        ) VALUES (
            :categoria, :subcategoria, :descricao, :valor, :competencia,
            :data_vencimento, :data_pagamento, :status, :forma_pagamento,
            :documento_referencia, :fornecedor_recibo_id, :observacoes, :created_by
        )";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':categoria'            => self::CATEGORIA_PAGAMENTO_FORNECEDORES,
            ':subcategoria'         => $subcategoria,
            ':descricao'            => $descricao,
            ':valor'                => (float)($recibo['valor'] ?? 0),
            ':competencia'          => $competencia,
            ':data_vencimento'      => $dataPagamento,
            ':data_pagamento'       => $dataPagamento,
            ':status'               => self::STATUS_PAGO,
            ':forma_pagamento'      => $formaPagamento,
            ':documento_referencia' => $numeroRecibo !== '' ? mb_substr($numeroRecibo, 0, 100) : null,
            ':fornecedor_recibo_id' => $reciboId,
            ':observacoes'          => $observacoes,
            ':created_by'           => $usuarioId,
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Realiza soft delete da despesa vinculada quando o recibo de fornecedor é cancelado/estornado.
     */
    public function excluirPorReciboFornecedor(int $reciboId, ?int $usuarioId = null): bool
    {
        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $pdo = self::getConnection();
        $stmt = $pdo->prepare("
            UPDATE `despesas_operacionais`
            SET `deleted_at` = NOW(),
                `updated_by` = :uid
            WHERE `fornecedor_recibo_id` = :rid
              AND `deleted_at` IS NULL
        ");
        $stmt->execute([
            ':uid' => $usuarioId,
            ':rid' => $reciboId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Monta a cláusula WHERE e os parâmetros de filtro para listagem e contagem.
     *
     * @return array{0: string, 1: array}
     */
    private function montarClausulaFiltros(array $filtros, string $alias = ''): array
    {
        $prefix = $alias !== '' ? $alias . '.' : '';
        $where = ["{$prefix}deleted_at IS NULL"];
        $params = [];

        $competencia = trim((string)($filtros['competencia'] ?? ''));
        $ano = trim((string)($filtros['ano'] ?? ''));
        $mes = trim((string)($filtros['mes'] ?? ''));

        if ($competencia !== '' && $competencia !== 'todas') {
            $where[] = "{$prefix}competencia_mes_ano = :competencia";
            $params[':competencia'] = $competencia;
        } elseif ($ano !== '' && $mes !== '') {
            $where[] = "{$prefix}competencia_mes_ano = :competencia_ano_mes";
            $params[':competencia_ano_mes'] = "{$ano}-{$mes}";
        } else {
            if ($ano !== '') {
                $where[] = "{$prefix}competencia_mes_ano LIKE :ano";
                $params[':ano'] = $ano . '-%';
            }
            if ($mes !== '') {
                $where[] = "{$prefix}competencia_mes_ano LIKE :mes";
                $params[':mes'] = '%-' . $mes;
            }
        }

        if (!empty($filtros['categoria'])) {
            $where[] = "{$prefix}categoria = :categoria";
            $params[':categoria'] = $filtros['categoria'];
        }

        if (!empty($filtros['status'])) {
            $where[] = "{$prefix}status = :status";
            $params[':status'] = $filtros['status'];
        }

        if (!empty($filtros['busca'])) {
            $where[] = "({$prefix}descricao LIKE :busca_desc OR {$prefix}documento_referencia LIKE :busca_doc OR {$prefix}subcategoria LIKE :busca_sub)";
            $buscaTerm = '%' . trim($filtros['busca']) . '%';
            $params[':busca_desc'] = $buscaTerm;
            $params[':busca_doc']  = $buscaTerm;
            $params[':busca_sub']  = $buscaTerm;
        }

        return [implode(' AND ', $where), $params];
    }

    /**
     * Lista despesas operacionais com paginação e filtros.
     */
    public function listar(array $filtros = [], int $limite = 50, int $offset = 0): array
    {
        $pdo = self::getConnection();
        [$whereSql, $params] = $this->montarClausulaFiltros($filtros, 'd');

        $limiteSeguro = max(1, min(1000, $limite));
        $offsetSeguro = max(0, $offset);
        $sql = "SELECT d.*, u.nome AS criado_por_nome
                FROM `despesas_operacionais` d
                LEFT JOIN `usuarios` u ON d.created_by = u.id
                WHERE {$whereSql}
                ORDER BY d.competencia_mes_ano DESC, d.data_vencimento ASC, d.id DESC
                LIMIT {$limiteSeguro} OFFSET {$offsetSeguro}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Conta o total de registros para paginação.
     */
    public function contar(array $filtros = []): int
    {
        $pdo = self::getConnection();
        [$whereSql, $params] = $this->montarClausulaFiltros($filtros);

        $sql = "SELECT COUNT(*) FROM `despesas_operacionais` WHERE {$whereSql}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Obtém resumo financeiro consolidado filtrando por ano e/ou mês (ou geral quando ambos vazios).
     */
    public function obterResumoPeriodo(?string $ano = null, ?string $mes = null): array
    {
        $pdo = self::getConnection();
        $anoLimpo = trim((string)$ano);
        $mesLimpo = trim((string)$mes);

        $where = ["`deleted_at` IS NULL"];
        $whereCat = ["`status` != 'cancelado'", "`deleted_at` IS NULL"];
        $params = [];

        if ($anoLimpo !== '' && $mesLimpo !== '') {
            $where[] = "`competencia_mes_ano` = :comp";
            $whereCat[] = "`competencia_mes_ano` = :comp";
            $params[':comp'] = "{$anoLimpo}-{$mesLimpo}";
        } elseif ($anoLimpo !== '') {
            $where[] = "`competencia_mes_ano` LIKE :ano";
            $whereCat[] = "`competencia_mes_ano` LIKE :ano";
            $params[':ano'] = $anoLimpo . '-%';
        } elseif ($mesLimpo !== '') {
            $where[] = "`competencia_mes_ano` LIKE :mes";
            $whereCat[] = "`competencia_mes_ano` LIKE :mes";
            $params[':mes'] = '%-' . $mesLimpo;
        }

        $sql = "SELECT 
                    COUNT(*) as total_lancamentos,
                    COALESCE(SUM(valor), 0.00) as total_geral,
                    COALESCE(SUM(CASE WHEN status = 'pago' THEN valor ELSE 0 END), 0.00) as total_pago,
                    COALESCE(SUM(CASE WHEN status = 'pendente' THEN valor ELSE 0 END), 0.00) as total_pendente,
                    COALESCE(SUM(CASE WHEN status = 'cancelado' THEN valor ELSE 0 END), 0.00) as total_cancelado
                FROM `despesas_operacionais`
                WHERE " . implode(' AND ', $where);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resumo = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        $sqlCat = "SELECT `categoria`, COALESCE(SUM(valor), 0.00) as total
                   FROM `despesas_operacionais`
                   WHERE " . implode(' AND ', $whereCat) . "
                   GROUP BY `categoria`";
        $stmtCat = $pdo->prepare($sqlCat);
        $stmtCat->execute($params);
        $categorias = $stmtCat->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [];

        $resumo['categorias'] = $categorias;
        return $resumo;
    }

    /**
     * Obtém resumo financeiro consolidado de uma competência (ou geral se 'todas').
     */
    public function obterResumoCompetencia(string $competencia = 'todas'): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $competencia, $m)) {
            return $this->obterResumoPeriodo($m[1], $m[2]);
        }

        return $this->obterResumoPeriodo(null, null);
    }

    /**
     * Obtém os anos distintos existentes nas despesas ordenados decrescente, garantindo o ano atual.
     */
    public function obterAnosDisponiveis(): array
    {
        $pdo = self::getConnection();
        $sql = "SELECT DISTINCT LEFT(`competencia_mes_ano`, 4) AS ano
                FROM `despesas_operacionais`
                WHERE `deleted_at` IS NULL
                  AND `competencia_mes_ano` REGEXP '^[0-9]{4}-[0-9]{2}$'
                ORDER BY ano DESC";
        $lista = $pdo->query($sql)->fetchAll(\PDO::FETCH_COLUMN) ?: [];
        $lista = array_map('strval', $lista);

        $anoAtual = date('Y');
        if (!in_array($anoAtual, $lista, true)) {
            $lista[] = $anoAtual;
        }

        rsort($lista, SORT_STRING);
        return array_values(array_unique($lista));
    }

    /**
     * Obtém as competências existentes no banco ordenadas decrescente.
     */
    public function obterCompetenciasDisponiveis(): array
    {
        $pdo = self::getConnection();
        $sql = "SELECT DISTINCT `competencia_mes_ano` 
                FROM `despesas_operacionais` 
                WHERE `deleted_at` IS NULL 
                ORDER BY `competencia_mes_ano` DESC";
        $stmt = $pdo->query($sql);
        $lista = $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];

        $mesAtual = date('Y-m');
        if (!in_array($mesAtual, $lista, true)) {
            array_unshift($lista, $mesAtual);
        }

        return $lista;
    }

    /**
     * Valida os campos obrigatórios e formato da despesa.
     */
    private function validarDados(array $dados, bool $isEdicao = false): void
    {
        if (empty($dados['descricao']) || mb_strlen(trim($dados['descricao'])) < 3) {
            throw new \InvalidArgumentException("A descrição da despesa deve conter ao menos 3 caracteres.");
        }

        if (!isset($dados['valor']) || !is_numeric($dados['valor']) || (float)$dados['valor'] <= 0) {
            throw new \InvalidArgumentException("O valor da despesa deve ser um número positivo maior que zero.");
        }

        $categoriasValidas = array_keys(self::getCategorias());
        if (empty($dados['categoria']) || !in_array($dados['categoria'], $categoriasValidas, true)) {
            throw new \InvalidArgumentException("A categoria informada é inválida.");
        }

        if (empty($dados['competencia_mes_ano']) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $dados['competencia_mes_ano'])) {
            throw new \InvalidArgumentException("A competência deve estar no formato AAAA-MM (ex: " . date('Y-m') . ").");
        }

        if (empty($dados['data_vencimento']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dados['data_vencimento'])) {
            throw new \InvalidArgumentException("A data de vencimento informada é inválida.");
        }

        if (!empty($dados['data_pagamento']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dados['data_pagamento'])) {
            throw new \InvalidArgumentException("A data de pagamento informada é inválida.");
        }

        if (!empty($dados['status'])) {
            $statusValidos = array_keys(self::getStatusList());
            if (!in_array($dados['status'], $statusValidos, true)) {
                throw new \InvalidArgumentException("O status informado é inválido.");
            }
        }
    }
}
