<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes de Integração: Gateway Pix Real (Mercado Pago)
 *
 * Cobre criação no Portal e PDV, QR Code longo SVG, polling em tempo real,
 * validação de assinatura HMAC-SHA256 (x-signature), idempotência estrita
 * sob Webhook + Polling simultâneos, devolução/MED e cancelamento.
 *
 * Execução via Docker:
 * docker compose exec app php tests/mercadopago_pix_integration_test.php
 */

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $parts = explode('\\', $relativeClass);
    $className = array_pop($parts);
    $subDir = strtolower(implode('/', $parts));
    $file = $baseDir . ($subDir !== '' ? $subDir . '/' : '') . $className . '.php';
    if (file_exists($file)) {
        require_once $file;
        return;
    }
    $fallback = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($fallback)) {
        require_once $fallback;
    }
});

use App\Controllers\WebhookController;
use App\Core\Model;
use App\Models\CobrancaPix;
use App\Models\Responsavel;
use App\Models\TransacaoCarteira;
use App\Services\MercadoPagoService;
use App\Services\PixService;
use App\Services\QrCodeService;

class MercadoPagoPixIntegrationTest
{
    private int $total = 0;
    private int $passed = 0;
    private int $failed = 0;
    private array $txidsLimpeza = [];
    private array $responsaveisLimpeza = [];
    private array $httpCalls = [];
    private array $mockPayments = [];
    private int $nextMpId = 900001000;

    private function assert(bool $cond, string $msg): void
    {
        $this->total++;
        if ($cond) {
            $this->passed++;
            echo "  [PASS] {$msg}\n";
        } else {
            $this->failed++;
            echo "  [FAIL] {$msg}\n";
        }
    }

