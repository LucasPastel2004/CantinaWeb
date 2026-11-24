<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Modelo de Fornecedores Parceiros
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Model;

class Fornecedor extends Model
{
    protected string $table = 'fornecedores';
    protected string $primaryKey = 'id';
    protected bool $timestamps = true;
    protected bool $softDelete = true;

    /**
     * Lista todos os fornecedores com suporte a filtros de busca e status
     * 
     * @param string|bool|null $status '1'/'0', true/false ou '' para todos
     */
    public static function listarTodos(mixed $status = '', string $busca = '', ?int $limit = null, int $offset = 0): array
    {
        $sql = "SELECT * FROM fornecedores WHERE deleted_at IS NULL";
        $params = [];

        if ($status === '1' || $status === 1 || $status === true) {
            $sql .= " AND ativo = 1";
        } elseif ($status === '0' || $status === 0) {
            $sql .= " AND ativo = 0";
        }

        if (!empty($busca)) {
            $termoBusca = '%' . trim($busca) . '%';
            $sql .= " AND (nome_fantasia LIKE :busca_nome OR razao_social LIKE :busca_razao OR cnpj_cpf LIKE :busca_cnpj OR contato_responsavel LIKE :busca_contato)";
            $params['busca_nome'] = $termoBusca;
            $params['busca_razao'] = $termoBusca;
            $params['busca_cnpj'] = $termoBusca;
            $params['busca_contato'] = $termoBusca;
        }

        $sql .= " ORDER BY nome_fantasia ASC";

        if ($limit !== null && $limit > 0) {
            $limiteSeguro = max(1, min(1000, (int)$limit));
            $offsetSeguro = max(0, (int)$offset);
            $sql .= " LIMIT {$limiteSeguro} OFFSET {$offsetSeguro}";
        }

        $rows = self::fetchAll($sql, $params);
        if (empty($rows)) {
            return [];
        }

        $mapaProdutos = self::carregarProdutosPorFornecedores(array_column($rows, 'id'));

        foreach ($rows as &$row) {
            $fid = (int)$row['id'];
            $info = $mapaProdutos[$fid] ?? ['ids' => [], 'nomes' => [], 'produtos' => [], 'total' => 0];
            $row['produtos_ids'] = $info['ids'];
            $row['produtos_ids_csv'] = implode(',', $info['ids']);
            $row['produtos_nomes'] = implode(', ', $info['nomes']);
            $row['produtos_vinculados'] = $info['produtos'];
            $row['total_produtos'] = $info['total'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Conta o total de fornecedores cadastrados
     * 
     * @param string|bool|null $status '1'/'0', true/false ou '' para todos
     */
    public static function contarTodos(mixed $status = '', string $busca = ''): int
    {
        $sql = "SELECT COUNT(*) as total FROM fornecedores WHERE deleted_at IS NULL";
        $params = [];

        if ($status === '1' || $status === 1 || $status === true) {
            $sql .= " AND ativo = 1";
        } elseif ($status === '0' || $status === 0) {
            $sql .= " AND ativo = 0";
        }

        if (!empty($busca)) {
            $termoBusca = '%' . trim($busca) . '%';
            $sql .= " AND (nome_fantasia LIKE :busca_nome OR razao_social LIKE :busca_razao OR cnpj_cpf LIKE :busca_cnpj OR contato_responsavel LIKE :busca_contato)";
            $params['busca_nome'] = $termoBusca;
            $params['busca_razao'] = $termoBusca;
            $params['busca_cnpj'] = $termoBusca;
            $params['busca_contato'] = $termoBusca;
        }

        $row = self::fetchOne($sql, $params);
        return (int)($row['total'] ?? 0);
    }

    /**
     * Busca um fornecedor pelo ID
     */
    public static function buscarPorId(int $id): ?array
    {
        $sql = "SELECT * FROM fornecedores WHERE id = :id AND deleted_at IS NULL LIMIT 1";
        $res = self::fetchOne($sql, [':id' => $id]);
        if (!$res) {
            return null;
        }

        $res['produtos_ids'] = self::getProdutosIds($id);
        return $res;
    }

    /**
     * Retorna os IDs dos produtos vinculados a um fornecedor
     *
     * @return int[]
     */
    public static function getProdutosIds(int $fornecedorId): array
    {
        if ($fornecedorId <= 0) {
            return [];
        }

        try {
            $sql = "SELECT fp.produto_id
                    FROM fornecedor_produtos fp
                    INNER JOIN produtos p ON p.id = fp.produto_id AND p.deleted_at IS NULL
                    WHERE fp.fornecedor_id = :fornecedor_id
                    ORDER BY p.descricao ASC";
            $stmt = self::query($sql, [':fornecedor_id' => $fornecedorId]);
            return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Lista os produtos vinculados a um fornecedor com código, descrição e categoria
     *
     * @return array<int, array{id: int, codigo_interno: string, descricao: string, categoria_nome: string}>
     */
    public static function listarProdutosVinculados(int $fornecedorId): array
    {
        if ($fornecedorId <= 0) {
            return [];
        }

        try {
            $sql = "SELECT p.id, p.codigo_interno, p.descricao, COALESCE(c.nome, 'Geral') AS categoria_nome
                    FROM fornecedor_produtos fp
                    INNER JOIN produtos p ON p.id = fp.produto_id AND p.deleted_at IS NULL
                    LEFT JOIN categorias c ON c.id = p.categoria_id
                    WHERE fp.fornecedor_id = :fornecedor_id
                    ORDER BY p.descricao ASC";
            $rows = self::fetchAll($sql, [':fornecedor_id' => $fornecedorId]);
            return array_map(static function (array $row): array {
                return [
                    'id'             => (int)$row['id'],
                    'codigo_interno' => (string)($row['codigo_interno'] ?? ''),
                    'descricao'      => (string)($row['descricao'] ?? ''),
                    'categoria_nome' => (string)($row['categoria_nome'] ?? 'Geral'),
                ];
            }, $rows);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Carrega em lote os produtos vinculados a uma lista de fornecedores (evita queries N+1)
     */
    private static function carregarProdutosPorFornecedores(array $fornecedorIds): array
    {
        $fornecedorIds = array_values(array_unique(array_filter(array_map('intval', $fornecedorIds))));
        if (empty($fornecedorIds)) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($fornecedorIds), '?'));
            $sql = "SELECT fp.fornecedor_id, p.id, p.codigo_interno, p.descricao, COALESCE(c.nome, 'Geral') AS categoria_nome
                    FROM fornecedor_produtos fp
                    INNER JOIN produtos p ON p.id = fp.produto_id AND p.deleted_at IS NULL
                    LEFT JOIN categorias c ON c.id = p.categoria_id
                    WHERE fp.fornecedor_id IN ({$placeholders})
                    ORDER BY p.descricao ASC";

            $stmt = self::getConnection()->prepare($sql);
            $stmt->execute($fornecedorIds);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $mapa = [];
            foreach ($rows as $row) {
                $fid = (int)$row['fornecedor_id'];
                if (!isset($mapa[$fid])) {
                    $mapa[$fid] = ['ids' => [], 'nomes' => [], 'produtos' => [], 'total' => 0];
                }
                $mapa[$fid]['ids'][] = (int)$row['id'];
                $mapa[$fid]['nomes'][] = (string)$row['descricao'];
                $mapa[$fid]['produtos'][] = [
                    'id'             => (int)$row['id'],
                    'codigo_interno' => (string)($row['codigo_interno'] ?? ''),
                    'descricao'      => (string)($row['descricao'] ?? ''),
                    'categoria_nome' => (string)($row['categoria_nome'] ?? 'Geral'),
                ];
                $mapa[$fid]['total']++;
            }

            return $mapa;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Sincroniza os produtos fornecidos por um fornecedor
     */
    public static function sincronizarProdutos(int $fornecedorId, array $produtoIds): void
    {
        if ($fornecedorId <= 0) {
            return;
        }

        self::execute("DELETE FROM fornecedor_produtos WHERE fornecedor_id = :fornecedor_id", [
            ':fornecedor_id' => $fornecedorId
        ]);

        $idsLimpos = array_values(array_unique(array_filter(array_map('intval', $produtoIds), fn(int $id) => $id > 0)));
        if (empty($idsLimpos)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($idsLimpos), '?'));
        $stmtValidos = self::getConnection()->prepare("SELECT id FROM produtos WHERE id IN ({$placeholders}) AND deleted_at IS NULL");
        $stmtValidos->execute($idsLimpos);
        $idsValidos = array_map('intval', $stmtValidos->fetchAll(\PDO::FETCH_COLUMN));

        if (empty($idsValidos)) {
            return;
        }

        $stmtInsert = self::getConnection()->prepare("INSERT IGNORE INTO fornecedor_produtos (fornecedor_id, produto_id) VALUES (?, ?)");
        foreach ($idsValidos as $produtoId) {
            $stmtInsert->execute([$fornecedorId, $produtoId]);
        }
    }

    /**
     * Vincula pontualmente um produto a um fornecedor (sem remover vínculos existentes)
     */
    public static function vincularProduto(int $fornecedorId, int $produtoId): void
    {
        if ($fornecedorId <= 0 || $produtoId <= 0) {
            return;
        }

        try {
            $sql = "INSERT IGNORE INTO fornecedor_produtos (fornecedor_id, produto_id) VALUES (:fornecedor_id, :produto_id)";
            self::execute($sql, [
                ':fornecedor_id' => $fornecedorId,
                ':produto_id'    => $produtoId
            ]);
        } catch (\Throwable $e) {
            // Ignora silenciosamente se a tabela ainda não existir ou houver divergência de FK
        }
    }

    /**
     * Busca fornecedor por nome fantasia ou razão social exata
     */
    public static function buscarPorNome(string $nome): ?array
    {
        $sql = "SELECT * FROM fornecedores 
                WHERE (nome_fantasia = :nome1 OR razao_social = :nome2) 
                  AND deleted_at IS NULL 
                LIMIT 1";
        $res = self::fetchOne($sql, [':nome1' => trim($nome), ':nome2' => trim($nome)]);
        return $res ?: null;
    }

    /**
     * Salva ou atualiza um fornecedor
     */
    public static function salvar(array $dados, ?int $usuarioId = null): int
    {
        $id = !empty($dados['id']) ? (int)$dados['id'] : 0;

        $nomeFantasia = trim((string)($dados['nome_fantasia'] ?? ''));
        $razaoSocial = trim((string)($dados['razao_social'] ?? ''));
        $cnpjCpf = trim((string)($dados['cnpj_cpf'] ?? ''));
        $telefone = trim((string)($dados['telefone'] ?? ''));
        $email = trim((string)($dados['email'] ?? ''));
        $contato = trim((string)($dados['contato_responsavel'] ?? ''));
        $endereco = trim((string)($dados['endereco'] ?? ''));
        $observacoes = trim((string)($dados['observacoes'] ?? ''));
        $ativo = isset($dados['ativo']) ? (int)(bool)$dados['ativo'] : 1;

        if ($razaoSocial === '' && $nomeFantasia !== '') {
            $razaoSocial = $nomeFantasia;
        }

        $now = date('Y-m-d H:i:s');
        $uid = self::validarUsuarioId($usuarioId);
        $temProdutosIds = array_key_exists('produtos_ids', $dados) && is_array($dados['produtos_ids']);

        $iniciouTransacao = self::beginTransaction();

        try {
            if ($id > 0) {
                $sql = "UPDATE fornecedores 
                        SET nome_fantasia = :nome_fantasia,
                            razao_social = :razao_social,
                            cnpj_cpf = :cnpj_cpf,
                            telefone = :telefone,
                            email = :email,
                            contato_responsavel = :contato,
                            endereco = :endereco,
                            observacoes = :observacoes,
                            ativo = :ativo,
                            updated_by = :updated_by,
                            updated_at = :updated_at
                        WHERE id = :id AND deleted_at IS NULL";

                self::execute($sql, [
                    ':id'            => $id,
                    ':nome_fantasia' => $nomeFantasia,
                    ':razao_social'  => $razaoSocial,
                    ':cnpj_cpf'      => $cnpjCpf,
                    ':telefone'      => $telefone,
                    ':email'         => $email,
                    ':contato'       => $contato,
                    ':endereco'      => $endereco,
                    ':observacoes'   => $observacoes,
                    ':ativo'         => $ativo,
                    ':updated_by'    => $uid,
                    ':updated_at'    => $now
                ]);

                $fornecedorId = $id;
            } else {
                $sql = "INSERT INTO fornecedores (
                            nome_fantasia, razao_social, cnpj_cpf, telefone, email, 
                            contato_responsavel, endereco, observacoes, ativo, 
                            created_by, updated_by, created_at, updated_at
                        ) VALUES (
                            :nome_fantasia, :razao_social, :cnpj_cpf, :telefone, :email, 
                            :contato, :endereco, :observacoes, :ativo, 
                            :created_by, :updated_by, :created_at, :updated_at
                        )";

                self::execute($sql, [
                    ':nome_fantasia' => $nomeFantasia,
                    ':razao_social'  => $razaoSocial,
                    ':cnpj_cpf'      => $cnpjCpf,
                    ':telefone'      => $telefone,
                    ':email'         => $email,
                    ':contato'       => $contato,
                    ':endereco'      => $endereco,
                    ':observacoes'   => $observacoes,
                    ':ativo'         => $ativo,
                    ':created_by'    => $uid,
                    ':updated_by'    => $uid,
                    ':created_at'    => $now,
                    ':updated_at'    => $now
                ]);

                $fornecedorId = (int)self::lastInsertId();
            }

            if ($temProdutosIds && $fornecedorId > 0) {
                self::sincronizarProdutos($fornecedorId, $dados['produtos_ids']);
            }

            if ($iniciouTransacao) {
                self::commit();
            }

            return $fornecedorId;
        } catch (\Throwable $e) {
            if ($iniciouTransacao) {
                self::rollBack();
            }
            throw $e;
        }
    }

    /**
     * Exclui um fornecedor (Soft Delete)
     */
    public static function excluir(int $id, ?int $usuarioId = null): bool
    {
        $now = date('Y-m-d H:i:s');
        $uid = self::validarUsuarioId($usuarioId);
        $sql = "UPDATE fornecedores 
                SET deleted_at = :deleted_at, 
                    ativo = 0, 
                    updated_by = :uid,
                    updated_at = :updated_at 
                WHERE id = :id AND deleted_at IS NULL";
        
        return self::execute($sql, [
            ':deleted_at' => $now,
            ':uid'        => $uid,
            ':updated_at' => $now,
            ':id'         => $id
        ]) > 0;
    }
}
