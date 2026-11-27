<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Modelo de Produtos e Alimentos do Cardápio
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Model;

class Produto extends Model
{
    protected string $table = 'produtos';
    protected string $primaryKey = 'id';
    protected bool $timestamps = true;
    protected bool $softDelete = true;

    /**
     * Retorna todos os produtos ativos (não excluídos), com suporte a filtros e dados da categoria
     * 
     * @param array $filtros Filtros opcionais (categoria_id, tipo, turno, status_pausa, busca)
     * @param int|null $limit
     * @param int|null $offset
     * @return array
     */
    public static function listarTodos(array $filtros = [], ?int $limit = null, ?int $offset = null): array
    {
        $sql = "SELECT p.*, 
                       c.nome AS categoria_nome,
                       GROUP_CONCAT(r.nome ORDER BY r.id SEPARATOR ', ') AS alergenos_nomes,
                       GROUP_CONCAT(r.id ORDER BY r.id SEPARATOR ',') AS alergenos_ids
                FROM produtos p
                LEFT JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN produto_alergenos pa ON pa.produto_id = p.id
                LEFT JOIN restricoes_alimentares r ON r.id = pa.restricao_id
                WHERE p.deleted_at IS NULL";

        $params = [];

        if (!empty($filtros['categoria_id'])) {
            $sql .= " AND p.categoria_id = :categoria_id";
            $params['categoria_id'] = (int)$filtros['categoria_id'];
        }

        if (!empty($filtros['tipo'])) {
            $sql .= " AND p.tipo = :tipo";
            $params['tipo'] = $filtros['tipo'];
        }

        if (!empty($filtros['turno']) && $filtros['turno'] !== 'todos') {
            $sql .= " AND (p.turno_disponibilidade = :turno OR p.turno_disponibilidade = 'ambos')";
            $params['turno'] = $filtros['turno'];
        }

        if (!empty($filtros['status_pausa'])) {
            $sql .= " AND p.status_pausa = :status_pausa";
            $params['status_pausa'] = $filtros['status_pausa'];
        }

        if (!empty($filtros['busca'])) {
            $termoBusca = '%' . trim($filtros['busca']) . '%';
            $sql .= " AND (p.codigo_interno LIKE :busca_cod OR p.descricao LIKE :busca_desc)";
            $params['busca_cod'] = $termoBusca;
            $params['busca_desc'] = $termoBusca;
        }

        $sql .= " GROUP BY p.id, c.nome, c.ordem_exibicao ORDER BY c.ordem_exibicao ASC, p.descricao ASC";

        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
            if ($offset !== null && $offset >= 0) {
                $sql .= " OFFSET " . (int)$offset;
            }
        }

        $produtos = self::fetchAll($sql, $params);
        if (empty($produtos)) {
            return [];
        }

        $mapaFornecedores = self::carregarFornecedoresPorProdutos(array_column($produtos, 'id'));
        foreach ($produtos as &$prod) {
            $pid = (int)$prod['id'];
            $forns = $mapaFornecedores[$pid] ?? [];
            $prod['fornecedores_ids'] = implode(',', array_map(fn($f) => (int)$f['id'], $forns));
            $prod['fornecedores_nomes'] = implode(', ', array_map(fn($f) => (string)$f['nome_fantasia'], $forns));
        }
        unset($prod);

