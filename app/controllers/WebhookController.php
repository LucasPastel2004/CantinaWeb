<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador de Integração: Webhooks Bancários
 * 
 * Ponto de recepção assíncrono para notificações de pagamento Pix dinâmico,
 * validação de autenticidade, garantia de idempotência, conciliação contábil
 * atômica e disparo de mensagens no WhatsApp.
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Controllers;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Controller;
use App\Core\Auth;
use App\Models\CobrancaPix;
use App\Models\TransacaoCarteira;
use App\Models\Responsavel;
use App\Services\MercadoPagoService;
use App\Services\PixService;
use App\Services\EmailService;

if (!class_exists(CobrancaPix::class)) {
    require_once __DIR__ . '/../models/CobrancaPix.php';
}
if (!class_exists(MercadoPagoService::class)) {
    require_once __DIR__ . '/../services/MercadoPagoService.php';
}

class WebhookController extends Controller
{
    /**
     * Endpoint de recepção de notificações de pagamento Pix (Mercado Pago, BACEN/Efí e Genérico)
     * Rota: POST /webhook/pix
     */
    public function pix(): void
    {
        // Headers HTTP em minúsculas
        $headers = array_change_key_case(getallheaders() ?: [], CASE_LOWER);
        $rawBody = file_get_contents('php://input') ?: '';
        $queryToken = $_GET['token'] ?? null;
        $rawQueryString = $_SERVER['QUERY_STRING'] ?? '';

        // Verifica se é notificação oficial do Mercado Pago (Webhook v1 ou IPN)
        $mpNotif = MercadoPagoService::extrairNotificacaoWebhook($_GET, $rawBody, $rawQueryString);
        if ($mpNotif !== null && $_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->processarWebhookMercadoPago($mpNotif, $headers, $rawBody, $queryToken, $rawQueryString);
            return;
        }

        // 1. Validação de autenticidade e assinatura do webhook (BACEN/Efí/Genérico)
        if (!PixService::validarWebhook($headers, $rawBody, $queryToken)) {
            $this->registrarLogSeguranca('webhook_pix_invalido', [
                'ip'      => Auth::getClientIp(),
                'headers' => $headers,
                'motivo'  => 'Assinatura ou token de webhook inválido.'
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Não autorizado. Assinatura ou credencial de webhook inválida.'
            ], 401);
            return;
        }

        // Se for requisição vazia ou GET de teste de conectividade
        if ($_SERVER['REQUEST_METHOD'] === 'GET' || empty($rawBody)) {
            $this->json([
                'sucesso' => true,
                'servico' => 'Webhook Pix Cantina Web',
                'status'  => 'operacional',
                'horario' => date('Y-m-d H:i:s')
            ], 200);
            return;
        }

        // Se o payload corresponder a uma devolução ou contestação MED, roteia para o processador MED
        if (PixService::isPayloadDevolucao($rawBody)) {
            $this->processarWebhookDevolucao($headers, $rawBody, $queryToken);
            return;
        }

        // 2. Extração dos dados normalizados do payload
        $dadosPix = PixService::parseWebhookPayload($rawBody);
        if (!$dadosPix || empty($dadosPix['txid']) || ($dadosPix['valor'] ?? 0) <= 0) {
            $this->json([
                'sucesso' => false,
                'erro'    => 'Payload do webhook malformado ou campos obrigatórios ausentes.'
            ], 400);
            return;
        }

        $txid = trim($dadosPix['txid']);
        $valor = (float)$dadosPix['valor'];
        $endToEndId = $dadosPix['end_to_end_id'] ?? null;

        // 3. Garantia de Idempotência: verifica se a transação já foi liquidada anteriormente
        $transacaoExistente = TransacaoCarteira::buscarPorReferencia($txid);
        if ($transacaoExistente) {
            $this->json([
                'sucesso'          => true,
                'status'           => 'ja_processado',
                'mensagem'         => 'Esta cobrança já foi liquidada e creditada anteriormente.',
                'txid'             => $txid,
                'transacao_id'     => (int)$transacaoExistente['id'],
                'saldo_resultante' => (float)$transacaoExistente['saldo_resultante']
            ], 200);
            return;
        }

        // 4. Localização da cobrança pendente e do responsável associado
        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        $cobranca = PixService::obterCobrancaCache($txid);
        $responsavelId = null;

        if ($cobrancaDb && !empty($cobrancaDb['responsavel_id'])) {
            $responsavelId = (int)$cobrancaDb['responsavel_id'];
        } elseif ($cobranca && !empty($cobranca['responsavel_id'])) {
            $responsavelId = (int)$cobranca['responsavel_id'];
        }

        // Fallback: se o payload trouxe dados do cliente ou CPF
        if (!$responsavelId && !empty($dadosPix['cpf'])) {
            $respCpf = (new Responsavel())->findByCpf($dadosPix['cpf']);
            if ($respCpf) {
                $responsavelId = (int)$respCpf['id'];
            }
        }

        $ehPdvBalcao = $cobrancaDb && ($cobrancaDb['origem'] ?? '') === CobrancaPix::ORIGEM_PDV_BALCAO;
        if (!$responsavelId && !$ehPdvBalcao) {
            $this->registrarLogSeguranca('webhook_pix_orfao', [
                'txid'    => $txid,
                'valor'   => $valor,
                'payload' => $dadosPix,
                'motivo'  => 'Cobrança Pix não vinculada a nenhum responsável titular no sistema.'
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Responsável não identificado para o txid informado.'
            ], 404);
            return;
        }

        // 5. Liquidação Contábil Atômica
        try {
            if ($cobrancaDb) {
                $resultado = CobrancaPix::liquidarPagamentoConfirmado(
                    $txid,
                    $valor,
                    $endToEndId,
                    $dadosPix,
                    $responsavelId
                );

                $transacao = $resultado['transacao'] ?? [];
                if (!$resultado['ja_processado']) {
                    $this->registrarLogSeguranca('webhook_pix_liquidado', [
                        'txid'             => $txid,
                        'responsavel_id'   => $responsavelId,
                        'valor'            => $valor,
                        'saldo_anterior'   => $transacao['saldo_anterior'] ?? null,
                        'saldo_resultante' => $transacao['saldo_resultante'] ?? null
                    ]);
                }

                $this->json([
                    'sucesso'          => true,
                    'status'           => $resultado['ja_processado'] ? 'ja_processado' : 'liquidado',
                    'mensagem'         => $resultado['ja_processado']
                        ? 'Esta cobrança já foi liquidada anteriormente.'
                        : 'Pagamento confirmado e saldo creditado com sucesso.',
                    'txid'             => $txid,
                    'transacao_id'     => $transacao['id'] ?? null,
                    'valor'            => $valor,
                    'saldo_resultante' => $transacao['saldo_resultante'] ?? null
                ], 200);
                return;
            }

            $descricao = sprintf('Recarga Pix Online - Ref: %s', $txid);
            if (!empty($endToEndId)) {
                $descricao .= ' - E2E: ' . substr($endToEndId, -8);
            }

            $transacao = TransacaoCarteira::creditar(
                $responsavelId,
                $valor,
                TransacaoCarteira::TIPO_RECARGA_PIX,
                $descricao,
                $txid
            );

            // 6. Atualiza o status da cobrança no cache
            if ($cobranca) {
                $cobranca['status'] = 'pago';
                $cobranca['liquidado_em'] = date('Y-m-d H:i:s');
                $cobranca['transacao_id'] = $transacao['id'];
                PixService::salvarCobrancaCache($txid, $cobranca);
            }

            // 7. Notificação Transacional via E-mail Institucional
            $resp = Responsavel::fetchOne("SELECT nome, email, whatsapp FROM responsaveis WHERE id = :id LIMIT 1", ['id' => $responsavelId]);
            if ($resp && !empty($resp['email'])) {
                try {
                    $emailService = new EmailService();
                    $emailService->sendRecargaConfirmada(
                        $resp['email'],
                        $valor,
                        (float)$transacao['saldo_resultante'],
                        $resp['nome'] ?? ''
                    );
                } catch (\Throwable $we) {
                    // Falha de notificação não compromete a transação financeira
                    error_log('[EMAIL_NOTIFY_ERROR] ' . $we->getMessage());
                }
            }

            // 8. Registro em auditoria/segurança
            $this->registrarLogSeguranca('webhook_pix_liquidado', [
                'txid'             => $txid,
                'responsavel_id'   => $responsavelId,
                'valor'            => $valor,
                'saldo_anterior'   => $transacao['saldo_anterior'],
                'saldo_resultante' => $transacao['saldo_resultante']
            ]);

            $this->json([
                'sucesso'          => true,
                'status'           => 'liquidado',
                'mensagem'         => 'Pagamento confirmado e saldo creditado com sucesso.',
                'txid'             => $txid,
                'transacao_id'     => $transacao['id'],
                'valor'            => $valor,
                'saldo_resultante' => $transacao['saldo_resultante']
            ], 200);
        } catch (\Throwable $e) {
            $this->registrarLogSeguranca('webhook_pix_falha_contabil', [
                'txid'    => $txid,
                'erro'    => $e->getMessage(),
                'trace'   => $e->getTraceAsString()
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Erro interno ao processar a liquidação contábil: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Processa notificações Webhook / IPN enviadas pelo Mercado Pago
     */
    private function processarWebhookMercadoPago(
        array $mpNotif,
        array $headers,
        string $rawBody,
        ?string $queryToken,
        string $rawQueryString
    ): void {
        if (empty($mpNotif['is_payment']) || empty($mpNotif['payment_id'])) {
            $this->json([
                'sucesso'  => true,
                'status'   => 'ignorado',
                'mensagem' => 'Notificação sem evento de pagamento.'
            ], 200);
            return;
        }

        $paymentId = (string)$mpNotif['payment_id'];
        $pixConfig = MercadoPagoService::getPixConfig();
        $webhookSecret = trim((string)($pixConfig['webhook_secret'] ?? ''));
        $secretConfigurado = $webhookSecret !== '' && $webhookSecret !== 'SEU_WEBHOOK_SECRET';

        if ($secretConfigurado) {
            $autenticado = MercadoPagoService::validarAssinaturaWebhook(
                $headers,
                $_GET,
                $rawBody,
                $webhookSecret,
                $rawQueryString
            );

            if (!$autenticado && !empty($queryToken) && hash_equals($webhookSecret, trim((string)$queryToken))) {
                $autenticado = true;
            }

            if (!$autenticado) {
                $headerToken = (string)($headers['x-webhook-secret'] ?? $headers['x-webhook-token'] ?? '');
                if ($headerToken !== '' && hash_equals($webhookSecret, trim($headerToken))) {
                    $autenticado = true;
                }
            }

            if (!$autenticado) {
                $this->registrarLogSeguranca('webhook_pix_invalido', [
                    'ip'         => Auth::getClientIp(),
                    'payment_id' => $paymentId,
                    'headers'    => $headers,
                    'motivo'     => 'Assinatura x-signature ou token de webhook do Mercado Pago inválido.'
                ]);

                $this->json([
                    'sucesso' => false,
                    'erro'    => 'Não autorizado. Assinatura ou credencial de webhook inválida.'
                ], 401);
                return;
            }
        } else {
            // Sem segredo configurado: aceita apenas notificações para cobranças geradas por esta aplicação
            $cobrancaPrevia = CobrancaPix::buscarPorGatewayPaymentId($paymentId);
            if (!$cobrancaPrevia) {
                $this->registrarLogSeguranca('webhook_pix_desconhecido', [
                    'ip'         => Auth::getClientIp(),
                    'payment_id' => $paymentId,
                    'motivo'     => 'Notificação ignorada: pagamento não originado por este sistema.'
                ]);

                $this->json([
                    'sucesso'  => true,
                    'status'   => 'ignorado',
                    'mensagem' => 'Pagamento não originado por este sistema.'
                ], 200);
                return;
            }
        }

        try {
            $dadosMp = MercadoPagoService::consultarPagamento($paymentId);
        } catch (\Throwable $e) {
            $this->registrarLogSeguranca('webhook_pix_consulta_erro', [
                'payment_id' => $paymentId,
                'erro'       => $e->getMessage()
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Falha ao consultar pagamento no Mercado Pago: ' . $e->getMessage()
            ], 500);
            return;
        }

        $cobranca = CobrancaPix::buscarPorGatewayPaymentId($paymentId);
        if (!$cobranca && !empty($dadosMp['external_reference'])) {
            $cobranca = CobrancaPix::buscarPorTxid((string)$dadosMp['external_reference']);
        }

        if (!$cobranca) {
            $this->registrarLogSeguranca('webhook_pix_orfao', [
                'payment_id'         => $paymentId,
                'external_reference' => $dadosMp['external_reference'] ?? null,
                'valor'              => $dadosMp['valor'] ?? 0,
                'motivo'             => 'Pagamento Mercado Pago não encontrado em cobrancas_pix.'
            ]);

            $this->json([
                'sucesso'  => true,
                'status'   => 'ignorado',
                'mensagem' => 'Cobrança não localizada na base local.'
            ], 200);
            return;
        }

        $txid = (string)$cobranca['txid'];
        $statusMp = (string)$dadosMp['status'];

        try {
            if ($statusMp === 'pago') {
                $resultado = CobrancaPix::liquidarPagamentoConfirmado(
                    $txid,
                    (float)$dadosMp['valor'],
                    $dadosMp['end_to_end_id'],
                    $dadosMp['raw']
                );

                $transacao = $resultado['transacao'] ?? null;
                if (!$resultado['ja_processado']) {
                    $this->registrarLogSeguranca('webhook_pix_liquidado', [
                        'txid'               => $txid,
                        'gateway_payment_id' => $paymentId,
                        'origem'             => $resultado['origem'],
                        'responsavel_id'     => $transacao['responsavel_id'] ?? null,
                        'valor'              => $resultado['valor'],
                        'saldo_resultante'   => $transacao['saldo_resultante'] ?? null
                    ]);
                }

                $this->json([
                    'sucesso'          => true,
                    'status'           => $resultado['ja_processado'] ? 'ja_processado' : 'liquidado',
                    'mensagem'         => $resultado['ja_processado']
                        ? 'Esta cobrança já foi liquidada anteriormente.'
                        : 'Pagamento confirmado e processado com sucesso.',
                    'txid'             => $txid,
                    'transacao_id'     => $transacao['id'] ?? null,
                    'valor'            => $resultado['valor'],
                    'saldo_resultante' => $transacao['saldo_resultante'] ?? null
                ], 200);
                return;
            }

            if ($statusMp === 'devolvido_med') {
                if (($cobranca['origem'] ?? '') === CobrancaPix::ORIGEM_PORTAL_RECARGA) {
                    $txOriginal = TransacaoCarteira::buscarPorReferencia($txid);
                    if ($txOriginal && !empty($txOriginal['responsavel_id'])) {
                        $rtrId = 'MP-DEV-' . $paymentId;
                        $valorEstorno = (float)($dadosMp['valor'] > 0 ? $dadosMp['valor'] : $txOriginal['valor']);
                        TransacaoCarteira::processarEstornoMed(
                            (int)$txOriginal['responsavel_id'],
                            $valorEstorno,
                            $rtrId,
                            'Estorno/Contestação Pix (Mercado Pago)',
                            null,
                            true
                        );
                    }
                }

                CobrancaPix::atualizarStatus($txid, CobrancaPix::STATUS_DEVOLVIDO_MED, [
                    'payload_resposta_json' => $dadosMp['raw']
                ]);
                PixService::limparPendenciaSessaoEPonteiro(!empty($cobranca['responsavel_id']) ? (int)$cobranca['responsavel_id'] : null);

                $this->json([
                    'sucesso' => true,
                    'status'  => 'devolvido_med',
                    'txid'    => $txid
                ], 200);
                return;
            }

            if (in_array($statusMp, ['cancelado', 'rejeitado'], true)) {
                CobrancaPix::atualizarStatus($txid, $statusMp, [
                    'payload_resposta_json' => $dadosMp['raw']
                ]);
                PixService::limparPendenciaSessaoEPonteiro(!empty($cobranca['responsavel_id']) ? (int)$cobranca['responsavel_id'] : null);

                $this->json([
                    'sucesso' => true,
                    'status'  => $statusMp,
                    'txid'    => $txid
                ], 200);
                return;
            }

            $this->json([
                'sucesso' => true,
                'status'  => 'pendente',
                'txid'    => $txid
            ], 200);
        } catch (\Throwable $e) {
            $this->registrarLogSeguranca('webhook_pix_falha_contabil', [
                'txid'       => $txid,
                'payment_id' => $paymentId,
                'erro'       => $e->getMessage(),
                'trace'      => $e->getTraceAsString()
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Erro interno ao processar notificação do Mercado Pago: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Endpoint dedicado de recepção de devoluções e contestações Pix MED
     * Rota: POST /webhook/pix/devolucao e POST /webhook/pix/med
     */
    public function devolucao(): void
    {
        $headers = array_change_key_case(getallheaders() ?: [], CASE_LOWER);
        $rawBody = file_get_contents('php://input') ?: '';
        $queryToken = $_GET['token'] ?? null;

        // Se for requisição GET de verificação
        if ($_SERVER['REQUEST_METHOD'] === 'GET' || empty($rawBody)) {
            $this->json([
                'sucesso' => true,
                'servico' => 'Webhook Pix MED Cantina Web',
                'status'  => 'operacional',
                'horario' => date('Y-m-d H:i:s')
            ], 200);
            return;
        }

        $this->processarWebhookDevolucao($headers, $rawBody, $queryToken);
    }

    /**
     * Processa a notificação bancária de devolução ou estorno MED
     */
    private function processarWebhookDevolucao(array $headers, string $rawBody, ?string $queryToken): void
    {
        // 1. Validação de autenticidade da notificação bancária
        if (!PixService::validarWebhook($headers, $rawBody, $queryToken)) {
            $this->registrarLogSeguranca('webhook_med_invalido', [
                'ip'      => Auth::getClientIp(),
                'headers' => $headers,
                'motivo'  => 'Assinatura ou token de webhook inválido para devolução MED.'
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Não autorizado. Assinatura ou credencial de webhook inválida.'
            ], 401);
            return;
        }

        // 2. Extração dos dados normalizados de devolução
        $dadosDev = PixService::parseWebhookDevolucaoPayload($rawBody);
        if (!$dadosDev || ($dadosDev['valor'] ?? 0) <= 0) {
            $this->json([
                'sucesso' => false,
                'erro'    => 'Payload de devolução MED malformado ou valor inválido.'
            ], 400);
            return;
        }

        $valor = (float)$dadosDev['valor'];
        $txid = trim((string)($dadosDev['txid'] ?? ''));
        $rtrId = trim((string)($dadosDev['rtr_id'] ?? ('RTR' . date('YmdHis'))));
        $motivo = (string)($dadosDev['motivo'] ?? 'Mecanismo Especial de Devolução (MED) - Banco Central');

        // 3. Identificação do Responsável
        $responsavelId = null;

        if (!empty($dadosDev['responsavel_id'])) {
            $responsavelId = (int)$dadosDev['responsavel_id'];
        }

        // Busca pela transação original usando o txid
        if (!$responsavelId && !empty($txid)) {
            $txOriginal = TransacaoCarteira::buscarPorReferencia($txid);
            if ($txOriginal && !empty($txOriginal['responsavel_id'])) {
                $responsavelId = (int)$txOriginal['responsavel_id'];
            }
        }

        // Busca pelo endToEndId ou no cache do Pix
        if (!$responsavelId && !empty($txid)) {
            $cobrancaCache = PixService::obterCobrancaCache($txid);
            if ($cobrancaCache && !empty($cobrancaCache['responsavel_id'])) {
                $responsavelId = (int)$cobrancaCache['responsavel_id'];
            }
        }

        // Busca por CPF se informado
        if (!$responsavelId && !empty($dadosDev['cpf'])) {
            $respCpf = (new Responsavel())->findByCpf($dadosDev['cpf']);
            if ($respCpf) {
                $responsavelId = (int)$respCpf['id'];
            }
        }

        if (!$responsavelId) {
            $this->registrarLogSeguranca('webhook_med_orfao', [
                'rtr_id'  => $rtrId,
                'txid'    => $txid,
                'valor'   => $valor,
                'payload' => $dadosDev,
                'motivo'  => 'Devolução MED não vinculada a nenhum responsável titular no sistema.'
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Responsável não identificado para a devolução MED informada.'
            ], 404);
            return;
        }

        // 4. Executa a rotina atômica de estorno MED
        try {
            $resultado = TransacaoCarteira::processarEstornoMed(
                $responsavelId,
                $valor,
                $rtrId,
                $motivo,
                null, // Notificação via webhook sem operador humano
                true  // Dispara notificação urgente via WhatsApp
            );

            $this->json([
                'sucesso'          => true,
                'status'           => $resultado['ja_processado'] ? 'ja_processado' : 'devolvido_med',
                'mensagem'         => $resultado['mensagem'] ?? 'Devolução MED processada e debitada com sucesso da carteira familiar.',
                'rtr_id'           => $rtrId,
                'txid'             => $txid,
                'transacao_id'     => $resultado['id'] ?? $resultado['transacao_id'] ?? null,
                'valor'            => $valor,
                'saldo_resultante' => $resultado['saldo_resultante'],
                'bloqueado_med'    => $resultado['bloqueado_med']
            ], 200);
        } catch (\Throwable $e) {
            $this->registrarLogSeguranca('webhook_med_falha_contabil', [
                'rtr_id' => $rtrId,
                'txid'   => $txid,
                'erro'   => $e->getMessage()
            ]);

            $this->json([
                'sucesso' => false,
                'erro'    => 'Erro interno ao processar a devolução MED: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Registra evento na tabela logs_seguranca com contingência em arquivo
     */
    private function registrarLogSeguranca(string $evento, array $detalhes): void
    {
        Auth::logSecurityEvent($evento, 'WEBHOOK_PIX', $detalhes);
    }
}
