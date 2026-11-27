<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Modelo de Dados: Usuários da Equipe Interna (Operadores e Administradores)
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Model;

class Usuario extends Model
{
    protected string $table = 'usuarios';
    protected string $primaryKey = 'id';
    protected bool $timestamps = true;
    protected bool $softDelete = true;

    /**
     * Localiza um usuário pelo seu identificador de login (ex: 'admin' ou 'operador-maria')
     */
    public function findByUsuario(string $usuario): ?array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE usuario = :usuario 
                AND deleted_at IS NULL 
                LIMIT 1";

        return self::fetchOne($sql, ['usuario' => trim($usuario)]);
    }

    /**
     * Localiza um usuário pelo seu endereço de e-mail
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE email = :email 
                AND deleted_at IS NULL 
                LIMIT 1";

        return self::fetchOne($sql, ['email' => trim($email)]);
    }

    /**
     * Retorna todos os usuários ativos de um determinado perfil ('operador' ou 'administrador')
     */
    public function findByPerfil(string $perfil): array
    {
        $sql = "SELECT id, usuario, nome, email, perfil, ativo, created_at 
                FROM {$this->table} 
                WHERE perfil = :perfil 
                AND deleted_at IS NULL 
                ORDER BY nome ASC";

        return self::fetchAll($sql, ['perfil' => $perfil]);
    }

    /**
     * Retorna todos os usuários ativos da equipe (com filtro opcional)
     */
    public static function listarTodos(bool $apenasAtivos = false, string $busca = ''): array
    {
        $where = ['deleted_at IS NULL'];
        $params = [];

        if ($apenasAtivos) {
            $where[] = 'ativo = 1';
        }

        $termo = trim($busca);
        if ($termo !== '') {
            $like = '%' . $termo . '%';
            $where[] = '(nome LIKE :b_nome OR usuario LIKE :b_user OR email LIKE :b_email)';
            $params['b_nome'] = $like;
            $params['b_user'] = $like;
            $params['b_email'] = $like;
        }

        $sql = "SELECT * FROM usuarios WHERE " . implode(' AND ', $where) . " ORDER BY ativo DESC, perfil ASC, nome ASC";
        return self::fetchAll($sql, $params);
    }

    /**
     * Busca um usuário da equipe por ID
     */
    public static function buscarPorId(int $id, bool $incluirExcluidos = false): ?array
    {
        $sql = "SELECT * FROM usuarios WHERE id = :id";
        if (!$incluirExcluidos) {
            $sql .= " AND deleted_at IS NULL";
        }
        $sql .= " LIMIT 1";
        return self::fetchOne($sql, ['id' => $id]);
    }

    /**
     * Conta administradores ativos da equipe
     */
    public static function contarAdministradoresAtivos(?int $ignorarId = null): int
    {
        $sql = "SELECT COUNT(*) AS total
                FROM usuarios
                WHERE perfil = 'administrador'
                  AND ativo = 1
                  AND deleted_at IS NULL";
        $params = [];
        if ($ignorarId !== null && $ignorarId > 0) {
            $sql .= " AND id <> :ignorar_id";
            $params['ignorar_id'] = $ignorarId;
        }
        $row = self::fetchOne($sql, $params);
        return (int)($row['total'] ?? 0);
    }

    /**
     * Atualiza a senha criptografada de um usuário
     */
    public function updatePassword(int $id, string $plainPassword): bool
    {
        $hash = password_hash($plainPassword, PASSWORD_BCRYPT);
        $sql = "UPDATE {$this->table} 
                SET senha_hash = :senha_hash, updated_at = :updated_at 
                WHERE id = :id AND deleted_at IS NULL";

        return self::execute($sql, [
            'senha_hash' => $hash,
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ]) > 0;
    }

    /**
     * Cria um novo usuário com senha criptografada e validações
     */
    public function createUsuario(array $data, ?int $createdBy = null): int
    {
        if (isset($data['senha'])) {
            $data['senha_hash'] = password_hash($data['senha'], PASSWORD_BCRYPT);
            unset($data['senha']);
        }

        if ($createdBy !== null) {
            $validUserId = self::validarUsuarioId($createdBy, false);
            $data['created_by'] = $validUserId;
            $data['updated_by'] = $validUserId;
        }

        return $this->create($data);
    }

    /**
     * Atualiza dados cadastrais e perfil de um membro da equipe
     */
    public static function atualizarDados(int $id, array $dados, ?int $updatedBy = null): bool
    {
        $atual = self::buscarPorId($id);
        if (!$atual) {
            throw new \DomainException('Usuário não encontrado.');
        }

        $novoPerfil = $dados['perfil'] ?? $atual['perfil'];
        $novoAtivo = isset($dados['ativo']) ? (int)$dados['ativo'] : (int)$atual['ativo'];

        if ($atual['perfil'] === 'administrador' && ($novoPerfil !== 'administrador' || $novoAtivo !== 1)) {
            if (self::contarAdministradoresAtivos($id) === 0) {
                throw new \DomainException('Não é possível remover ou inativar o último administrador ativo do sistema.');
            }
        }

        $updatedById = self::validarUsuarioId($updatedBy, false);
        $sets = [
            'usuario = :usuario',
            'nome = :nome',
            'email = :email',
            'perfil = :perfil',
            'ativo = :ativo',
            'updated_by = :updated_by',
            'updated_at = :updated_at'
        ];
        $params = [
            'usuario'    => trim((string)($dados['usuario'] ?? $atual['usuario'])),
            'nome'       => trim((string)($dados['nome'] ?? $atual['nome'])),
            'email'      => trim((string)($dados['email'] ?? $atual['email'])),
            'perfil'     => in_array($novoPerfil, ['operador', 'administrador'], true) ? $novoPerfil : 'operador',
            'ativo'      => $novoAtivo === 1 ? 1 : 0,
            'updated_by' => $updatedById,
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ];

        if (!empty($dados['senha'])) {
            $sets[] = 'senha_hash = :senha_hash';
            $params['senha_hash'] = password_hash((string)$dados['senha'], PASSWORD_BCRYPT);
        }

        $sql = "UPDATE usuarios SET " . implode(', ', $sets) . " WHERE id = :id AND deleted_at IS NULL";
        return self::execute($sql, $params) >= 0;
    }

    /**
     * Alterna o status ativo/inativo de um usuário da equipe
     */
    public static function alternarAtivo(int $id, bool $ativo, ?int $updatedBy = null): bool
    {
        $atual = self::buscarPorId($id);
        if (!$atual) {
            throw new \DomainException('Usuário não encontrado.');
        }

        if (!$ativo && $atual['perfil'] === 'administrador' && self::contarAdministradoresAtivos($id) === 0) {
            throw new \DomainException('Não é possível inativar o último administrador ativo do sistema.');
        }

        $updatedById = self::validarUsuarioId($updatedBy, false);
        $sql = "UPDATE usuarios
                SET ativo = :ativo, updated_by = :updated_by, updated_at = :updated_at
                WHERE id = :id AND deleted_at IS NULL";

        return self::execute($sql, [
            'ativo'      => $ativo ? 1 : 0,
            'updated_by' => $updatedById,
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ]) >= 0;
    }

    /**
     * Executa soft delete de um membro da equipe
     */
    public static function excluirLogicamente(int $id, ?int $updatedBy = null): bool
    {
        $atual = self::buscarPorId($id);
        if (!$atual) {
            throw new \DomainException('Usuário não encontrado.');
        }

        if ($atual['perfil'] === 'administrador' && self::contarAdministradoresAtivos($id) === 0) {
            throw new \DomainException('Não é possível excluir o último administrador ativo do sistema.');
        }

        $updatedById = self::validarUsuarioId($updatedBy, false);
        $now = date('Y-m-d H:i:s');
        $sql = "UPDATE usuarios
                SET ativo = 0, deleted_at = :deleted_at, updated_by = :updated_by, updated_at = :updated_at
                WHERE id = :id AND deleted_at IS NULL";

        return self::execute($sql, [
            'deleted_at' => $now,
            'updated_by' => $updatedById,
            'updated_at' => $now,
            'id'         => $id
        ]) > 0;
    }

    /**
     * Altera a própria senha do usuário autenticado validando a senha atual
     */
    public static function trocarPropriaSenha(int $id, string $senhaAtual, string $novaSenha): bool
    {
        $user = self::buscarPorId($id);
        if (!$user) {
            throw new \DomainException('Usuário não localizado.');
        }

        if (!password_verify($senhaAtual, (string)$user['senha_hash'])) {
            throw new \DomainException('A senha atual informada está incorreta.');
        }

        if (mb_strlen($novaSenha, 'UTF-8') < 8) {
            throw new \InvalidArgumentException('A nova senha deve ter no mínimo 8 caracteres.');
        }

        $updatedById = self::validarUsuarioId($id, false);
        $hash = password_hash($novaSenha, PASSWORD_BCRYPT);
        $sql = "UPDATE usuarios
                SET senha_hash = :senha_hash, updated_by = :updated_by, updated_at = :updated_at
                WHERE id = :id AND deleted_at IS NULL";

        return self::execute($sql, [
            'senha_hash' => $hash,
            'updated_by' => $updatedById,
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ]) > 0;
    }
}
