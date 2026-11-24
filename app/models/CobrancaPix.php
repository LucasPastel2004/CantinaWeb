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

    public const STATUS_PENDENTE      = 'pendente';
    public const STATUS_PAGO          = 'pago';
    public const STATUS_EXPIRADO      = 'expirado';
    public const STATUS_CANCELADO     = 'cancelado';
    public const STATUS_REJEITADO     = 'rejeitado';
    public const STATUS_DEVOLVIDO_MED = 'devolvido_med';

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
            self::STATUS_PAGO,
            self::STATUS_EXPIRADO,
            self::STATUS_CANCELADO,
            self::STATUS_REJEITADO,
            self::STATUS_DEVOLVIDO_MED,
        ];
        $limpo = strtolower(trim($status));
        return in_array($limpo, $validos, true) ? $limpo : self::STATUS_PENDENTE;
    }
}
