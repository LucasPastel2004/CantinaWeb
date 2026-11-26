<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Modelo de Domínio: Cobranças Pix (Portal da Família e PDV Balcão)
 *
 * Responsável pela persistência de cobranças Pix dinâmicas, mapeamento
 * entre txid interno e gateway_payment_id (Mercado Pago), e liquidação
 * contábil atômica com bloqueio pessimista (FOR UPDATE) e idempotência.
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Auth;
use App\Core\Model;
use App\Services\EmailService;
use App\Services\PixService;

if (!class_exists(Auth::class)) {
    require_once __DIR__ . '/../core/Auth.php';
}
if (!class_exists(Auditoria::class)) {
    require_once __DIR__ . '/Auditoria.php';
}
if (!class_exists(EmailService::class)) {
    require_once __DIR__ . '/../services/EmailService.php';
}
if (!class_exists(TransacaoCarteira::class)) {
    require_once __DIR__ . '/TransacaoCarteira.php';
}
if (!class_exists(Responsavel::class)) {
    require_once __DIR__ . '/Responsavel.php';
}

class CobrancaPix extends Model
{
    protected string $table = 'cobrancas_pix';
    protected string $primaryKey = 'id';
    protected bool $timestamps = false;
    protected bool $softDelete = false;

    public const ORIGEM_PORTAL_RECARGA = 'portal_recarga';
    public const ORIGEM_PDV_BALCAO     = 'pdv_balcao';

    public const STATUS_PENDENTE              = 'pendente';
    public const STATUS_AGUARDANDO_APROVACAO  = 'aguardando_aprovacao';
    public const STATUS_PAGO                  = 'pago';
    public const STATUS_EXPIRADO              = 'expirado';
    public const STATUS_CANCELADO             = 'cancelado';
    public const STATUS_REJEITADO             = 'rejeitado';
    public const STATUS_DEVOLVIDO_MED         = 'devolvido_med';

    private static ?bool $tabelaExisteCache = null;

    /**
     * Verifica de forma segura e cacheada se a tabela cobrancas_pix já existe
     */
    public static function tabelaExiste(): bool
    {
        if (self::$tabelaExisteCache !== null) {
            return self::$tabelaExisteCache;
        }

        try {
            $encontrada = self::fetchColumn("SHOW TABLES LIKE 'cobrancas_pix'");
            self::$tabelaExisteCache = !empty($encontrada);
        } catch (\Throwable $e) {
            self::$tabelaExisteCache = false;
        }

        return self::$tabelaExisteCache;
    }

    /**
     * Limpa o cache de existência da tabela (útil após migrações ou troca de conexão em testes)
     */
    public static function resetarCacheTabela(): void
    {
        self::$tabelaExisteCache = null;
    }