        return $produtos;
    }

    /**
     * Retorna o total de produtos cadastrados considerando os filtros aplicados
     */
    public static function contarTodos(array $filtros = []): int
    {
        $sql = "SELECT COUNT(*) AS total
                FROM produtos p
                WHERE p.deleted_at IS NULL";

        $params = [];

        if (!empty($filtros['categoria_id'])) {
            $sql .= " AND p.categoria_id = :categoria_id";
            $params['categoria_id'] = (int)$filtros['categoria_id'];
        }

        if (!empty($filtros['tipo'])) {
            $sql .= " AND p.tipo = :tipo";
            $params['tipo'] = $filtros['tipo'];
        }

        if (!empty($filtros['turno']) && $filtros['turno'] !== 'todos') {
            $sql .= " AND (p.turno_disponibilidade = :turno OR p.turno_disponibilidade = 'ambos')";
            $params['turno'] = $filtros['turno'];
        }

        if (!empty($filtros['status_pausa'])) {
            $sql .= " AND p.status_pausa = :status_pausa";
            $params['status_pausa'] = $filtros['status_pausa'];
        }

        if (!empty($filtros['busca'])) {
            $termoBusca = '%' . trim($filtros['busca']) . '%';
            $sql .= " AND (p.codigo_interno LIKE :busca_cod OR p.descricao LIKE :busca_desc)";
            $params['busca_cod'] = $termoBusca;
            $params['busca_desc'] = $termoBusca;
        }

        $res = self::fetchOne($sql, $params);
        return (int)($res['total'] ?? 0);
    }

    /**
     * Busca um produto por ID incluindo a lista de IDs de alérgenos associados
     */
    public static function buscarPorId(int $id): ?array
    {
        $sql = "SELECT p.*, c.nome AS categoria_nome
                FROM produtos p
                LEFT JOIN categorias c ON c.id = p.categoria_id
                WHERE p.id = :id AND p.deleted_at IS NULL
                LIMIT 1";

        $produto = self::fetchOne($sql, ['id' => $id]);

        if (!$produto) {
            return null;
        }

        $produto['alergenos_ids'] = self::getAlergenosIds($id);
        $produto['fornecedores_ids'] = self::getFornecedoresIds($id);

        return $produto;
    }

    /**
     * Busca produto por código interno
     */
    public static function buscarPorCodigo(string $codigo, ?int $ignorarId = null): ?array
    {
        $sql = "SELECT * FROM produtos WHERE codigo_interno = :codigo AND deleted_at IS NULL";
        $params = ['codigo' => trim($codigo)];

        if ($ignorarId !== null) {
            $sql .= " AND id != :ignorar_id";
            $params['ignorar_id'] = $ignorarId;
        }

        $sql .= " LIMIT 1";

        return self::fetchOne($sql, $params);
    }

    /**
     * Retorna array com os IDs das restrições/alérgenos vinculados ao produto
     */
    public static function getAlergenosIds(int $produtoId): array
    {
        $sql = "SELECT restricao_id FROM produto_alergenos WHERE produto_id = :produto_id";
        $stmt = self::query($sql, ['produto_id' => $produtoId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Retorna array com os IDs dos fornecedores vinculados ao produto
     *
     * @return int[]
     */
    public static function getFornecedoresIds(int $produtoId): array
    {
        if ($produtoId <= 0) {
            return [];
        }

        try {
            $sql = "SELECT fp.fornecedor_id
                    FROM fornecedor_produtos fp
                    INNER JOIN fornecedores f ON f.id = fp.fornecedor_id AND f.deleted_at IS NULL
                    WHERE fp.produto_id = :produto_id
                    ORDER BY f.nome_fantasia ASC";
            $stmt = self::query($sql, ['produto_id' => $produtoId]);
            return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Carrega em lote os fornecedores vinculados a uma lista de produtos (evita queries N+1)
     */
    private static function carregarFornecedoresPorProdutos(array $produtoIds): array
    {
        $produtoIds = array_values(array_unique(array_filter(array_map('intval', $produtoIds))));
        if (empty($produtoIds)) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($produtoIds), '?'));
            $sql = "SELECT fp.produto_id, f.id, f.nome_fantasia
                    FROM fornecedor_produtos fp
                    INNER JOIN fornecedores f ON f.id = fp.fornecedor_id AND f.deleted_at IS NULL
                    WHERE fp.produto_id IN ({$placeholders})
                    ORDER BY f.nome_fantasia ASC";

            $stmt = self::getConnection()->prepare($sql);
            $stmt->execute($produtoIds);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $mapa = [];
            foreach ($rows as $row) {
                $pid = (int)$row['produto_id'];
                $mapa[$pid][] = [
                    'id'            => (int)$row['id'],
                    'nome_fantasia' => (string)$row['nome_fantasia']
                ];
            }

            return $mapa;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Sincroniza os fornecedores vinculados ao produto
     */
    public static function sincronizarFornecedores(int $produtoId, array $fornecedoresIds): void
    {
        if ($produtoId <= 0) {
            return;
        }

        self::execute("DELETE FROM fornecedor_produtos WHERE produto_id = :produto_id", [
            'produto_id' => $produtoId
        ]);

        $idsLimpos = array_values(array_unique(array_filter(array_map('intval', $fornecedoresIds), fn(int $id) => $id > 0)));
        if (empty($idsLimpos)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($idsLimpos), '?'));
        $stmtValidos = self::getConnection()->prepare("SELECT id FROM fornecedores WHERE id IN ({$placeholders}) AND deleted_at IS NULL");
        $stmtValidos->execute($idsLimpos);
        $idsValidos = array_map('intval', $stmtValidos->fetchAll(\PDO::FETCH_COLUMN));

        if (empty($idsValidos)) {
            return;
        }

        $stmtInsert = self::getConnection()->prepare("INSERT IGNORE INTO fornecedor_produtos (fornecedor_id, produto_id) VALUES (?, ?)");
        foreach ($idsValidos as $fornecedorId) {
            $stmtInsert->execute([$fornecedorId, $produtoId]);
        }
    }

    /**
     * Cria um novo produto e sincroniza seus alérgenos (e fornecedores, quando informados)
     */
    public static function criar(array $dados, array $alergenosIds = [], ?int $usuarioId = null, ?array $fornecedoresIds = null): int
    {
        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $now = date('Y-m-d H:i:s');

        $sql = "INSERT INTO produtos (
                    categoria_id, codigo_interno, descricao, preco_venda, preco_custo, tipo,
                    fracionado_salgado_grande, turno_disponibilidade, foto_url, estoque_atual, estoque_reservado,
                    estoque_minimo, status_pausa, created_by, updated_by, created_at, updated_at
                ) VALUES (
                    :categoria_id, :codigo_interno, :descricao, :preco_venda, :preco_custo, :tipo,
                    :fracionado_salgado_grande, :turno_disponibilidade, :foto_url, :estoque_atual, :estoque_reservado,
                    :estoque_minimo, :status_pausa, :created_by, :updated_by, :created_at, :updated_at
                )";

        $codigoInterno = strtoupper(trim($dados['codigo_interno'] ?? ($dados['codigo_barras'] ?? '')));
        if ($codigoInterno === '') {
            $codigoInterno = 'PRD-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        }
        $descricao = trim($dados['descricao'] ?? ($dados['nome'] ?? ''));

        self::execute($sql, [
            'categoria_id'              => (int)$dados['categoria_id'],
            'codigo_interno'            => $codigoInterno,
            'descricao'                 => $descricao,
            'preco_venda'               => (float)($dados['preco_venda'] ?? 0),
            'preco_custo'               => max(0.00, round((float)($dados['preco_custo'] ?? 0.00), 2)),
            'tipo'                      => $dados['tipo'] ?? 'salgado_diario',
            'fracionado_salgado_grande' => !empty($dados['fracionado_salgado_grande']) ? 1 : 0,
            'turno_disponibilidade'     => $dados['turno_disponibilidade'] ?? 'ambos',
            'foto_url'                  => !empty($dados['foto_url']) ? trim($dados['foto_url']) : null,
            'estoque_atual'             => (int)($dados['estoque_atual'] ?? 0),
            'estoque_reservado'         => (int)($dados['estoque_reservado'] ?? 0),
            'estoque_minimo'            => (int)($dados['estoque_minimo'] ?? 5),
            'status_pausa'              => $dados['status_pausa'] ?? 'ativo',
            'created_by'                => $usuarioId,
            'updated_by'                => $usuarioId,
            'created_at'                => $now,
            'updated_at'                => $now
        ]);

        $produtoId = (int)self::lastInsertId();

        self::syncAlergenos($produtoId, $alergenosIds);

        $listaFornecedores = $fornecedoresIds;
        if ($listaFornecedores === null && isset($dados['fornecedores_ids']) && is_array($dados['fornecedores_ids'])) {
            $listaFornecedores = $dados['fornecedores_ids'];
        }
        if ($listaFornecedores !== null) {
            self::sincronizarFornecedores($produtoId, $listaFornecedores);
        }

        return $produtoId;
    }

    /**
     * Atualiza um produto existente, seus alérgenos (e fornecedores, quando informados)
     */
    public static function atualizar(int $id, array $dados, array $alergenosIds = [], ?int $usuarioId = null, ?array $fornecedoresIds = null): bool
    {
        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $campos = [
            'categoria_id = :categoria_id',
            'codigo_interno = :codigo_interno',
            'descricao = :descricao',
            'preco_venda = :preco_venda',
            'tipo = :tipo',
            'fracionado_salgado_grande = :fracionado_salgado_grande',
            'turno_disponibilidade = :turno_disponibilidade',
            'estoque_minimo = :estoque_minimo',
            'status_pausa = :status_pausa',
            'updated_by = :updated_by',
            'updated_at = :updated_at'
        ];

        $params = [
            'id'                        => $id,
            'categoria_id'              => (int)$dados['categoria_id'],
            'codigo_interno'            => strtoupper(trim($dados['codigo_interno'] ?? '')),
            'descricao'                 => trim($dados['descricao'] ?? ''),
            'preco_venda'               => (float)($dados['preco_venda'] ?? 0),
            'tipo'                      => $dados['tipo'] ?? 'salgado_diario',
            'fracionado_salgado_grande' => !empty($dados['fracionado_salgado_grande']) ? 1 : 0,
            'turno_disponibilidade'     => $dados['turno_disponibilidade'] ?? 'ambos',
            'estoque_minimo'            => (int)($dados['estoque_minimo'] ?? 5),
            'status_pausa'              => $dados['status_pausa'] ?? 'ativo',
            'updated_by'                => $usuarioId,
            'updated_at'                => date('Y-m-d H:i:s')
        ];

        // Se nova foto foi enviada, atualiza a coluna foto_url
        if (array_key_exists('foto_url', $dados)) {
            $campos[] = 'foto_url = :foto_url';
            $params['foto_url'] = !empty($dados['foto_url']) ? trim($dados['foto_url']) : null;
        }

        if (array_key_exists('preco_custo', $dados)) {
            $campos[] = 'preco_custo = :preco_custo';
            $params['preco_custo'] = max(0.00, round((float)$dados['preco_custo'], 2));
        }

        $sql = "UPDATE produtos SET " . implode(', ', $campos) . " WHERE id = :id AND deleted_at IS NULL";

        $afetadas = self::execute($sql, $params);
        $sucesso = ($afetadas > 0) || (self::buscarPorId($id) !== null);

        if ($sucesso) {
            self::syncAlergenos($id, $alergenosIds);

            $listaFornecedores = $fornecedoresIds;
            if ($listaFornecedores === null && array_key_exists('fornecedores_ids', $dados) && is_array($dados['fornecedores_ids'])) {
                $listaFornecedores = $dados['fornecedores_ids'];
            }
            if ($listaFornecedores !== null) {
                self::sincronizarFornecedores($id, $listaFornecedores);
            }
        }

        return $sucesso;
    }

    /**
     * Sincroniza as restrições alimentares / alérgenos do produto
     */
    public static function syncAlergenos(int $produtoId, array $alergenosIds): void
    {
        // Remove associações antigas
        self::execute("DELETE FROM produto_alergenos WHERE produto_id = :produto_id", [
            'produto_id' => $produtoId
        ]);

        if (empty($alergenosIds)) {
            return;
        }

        // Insere as novas associações
        $stmt = self::getConnection()->prepare("INSERT INTO produto_alergenos (produto_id, restricao_id) VALUES (?, ?)");
        foreach ($alergenosIds as $restricaoId) {
            $restricaoId = (int)$restricaoId;
            if ($restricaoId > 0) {
                $stmt->execute([$produtoId, $restricaoId]);
            }
        }
    }

    /**
     * Alias em português para syncAlergenos
     */
    public static function sincronizarAlergenos(int $produtoId, array $alergenosIds): void
    {
        self::syncAlergenos($produtoId, $alergenosIds);
    }

    /**
     * Alterna instantaneamente o status de pausa rápida ("ativo" <-> "pausado")
     * 
     * @return string Novo status ('ativo' ou 'pausado') ou null se não encontrado
     */
    public static function togglePausa(int $id, ?int $usuarioId = null): ?string
    {
        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $produto = self::buscarPorId($id);
        if (!$produto) {
            return null;
        }

        $novoStatus = ($produto['status_pausa'] === 'ativo') ? 'pausado' : 'ativo';

        $sql = "UPDATE produtos 
                SET status_pausa = :status, updated_by = :updated_by, updated_at = :updated_at 
                WHERE id = :id AND deleted_at IS NULL";

        self::execute($sql, [
            'status'     => $novoStatus,
            'updated_by' => $usuarioId,
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ]);

        return $novoStatus;
    }

    /**
     * Executa exclusão lógica (soft delete) no produto
     */
    public static function excluir(int $id, ?int $usuarioId = null): bool
    {
        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $now = date('Y-m-d H:i:s');
        $sql = "UPDATE produtos 
                SET deleted_at = :deleted_at, updated_by = :updated_by, updated_at = :updated_at 
                WHERE id = :id AND deleted_at IS NULL";

        return self::execute($sql, [
            'id'         => $id,
            'deleted_at' => $now,
            'updated_by' => $usuarioId,
            'updated_at' => $now
        ]) > 0;
    }

    /**
     * Conta quantos produtos estão no alerta de estoque mínimo ou abaixo
     */
    public static function contarAlertaEstoqueMinimo(): int
    {
        $sql = "SELECT COUNT(*) FROM produtos 
                WHERE deleted_at IS NULL 
                  AND tipo = 'industrializado_continuo' 
                  AND (estoque_atual - estoque_reservado) <= estoque_minimo";
        $stmt = self::query($sql);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Carrega em lote os alérgenos vinculados a uma lista de IDs de produtos (evita queries N+1)
     */
    private static function carregarAlergenosPorProdutos(array $produtoIds): array
    {
        $produtoIds = array_values(array_unique(array_filter(array_map('intval', $produtoIds))));
        if (empty($produtoIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($produtoIds), '?'));
        $sql = "SELECT pa.produto_id, ra.id, ra.nome
                FROM produto_alergenos pa
                INNER JOIN restricoes_alimentares ra ON ra.id = pa.restricao_id
                WHERE pa.produto_id IN ({$placeholders})
                ORDER BY ra.nome ASC";

        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($produtoIds);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $mapa = [];
        foreach ($rows as $row) {
            $pId = (int)$row['produto_id'];
            $mapa[$pId][] = [
                'id'   => (int)$row['id'],
                'nome' => $row['nome']
            ];
        }

        return $mapa;
    }

    /**
     * Lista os produtos disponíveis para o cardápio de um determinado turno
     * 
     * @param string $turno 'matutino' ou 'vespertino'
     * @return array
     */
    public static function listarParaCardapio(string $turno): array
    {
        $sql = "SELECT p.*, c.nome AS categoria_nome, c.ordem_exibicao
                FROM produtos p
                INNER JOIN categorias c ON c.id = p.categoria_id AND c.ativo = 1 AND c.deleted_at IS NULL
                WHERE p.deleted_at IS NULL
                  AND p.status_pausa = 'ativo'
                  AND (p.turno_disponibilidade = :turno OR p.turno_disponibilidade = 'ambos')
                ORDER BY c.ordem_exibicao ASC, c.nome ASC, p.descricao ASC";

        $produtos = self::fetchAll($sql, ['turno' => $turno]);
        $mapaAlergenos = self::carregarAlergenosPorProdutos(array_column($produtos, 'id'));

        foreach ($produtos as &$prod) {
            $prodId = (int)$prod['id'];
            // Calcula estoque disponível para industrializados
            if ($prod['tipo'] === 'industrializado_continuo') {
                $estoqueDisponivel = (int)$prod['estoque_atual'] - (int)$prod['estoque_reservado'];
                $prod['estoque_disponivel'] = max(0, $estoqueDisponivel);
                $prod['esgotado'] = ($estoqueDisponivel <= 0);
            } else {
                $prod['estoque_disponivel'] = null; // Salgados diários sob encomenda
                $prod['esgotado'] = false;
            }

            $prod['alergenos'] = $mapaAlergenos[$prodId] ?? [];
            $prod['alergenos_ids'] = array_map(fn($a) => (int)$a['id'], $prod['alergenos']);
        }
        unset($prod);

        return $produtos;
    }

    /**
     * Lista todos os produtos ativos para comercialização no PDV de balcão,
     * incluindo estoque físico atual, status de pausa e alérgenos para cruzamento
     * 
     * @param int|null $categoriaId
     * @param string|null $busca
     * @return array
     */
    public static function listarParaPdv(?int $categoriaId = null, ?string $busca = ''): array
    {
        $sql = "SELECT p.*, 
                       c.nome AS categoria_nome, 
                       c.ordem_exibicao
                FROM produtos p
                INNER JOIN categorias c ON c.id = p.categoria_id AND c.ativo = 1 AND c.deleted_at IS NULL
                WHERE p.deleted_at IS NULL";

        $params = [];

        if ($categoriaId !== null && $categoriaId > 0) {
            $sql .= " AND p.categoria_id = :categoria_id";
            $params['categoria_id'] = $categoriaId;
        }

        if (!empty($busca)) {
            $termo = '%' . trim($busca) . '%';
            $sql .= " AND (p.codigo_interno LIKE :busca_cod OR p.descricao LIKE :busca_desc)";
            $params['busca_cod'] = $termo;
            $params['busca_desc'] = $termo;
        }

        $sql .= " ORDER BY c.ordem_exibicao ASC, c.nome ASC, p.descricao ASC";

        $produtos = self::fetchAll($sql, $params);
        $mapaAlergenos = self::carregarAlergenosPorProdutos(array_column($produtos, 'id'));

        foreach ($produtos as &$prod) {
            $prodId = (int)$prod['id'];
            $estoqueAtual = (int)$prod['estoque_atual'];
            $estoqueReservado = (int)($prod['estoque_reservado'] ?? 0);
            $estoqueDisponivel = max(0, $estoqueAtual - $estoqueReservado);
            $prod['estoque_disponivel'] = $estoqueDisponivel;
            $prod['esgotado'] = ($estoqueDisponivel <= 0) || ($prod['status_pausa'] === 'pausado');

            $prod['alergenos'] = $mapaAlergenos[$prodId] ?? [];
            $prod['alergenos_ids'] = array_map(fn($a) => (int)$a['id'], $prod['alergenos']);
            $prod['alergenos_nomes'] = implode(', ', array_map(fn($a) => $a['nome'], $prod['alergenos']));
        }
        unset($prod);

        return $produtos;
    }
}

