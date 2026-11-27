<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Modelo de Dados: Responsáveis Familiares (Titulares das Contas)
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Model;

class Responsavel extends Model
{
    protected string $table = 'responsaveis';
    protected string $primaryKey = 'id';
    protected bool $timestamps = true;
    protected bool $softDelete = false; // Tabela responsaveis não possui deleted_at conforme migration 004

    /**
     * Remove pontuações e caracteres não numéricos do CPF
     */
    public static function cleanCpf(string $cpf): string
    {
        return preg_replace('/\D/', '', $cpf);
    }

    /**
     * Valida matematicamente os dígitos verificadores de um CPF (módulo 11)
     */
    public static function validarCpf(string $cpf): bool
    {
        $digits = self::cleanCpf($cpf);
        if (strlen($digits) !== 11) {
            return false;
        }
        if (preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += ((int)$digits[$i]) * (($t + 1) - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;
            if ((int)$digits[$t] !== $digito) {
                return false;
            }
        }

        return true;
    }

    /**
     * Localiza um responsável pelo CPF (limpo ou formatado)
     */
    public function findByCpf(string $cpf): ?array
    {
        $cleanCpf = self::cleanCpf($cpf);
        $sql = "SELECT * FROM {$this->table} WHERE cpf = :cpf LIMIT 1";

        return self::fetchOne($sql, ['cpf' => $cleanCpf]);
    }

    /**
     * Alias estático para localização de responsável por CPF
     */
    public static function buscarPorCpf(string $cpf): ?array
    {
        return (new self())->findByCpf($cpf);
    }

    /**
     * Localiza um responsável pelo e-mail
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";

        return self::fetchOne($sql, ['email' => trim($email)]);
    }

    /**
     * Atualiza a senha do responsável com Bcrypt
     */
    public function updatePassword(int $id, string $plainPassword): bool
    {
        $hash = password_hash($plainPassword, PASSWORD_BCRYPT);
        $sql = "UPDATE {$this->table} 
                SET senha_hash = :senha_hash, updated_at = :updated_at 
                WHERE id = :id";

        return self::execute($sql, [
            'senha_hash' => $hash,
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ]) > 0;
    }

    /**
     * Atualiza o e-mail cadastrado do responsável
     */
    public function updateEmail(int $id, string $email): bool
    {
        $sql = "UPDATE {$this->table} 
                SET email = :email, updated_at = :updated_at 
                WHERE id = :id";

        $afetadas = self::execute($sql, [
            'email'      => trim($email),
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ]);

        return ($afetadas > 0) || (self::buscarPorId($id) !== null);
    }

    /**
     * Atualiza os dados cadastrais (nome, whatsapp/telefone, email) do responsável
     */
    public function atualizarDadosCadastrais(int $id, array $dados): bool
    {
        $sql = "UPDATE {$this->table} 
                SET nome = :nome, 
                    whatsapp = :whatsapp, 
                    email = :email, 
                    updated_at = :updated_at 
                WHERE id = :id";

        $afetadas = self::execute($sql, [
            'nome'       => trim($dados['nome'] ?? ''),
            'whatsapp'   => trim($dados['whatsapp'] ?? ''),
            'email'      => trim($dados['email'] ?? ''),
            'updated_at' => date('Y-m-d H:i:s'),
            'id'         => $id
        ]);

        return ($afetadas > 0) || (self::buscarPorId($id) !== null);
    }

    /**
     * Registra o aceite formal dos Termos e Políticas da Cantina
     */
    public function aceitarTermos(int $id): bool
    {
        $sql = "UPDATE {$this->table} 
                SET termos_aceitos_em = :termos_aceitos_em, updated_at = :updated_at 
                WHERE id = :id";

        return self::execute($sql, [
            'termos_aceitos_em' => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
            'id'                => $id
        ]) > 0;
    }

    /**
     * Localiza um responsável pelo ID, agregando saldo e status do titular caso seja co-responsável
     */
    public function find(mixed $id): ?array
    {
        $resp = parent::find($id);
        if ($resp && !empty($resp['titular_id'])) {
            $titular = parent::find((int)$resp['titular_id']);
            if ($titular) {
                $resp['saldo_atual'] = $titular['saldo_atual'];
                $resp['bloqueado_med'] = $titular['bloqueado_med'];
            }
        }
        return $resp;
    }

    /**
     * Retorna o ID da conta familiar (o ID do titular financeiro da família)
     */
    public function getContaFamiliarId(int $responsavelId): int
    {
        $sql = "SELECT id, titular_id FROM {$this->table} WHERE id = :id LIMIT 1";
        $row = self::fetchOne($sql, ['id' => $responsavelId]);
        if ($row && !empty($row['titular_id'])) {
            return (int)$row['titular_id'];
        }
        return $responsavelId;
    }

    /**
     * Retorna todos os membros (responsáveis) associados à mesma conta familiar
     */
    public function getMembrosFamilia(int $responsavelId): array
    {
        $contaFamiliarId = $this->getContaFamiliarId($responsavelId);
        $sql = "SELECT id, titular_id, nome, cpf, email, whatsapp, parentesco, termos_aceitos_em, saldo_atual 
                FROM {$this->table} 
                WHERE id = :titular_id OR titular_id = :titular_id2 
                ORDER BY CASE WHEN titular_id IS NULL THEN 0 ELSE 1 END, id ASC";

        return self::fetchAll($sql, [
            'titular_id'  => $contaFamiliarId,
            'titular_id2' => $contaFamiliarId
        ]);
    }

    /**
     * Retorna os alunos dependentes vinculados ao responsável ou à sua conta familiar
     */
    public function getDependentes(int $responsavelId): array
    {
        $contaFamiliarId = $this->getContaFamiliarId($responsavelId);

        $sql = "SELECT a.*, t.serie, t.nome_turma, t.turno AS turno_turma 
                FROM alunos a 
                LEFT JOIN turmas t ON t.id = a.turma_id AND t.deleted_at IS NULL 
                WHERE a.responsavel_id = :responsavel_id 
                AND a.deleted_at IS NULL 
                ORDER BY a.nome ASC";

        return self::fetchAll($sql, ['responsavel_id' => $contaFamiliarId]);
    }

    /**
     * Verifica se o responsável está pendente de primeiro acesso (sem senha ou sem aceite de termos)
     */
    public static function isPendentePrimeiroAcesso(array $responsavel): bool
    {
        return empty($responsavel['senha_hash']) || empty($responsavel['termos_aceitos_em']);
    }

    /**
     * Verifica se o e-mail informado é um endereço real pré-cadastrado (descartando placeholders sintéticos da escola)
     */
    public static function isEmailPreCadastradoValido(?string $email): bool
    {
        $limpo = strtolower(trim((string)$email));
        if ($limpo === '' || !filter_var($limpo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (str_ends_with($limpo, '@colegiomonteirolobato.com.br') || preg_match('/^\d{11}@/', $limpo)) {
            return false;
        }
        return true;
    }

    /**
     * Valida se a matrícula e o primeiro nome informados correspondem a um mesmo aluno vinculado ao responsável
     */
    public function validarDadosDependentePrimeiroAcesso(int $responsavelId, string $matriculaInformada, string $primeiroNomeInformado): bool
    {
        $matriculaLimpa = strtoupper(trim($matriculaInformada));
        $nomeLimpo = mb_strtolower(\App\Core\Sanitizer::removerAcentos(trim($primeiroNomeInformado)), 'UTF-8');

        if ($matriculaLimpa === '' || $nomeLimpo === '') {
            return false;
        }

        $dependentes = $this->getDependentes($responsavelId);
        if (empty($dependentes)) {
            return false;
        }

        foreach ($dependentes as $dep) {
            $depMatricula = strtoupper(trim((string)($dep['matricula'] ?? '')));
            if ($depMatricula === '') {
                continue;
            }

            $matriculaConfere = ($depMatricula === $matriculaLimpa);
            if (!$matriculaConfere && ctype_digit($depMatricula) && ctype_digit($matriculaLimpa)) {
                $depSemZeros = ltrim($depMatricula, '0');
                $infSemZeros = ltrim($matriculaLimpa, '0');
                $matriculaConfere = ($depSemZeros !== '' && $depSemZeros === $infSemZeros);
            }

            if (!$matriculaConfere) {
                continue;
            }

            $depNomeCompleto = mb_strtolower(\App\Core\Sanitizer::removerAcentos(trim((string)($dep['nome'] ?? ''))), 'UTF-8');
            $partesNome = preg_split('/\s+/', $depNomeCompleto, -1, PREG_SPLIT_NO_EMPTY);
            $primeiroNomeDep = $partesNome[0] ?? '';

            if ($primeiroNomeDep !== '' && hash_equals($primeiroNomeDep, $nomeLimpo)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Localiza um responsável pelo CPF ou cria um novo cadastro seguro.
     * Preserva integralmente senha, termos e saldo de contas já existentes.
     * 
     * @return array ['id' => int, 'novo' => bool, 'registro' => array]
     */
    public static function localizarOuCriarPorCpf(array $dados, ?int $usuarioId = null): array
    {
        $usuarioId = self::validarUsuarioId($usuarioId, false);
        $cleanCpf = self::cleanCpf($dados['cpf'] ?? '');
        if (empty($cleanCpf)) {
            throw new \InvalidArgumentException('CPF do responsável não informado.');
        }

        $existente = self::fetchOne("SELECT * FROM responsaveis WHERE cpf = :cpf LIMIT 1", ['cpf' => $cleanCpf]);

        if ($existente) {
            $updateFields = [];
            $updateParams = ['id' => $existente['id'], 'updated_at' => date('Y-m-d H:i:s')];

            // Atualiza nome se não estiver vazio
            if (!empty($dados['nome']) && $dados['nome'] !== $existente['nome']) {
                $updateFields[] = "nome = :nome";
                $updateParams['nome'] = trim($dados['nome']);
            }
            // Atualiza whatsapp se fornecido
            if (!empty($dados['whatsapp'])) {
                $cleanWhats = preg_replace('/\D/', '', $dados['whatsapp']);
                if (!empty($cleanWhats)) {
                    $updateFields[] = "whatsapp = :whatsapp";
                    $updateParams['whatsapp'] = trim($dados['whatsapp']);
                }
            }
            // Atualiza email se fornecido
            if (!empty($dados['email']) && filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
                $updateFields[] = "email = :email";
                $updateParams['email'] = trim($dados['email']);
            }
            // Atualiza titular_id se informado e ainda não associado
            if (!empty($dados['titular_id']) && empty($existente['titular_id']) && (int)$existente['id'] !== (int)$dados['titular_id']) {
                $updateFields[] = "titular_id = :titular_id, parentesco = :parentesco";
                $updateParams['titular_id'] = (int)$dados['titular_id'];
                $updateParams['parentesco'] = trim($dados['parentesco'] ?? 'co_responsavel');
            }

            if (!empty($updateFields)) {
                $updateFields[] = "updated_by = :updated_by";
                $updateParams['updated_by'] = $usuarioId;
                $sql = "UPDATE responsaveis SET " . implode(', ', $updateFields) . ", updated_at = :updated_at WHERE id = :id";
                self::execute($sql, $updateParams);
                $existente = self::fetchOne("SELECT * FROM responsaveis WHERE id = :id LIMIT 1", ['id' => $existente['id']]);
            }

            return [
                'id'       => (int)$existente['id'],
                'novo'     => false,
                'registro' => $existente
            ];
        }

        $titularId = !empty($dados['titular_id']) ? (int)$dados['titular_id'] : null;
        $parentesco = !empty($dados['parentesco']) ? trim($dados['parentesco']) : ($titularId ? 'co_responsavel' : 'titular');

        // Se não existe, cria novo registro com saldo 0.00 e sem senha (pendente de primeiro acesso)
        $now = date('Y-m-d H:i:s');
        $sql = "INSERT INTO responsaveis (
                    titular_id, parentesco,
                    cpf, nome, email, whatsapp, senha_hash,
                    saldo_atual, termos_aceitos_em, bloqueado_med,
                    created_by, updated_by, created_at, updated_at
                ) VALUES (
                    :titular_id, :parentesco,
                    :cpf, :nome, :email, :whatsapp, '',
                    0.00, NULL, 0,
                    :created_by, :updated_by, :created_at, :updated_at
                )";

        self::execute($sql, [
            'titular_id' => $titularId,
            'parentesco' => $parentesco,
            'cpf'        => $cleanCpf,
            'nome'       => trim($dados['nome'] ?? 'Responsável ' . substr($cleanCpf, 0, 3)),
            'email'      => trim($dados['email'] ?? ''),
            'whatsapp'   => trim($dados['whatsapp'] ?? ''),
            'created_by' => $usuarioId,
            'updated_by' => $usuarioId,
            'created_at' => $now,
            'updated_at' => $now
        ]);

        $newId = (int)self::lastInsertId();
        $novo = self::fetchOne("SELECT * FROM responsaveis WHERE id = :id LIMIT 1", ['id' => $newId]);

        return [
            'id'       => $newId,
            'novo'     => true,
            'registro' => $novo
        ];
    }

    /**
     * Lista responsáveis para seleção em formulários (sem truncamento por padrão)
     */
    public static function listarParaSelecao(string $busca = '', ?int $limite = null): array
    {
        $sql = "SELECT id, titular_id, parentesco, cpf, nome, whatsapp, saldo_atual FROM responsaveis";
        $params = [];

        $termo = trim($busca);
        if ($termo !== '') {
            $like = '%' . $termo . '%';
            $sql .= " WHERE nome LIKE :busca_nome OR cpf LIKE :busca_cpf";
            $params['busca_nome'] = $like;
            $params['busca_cpf'] = $like;
        }

        $sql .= " ORDER BY nome ASC";

        if ($limite !== null && $limite > 0) {
            $limiteSeguro = max(1, min(1000, $limite));
            $sql .= " LIMIT {$limiteSeguro}";
        }

        return self::fetchAll($sql, $params);
    }

    /**
     * Busca um responsável por ID sincronizando saldo e bloqueio MED com o titular da Conta Familiar
     */
    public static function buscarPorId(int $id): ?array
    {
        return self::fetchOne(
            "SELECT r.*,
                    COALESCE(rt.saldo_atual, r.saldo_atual) AS saldo_atual,
                    GREATEST(COALESCE(r.bloqueado_med, 0), COALESCE(rt.bloqueado_med, 0)) AS bloqueado_med
             FROM responsaveis r
             LEFT JOIN responsaveis rt ON rt.id = r.titular_id
             WHERE r.id = :id
             LIMIT 1",
            ['id' => $id]
        );
    }

    /**
     * Consulta o saldo atual em tempo real do responsável no banco
     */
    public static function consultarSaldo(int $id): float
    {
        $contaFamiliarId = (new self())->getContaFamiliarId($id);
        $resp = self::fetchOne("SELECT saldo_atual FROM responsaveis WHERE id = :id LIMIT 1", ['id' => $contaFamiliarId]);
        return (float)($resp['saldo_atual'] ?? 0.00);
    }

    /**
     * Verifica se o responsável está com bloqueio preventivo de contestação bancária (MED)
     */
    public static function isBloqueadoMed(int $id): bool
    {
        $contaFamiliarId = (new self())->getContaFamiliarId($id);
        $resp = self::fetchOne("SELECT bloqueado_med FROM responsaveis WHERE id = :id LIMIT 1", ['id' => $contaFamiliarId]);
        return (int)($resp['bloqueado_med'] ?? 0) === 1;
    }

    /**
     * Atualiza a flag de bloqueio MED do responsável e de toda a sua conta familiar
     */
    public static function definirBloqueioMed(int $id, bool $bloquear): bool
    {
        $contaFamiliarId = (new self())->getContaFamiliarId($id);
        return self::execute(
            "UPDATE responsaveis SET bloqueado_med = :bloqueado, updated_at = NOW() WHERE id = :id OR titular_id = :id2",
            ['bloqueado' => $bloquear ? 1 : 0, 'id' => $contaFamiliarId, 'id2' => $contaFamiliarId]
        ) > 0;
    }

    /**
     * Bloqueia preventivamente o responsável por contestação MED com auditoria
     */
    public static function bloquearMed(int $id, string $motivo = 'Bloqueio preventivo MED por saldo devedor', ?int $operadorId = null): bool
    {
        $resp = self::buscarPorId($id);
        if (!$resp) {
            return false;
        }

        self::definirBloqueioMed($id, true);

        // Trilha em logs_seguranca
        try {
            $ip = self::getClientIp();
            self::execute(
                "INSERT INTO logs_seguranca (evento, cpf_ou_usuario, detalhes_json, ip_origem, created_at)
                 VALUES (:evento, :cpf, :detalhes, :ip, NOW())",
                [
                    'evento'   => 'conta_bloqueada_med',
                    'cpf'      => $resp['cpf'],
                    'detalhes' => json_encode(['responsavel_id' => $id, 'motivo' => $motivo, 'operador_id' => $operadorId], JSON_UNESCAPED_UNICODE),
                    'ip'       => $ip
                ]
            );
        } catch (\Throwable $e) {}

        // Trilha em logs_auditoria se houver operador
        if ($operadorId) {
            try {
                $ip = self::getClientIp();
                self::execute(
                    "INSERT INTO logs_auditoria (operador_id, acao, tabela_afetada, registro_id, justificativa, ip_origem, created_at)
                     VALUES (:operador_id, :acao, :tabela_afetada, :registro_id, :justificativa, :ip, NOW())",
                    [
                        'operador_id'   => $operadorId,
                        'acao'          => 'bloqueio_med',
                        'tabela_afetada'=> 'responsaveis',
                        'registro_id'   => $id,
                        'justificativa' => $motivo,
                        'ip'            => $ip
                    ]
                );
            } catch (\Throwable $e) {}
        }

        return true;
    }

    /**
     * Remove o bloqueio MED de um responsável com justificativa e auditoria obrigatória
     */
    public static function desbloquearMed(int $id, ?int $operadorId = null, string $justificativa = 'Desbloqueio administrativo'): bool
    {
        $resp = self::buscarPorId($id);
        if (!$resp) {
            return false;
        }

        self::definirBloqueioMed($id, false);

        $ip = self::getClientIp();

        // 1. Grava em logs_auditoria
        if ($operadorId) {
            try {
                self::execute(
                    "INSERT INTO logs_auditoria (operador_id, acao, tabela_afetada, registro_id, justificativa, ip_origem, created_at)
                     VALUES (:operador_id, :acao, :tabela_afetada, :registro_id, :justificativa, :ip, NOW())",
                    [
                        'operador_id'   => $operadorId,
                        'acao'          => 'desbloqueio_med',
                        'tabela_afetada'=> 'responsaveis',
                        'registro_id'   => $id,
                        'justificativa' => $justificativa,
                        'ip'            => $ip
                    ]
                );
            } catch (\Throwable $e) {}
        }

        // 2. Grava em logs_seguranca
        try {
            self::execute(
                "INSERT INTO logs_seguranca (evento, cpf_ou_usuario, detalhes_json, ip_origem, created_at)
                 VALUES (:evento, :cpf, :detalhes, :ip, NOW())",
                [
                    'evento'   => 'conta_desbloqueada_med',
                    'cpf'      => $resp['cpf'],
                    'detalhes' => json_encode([
                        'responsavel_id' => $id,
                        'operador_id'    => $operadorId,
                        'justificativa'  => $justificativa,
                        'saldo_atual'    => $resp['saldo_atual']
                    ], JSON_UNESCAPED_UNICODE),
                    'ip'       => $ip
                ]
            );
        } catch (\Throwable $e) {}

        return true;
    }

    /**
     * Retorna a quantidade de famílias com saldo devedor ou bloqueadas por MED
     */
    public static function contarNegativadosMed(): int
    {
        $sql = "SELECT COUNT(*) AS total FROM responsaveis WHERE (titular_id IS NULL OR titular_id = 0) AND (bloqueado_med = 1 OR saldo_atual < 0)";
        $row = self::fetchOne($sql);
        return (int)($row['total'] ?? 0);
    }

    /**
     * Retorna o somatório de saldo devedor em aberto (valor monetário absoluto)
     */
    public static function somarSaldoDevedorMed(): float
    {
        $sql = "SELECT COALESCE(SUM(ABS(saldo_atual)), 0) AS total FROM responsaveis WHERE (titular_id IS NULL OR titular_id = 0) AND saldo_atual < 0";
        $row = self::fetchOne($sql);
        return (float)($row['total'] ?? 0.0);
    }

    /**
     * Retorna a listagem paginada de famílias com saldo devedor ou bloqueadas por MED (FSD Tela 8.4)
     */
    public static function listarNegativadosMed(array|string $filtros = [], int|string $pagina = 1, int $porPagina = 25): array
    {
        if (is_string($filtros)) {
            $status = is_string($pagina) ? $pagina : 'todos';
            $filtros = ['busca' => $filtros, 'status' => $status];
            $pagina = 1;
        }

        $where = ["(r.titular_id IS NULL OR r.titular_id = 0)"];
        $params = [];

        // Filtro por status
        $status = $filtros['status'] ?? 'todos';
        if (in_array($status, ['bloqueado', 'bloqueados'], true)) {
            $where[] = "r.bloqueado_med = 1";
        } elseif (in_array($status, ['negativo', 'negativos'], true)) {
            $where[] = "r.saldo_atual < 0";
        } elseif (in_array($status, ['regularizado', 'regularizados'], true)) {
            $where[] = "r.bloqueado_med = 0 AND r.saldo_atual >= 0";
        } else {
            // Padrão 'todos': todas as contas sob restrição MED (bloqueadas preventivamente ou com saldo devedor)
            $where[] = "(r.bloqueado_med = 1 OR r.saldo_atual < 0)";
        }

        // Filtro por busca de texto (Nome, CPF, E-mail, WhatsApp do responsável ou nome do dependente)
        if (!empty($filtros['busca'])) {
            $buscaLimpa = trim($filtros['busca']);
            $termo = '%' . $buscaLimpa . '%';
            $digitsOnly = preg_replace('/\D/', '', $buscaLimpa);

            $cpfClause = "r.cpf LIKE :b_cpf";
            $params['b_cpf'] = $termo;

            if (strlen($digitsOnly) >= 3) {
                $cpfClause .= " OR r.cpf LIKE :b_cpf_dig";
                $params['b_cpf_dig'] = '%' . $digitsOnly . '%';
            }

            $where[] = "(r.nome LIKE :b_nome OR {$cpfClause} OR r.email LIKE :b_email OR r.whatsapp LIKE :b_whats OR EXISTS (
                SELECT 1 FROM alunos a_sub WHERE a_sub.responsavel_id = r.id AND a_sub.nome LIKE :b_aluno
            ))";
            $params['b_nome'] = $termo;
            $params['b_email'] = $termo;
            $params['b_whats'] = $termo;
            $params['b_aluno'] = $termo;
        }

        $whereSql = !empty($where) ? implode(' AND ', $where) : '1=1';

        // 1. Contagem total de registros
        $countSql = "SELECT COUNT(*) AS total FROM responsaveis r WHERE {$whereSql}";
        $totalRow = self::fetchOne($countSql, $params);
        $total = (int)($totalRow['total'] ?? 0);

        // 2. Paginação
        $pagina = max(1, $pagina);
        $porPagina = max(5, min(100, $porPagina));
        $totalPaginas = (int)ceil($total / $porPagina);
        $offset = ($pagina - 1) * $porPagina;

        // 3. Consulta das famílias com dependentes e última data de estorno MED
        $sql = "SELECT r.*,
                       (SELECT MAX(created_at) FROM transacoes_carteira WHERE responsavel_id = r.id AND tipo_transacao = 'debito_contestacao_med') AS data_ultimo_estorno_med,
                       (SELECT COUNT(*) FROM alunos WHERE responsavel_id = r.id AND deleted_at IS NULL) AS total_alunos
                FROM responsaveis r
                WHERE {$whereSql}
                ORDER BY r.saldo_atual ASC, r.bloqueado_med DESC, r.nome ASC
                LIMIT {$porPagina} OFFSET {$offset}";

        $familias = self::fetchAll($sql, $params);

        // Anexa os dependentes matriculados a cada família
        $respModel = new self();
        foreach ($familias as &$fam) {
            $deps = $respModel->getDependentes((int)$fam['id']);
            $fam['dependentes'] = $deps;
            $nomesDeps = array_map(function($d) {
                return $d['nome'] . (!empty($d['nome_turma']) ? ' (' . $d['nome_turma'] . ')' : '');
            }, $deps);
            $fam['dependentes_str'] = !empty($nomesDeps) ? implode(', ', $nomesDeps) : 'Nenhum vinculado';
            $fam['saldo_atual_num'] = (float)$fam['saldo_atual'];
            $fam['saldo_atual_fmt'] = 'R$ ' . number_format($fam['saldo_atual'], 2, ',', '.');
            $fam['cpf_formatado'] = preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', str_pad($fam['cpf'], 11, '0', STR_PAD_LEFT));
            $fam['data_estorno_fmt'] = !empty($fam['data_ultimo_estorno_med']) ? date('d/m/Y H:i', strtotime($fam['data_ultimo_estorno_med'])) : '-';
        }
        unset($fam);

        return [
            'itens'         => $familias,
            'registros'     => $familias,
            'total'         => $total,
            'pagina'        => $pagina,
            'por_pagina'    => $porPagina,
            'total_paginas' => max(1, $totalPaginas)
        ];
    }

    /**
     * Retorna sugestões rápidas para autocomplete no painel MED
     */
    public static function buscarSugestoesMed(string $termo, int $limite = 10): array
    {
        $termoLimpo = trim($termo);
        if (empty($termoLimpo)) {
            return [];
        }

        $digitsOnly = preg_replace('/\D/', '', $termoLimpo);
        $like = '%' . $termoLimpo . '%';
        $params = [
            't1' => $like,
            't2' => $like,
            't3' => $like,
            't4' => $like,
            't5' => $like
        ];

        $cpfClause = "r.cpf LIKE :t2";
        if (strlen($digitsOnly) >= 3) {
            $cpfClause .= " OR r.cpf LIKE :t_dig";
            $params['t_dig'] = '%' . $digitsOnly . '%';
        }

        $limiteSeguro = max(1, min(200, $limite));
        $sql = "SELECT DISTINCT r.id, r.nome, r.cpf, r.email, r.whatsapp, r.saldo_atual, r.bloqueado_med
                FROM responsaveis r
                LEFT JOIN alunos a ON a.responsavel_id = r.id AND a.deleted_at IS NULL
                WHERE (r.nome LIKE :t1 OR {$cpfClause} OR r.email LIKE :t3 OR r.whatsapp LIKE :t4 OR a.nome LIKE :t5)
                ORDER BY (r.bloqueado_med = 1 OR r.saldo_atual < 0) DESC, r.nome ASC
                LIMIT {$limiteSeguro}";

        $linhas = self::fetchAll($sql, $params);

        $sugestoes = [];
        $respModel = new self();
        foreach ($linhas as $r) {
            $saldo = (float)$r['saldo_atual'];
            $isBloqueado = !empty($r['bloqueado_med']);
            $isNegativo = ($saldo < 0);

            $deps = $respModel->getDependentes((int)$r['id']);
            $nomesDeps = array_map(fn($d) => $d['nome'], $deps);
            $depsStr = !empty($nomesDeps) ? implode(', ', $nomesDeps) : 'Sem dependentes ativos';

            $badge = 'Regular';
            $badgeClass = 'badge bg-light text-secondary border';
            if ($isBloqueado) {
                $badge = 'Bloqueado MED';
                $badgeClass = 'badge bg-light text-secondary border';
            } elseif ($isNegativo) {
                $badge = 'Saldo Devedor';
                $badgeClass = 'badge bg-light text-secondary border';
            }

            $sugestoes[] = [
                'id'            => (int)$r['id'],
                'nome'          => $r['nome'],
                'nome_busca'    => $r['nome'],
                'cpf'           => preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', str_pad($r['cpf'], 11, '0', STR_PAD_LEFT)),
                'contato'       => $r['whatsapp'] ?: ($r['email'] ?: ''),
                'saldo'         => $saldo,
                'saldo_fmt'     => 'R$ ' . number_format($saldo, 2, ',', '.'),
                'bloqueado_med' => $isBloqueado,
                'is_negativado' => ($isBloqueado || $isNegativo),
                'badge'         => $badge,
                'badge_class'   => $badgeClass,
                'dependentes'   => $depsStr
            ];
        }

        return $sugestoes;
    }
}