    public function run(): void
    {
        echo "\n======================================================================\n";
        echo " TESTES DE INTEGRAÇÃO PIX REAL — MERCADO PAGO (PORTAL + PDV + WEBHOOK)\n";
        echo "======================================================================\n\n";

        try {
            $this->configurarMocks();

            $this->testarEstruturaTabelaCobrancasPix();
            $this->testarGeracaoPortalEQrCodeLongo();
            $this->testarGeracaoEConfirmacaoPdvBalcao();
            $this->testarPollingPortalELiquidacao();
            $this->testarIdempotenciaDuplaWebhookEPoll();
            $this->testarValidacaoAssinaturaWebhook();
            $this->testarDevolucaoMedViaWebhook();
            $this->testarCancelamentoGateway();
        } finally {
            $this->limparAmbiente();
        }

        echo "\n----------------------------------------------------------------------\n";
        echo " RESULTADO FINAL: {$this->passed}/{$this->total} asserções aprovadas.\n";
        echo "----------------------------------------------------------------------\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function configurarMocks(): void
    {
        PixService::setConfigOverride([
            'app' => [
                'env' => 'production',
                'url' => 'https://www.cantinawebmonteirolobato.com.br',
            ],
            'integracoes' => [
                'pix' => [
                    'provedor'         => 'mercado_pago',
                    'access_token'     => 'APP_USR-TEST-TOKEN-12345',
                    'webhook_secret'   => 'segredo_mp_teste_2026',
                    'notification_url' => '',
                    'timeout'          => 15,
                    'chave_pix'        => 'colegioml@hotmail.com',
                ],
            ],
        ]);

        MercadoPagoService::setHttpClient(function (string $method, string $url, array $headers, ?string $jsonBody): array {
            $decodedBody = $jsonBody !== null ? json_decode($jsonBody, true) : null;
            $this->httpCalls[] = [
                'method'  => $method,
                'url'     => $url,
                'headers' => $headers,
                'body'    => $decodedBody,
            ];

            if ($method === 'POST' && str_ends_with($url, '/v1/payments')) {
                $id = (string)($this->nextMpId++);
                $valor = round((float)($decodedBody['transaction_amount'] ?? 0), 2);
                $extRef = (string)($decodedBody['external_reference'] ?? '');
                $valorStr = number_format($valor, 2, '.', '');
                $qrCodeLongo = sprintf(
                    '00020126990014br.gov.bcb.pix2577pix-qr.mercadopago.com/instore/o/v2/f8a1b2c3-d4e5-f678-9012-%s52040000530398654%02d%s5802BR5925MERCADOPAGO.COM REPRESENT6009SAO PAULO62250521%s6304ABCD',
                    md5($id . $extRef),
                    strlen($valorStr),
                    $valorStr,
                    substr(strtoupper(md5($extRef)), 0, 21)
                );

                $payment = [
                    'id'                 => (int)$id,
                    'status'             => 'pending',
                    'status_detail'      => 'pending_waiting_transfer',
                    'transaction_amount' => $valor,
                    'external_reference' => $extRef,
                    'date_approved'      => null,
                    'transaction_details' => [
                        'bank_transfer_id' => null,
                    ],
                    'point_of_interaction' => [
                        'type'             => 'PIX',
                        'transaction_data' => [
                            'qr_code'        => $qrCodeLongo,
                            'qr_code_base64' => base64_encode('FAKE_PNG'),
                            'ticket_url'     => 'https://www.mercadopago.com.br/payments/' . $id . '/ticket',
                        ],
                    ],
                ];

                $this->mockPayments[$id] = $payment;

                return [
                    'status' => 201,
                    'body'   => json_encode($payment),
                ];
            }

            if ($method === 'GET' && preg_match('#/v1/payments/([^/?]+)$#', $url, $m)) {
                $id = urldecode($m[1]);
                if (!isset($this->mockPayments[$id])) {
                    return [
                        'status' => 404,
                        'body'   => json_encode(['message' => 'Payment not found']),
                    ];
                }
                return [
                    'status' => 200,
                    'body'   => json_encode($this->mockPayments[$id]),
                ];
            }

            if ($method === 'PUT' && preg_match('#/v1/payments/([^/?]+)$#', $url, $m)) {
                $id = urldecode($m[1]);
                if (!isset($this->mockPayments[$id])) {
                    return [
                        'status' => 404,
                        'body'   => json_encode(['message' => 'Payment not found']),
                    ];
                }
                if (isset($decodedBody['status'])) {
                    $this->mockPayments[$id]['status'] = $decodedBody['status'];
                }
                return [
                    'status' => 200,
                    'body'   => json_encode($this->mockPayments[$id]),
                ];
            }

            return ['status' => 500, 'body' => json_encode(['message' => 'Unhandled mock route'])];
        });
    }

    private function criarResponsavelTeste(string $sufixo): int
    {
        $cpf = '950' . sprintf('%06d', random_int(100000, 999999)) . $sufixo;
        $res = Responsavel::localizarOuCriarPorCpf([
            'cpf'      => $cpf,
            'nome'     => "Maria Teste MP {$sufixo}",
            'whatsapp' => '(62) 99999-1111',
            'email'    => "maria.mp.{$sufixo}@gmail.com",
        ]);
        $id = (int)$res['id'];
        $this->responsaveisLimpeza[] = $id;
        return $id;
    }

    private function testarEstruturaTabelaCobrancasPix(): void
    {
        echo "[1] Testando estrutura da tabela cobrancas_pix (Migration 039)...\n";

        $this->assert(CobrancaPix::tabelaExiste() === true, "Tabela cobrancas_pix existe no MySQL");
        $colunas = Model::fetchAll("SHOW COLUMNS FROM cobrancas_pix");
        $nomes = array_column($colunas, 'Field');

        foreach ([
            'txid', 'provedor', 'origem', 'gateway_payment_id', 'responsavel_id',
            'autor_responsavel_id', 'operador_id', 'valor', 'copia_e_cola', 'status',
            'end_to_end_id', 'transacao_carteira_id', 'venda_balcao_id', 'expira_em', 'pago_em'
        ] as $col) {
            $this->assert(in_array($col, $nomes, true), "Coluna '{$col}' presente em cobrancas_pix");
        }
        echo "\n";
    }

    private function testarGeracaoPortalEQrCodeLongo(): void
    {
        echo "[2] Testando geração Pix no Portal com Mercado Pago e QR Code longo (>220 chars)...\n";

        $respId = $this->criarResponsavelTeste('11');
        $this->httpCalls = [];

        $cobranca = PixService::gerarCobrancaPix($respId, 25.00, 'Recarga Teste MP');
        $this->txidsLimpeza[] = $cobranca['txid'];

        $this->assert(($cobranca['sucesso'] ?? false) === true, "PixService::gerarCobrancaPix retornou sucesso");
        $this->assert(($cobranca['provedor'] ?? '') === 'mercado_pago', "Provedor ativo retornado como 'mercado_pago'");
        $this->assert(!empty($cobranca['gateway_payment_id']), "gateway_payment_id preenchido ({$cobranca['gateway_payment_id']})");
        $this->assert(strlen($cobranca['copia_e_cola']) >= 200, "Copia e Cola longo retornado (" . strlen($cobranca['copia_e_cola']) . " chars)");
        $this->assert(str_contains($cobranca['qr_code_svg'], '<svg') && str_contains($cobranca['qr_code_svg'], '<path'), "QrCodeService::svg() renderizou SVG válido para payload longo do MP");

        $svgExtraLongo = QrCodeService::svg(str_repeat('0123456789ABCDEF', 16), 260);
        $this->assert(str_contains($svgExtraLongo, '<svg') && str_contains($svgExtraLongo, '</svg>'), "QrCodeService::svg() suporta payloads de 256+ chars");

        $postCall = $this->httpCalls[0] ?? [];
        $this->assert(($postCall['method'] ?? '') === 'POST', "Enviou POST para /v1/payments");
        $this->assert(($postCall['headers']['Authorization'] ?? '') === 'Bearer APP_USR-TEST-TOKEN-12345', "Header Authorization Bearer enviado");
        $this->assert(($postCall['headers']['X-Idempotency-Key'] ?? '') === $cobranca['txid'], "Header X-Idempotency-Key igual ao txid");
        $this->assert(($postCall['body']['payment_method_id'] ?? '') === 'pix', "payment_method_id definido como 'pix'");
        $this->assert(($postCall['body']['notification_url'] ?? '') === 'https://www.cantinawebmonteirolobato.com.br/webhook/pix', "notification_url HTTPS pública enviada");
        $this->assert(($postCall['body']['payer']['identification']['type'] ?? '') === 'CPF', "Identificação CPF do pagador incluída");
        $this->assert((int)($cobranca['expira_em_segundos'] ?? 0) >= 1800, "Expiração mínima de 30 minutos (1800s) respeitada");

        $row = CobrancaPix::buscarPorTxid($cobranca['txid']);
        $this->assert($row !== null, "Cobrança persistida na tabela cobrancas_pix");
        $this->assert(($row['origem'] ?? '') === 'portal_recarga', "Origem gravada como 'portal_recarga'");
        $this->assert(($row['gateway_payment_id'] ?? '') === $cobranca['gateway_payment_id'], "gateway_payment_id salvo no banco");
        $this->assert(!PixService::isModoSimulacaoPermitido(), "Botão de simulação dev desabilitado quando provedor = mercado_pago");
        echo "\n";
    }

    private function testarGeracaoEConfirmacaoPdvBalcao(): void
    {
        echo "[3] Testando geração e liquidação Pix no PDV Balcão (sem creditar carteira)...\n";

        $respId = $this->criarResponsavelTeste('22');
        $saldoAntes = Responsavel::consultarSaldo($respId);

        $cobranca = PixService::gerarCobranca(18.50, null, 'Venda Balcão Teste', 900, 1);
        $this->txidsLimpeza[] = $cobranca['txid'];
        $mpId = (string)$cobranca['gateway_payment_id'];

        $row = CobrancaPix::buscarPorTxid($cobranca['txid']);
        $this->assert($row !== null && ($row['origem'] ?? '') === 'pdv_balcao', "Cobrança PDV persistida com origem 'pdv_balcao'");

        $statusPendente = PixService::consultarStatus($cobranca['txid']);
        $this->assert(($statusPendente['status'] ?? '') === 'pendente', "Polling inicial retorna 'pendente'");

        // Simula pagamento aprovado no Mercado Pago
        $this->mockPayments[$mpId]['status'] = 'approved';
        $this->mockPayments[$mpId]['date_approved'] = date('c');
        $this->mockPayments[$mpId]['point_of_interaction']['transaction_data']['e2e_id'] = 'E12345678202611240001PDV';

        $statusPago = PixService::consultarStatus($cobranca['txid']);
        $this->assert(($statusPago['status'] ?? '') === 'pago', "Polling detectou pagamento aprovado no Mercado Pago");

        $rowPago = CobrancaPix::buscarPorTxid($cobranca['txid']);
        $this->assert(($rowPago['status'] ?? '') === 'pago', "Status atualizado para 'pago' em cobrancas_pix");
        $this->assert(($rowPago['end_to_end_id'] ?? '') === 'E12345678202611240001PDV', "end_to_end_id salvo no PDV");

        $txInexistente = TransacaoCarteira::buscarPorReferencia($cobranca['txid']);
        $this->assert($txInexistente === null, "Pix do PDV Balcão NÃO cria crédito em transacoes_carteira");
        $this->assert(Responsavel::consultarSaldo($respId) === $saldoAntes, "Saldo de responsáveis permanece inalterado");
        echo "\n";
    }

    private function testarPollingPortalELiquidacao(): void
    {
        echo "[4] Testando polling no Portal da Família e crédito automático na carteira...\n";

        $respId = $this->criarResponsavelTeste('33');
        $cobranca = PixService::gerarCobrancaPix($respId, 42.00, 'Recarga Polling MP');
        $this->txidsLimpeza[] = $cobranca['txid'];
        $mpId = (string)$cobranca['gateway_payment_id'];

        $st1 = PixService::consultarStatus($cobranca['txid']);
        $this->assert(($st1['status'] ?? '') === 'pendente', "Enquanto status=pending no MP, saldo não sobe (" . Responsavel::consultarSaldo($respId) . ")");
        $this->assert(Responsavel::consultarSaldo($respId) === 0.00, "Saldo permanece R$ 0,00 antes da aprovação");

        $this->mockPayments[$mpId]['status'] = 'approved';
        $this->mockPayments[$mpId]['date_approved'] = date('c');
        $this->mockPayments[$mpId]['point_of_interaction']['transaction_data']['e2e_id'] = 'E99887766202611240002POR';

        $st2 = PixService::consultarStatus($cobranca['txid']);
        $this->assert(($st2['status'] ?? '') === 'pago', "Polling retornou 'pago' assim que MP aprovou");
        $this->assert(Responsavel::consultarSaldo($respId) === 42.00, "Saldo creditado automaticamente para R$ 42,00");

        $tx = TransacaoCarteira::buscarPorReferencia($cobranca['txid']);
        $this->assert($tx !== null && (float)$tx['valor'] === 42.00, "Transação de recarga registrada em transacoes_carteira");

        $rowPago = CobrancaPix::buscarPorTxid($cobranca['txid']);
        $this->assert((int)($rowPago['transacao_carteira_id'] ?? 0) === (int)$tx['id'], "transacao_carteira_id vinculado em cobrancas_pix");
        echo "\n";
    }

    private function testarIdempotenciaDuplaWebhookEPoll(): void
    {
        echo "[5] Testando idempotência estrita sob Webhook (2x) + Polling simultâneos...\n";

        $respId = $this->criarResponsavelTeste('44');
        $cobranca = PixService::gerarCobrancaPix($respId, 37.50, 'Recarga Idempotencia MP');
        $txid = $cobranca['txid'];
        $this->txidsLimpeza[] = $txid;
        $mpId = (string)$cobranca['gateway_payment_id'];

        $this->mockPayments[$mpId]['status'] = 'approved';
        $this->mockPayments[$mpId]['date_approved'] = date('c');
        $this->mockPayments[$mpId]['point_of_interaction']['transaction_data']['e2e_id'] = 'E77776666202611240003IDP';

        $resWebhook1 = $this->invocarWebhookMercadoPago($mpId, 'segredo_mp_teste_2026');
        $this->assert(($resWebhook1['status'] ?? '') === 'liquidado', "1º Webhook liquidou o pagamento");

        $resWebhook2 = $this->invocarWebhookMercadoPago($mpId, 'segredo_mp_teste_2026');
        $this->assert(($resWebhook2['status'] ?? '') === 'ja_processado', "2º Webhook reconheceu idempotência ('ja_processado')");

        $resPolling = PixService::consultarStatus($txid);
        $this->assert(($resPolling['status'] ?? '') === 'pago', "Polling pós-webhook retorna 'pago' sem duplicar");

        $qtdTx = (int)Model::fetchColumn(
            "SELECT COUNT(*) FROM transacoes_carteira WHERE referencia_id = :ref",
            ['ref' => $txid]
        );
        $this->assert($qtdTx === 1, "Apenas 1 registro em transacoes_carteira para o txid");
        $this->assert(Responsavel::consultarSaldo($respId) === 37.50, "Saldo creditado exatamente uma vez (R$ 37,50)");
        echo "\n";
    }

    private function testarValidacaoAssinaturaWebhook(): void
    {
        echo "[6] Testando validação HMAC-SHA256 (x-signature) do Mercado Pago...\n";

        $secret = 'segredo_mp_teste_2026';
        $ts = '1704908010';
        $requestId = 'req-abc-123';
        $dataId = '99887766';
        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";
        $v1 = hash_hmac('sha256', $manifest, $secret);

        $headers = [
            'x-signature'  => "ts={$ts},v1={$v1}",
            'x-request-id' => $requestId,
        ];

        $this->assert(
            MercadoPagoService::validarAssinaturaWebhook($headers, ['data_id' => $dataId], '', $secret, "data.id={$dataId}&type=payment") === true,
            "Assinatura HMAC-SHA256 válida aceita (com data_id e QUERY_STRING)"
        );

        // Teste com ID alfanumérico em maiúsculo convertido para minúsculo conforme spec MP
        $alphaUpper = 'ABC123DEF';
        $manifestAlpha = "id:abc123def;request-id:{$requestId};ts:{$ts};";
        $v1Alpha = hash_hmac('sha256', $manifestAlpha, $secret);
        $this->assert(
            MercadoPagoService::validarAssinaturaWebhook(
                ['x-signature' => "ts={$ts},v1={$v1Alpha}", 'x-request-id' => $requestId],
                [],
                '',
                $secret,
                "data.id={$alphaUpper}&type=payment"
            ) === true,
            "ID alfanumérico normalizado para minúsculas na assinatura conforme manual do MP"
        );

        $headersAdulterados = [
            'x-signature'  => "ts={$ts},v1=" . str_repeat('a', 64),
            'x-request-id' => $requestId,
        ];
        $this->assert(
            MercadoPagoService::validarAssinaturaWebhook($headersAdulterados, ['data_id' => $dataId], '', $secret, "data.id={$dataId}&type=payment") === false,
            "Assinatura v1 adulterada é rejeitada"
        );

        $this->assert(
            MercadoPagoService::validarAssinaturaWebhook(['x-request-id' => $requestId], ['data_id' => $dataId], '', $secret) === false,
            "Requisição sem header x-signature é rejeitada"
        );

        $this->assert(
            MercadoPagoService::validarAssinaturaWebhook($headers, ['data_id' => '11111111'], '', $secret, "data.id=11111111&type=payment") === false,
            "Assinatura com data.id divergente é rejeitada"
        );
        echo "\n";
    }

    private function testarDevolucaoMedViaWebhook(): void
    {
        echo "[7] Testando devolução/contestação Pix (refunded -> MED) via Webhook...\n";

        $respId = $this->criarResponsavelTeste('55');
        $cobranca = PixService::gerarCobrancaPix($respId, 40.00, 'Recarga Contestacao MED');
        $txid = $cobranca['txid'];
        $this->txidsLimpeza[] = $txid;
        $mpId = (string)$cobranca['gateway_payment_id'];

        $this->mockPayments[$mpId]['status'] = 'approved';
        PixService::consultarStatus($txid);
        $this->assert(Responsavel::consultarSaldo($respId) === 40.00, "Saldo inicial após recarga é R$ 40,00");

        // Família consome R$ 30,00 (ficando com R$ 10,00)
        TransacaoCarteira::debitar($respId, 30.00, TransacaoCarteira::TIPO_DEBITO_PEDIDO, 'Consumo antes do MED');
        $this->assert(Responsavel::consultarSaldo($respId) === 10.00, "Saldo após consumo é R$ 10,00");

        // Mercado Pago notifica devolução/estorno (refunded)
        $this->mockPayments[$mpId]['status'] = 'refunded';
        $resMed = $this->invocarWebhookMercadoPago($mpId, 'segredo_mp_teste_2026');

        $this->assert(($resMed['status'] ?? '') === 'devolvido_med', "Webhook processou devolução como 'devolvido_med'");
        $this->assert(Responsavel::consultarSaldo($respId) === -30.00, "Saldo debitado para -R$ 30,00 após estorno MED");
        $this->assert(Responsavel::isBloqueadoMed($respId) === true, "Conta familiar bloqueada preventivamente (bloqueado_med = 1)");

        $row = CobrancaPix::buscarPorTxid($txid);
        $this->assert(($row['status'] ?? '') === 'devolvido_med', "Status em cobrancas_pix atualizado para 'devolvido_med'");
        echo "\n";
    }

    private function testarCancelamentoGateway(): void
    {
        echo "[8] Testando cancelamento no Portal sincronizado com PUT /v1/payments/{id}...\n";

        $respId = $this->criarResponsavelTeste('66');
        $cobranca = PixService::gerarCobrancaPix($respId, 15.00, 'Recarga Cancelamento MP');
        $txid = $cobranca['txid'];
        $this->txidsLimpeza[] = $txid;
        $mpId = (string)$cobranca['gateway_payment_id'];

        $this->httpCalls = [];
        $ok = PixService::cancelarCobranca($txid, $respId);
        $this->assert($ok === true, "cancelarCobranca retornou true");

        $putCall = $this->httpCalls[0] ?? [];
        $this->assert(($putCall['method'] ?? '') === 'PUT', "Enviou PUT para cancelar pagamento no Mercado Pago");
        $this->assert(($putCall['body']['status'] ?? '') === 'cancelled', "Payload PUT enviou status = 'cancelled'");
        $this->assert(($this->mockPayments[$mpId]['status'] ?? '') === 'cancelled', "Status no gateway mockado alterado para 'cancelled'");

        $row = CobrancaPix::buscarPorTxid($txid);
        $this->assert(($row['status'] ?? '') === 'cancelado', "Status em cobrancas_pix atualizado para 'cancelado'");
        echo "\n";
    }

    private function invocarWebhookMercadoPago(string $paymentId, string $secret): array
    {
        $ts = (string)time();
        $reqId = 'req-' . bin2hex(random_bytes(4));
        $manifest = "id:{$paymentId};request-id:{$reqId};ts:{$ts};";
        $v1 = hash_hmac('sha256', $manifest, $secret);

        $headers = [
            'x-signature'  => "ts={$ts},v1={$v1}",
            'x-request-id' => $reqId,
        ];
        $rawBody = json_encode([
            'action'    => 'payment.updated',
            'type'      => 'payment',
            'live_mode' => true,
            'data'      => ['id' => $paymentId],
        ]);
        $rawQuery = "data.id={$paymentId}&type=payment";

        $_GET['data_id'] = $paymentId;
        $_GET['type'] = 'payment';

        $notif = MercadoPagoService::extrairNotificacaoWebhook($_GET, $rawBody, $rawQuery);
        $ctrl = new WebhookController();
        $ref = new \ReflectionMethod(WebhookController::class, 'processarWebhookMercadoPago');
        $ref->setAccessible(true);

        ob_start();
        $ref->invoke($ctrl, $notif, $headers, $rawBody, null, $rawQuery);
        $json = ob_get_clean();

        $_GET = [];

        return json_decode((string)$json, true) ?: [];
    }

    private function limparAmbiente(): void
    {
        PixService::setConfigOverride(null);
        MercadoPagoService::setHttpClient(null);
        $_GET = [];

        $cacheDir = __DIR__ . '/../storage/cache/pix';
        foreach ($this->txidsLimpeza as $txid) {
            $safe = preg_replace('/[^A-Za-z0-9_-]/', '', $txid);
            @unlink($cacheDir . '/pix_' . $safe . '.json');
            Model::execute("DELETE FROM cobrancas_pix WHERE txid = :txid", ['txid' => $txid]);
            Model::execute("DELETE FROM logs_seguranca WHERE cpf_ou_usuario = :id OR detalhes_json LIKE :like_txid", [
                'id'        => $txid,
                'like_txid' => "%{$txid}%",
            ]);
        }

        foreach ($this->responsaveisLimpeza as $respId) {
            @unlink($cacheDir . '/responsavel_' . (int)$respId . '.json');
            Model::execute("DELETE FROM transacoes_carteira WHERE responsavel_id = :id", ['id' => $respId]);
            Model::execute("DELETE FROM logs_auditoria WHERE tabela_afetada = 'transacoes_carteira' AND justificativa LIKE '%Mercado Pago%'");
            Model::execute("DELETE FROM logs_seguranca WHERE detalhes_json LIKE :like_r", ['like_r' => "%\"responsavel_id\":{$respId}%"]);
            Model::execute("DELETE FROM responsaveis WHERE id = :id", ['id' => $respId]);
        }
    }
}

$test = new MercadoPagoPixIntegrationTest();
$test->run();