    /**
     * Registra ou atualiza uma cobrança Pix pelo txid
     */
    public static function registrar(array $dados): ?array
    {
        $txid = trim((string)($dados['txid'] ?? ''));
        if ($txid === '' || !self::tabelaExiste()) {
            return null;
        }

        $provedor = trim((string)($dados['provedor'] ?? 'mock'));
        $origem = ($dados['origem'] ?? self::ORIGEM_PORTAL_RECARGA) === self::ORIGEM_PDV_BALCAO
            ? self::ORIGEM_PDV_BALCAO
            : self::ORIGEM_PORTAL_RECARGA;
        $gatewayPaymentId = !empty($dados['gateway_payment_id']) ? trim((string)$dados['gateway_payment_id']) : null;
        $responsavelId = !empty($dados['responsavel_id']) ? (int)$dados['responsavel_id'] : null;
        $autorResponsavelId = !empty($dados['autor_responsavel_id']) ? (int)$dados['autor_responsavel_id'] : null;
        $operadorId = !empty($dados['operador_id']) ? (int)$dados['operador_id'] : null;
        $valor = round((float)($dados['valor'] ?? 0.0), 2);
        $descricao = mb_substr(trim((string)($dados['descricao'] ?? 'Recarga Carteira Cantina')), 0, 255, 'UTF-8');
        $copiaECola = (string)($dados['copia_e_cola'] ?? '');
        $status = self::normalizarStatus((string)($dados['status'] ?? self::STATUS_PENDENTE));

        $expiraRaw = $dados['expira_em'] ?? (time() + 900);
        $expiraEm = is_numeric($expiraRaw)
            ? date('Y-m-d H:i:s', (int)$expiraRaw)
            : (string)$expiraRaw;

        $payloadJson = null;
        if (isset($dados['payload_resposta_json'])) {
            $payloadJson = is_string($dados['payload_resposta_json'])
                ? $dados['payload_resposta_json']
                : json_encode($dados['payload_resposta_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $sql = "INSERT INTO cobrancas_pix (
                    txid, provedor, origem, gateway_payment_id,
                    responsavel_id, autor_responsavel_id, operador_id,
                    valor, descricao, copia_e_cola, status,
                    expira_em, payload_resposta_json, created_at, updated_at
                ) VALUES (
                    :txid, :provedor, :origem, :gateway_payment_id,
                    :responsavel_id, :autor_responsavel_id, :operador_id,
                    :valor, :descricao, :copia_e_cola, :status,
                    :expira_em, :payload_resposta_json, NOW(), NOW()
                )
                ON DUPLICATE KEY UPDATE
                    provedor = :u_provedor,
                    origem = :u_origem,
                    gateway_payment_id = :u_gateway_payment_id,
                    responsavel_id = :u_responsavel_id,
                    autor_responsavel_id = :u_autor_responsavel_id,
                    operador_id = :u_operador_id,
                    valor = :u_valor,
                    descricao = :u_descricao,
                    copia_e_cola = :u_copia_e_cola,
                    status = :u_status,
                    expira_em = :u_expira_em,
                    payload_resposta_json = :u_payload_resposta_json,
                    updated_at = NOW()";

        self::execute($sql, [
            'txid'                     => $txid,
            'provedor'                 => $provedor,
            'origem'                   => $origem,
            'gateway_payment_id'       => $gatewayPaymentId,
            'responsavel_id'           => $responsavelId,
            'autor_responsavel_id'     => $autorResponsavelId,
            'operador_id'              => $operadorId,
            'valor'                    => $valor,
            'descricao'                => $descricao,
            'copia_e_cola'             => $copiaECola,
            'status'                   => $status,
            'expira_em'                => $expiraEm,
            'payload_resposta_json'    => $payloadJson,
            'u_provedor'               => $provedor,
            'u_origem'                 => $origem,
            'u_gateway_payment_id'     => $gatewayPaymentId,
            'u_responsavel_id'         => $responsavelId,
            'u_autor_responsavel_id'   => $autorResponsavelId,
            'u_operador_id'            => $operadorId,
            'u_valor'                  => $valor,
            'u_descricao'              => $descricao,
            'u_copia_e_cola'           => $copiaECola,
            'u_status'                 => $status,
            'u_expira_em'              => $expiraEm,
            'u_payload_resposta_json'  => $payloadJson,
        ]);

        return self::buscarPorTxid($txid);
    }

    /**
     * Localiza uma cobrança pelo ID primário
     */
    public static function buscarPorId(int $id): ?array
    {
        if ($id <= 0 || !self::tabelaExiste()) {
            return null;
        }

        return self::fetchOne("SELECT * FROM cobrancas_pix WHERE id = :id LIMIT 1", ['id' => $id]);
    }

    /**
     * Localiza uma cobrança pelo txid interno
     */
    public static function buscarPorTxid(string $txid): ?array
    {
        $txid = trim($txid);
        if ($txid === '' || !self::tabelaExiste()) {
            return null;
        }

        return self::fetchOne("SELECT * FROM cobrancas_pix WHERE txid = :txid LIMIT 1", ['txid' => $txid]);
    }

    /**
     * Localiza uma cobrança pelo ID do pagamento no gateway externo (ex: Mercado Pago)
     */
    public static function buscarPorGatewayPaymentId(string $gatewayPaymentId): ?array
    {
        $gid = trim($gatewayPaymentId);
        if ($gid === '' || !self::tabelaExiste()) {
            return null;
        }

        return self::fetchOne(
            "SELECT * FROM cobrancas_pix WHERE gateway_payment_id = :gid ORDER BY id DESC LIMIT 1",
            ['gid' => $gid]
        );
    }

    /**
     * Retorna a cobrança pendente e ainda válida de uma conta familiar no Portal da Família
     */
    public static function buscarPendentePorResponsavel(int $contaFamiliarId): ?array
    {
        if ($contaFamiliarId <= 0 || !self::tabelaExiste()) {
            return null;
        }

        return self::fetchOne(
            "SELECT * FROM cobrancas_pix
             WHERE responsavel_id = :rid
               AND origem = :origem
               AND status = :status
               AND expira_em > NOW()
             ORDER BY id DESC
             LIMIT 1",
            [
                'rid'    => $contaFamiliarId,
                'origem' => self::ORIGEM_PORTAL_RECARGA,
                'status' => self::STATUS_PENDENTE,
            ]
        );
    }

    /**
     * Atualiza o status e metadados permitidos da cobrança Pix
     */
    public static function atualizarStatus(string $txid, string $status, array $extras = []): bool
    {
        $txid = trim($txid);
        if ($txid === '' || !self::tabelaExiste()) {
            return false;
        }

        $statusNormalizado = self::normalizarStatus($status);
        $sets = ['status = :status', 'updated_at = NOW()'];
        $params = [
            'status' => $statusNormalizado,
            'txid'   => $txid,
        ];

        $camposPermitidos = [
            'pago_em',
            'end_to_end_id',
            'transacao_carteira_id',
            'venda_balcao_id',
            'payload_resposta_json',
            'gateway_payment_id',
            'comprovante_path',
            'comprovante_nome_original',
            'comprovante_mime',
            'observacao_pagador',
            'informado_pago_em',
            'aprovado_por',
            'analisado_em',
            'motivo_rejeicao',
        ];

        foreach ($camposPermitidos as $campo) {
            if (array_key_exists($campo, $extras)) {
                $valor = $extras[$campo];
                if ($campo === 'payload_resposta_json' && is_array($valor)) {
                    $valor = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
                $sets[] = "{$campo} = :{$campo}";
                $params[$campo] = $valor;
            }
        }

        $sql = "UPDATE cobrancas_pix SET " . implode(', ', $sets) . " WHERE txid = :txid";
        return self::execute($sql, $params) > 0;
    }

    /**
     * Associa uma cobrança Pix de balcão à venda concluída no PDV
     */
    public static function vincularVendaBalcao(string $txid, int $vendaBalcaoId): bool
    {
        $txid = trim($txid);
        if ($txid === '' || $vendaBalcaoId <= 0 || !self::tabelaExiste()) {
            return false;
        }

        return self::execute(
            "UPDATE cobrancas_pix SET venda_balcao_id = :vid, updated_at = NOW() WHERE txid = :txid",
            [
                'vid'  => $vendaBalcaoId,
                'txid' => $txid,
            ]
        ) > 0;
    }

    /**
     * Marca como paga e auditada uma cobrança Pix do PDV Balcão em modo 100% manual
     */
    public static function marcarPagoPdvManual(string $txid, int $vendaBalcaoId, int $operadorId): bool
    {
        $txid = trim($txid);
        if ($txid === '' || $vendaBalcaoId <= 0 || !self::tabelaExiste()) {
            return false;
        }

        $pdo = self::getPdo();
        $stmt = $pdo->prepare(
            "UPDATE cobrancas_pix
             SET status = 'pago',
                 pago_em = COALESCE(pago_em, NOW()),
                 analisado_em = NOW(),
                 aprovado_por = :op,
                 venda_balcao_id = :vid,
                 updated_at = NOW()
             WHERE txid = :txid
               AND origem = :origem"
        );
        $stmt->execute([
            'op'     => $operadorId > 0 ? $operadorId : null,
            'vid'    => $vendaBalcaoId,
            'txid'   => $txid,
            'origem' => self::ORIGEM_PDV_BALCAO,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Conta quantas recargas Pix do Portal da Família aguardam conferência manual
     */
    public static function contarAguardandoAprovacao(): int
    {
        try {
            if (!self::tabelaExiste()) {
                return 0;
            }
            $total = self::fetchColumn(
                "SELECT COUNT(*) FROM cobrancas_pix WHERE origem = :origem AND status = :status",
                [
                    'origem' => self::ORIGEM_PORTAL_RECARGA,
                    'status' => self::STATUS_AGUARDANDO_APROVACAO,
                ]
            );
            return (int)$total;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Lista as últimas solicitações Pix da conta familiar para acompanhamento no Portal
     */
    public static function listarRecentesPorResponsavel(int $contaFamiliarId, int $limite = 10): array
    {
        if ($contaFamiliarId <= 0 || !self::tabelaExiste()) {
            return [];
        }

        $lim = max(1, min(50, $limite));
        return self::fetchAll(
            "SELECT cp.*, u.nome AS analisado_por_nome
             FROM cobrancas_pix cp
             LEFT JOIN usuarios u ON u.id = cp.aprovado_por
             WHERE cp.responsavel_id = :rid
               AND cp.origem = :origem
             ORDER BY cp.id DESC
             LIMIT {$lim}",
            [
                'rid'    => $contaFamiliarId,
                'origem' => self::ORIGEM_PORTAL_RECARGA,
            ]
        );
    }

    /**
     * Registra o aviso manual "Já fiz o Pix" (e comprovante opcional) enviado pelo responsável
     */
    public static function informarPagamentoManual(
        string $txid,
        int $contaFamiliarId,
        ?array $comprovante = null,
        ?string $observacao = null
    ): array {
        $txid = trim($txid);
        if ($txid === '' || $contaFamiliarId <= 0) {
            throw new \InvalidArgumentException('Parâmetros inválidos para informar pagamento Pix.');
        }

        if (!self::tabelaExiste()) {
            throw new \RuntimeException('Tabela de cobranças Pix indisponível.');
        }

        $pdo = self::getPdo();
        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        $antigoComprovante = null;

        try {
            $stmtLock = $pdo->prepare("SELECT * FROM cobrancas_pix WHERE txid = :txid FOR UPDATE");
            $stmtLock->execute(['txid' => $txid]);
            $cobranca = $stmtLock->fetch(\PDO::FETCH_ASSOC) ?: null;

            if (!$cobranca || ($cobranca['origem'] ?? '') !== self::ORIGEM_PORTAL_RECARGA) {
                throw new \DomainException('Solicitação de recarga Pix não localizada.');
            }

            $respModel = new Responsavel();
            $donoFamilia = !empty($cobranca['responsavel_id'])
                ? $respModel->getContaFamiliarId((int)$cobranca['responsavel_id'])
                : 0;
            if ($donoFamilia !== $contaFamiliarId) {
                throw new \DomainException('Acesso negado a esta solicitação Pix.');
            }

            $statusAtual = (string)($cobranca['status'] ?? '');
            if ($statusAtual === self::STATUS_PAGO) {
                if ($iniciouTransacao) {
                    $pdo->commit();
                }
                return [
                    'sucesso'   => true,
                    'ja_pago'   => true,
                    'status'    => self::STATUS_PAGO,
                    'cobranca'  => $cobranca,
                    'mensagem'  => 'Esta recarga Pix já foi aprovada e creditada na carteira.',
                ];
            }

            if (in_array($statusAtual, [self::STATUS_CANCELADO, self::STATUS_REJEITADO, self::STATUS_DEVOLVIDO_MED], true)) {
                throw new \DomainException('Esta cobrança Pix foi encerrada. Por favor, gere um novo código Pix.');
            }

            $obsLimpa = $observacao !== null ? mb_substr(trim($observacao), 0, 255, 'UTF-8') : null;
            if ($obsLimpa === '') {
                $obsLimpa = null;
            }

            $sets = [
                'status = :status',
                'informado_pago_em = COALESCE(informado_pago_em, NOW())',
                'updated_at = NOW()',
            ];
            $params = [
                'status' => self::STATUS_AGUARDANDO_APROVACAO,
                'txid'   => $txid,
            ];

            if ($obsLimpa !== null) {
                $sets[] = 'observacao_pagador = :obs';
                $params['obs'] = $obsLimpa;
            }

            if ($comprovante !== null && !empty($comprovante['path'])) {
                if (!empty($cobranca['comprovante_path']) && $cobranca['comprovante_path'] !== $comprovante['path']) {
                    $antigoComprovante = (string)$cobranca['comprovante_path'];
                }
                $sets[] = 'comprovante_path = :comp_path';
                $sets[] = 'comprovante_nome_original = :comp_nome';
                $sets[] = 'comprovante_mime = :comp_mime';
                $params['comp_path'] = mb_substr((string)$comprovante['path'], 0, 255, 'UTF-8');
                $params['comp_nome'] = mb_substr((string)($comprovante['nome_original'] ?? 'comprovante'), 0, 255, 'UTF-8');
                $params['comp_mime'] = mb_substr((string)($comprovante['mime'] ?? 'application/octet-stream'), 0, 100, 'UTF-8');
            }

            $stmtUp = $pdo->prepare("UPDATE cobrancas_pix SET " . implode(', ', $sets) . " WHERE txid = :txid");
            $stmtUp->execute($params);

            $cobrancaAtualizada = self::buscarPorTxid($txid);

            if ($iniciouTransacao) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Remove arquivo anterior substituído somente após o commit
        if ($antigoComprovante !== null) {
            self::removerArquivoComprovanteSeguro($antigoComprovante);
        }

        self::garantirPixService();
        $cobrancaCache = PixService::obterCobrancaCache($txid);
        if ($cobrancaCache) {
            $cobrancaCache['status'] = self::STATUS_AGUARDANDO_APROVACAO;
            $cobrancaCache['informado_pago_em'] = $cobrancaAtualizada['informado_pago_em'] ?? date('Y-m-d H:i:s');
            $cobrancaCache['tem_comprovante'] = !empty($cobrancaAtualizada['comprovante_path']);
            PixService::salvarCobrancaCache($txid, $cobrancaCache);
        }

        PixService::limparPendenciaSessaoEPonteiro($contaFamiliarId);

        Auth::logSecurityEvent('pix_manual_informado', $txid, [
            'txid'            => $txid,
            'responsavel_id'  => $contaFamiliarId,
            'tem_comprovante' => !empty($cobrancaAtualizada['comprovante_path']),
        ]);

        return [
            'sucesso'         => true,
            'ja_pago'         => false,
            'status'          => self::STATUS_AGUARDANDO_APROVACAO,
            'txid'            => $txid,
            'tem_comprovante' => !empty($cobrancaAtualizada['comprovante_path']),
            'cobranca'        => $cobrancaAtualizada,
            'mensagem'        => 'Aviso enviado com sucesso! A cantina conferirá o Pix no Nubank e liberará o saldo na carteira.',
        ];
    }

    /**
     * Aprova manualmente uma recarga Pix após conferência no extrato bancário (Nubank)
     * Garante atomicidade contábil e idempotência estrita via FOR UPDATE.
     */
    public static function aprovarManual(
        int $cobrancaId,
        int $operadorId,
        ?float $valorConfirmado = null,
        ?string $observacaoOperador = null
    ): array {
        if ($cobrancaId <= 0) {
            throw new \InvalidArgumentException('Identificador da solicitação Pix inválido.');
        }

        if (!self::tabelaExiste()) {
            throw new \RuntimeException('Tabela de cobranças Pix indisponível.');
        }

        $pdo = self::getPdo();
        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        $transacao = null;
        $cobranca = null;
        $valorEfetivo = 0.0;
        $valorOriginal = 0.0;

        try {
            $stmtLock = $pdo->prepare("SELECT * FROM cobrancas_pix WHERE id = :id FOR UPDATE");
            $stmtLock->execute(['id' => $cobrancaId]);
            $cobranca = $stmtLock->fetch(\PDO::FETCH_ASSOC) ?: null;

            if (!$cobranca || ($cobranca['origem'] ?? '') !== self::ORIGEM_PORTAL_RECARGA) {
                throw new \DomainException('Solicitação de recarga Pix não encontrada.');
            }

            $txid = (string)$cobranca['txid'];
            $statusAtual = (string)($cobranca['status'] ?? '');

            // 1. Idempotência estrita na cobrança
            if ($statusAtual === self::STATUS_PAGO) {
                $transacao = TransacaoCarteira::buscarPorReferencia($txid);
                if ($iniciouTransacao) {
                    $pdo->commit();
                }

                return [
                    'sucesso'       => true,
                    'ja_processado' => true,
                    'status'        => self::STATUS_PAGO,
                    'valor'         => (float)$cobranca['valor'],
                    'transacao'     => $transacao,
                    'cobranca'      => $cobranca,
                ];
            }

            if (in_array($statusAtual, [self::STATUS_CANCELADO, self::STATUS_REJEITADO, self::STATUS_DEVOLVIDO_MED], true)) {
                throw new \DomainException("Não é possível aprovar uma cobrança com status '{$statusAtual}'.");
            }

            // 2. Idempotência secundária no livro-razão da carteira
            $stmtTx = $pdo->prepare("SELECT * FROM transacoes_carteira WHERE referencia_id = :ref LIMIT 1 FOR UPDATE");
            $stmtTx->execute(['ref' => $txid]);
            $txExistente = $stmtTx->fetch(\PDO::FETCH_ASSOC) ?: null;

            if ($txExistente) {
                $stmtSync = $pdo->prepare(
                    "UPDATE cobrancas_pix
                     SET status = 'pago',
                         pago_em = COALESCE(pago_em, :pago_em),
                         analisado_em = COALESCE(analisado_em, NOW()),
                         aprovado_por = COALESCE(aprovado_por, :op),
                         transacao_carteira_id = COALESCE(transacao_carteira_id, :tx_id),
                         motivo_rejeicao = NULL,
                         updated_at = NOW()
                     WHERE id = :id"
                );
                $stmtSync->execute([
                    'pago_em' => $txExistente['created_at'] ?? date('Y-m-d H:i:s'),
                    'op'      => $operadorId > 0 ? $operadorId : null,
                    'tx_id'   => (int)$txExistente['id'],
                    'id'      => $cobrancaId,
                ]);
                $cobranca = self::buscarPorId($cobrancaId);

                if ($iniciouTransacao) {
                    $pdo->commit();
                }

                self::garantirPixService();
                PixService::sincronizarCachePago($txid, [
                    'responsavel_id' => (int)$txExistente['responsavel_id'],
                    'valor'          => (float)$txExistente['valor'],
                    'pago_em'        => $txExistente['created_at'] ?? date('Y-m-d H:i:s'),
                    'transacao_id'   => (int)$txExistente['id'],
                    'origem'         => self::ORIGEM_PORTAL_RECARGA,
                ]);

                return [
                    'sucesso'       => true,
                    'ja_processado' => true,
                    'status'        => self::STATUS_PAGO,
                    'valor'         => (float)$txExistente['valor'],
                    'transacao'     => $txExistente,
                    'cobranca'      => $cobranca,
                ];
            }

            $responsavelId = (int)($cobranca['responsavel_id'] ?? 0);
            if ($responsavelId <= 0) {
                throw new \DomainException('Responsável não identificado para liquidação da recarga Pix.');
            }

            $valorOriginal = round((float)$cobranca['valor'], 2);
            $valorEfetivo = ($valorConfirmado !== null && $valorConfirmado > 0)
                ? round($valorConfirmado, 2)
                : $valorOriginal;

            if ($valorEfetivo <= 0 || $valorEfetivo > 5000.00) {
                throw new \InvalidArgumentException('O valor confirmado para crédito deve estar entre R$ 0,01 e R$ 5.000,00.');
            }

            $descricao = sprintf('Recarga Pix Manual (Conferida) - Ref: %s', $txid);
            $transacao = TransacaoCarteira::creditar(
                $responsavelId,
                $valorEfetivo,
                TransacaoCarteira::TIPO_RECARGA_PIX,
                $descricao,
                $txid,
                null,
                $operadorId > 0 ? $operadorId : null
            );

            $agoraFmt = date('Y-m-d H:i:s');
            $stmtUp = $pdo->prepare(
                "UPDATE cobrancas_pix
                 SET status = 'pago',
                     valor = :valor,
                     pago_em = :pago_em,
                     analisado_em = :analisado_em,
                     aprovado_por = :op,
                     transacao_carteira_id = :tx_id,
                     motivo_rejeicao = NULL,
                     updated_at = NOW()
                 WHERE id = :id"
            );
            $stmtUp->execute([
                'valor'        => $valorEfetivo,
                'pago_em'      => $agoraFmt,
                'analisado_em' => $agoraFmt,
                'op'           => $operadorId > 0 ? $operadorId : null,
                'tx_id'        => (int)$transacao['id'],
                'id'           => $cobrancaId,
            ]);

            $partesJustificativa = [
                sprintf('Aprovação manual de recarga Pix (Ref: %s) no valor de R$ %s', $txid, number_format($valorEfetivo, 2, ',', '.')),
            ];
            if (abs($valorEfetivo - $valorOriginal) > 0.009) {
                $partesJustificativa[] = sprintf('Valor ajustado de R$ %s para R$ %s após conferência bancária', number_format($valorOriginal, 2, ',', '.'), number_format($valorEfetivo, 2, ',', '.'));
            }
            $obsOp = trim((string)($observacaoOperador ?? ''));
            if ($obsOp !== '') {
                $partesJustificativa[] = 'Obs: ' . $obsOp;
            }

            if ($operadorId > 0) {
                Auditoria::registrar(
                    $operadorId,
                    Auditoria::ACAO_APROVACAO_PIX_MANUAL,
                    'cobrancas_pix',
                    $cobrancaId,
                    implode(' | ', $partesJustificativa),
                    Auth::getClientIp()
                );
            }

            $cobranca = self::buscarPorId($cobrancaId);

            if ($iniciouTransacao) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Pós-commit: sincroniza cache, registra log de segurança e envia e-mail ao responsável
        $txid = (string)$cobranca['txid'];
        self::garantirPixService();
        PixService::sincronizarCachePago($txid, [
            'responsavel_id' => (int)($transacao['responsavel_id'] ?? $cobranca['responsavel_id']),
            'valor'          => $valorEfetivo,
            'pago_em'        => $cobranca['pago_em'] ?? date('Y-m-d H:i:s'),
            'transacao_id'   => (int)($transacao['id'] ?? 0),
            'origem'         => self::ORIGEM_PORTAL_RECARGA,
        ]);

        Auth::logSecurityEvent('pix_aprovacao_manual', $txid, [
            'cobranca_id'      => $cobrancaId,
            'txid'             => $txid,
            'operador_id'      => $operadorId,
            'responsavel_id'   => (int)($transacao['responsavel_id'] ?? 0),
            'valor_solicitado' => $valorOriginal,
            'valor_aprovado'   => $valorEfetivo,
            'saldo_resultante' => $transacao['saldo_resultante'] ?? null,
        ]);

        $titularId = (int)($transacao['responsavel_id'] ?? 0);
        if ($titularId > 0) {
            $resp = Responsavel::fetchOne(
                "SELECT nome, email FROM responsaveis WHERE id = :id LIMIT 1",
                ['id' => $titularId]
            );
            if ($resp && !empty($resp['email'])) {
                try {
                    (new EmailService())->sendRecargaConfirmada(
                        $resp['email'],
                        $valorEfetivo,
                        (float)($transacao['saldo_resultante'] ?? 0),
                        $resp['nome'] ?? ''
                    );
                } catch (\Throwable $we) {
                    error_log('[EMAIL_APROVACAO_PIX_ERROR] ' . $we->getMessage());
                }
            }
        }

        return [
            'sucesso'       => true,
            'ja_processado' => false,
            'status'        => self::STATUS_PAGO,
            'valor'         => $valorEfetivo,
            'transacao'     => $transacao,
            'cobranca'      => $cobranca,
        ];
    }

    /**
     * Rejeita manualmente uma solicitação de recarga Pix após conferência bancária
     */
    public static function rejeitarManual(int $cobrancaId, int $operadorId, string $motivo): array
    {
        if ($cobrancaId <= 0) {
            throw new \InvalidArgumentException('Identificador da solicitação Pix inválido.');
        }

        $motivoLimpo = mb_substr(trim($motivo), 0, 255, 'UTF-8');
        if (mb_strlen($motivoLimpo, 'UTF-8') < 5) {
            throw new \InvalidArgumentException('Informe um motivo com pelo menos 5 caracteres para rejeitar a solicitação.');
        }

        if (!self::tabelaExiste()) {
            throw new \RuntimeException('Tabela de cobranças Pix indisponível.');
        }

        $pdo = self::getPdo();
        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        $cobranca = null;

        try {
            $stmtLock = $pdo->prepare("SELECT * FROM cobrancas_pix WHERE id = :id FOR UPDATE");
            $stmtLock->execute(['id' => $cobrancaId]);
            $cobranca = $stmtLock->fetch(\PDO::FETCH_ASSOC) ?: null;

            if (!$cobranca || ($cobranca['origem'] ?? '') !== self::ORIGEM_PORTAL_RECARGA) {
                throw new \DomainException('Solicitação de recarga Pix não encontrada.');
            }

            $statusAtual = (string)($cobranca['status'] ?? '');
            if (in_array($statusAtual, [self::STATUS_PAGO, self::STATUS_DEVOLVIDO_MED], true)) {
                throw new \DomainException('Não é possível rejeitar uma recarga Pix que já foi aprovada ou liquidada.');
            }

            $txid = (string)$cobranca['txid'];
            $stmtUp = $pdo->prepare(
                "UPDATE cobrancas_pix
                 SET status = 'rejeitado',
                     aprovado_por = :op,
                     analisado_em = NOW(),
                     motivo_rejeicao = :motivo,
                     updated_at = NOW()
                 WHERE id = :id"
            );
            $stmtUp->execute([
                'op'     => $operadorId > 0 ? $operadorId : null,
                'motivo' => $motivoLimpo,
                'id'     => $cobrancaId,
            ]);

            if ($operadorId > 0) {
                Auditoria::registrar(
                    $operadorId,
                    Auditoria::ACAO_REJEICAO_PIX_MANUAL,
                    'cobrancas_pix',
                    $cobrancaId,
                    sprintf('Rejeição manual de recarga Pix (Ref: %s): %s', $txid, $motivoLimpo),
                    Auth::getClientIp()
                );
            }

            $cobranca = self::buscarPorId($cobrancaId);

            if ($iniciouTransacao) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $txid = (string)$cobranca['txid'];
        $respId = (int)($cobranca['responsavel_id'] ?? 0);

        self::garantirPixService();
        $cobrancaCache = PixService::obterCobrancaCache($txid);
        if ($cobrancaCache) {
            $cobrancaCache['status'] = self::STATUS_REJEITADO;
            $cobrancaCache['motivo_rejeicao'] = $motivoLimpo;
            PixService::salvarCobrancaCache($txid, $cobrancaCache);
        }
        PixService::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);

        Auth::logSecurityEvent('pix_rejeicao_manual', $txid, [
            'cobranca_id'    => $cobrancaId,
            'txid'           => $txid,
            'operador_id'    => $operadorId,
            'responsavel_id' => $respId,
            'motivo'         => $motivoLimpo,
        ]);

        if ($respId > 0) {
            $resp = Responsavel::fetchOne(
                "SELECT nome, email FROM responsaveis WHERE id = :id LIMIT 1",
                ['id' => $respId]
            );
            if ($resp && !empty($resp['email'])) {
                try {
                    (new EmailService())->sendRecargaRejeitada(
                        $resp['email'],
                        (float)$cobranca['valor'],
                        $motivoLimpo,
                        $resp['nome'] ?? ''
                    );
                } catch (\Throwable $we) {
                    error_log('[EMAIL_REJEICAO_PIX_ERROR] ' . $we->getMessage());
                }
            }
        }

        return [
            'sucesso'  => true,
            'status'   => self::STATUS_REJEITADO,
            'motivo'   => $motivoLimpo,
            'cobranca' => $cobranca,
        ];
    }

    /**
     * Marca uma cobrança Pix anteriormente aprovada/paga como estornada/contestada (devolvido_med),
     * preservando aprovado_por e registrando o motivo no campo motivo_rejeicao.
     */
    public static function marcarDevolvidoMed(int $cobrancaId, string $motivo): bool
    {
        if (!self::tabelaExiste() || $cobrancaId <= 0) {
            return false;
        }

        $cobranca = self::buscarPorId($cobrancaId);
        if (!$cobranca || ($cobranca['status'] ?? '') !== self::STATUS_PAGO) {
            return false;
        }

        $motivoLimpo = mb_substr(trim($motivo), 0, 255);
        $pdo = self::getPdo();

        $stmt = $pdo->prepare(
            "UPDATE cobrancas_pix
             SET status = :status_novo,
                 motivo_rejeicao = :motivo,
                 updated_at = NOW()
             WHERE id = :id AND status = :status_pago"
        );
        $stmt->execute([
            'status_novo' => self::STATUS_DEVOLVIDO_MED,
            'motivo'      => $motivoLimpo,
            'id'          => $cobrancaId,
            'status_pago' => self::STATUS_PAGO,
        ]);

        if ($stmt->rowCount() > 0) {
            $txid = (string)($cobranca['txid'] ?? '');
            if ($txid !== '') {
                self::garantirPixService();
                $cache = PixService::obterCobrancaCache($txid);
                if ($cache) {
                    $cache['status'] = self::STATUS_DEVOLVIDO_MED;
                    $cache['motivo_rejeicao'] = $motivoLimpo;
                    PixService::salvarCobrancaCache($txid, $cache);
                }
            }
            return true;
        }

        return false;
    }

    /**
     * Lista solicitações de recarga Pix do Portal para conferência no Painel Financeiro
     * (Respeita estritamente ATTR_EMULATE_PREPARES => false sem repetir placeholders)
     */
    public static function listarParaAprovacao(array $filtros = [], int $pagina = 1, int $porPagina = 25): array
    {
        $contadoresVazios = [
            'aguardando_aprovacao' => 0,
            'valor_aguardando'     => 0.0,
            'pendente'             => 0,
            'aprovadas_hoje_qtd'   => 0,
            'aprovadas_hoje_valor' => 0.0,
            'devolvido_med'        => 0,
        ];

        if (!self::tabelaExiste()) {
            return [
                'itens'         => [],
                'total'         => 0,
                'pagina'        => 1,
                'por_pagina'    => $porPagina,
                'total_paginas' => 1,
                'contadores'    => $contadoresVazios,
            ];
        }

        $pdo = self::getPdo();

        // 1. Contadores rápidos da fila
        $stmtStats = $pdo->prepare(
            "SELECT
                SUM(CASE WHEN status = 'aguardando_aprovacao' THEN 1 ELSE 0 END) AS aguardando_qtd,
                COALESCE(SUM(CASE WHEN status = 'aguardando_aprovacao' THEN valor ELSE 0 END), 0) AS aguardando_valor,
                SUM(CASE WHEN status = 'pendente' AND expira_em > NOW() THEN 1 ELSE 0 END) AS pendentes_qtd,
                SUM(CASE WHEN status = 'pago' AND DATE(pago_em) = CURDATE() THEN 1 ELSE 0 END) AS aprovadas_hoje_qtd,
                COALESCE(SUM(CASE WHEN status = 'pago' AND DATE(pago_em) = CURDATE() THEN valor ELSE 0 END), 0) AS aprovadas_hoje_valor,
                SUM(CASE WHEN status = 'devolvido_med' THEN 1 ELSE 0 END) AS devolvidas_qtd
             FROM cobrancas_pix
             WHERE origem = :origem"
        );
        $stmtStats->execute(['origem' => self::ORIGEM_PORTAL_RECARGA]);
        $statsRow = $stmtStats->fetch(\PDO::FETCH_ASSOC) ?: [];

        $contadores = [
            'aguardando_aprovacao' => (int)($statsRow['aguardando_qtd'] ?? 0),
            'valor_aguardando'     => (float)($statsRow['aguardando_valor'] ?? 0.0),
            'pendente'             => (int)($statsRow['pendentes_qtd'] ?? 0),
            'aprovadas_hoje_qtd'   => (int)($statsRow['aprovadas_hoje_qtd'] ?? 0),
            'aprovadas_hoje_valor' => (float)($statsRow['aprovadas_hoje_valor'] ?? 0.0),
            'devolvido_med'        => (int)($statsRow['devolvidas_qtd'] ?? 0),
        ];

        // 2. Filtros dinâmicos (sem repetição de placeholders)
        $statusFiltro = trim((string)($filtros['status'] ?? self::STATUS_AGUARDANDO_APROVACAO));
        $statusValidos = ['aguardando_aprovacao', 'pendente', 'pago', 'rejeitado', 'devolvido_med', 'expirado', 'cancelado', 'todos'];
        if (!in_array($statusFiltro, $statusValidos, true)) {
            $statusFiltro = self::STATUS_AGUARDANDO_APROVACAO;
        }

        $busca = trim((string)($filtros['busca'] ?? ''));
        $dataInicio = trim((string)($filtros['data_inicio'] ?? ''));
        $dataFim = trim((string)($filtros['data_fim'] ?? ''));

        $where = ['cp.origem = :origem'];
        $params = ['origem' => self::ORIGEM_PORTAL_RECARGA];

        if ($statusFiltro !== 'todos') {
            $where[] = 'cp.status = :status';
            $params['status'] = $statusFiltro;
        }

        if ($busca !== '') {
            $like = '%' . $busca . '%';
            $where[] = "(
                r.nome LIKE :busca1
                OR r.cpf LIKE :busca2
                OR cp.txid LIKE :busca3
                OR EXISTS (
                    SELECT 1 FROM alunos a2
                    WHERE a2.responsavel_id = cp.responsavel_id
                      AND a2.deleted_at IS NULL
                      AND (a2.nome LIKE :busca4 OR a2.matricula LIKE :busca5)
                )
            )";
            $params['busca1'] = $like;
            $params['busca2'] = $like;
            $params['busca3'] = $like;
            $params['busca4'] = $like;
            $params['busca5'] = $like;
        }

        if ($dataInicio !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicio)) {
            $where[] = 'DATE(COALESCE(cp.informado_pago_em, cp.created_at)) >= :data_ini';
            $params['data_ini'] = $dataInicio;
        }

        if ($dataFim !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFim)) {
            $where[] = 'DATE(COALESCE(cp.informado_pago_em, cp.created_at)) <= :data_fim';
            $params['data_fim'] = $dataFim;
        }

        $whereSql = implode(' AND ', $where);
        $joinsSql = "FROM cobrancas_pix cp
                     LEFT JOIN responsaveis r ON r.id = cp.responsavel_id
                     LEFT JOIN responsaveis ra ON ra.id = cp.autor_responsavel_id
                     LEFT JOIN usuarios u ON u.id = cp.aprovado_por";

        $stmtCount = $pdo->prepare("SELECT COUNT(*) {$joinsSql} WHERE {$whereSql}");
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $porPagina = max(5, min(100, $porPagina));
        $totalPaginas = max(1, (int)ceil($total / $porPagina));
        $pagina = max(1, min($totalPaginas, $pagina));
        $offset = ($pagina - 1) * $porPagina;

        $orderBy = ($statusFiltro === self::STATUS_AGUARDANDO_APROVACAO)
            ? 'COALESCE(cp.informado_pago_em, cp.created_at) ASC, cp.id ASC'
            : "CASE WHEN cp.status = 'aguardando_aprovacao' THEN 0 ELSE 1 END ASC, COALESCE(cp.analisado_em, cp.informado_pago_em, cp.created_at) DESC, cp.id DESC";

        $sqlLista = "SELECT
                        cp.*,
                        r.nome AS responsavel_nome,
                        r.cpf AS responsavel_cpf,
                        r.email AS responsavel_email,
                        r.whatsapp AS responsavel_whatsapp,
                        ra.nome AS autor_nome,
                        u.nome AS analisado_por_nome,
                        (
                            SELECT GROUP_CONCAT(a.nome ORDER BY a.nome SEPARATOR ', ')
                            FROM alunos a
                            WHERE a.responsavel_id = cp.responsavel_id
                              AND a.deleted_at IS NULL
                              AND a.ativo = 1
                        ) AS dependentes_nomes
                     {$joinsSql}
                     WHERE {$whereSql}
                     ORDER BY {$orderBy}
                     LIMIT {$porPagina} OFFSET {$offset}";

        $stmtLista = $pdo->prepare($sqlLista);
        $stmtLista->execute($params);
        $itens = $stmtLista->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return [
            'itens'         => $itens,
            'total'         => $total,
            'pagina'        => $pagina,
            'por_pagina'    => $porPagina,
            'total_paginas' => $totalPaginas,
            'contadores'    => $contadores,
        ];
    }

    /**
     * Resolve e valida com segurança um arquivo de comprovante Pix privado no disco
     */
    public static function resolverArquivoComprovante(array $cobrancaDb): ?array
    {
        $nomeRel = basename(trim((string)($cobrancaDb['comprovante_path'] ?? '')));
        if ($nomeRel === '') {
            return null;
        }

        $baseDir = realpath(__DIR__ . '/../../storage/uploads/private/comprovantes_pix');
        $caminhoReal = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $nomeRel) : false;

        if ($baseDir === false || $caminhoReal === false || !str_starts_with($caminhoReal, $baseDir . DIRECTORY_SEPARATOR) || !is_file($caminhoReal)) {
            return null;
        }

        $mimesSeguros = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $mime = (string)($cobrancaDb['comprovante_mime'] ?? '');
        if (!in_array($mime, $mimesSeguros, true)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string)finfo_file($finfo, $caminhoReal) : 'application/octet-stream';
            if ($finfo) {
                finfo_close($finfo);
            }
        }
        if (!in_array($mime, $mimesSeguros, true)) {
            $mime = 'application/octet-stream';
        }

        $nomeLimpo = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string)($cobrancaDb['comprovante_nome_original'] ?? $nomeRel)));

        return [
            'caminho'       => $caminhoReal,
            'mime'          => $mime,
            'nome_download' => $nomeLimpo,
            'tamanho'       => (int)filesize($caminhoReal),
        ];
    }

    /**
     * Remove arquivo de comprovante privado antigo somente dentro do diretório seguro permitido
     */
    private static function removerArquivoComprovanteSeguro(string $nomeRelativo): void
    {
        $baseDir = realpath(__DIR__ . '/../../storage/uploads/private/comprovantes_pix');
        if ($baseDir === false) {
            return;
        }
        $nomeSeguro = basename(trim($nomeRelativo));
        if ($nomeSeguro === '' || $nomeSeguro === '.' || $nomeSeguro === '..') {
            return;
        }
        $caminho = realpath($baseDir . DIRECTORY_SEPARATOR . $nomeSeguro);
        if ($caminho !== false && str_starts_with($caminho, $baseDir . DIRECTORY_SEPARATOR) && is_file($caminho)) {
            @unlink($caminho);
        }
    }

    /**
     * Liquida atomicamente uma cobrança Pix confirmada pelo banco/gateway.
     * Garante idempotência estrita via SELECT ... FOR UPDATE mesmo sob
     * concorrência entre Webhook e Polling em tempo real.
     */
    public static function liquidarPagamentoConfirmado(
        string $txid,
        float $valorPago,
        ?string $endToEndId = null,
        ?array $payloadGateway = null,
        ?int $responsavelFallbackId = null,
        bool $enviarEmail = true
    ): array {
        $txid = trim($txid);
        if ($txid === '') {
            throw new \InvalidArgumentException('Identificador txid inválido para liquidação Pix.');
        }

        $pdo = self::getPdo();
        $iniciouTransacao = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $iniciouTransacao = true;
        }

        $cobranca = null;
        $origem = self::ORIGEM_PORTAL_RECARGA;
        $transacao = null;
        $jaProcessado = false;
        $valorDivergente = false;
        $valorOriginalEsperado = 0.0;
        $valorEfetivo = 0.0;
        $responsavelId = 0;

        try {
            $temTabela = self::tabelaExiste();
            if ($temTabela) {
                $stmtLock = $pdo->prepare("SELECT * FROM cobrancas_pix WHERE txid = :txid FOR UPDATE");
                $stmtLock->execute(['txid' => $txid]);
                $cobranca = $stmtLock->fetch(\PDO::FETCH_ASSOC) ?: null;
                if ($cobranca) {
                    $origem = $cobranca['origem'] ?? self::ORIGEM_PORTAL_RECARGA;
                }
            }

            // 1. Idempotência se a cobrança já está marcada como paga
            if ($cobranca && ($cobranca['status'] ?? '') === self::STATUS_PAGO) {
                if ($origem === self::ORIGEM_PORTAL_RECARGA) {
                    $transacao = TransacaoCarteira::buscarPorReferencia($txid);
                }
                if ($iniciouTransacao) {
                    $pdo->commit();
                }

                self::garantirPixService();
                PixService::sincronizarCachePago($txid, [
                    'responsavel_id' => $cobranca['responsavel_id'] ?? $responsavelFallbackId,
                    'valor'          => (float)$cobranca['valor'],
                    'pago_em'        => $cobranca['pago_em'] ?? date('Y-m-d H:i:s'),
                    'transacao_id'   => $transacao['id'] ?? $cobranca['transacao_carteira_id'] ?? null,
                    'end_to_end_id'  => $cobranca['end_to_end_id'] ?? $endToEndId,
                    'origem'         => $origem,
                ]);

                return [
                    'sucesso'       => true,
                    'ja_processado' => true,
                    'status'        => self::STATUS_PAGO,
                    'origem'        => $origem,
                    'valor'         => (float)$cobranca['valor'],
                    'transacao'     => $transacao,
                    'cobranca'      => $cobranca,
                ];
            }

            // 2. Idempotência secundária no livro-razão da carteira (portal_recarga)
            if ($origem === self::ORIGEM_PORTAL_RECARGA) {
                $stmtTx = $pdo->prepare("SELECT * FROM transacoes_carteira WHERE referencia_id = :ref LIMIT 1 FOR UPDATE");
                $stmtTx->execute(['ref' => $txid]);
                $txExistente = $stmtTx->fetch(\PDO::FETCH_ASSOC) ?: null;

                if ($txExistente) {
                    if ($cobranca && $temTabela) {
                        $stmtSync = $pdo->prepare(
                            "UPDATE cobrancas_pix
                             SET status = 'pago',
                                 pago_em = COALESCE(pago_em, :pago_em),
                                 end_to_end_id = COALESCE(end_to_end_id, :e2e),
                                 transacao_carteira_id = COALESCE(transacao_carteira_id, :tx_id),
                                 updated_at = NOW()
                             WHERE txid = :txid"
                        );
                        $stmtSync->execute([
                            'pago_em' => $txExistente['created_at'] ?? date('Y-m-d H:i:s'),
                            'e2e'     => $endToEndId,
                            'tx_id'   => (int)$txExistente['id'],
                            'txid'    => $txid,
                        ]);
                        $cobranca = self::buscarPorTxid($txid);
                    }

                    if ($iniciouTransacao) {
                        $pdo->commit();
                    }

                    self::garantirPixService();
                    PixService::sincronizarCachePago($txid, [
                        'responsavel_id' => (int)$txExistente['responsavel_id'],
                        'valor'          => (float)$txExistente['valor'],
                        'pago_em'        => $txExistente['created_at'] ?? date('Y-m-d H:i:s'),
                        'transacao_id'   => (int)$txExistente['id'],
                        'end_to_end_id'  => $endToEndId,
                        'origem'         => $origem,
                    ]);

                    return [
                        'sucesso'       => true,
                        'ja_processado' => true,
                        'status'        => self::STATUS_PAGO,
                        'origem'        => $origem,
                        'valor'         => (float)$txExistente['valor'],
                        'transacao'     => $txExistente,
                        'cobranca'      => $cobranca,
                    ];
                }
            }

            $valorEfetivo = $valorPago > 0
                ? round($valorPago, 2)
                : round((float)($cobranca['valor'] ?? 0.0), 2);

            if ($valorEfetivo <= 0) {
                throw new \DomainException('Valor inválido para liquidação da cobrança Pix.');
            }

            if ($cobranca && abs($valorEfetivo - (float)$cobranca['valor']) > 0.01) {
                $valorDivergente = true;
                $valorOriginalEsperado = (float)$cobranca['valor'];
            }

            $payloadJson = $payloadGateway !== null
                ? json_encode($payloadGateway, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
            $agoraFmt = date('Y-m-d H:i:s');

            if ($origem === self::ORIGEM_PDV_BALCAO) {
                // PDV Balcão: confirma apenas a cobrança, sem creditar carteira de responsável
                if ($cobranca && $temTabela) {
                    $stmtUpPdv = $pdo->prepare(
                        "UPDATE cobrancas_pix
                         SET status = 'pago',
                             pago_em = :pago_em,
                             end_to_end_id = COALESCE(:e2e, end_to_end_id),
                             payload_resposta_json = COALESCE(:payload, payload_resposta_json),
                             updated_at = NOW()
                         WHERE txid = :txid"
                    );
                    $stmtUpPdv->execute([
                        'pago_em' => $agoraFmt,
                        'e2e'     => $endToEndId,
                        'payload' => $payloadJson,
                        'txid'    => $txid,
                    ]);
                    $cobranca = self::buscarPorTxid($txid);
                }
            } else {
                // Portal da Família: credita atomicamente na carteira familiar
                $responsavelId = (int)($cobranca['responsavel_id'] ?? $responsavelFallbackId ?? 0);
                if ($responsavelId <= 0) {
                    throw new \DomainException('Responsável não identificado para liquidação da recarga Pix.');
                }

                $descricao = sprintf('Recarga Pix Online - Ref: %s', $txid);
                if (!empty($endToEndId)) {
                    $descricao .= ' - E2E: ' . substr($endToEndId, -8);
                }

                $transacao = TransacaoCarteira::creditar(
                    $responsavelId,
                    $valorEfetivo,
                    TransacaoCarteira::TIPO_RECARGA_PIX,
                    $descricao,
                    $txid
                );

                if ($cobranca && $temTabela) {
                    $stmtUpPortal = $pdo->prepare(
                        "UPDATE cobrancas_pix
                         SET status = 'pago',
                             pago_em = :pago_em,
                             end_to_end_id = COALESCE(:e2e, end_to_end_id),
                             transacao_carteira_id = :tx_id,
                             payload_resposta_json = COALESCE(:payload, payload_resposta_json),
                             updated_at = NOW()
                         WHERE txid = :txid"
                    );
                    $stmtUpPortal->execute([
                        'pago_em' => $agoraFmt,
                        'e2e'     => $endToEndId,
                        'tx_id'   => (int)$transacao['id'],
                        'payload' => $payloadJson,
                        'txid'    => $txid,
                    ]);
                    $cobranca = self::buscarPorTxid($txid);
                }
            }

            if ($iniciouTransacao) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciouTransacao && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Pós-commit: sincroniza cache local, registra logs e envia e-mail
        self::garantirPixService();
        PixService::sincronizarCachePago($txid, [
            'responsavel_id' => $transacao['responsavel_id'] ?? ($cobranca['responsavel_id'] ?? $responsavelFallbackId ?? 0),
            'valor'          => $valorEfetivo,
            'pago_em'        => $agoraFmt,
            'transacao_id'   => $transacao['id'] ?? null,
            'end_to_end_id'  => $endToEndId,
            'origem'         => $origem,
        ]);

        if ($valorDivergente) {
            Auth::logSecurityEvent('pix_valor_divergente', $txid, [
                'txid'           => $txid,
                'origem'         => $origem,
                'valor_esperado' => $valorOriginalEsperado,
                'valor_pago'     => $valorEfetivo,
            ]);
        }

        Auth::logSecurityEvent('pix_liquidado', $txid, [
            'txid'             => $txid,
            'origem'           => $origem,
            'provedor'         => $cobranca['provedor'] ?? PixService::getProvedor(),
            'responsavel_id'   => $transacao['responsavel_id'] ?? null,
            'valor'            => $valorEfetivo,
            'transacao_id'     => $transacao['id'] ?? null,
            'saldo_resultante' => $transacao['saldo_resultante'] ?? null,
        ]);

        if ($origem === self::ORIGEM_PORTAL_RECARGA && !$jaProcessado && $enviarEmail && $transacao) {
            $titularId = (int)$transacao['responsavel_id'];
            $resp = Responsavel::fetchOne(
                "SELECT nome, email FROM responsaveis WHERE id = :id LIMIT 1",
                ['id' => $titularId]
            );
            if ($resp && !empty($resp['email'])) {
                try {
                    $emailService = new EmailService();
                    $emailService->sendRecargaConfirmada(
                        $resp['email'],
                        $valorEfetivo,
                        (float)$transacao['saldo_resultante'],
                        $resp['nome'] ?? ''
                    );
                } catch (\Throwable $we) {
                    error_log('[EMAIL_NOTIFY_ERROR] ' . $we->getMessage());
                }
            }
        }

        return [
            'sucesso'       => true,
            'ja_processado' => false,
            'status'        => self::STATUS_PAGO,
            'origem'        => $origem,
            'valor'         => $valorEfetivo,
            'transacao'     => $transacao,
            'cobranca'      => $cobranca,
        ];
    }

    private static function normalizarStatus(string $status): string
    {
        $validos = [
            self::STATUS_PENDENTE,
            self::STATUS_AGUARDANDO_APROVACAO,
            self::STATUS_PAGO,
            self::STATUS_EXPIRADO,
            self::STATUS_CANCELADO,
            self::STATUS_REJEITADO,
            self::STATUS_DEVOLVIDO_MED,
        ];
        $limpo = strtolower(trim($status));
        return in_array($limpo, $validos, true) ? $limpo : self::STATUS_PENDENTE;
    }

    /**
     * Garante carregamento tardio de PixService apenas quando necessário (sem ciclo em load-time)
     */
    private static function garantirPixService(): void
    {
        if (!class_exists(PixService::class)) {
            $path = realpath(__DIR__ . '/../services/PixService.php') ?: (__DIR__ . '/../services/PixService.php');
            require_once $path;
        }
    }
}
