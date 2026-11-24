<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Adaptador de Integração: Mercado Pago (API REST v1 /v1/payments - Pix)
 *
 * Implementa criação de cobrança Pix dinâmica oficial, consulta em tempo real,
 * cancelamento, mapeamento de status e validação criptográfica de Webhooks
 * em PHP 8.2 nativo (cURL + HMAC-SHA256), sem dependências externas.
 */

namespace App\Services;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

class MercadoPagoService
{
    public const API_BASE_URL = 'https://api.mercadopago.com';

    /** @var callable|null */
    private static $httpClient = null;
    private static ?array $configOverride = null;

    /**
     * Define um cliente HTTP customizado (utilizado em testes automatizados)
     */
    public static function setHttpClient(?callable $client): void
    {
        self::$httpClient = $client;
    }

    /**
     * Sobrescreve temporariamente as configurações da aplicação / gateway Pix (utilizado em testes)
     */
    public static function setConfigOverride(?array $config): void
    {
        self::$configOverride = $config;
    }

    /**
     * Carrega a configuração completa da aplicação aplicando eventuais overrides de teste
     */
    private static function getFullConfig(): array
    {
        $configFile = __DIR__ . '/../../config/config.php';
        $fullConfig = file_exists($configFile) ? require $configFile : [];
        if (!is_array($fullConfig)) {
            $fullConfig = [];
        }

        if (self::$configOverride !== null) {
            if (isset(self::$configOverride['integracoes']) || isset(self::$configOverride['app'])) {
                $fullConfig = array_replace_recursive($fullConfig, self::$configOverride);
            } else {
                $atual = $fullConfig['integracoes']['pix'] ?? [];
                $fullConfig['integracoes']['pix'] = array_merge($atual, self::$configOverride);
            }
        }

        return $fullConfig;
    }

    /**
     * Retorna o bloco de configurações Pix
     */
    public static function getPixConfig(): array
    {
        $fullConfig = self::getFullConfig();
        return $fullConfig['integracoes']['pix'] ?? [];
    }

    /**
     * Obtém o Access Token oficial do Mercado Pago
     */
    public static function getAccessToken(): string
    {
        $pixConfig = self::getPixConfig();
        $token = trim((string)($pixConfig['access_token'] ?? ''));

        if ($token === '') {
            $secretFallback = trim((string)($pixConfig['client_secret'] ?? ''));
            if (str_starts_with($secretFallback, 'APP_USR-') || str_starts_with($secretFallback, 'TEST-')) {
                $token = $secretFallback;
            }
        }

        if ($token === '') {
            $envToken = getenv('MP_ACCESS_TOKEN');
            if ($envToken !== false) {
                $token = trim((string)$envToken);
            }
        }

        $placeholders = [
            '',
            'SEU_ACCESS_TOKEN',
            'SEU_CLIENT_SECRET_PIX',
            'dev_client_secret_pix',
        ];

        if (in_array($token, $placeholders, true)) {
            throw new \RuntimeException('Access Token do Mercado Pago não configurado em config/config.php.');
        }

        return $token;
    }

    /**
     * Resolve a URL pública de Webhook HTTPS, omitindo em ambientes locais
     */
    public static function resolverNotificationUrl(?array $fullConfig = null): ?string
    {
        $fullConfig = $fullConfig ?? self::getFullConfig();
        $pixConfig = $fullConfig['integracoes']['pix'] ?? [];

        $url = trim((string)($pixConfig['notification_url'] ?? ''));
        if ($url === '') {
            $appUrl = trim((string)($fullConfig['app']['url'] ?? ''));
            if ($appUrl !== '') {
                $url = rtrim($appUrl, '/') . '/webhook/pix';
            }
        }

        if ($url === '' || stripos($url, 'https://') !== 0) {
            return null;
        }

        $lower = strtolower($url);
        if (str_contains($lower, 'localhost') || str_contains($lower, '127.0.0.1')) {
            return null;
        }

        return $url;
    }

    /**
     * Cria um pagamento Pix oficial via POST /v1/payments
     */
    public static function criarPagamentoPix(array $dados): array
    {
        $fullConfig = self::getFullConfig();
        $pixConfig = $fullConfig['integracoes']['pix'] ?? [];

        $txid = trim((string)($dados['txid'] ?? ''));
        if ($txid === '') {
            $txid = 'PIX' . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)));
        }

        $valor = round((float)($dados['valor'] ?? 0.0), 2);
        if ($valor <= 0) {
            throw new \InvalidArgumentException('O valor do pagamento Pix deve ser maior que zero.');
        }

        $descricao = mb_substr(trim((string)($dados['descricao'] ?? 'Recarga Carteira Cantina')), 0, 120, 'UTF-8');
        if ($descricao === '') {
            $descricao = 'Recarga Carteira Cantina';
        }

        // Mercado Pago exige expiração mínima de 30 minutos (1800 segundos)
        $expiraSegundos = max(1800, (int)($dados['expira_em_segundos'] ?? 1800));
        $expiraTs = time() + $expiraSegundos;
        $expiraIso = (new \DateTimeImmutable('@' . $expiraTs))
            ->setTimezone(new \DateTimeZone('America/Sao_Paulo'))
            ->format('Y-m-d\TH:i:s.000P');

        // Normalização segura do pagador (payer)
        $payerId = preg_replace('/[^A-Za-z0-9]/', '', (string)($dados['responsavel_id'] ?? '0'));
        $emailBruto = trim((string)($dados['payer_email'] ?? ''));
        $fromEmail = strtolower(trim((string)($fullConfig['integracoes']['email']['from_email'] ?? '')));
        $chavePix = strtolower(trim((string)($pixConfig['chave_pix'] ?? '')));

        $emailValido = filter_var($emailBruto, FILTER_VALIDATE_EMAIL) !== false;
        $emailLower = strtolower($emailBruto);
        if (
            !$emailValido
            || str_ends_with($emailLower, '.local')
            || str_contains($emailLower, 'exemplo.com')
            || ($fromEmail !== '' && $emailLower === $fromEmail)
            || ($chavePix !== '' && $emailLower === $chavePix)
        ) {
            $prefixo = $payerId !== '' && $payerId !== '0' ? "pagador.{$payerId}" : 'cliente.pdv';
            $emailBruto = "{$prefixo}@cantinawebmonteirolobato.com.br";
        }

        $payer = ['email' => $emailBruto];

        $nomeCompleto = trim((string)($dados['payer_nome'] ?? ''));
        if ($nomeCompleto !== '') {
            $partes = preg_split('/\s+/', $nomeCompleto, 2);
            if (!empty($partes[0])) {
                $payer['first_name'] = mb_substr($partes[0], 0, 60, 'UTF-8');
            }
            if (!empty($partes[1])) {
                $payer['last_name'] = mb_substr($partes[1], 0, 60, 'UTF-8');
            }
        }

        $cpfLimpo = preg_replace('/\D/', '', (string)($dados['payer_cpf'] ?? ''));
        if (strlen($cpfLimpo) === 11) {
            $payer['identification'] = [
                'type'   => 'CPF',
                'number' => $cpfLimpo,
            ];
        }

        $payload = [
            'transaction_amount' => $valor,
            'description'        => $descricao,
            'payment_method_id'  => 'pix',
            'external_reference' => $txid,
            'date_of_expiration' => $expiraIso,
            'payer'              => $payer,
        ];

        $notificationUrl = self::resolverNotificationUrl($fullConfig);
        if ($notificationUrl !== null) {
            $payload['notification_url'] = $notificationUrl;
        }

        $resp = self::request('POST', '/v1/payments', $payload, [
            'X-Idempotency-Key' => $txid,
        ]);

        $statusHttp = (int)($resp['status'] ?? 0);
        $rawBody = (string)($resp['body'] ?? '');
        $decoded = json_decode($rawBody, true);

        $txData = $decoded['point_of_interaction']['transaction_data'] ?? null;
        if (($statusHttp !== 200 && $statusHttp !== 201) || !is_array($decoded) || empty($txData['qr_code'])) {
            error_log(sprintf('[MERCADO_PAGO_CREATE_ERROR] HTTP %d | Body: %s', $statusHttp, $rawBody));
            $msgErro = $decoded['message'] ?? 'Resposta inesperada do gateway Mercado Pago.';
            throw new \RuntimeException('Não foi possível gerar a cobrança Pix no Mercado Pago: ' . $msgErro);
        }

        return [
            'gateway_payment_id' => (string)($decoded['id'] ?? ''),
            'status'             => self::mapearStatus((string)($decoded['status'] ?? 'pending')),
            'status_raw'         => (string)($decoded['status'] ?? 'pending'),
            'copia_e_cola'       => (string)$txData['qr_code'],
            'qr_code_base64'     => (string)($txData['qr_code_base64'] ?? ''),
            'ticket_url'         => (string)($txData['ticket_url'] ?? ''),
            'expira_em'          => $expiraTs,
            'expira_em_segundos' => $expiraSegundos,
            'raw'                => $decoded,
        ];
    }

    /**
     * Consulta os detalhes atualizados de um pagamento via GET /v1/payments/{id}
     */
    public static function consultarPagamento(string $paymentId): array
    {
        $paymentId = trim($paymentId);
        if ($paymentId === '') {
            throw new \InvalidArgumentException('Identificador de pagamento do Mercado Pago não informado.');
        }

        $resp = self::request('GET', '/v1/payments/' . rawurlencode($paymentId));
        $statusHttp = (int)($resp['status'] ?? 0);
        $rawBody = (string)($resp['body'] ?? '');
        $decoded = json_decode($rawBody, true);

        if ($statusHttp !== 200 || !is_array($decoded)) {
            error_log(sprintf('[MERCADO_PAGO_GET_ERROR] ID %s | HTTP %d | Body: %s', $paymentId, $statusHttp, $rawBody));
            $msgErro = is_array($decoded) ? ($decoded['message'] ?? 'Falha ao consultar pagamento.') : 'Resposta inválida.';
            throw new \RuntimeException('Erro ao consultar pagamento no Mercado Pago: ' . $msgErro);
        }

        $txData = $decoded['point_of_interaction']['transaction_data'] ?? [];
        $txDetails = $decoded['transaction_details'] ?? [];
        $e2eId = $txData['e2e_id'] ?? $txDetails['bank_transfer_id'] ?? ($decoded['id'] ?? null);

        return [
            'gateway_payment_id' => (string)($decoded['id'] ?? $paymentId),
            'status'             => self::mapearStatus((string)($decoded['status'] ?? 'pending')),
            'status_raw'         => (string)($decoded['status'] ?? 'pending'),
            'status_detail'      => (string)($decoded['status_detail'] ?? ''),
            'valor'              => round((float)($decoded['transaction_amount'] ?? 0.0), 2),
            'external_reference' => (string)($decoded['external_reference'] ?? ''),
            'date_approved'      => $decoded['date_approved'] ?? null,
            'end_to_end_id'      => $e2eId !== null && $e2eId !== '' ? (string)$e2eId : null,
            'refunds'            => is_array($decoded['refunds'] ?? null) ? $decoded['refunds'] : [],
            'raw'                => $decoded,
        ];
    }

    /**
     * Cancela um pagamento Pix pendente no Mercado Pago via PUT /v1/payments/{id}
     */
    public static function cancelarPagamento(string $paymentId): bool
    {
        $paymentId = trim($paymentId);
        if ($paymentId === '') {
            return false;
        }

        $resp = self::request('PUT', '/v1/payments/' . rawurlencode($paymentId), [
            'status' => 'cancelled',
        ]);

        $statusHttp = (int)($resp['status'] ?? 0);
        return $statusHttp >= 200 && $statusHttp < 300;
    }

    /**
     * Converte o status oficial do Mercado Pago para o domínio da Cantina Web
     */
    public static function mapearStatus(string $mpStatus): string
    {
        return match (strtolower(trim($mpStatus))) {
            'approved' => 'pago',
            'cancelled' => 'cancelado',
            'rejected' => 'rejeitado',
            'refunded', 'charged_back' => 'devolvido_med',
            'pending', 'in_process', 'authorized', 'in_mediation' => 'pendente',
            default => 'pendente',
        };
    }

    /**
     * Valida a assinatura HMAC-SHA256 do cabeçalho x-signature enviado pelo Mercado Pago
     */
    public static function validarAssinaturaWebhook(
        array $headers,
        array $queryParams,
        string $rawBody,
        string $webhookSecret,
        string $rawQueryString = ''
    ): bool {
        if ($webhookSecret === '') {
            return false;
        }

        $headersLower = array_change_key_case($headers, CASE_LOWER);
        $xSignature = trim((string)($headersLower['x-signature'] ?? ''));
        if ($xSignature === '') {
            return false;
        }

        $ts = '';
        $v1 = '';
        foreach (explode(',', $xSignature) as $parte) {
            $kv = explode('=', trim($parte), 2);
            if (count($kv) === 2) {
                $k = strtolower(trim($kv[0]));
                $v = trim($kv[1]);
                if ($k === 'ts') {
                    $ts = $v;
                } elseif ($k === 'v1') {
                    $v1 = $v;
                }
            }
        }

        if ($ts === '' || $v1 === '') {
            return false;
        }

        $rawDataId = self::extrairDataIdQueryString($rawQueryString);
        $dataId = $rawDataId;
        if ($dataId === '') {
            $dataId = (string)($queryParams['data.id'] ?? $queryParams['data_id'] ?? $queryParams['id'] ?? '');
        }
        if ($dataId === '' && $rawBody !== '') {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $dataId = (string)($decoded['data']['id'] ?? '');
            }
        }
        $dataId = strtolower(trim($dataId));

        $requestId = trim((string)($headersLower['x-request-id'] ?? ''));

        $manifest = '';
        if ($dataId !== '') {
            $manifest .= "id:{$dataId};";
        }
        if ($requestId !== '') {
            $manifest .= "request-id:{$requestId};";
        }
        if ($ts !== '') {
            $manifest .= "ts:{$ts};";
        }

        $hashCalculado = hash_hmac('sha256', $manifest, $webhookSecret);
        return hash_equals($hashCalculado, strtolower($v1));
    }

    /**
     * Identifica e normaliza notificações Webhook v1 ou IPN do Mercado Pago
     */
    public static function extrairNotificacaoWebhook(
        array $queryParams,
        string $rawBody,
        string $rawQueryString = ''
    ): ?array {
        $body = $rawBody !== '' ? json_decode($rawBody, true) : null;
        if (!is_array($body)) {
            $body = [];
        }

        $rawDataId = self::extrairDataIdQueryString($rawQueryString);
        $tipo = strtolower(trim((string)($body['type'] ?? $queryParams['type'] ?? '')));
        $acao = strtolower(trim((string)($body['action'] ?? '')));
        $topic = strtolower(trim((string)($queryParams['topic'] ?? $body['topic'] ?? '')));

        $ehMercadoPago = (
            $tipo !== ''
            || str_starts_with($acao, 'payment.')
            || isset($body['live_mode'])
            || $topic !== ''
            || $rawDataId !== ''
            || isset($queryParams['data.id'])
            || isset($queryParams['data_id'])
        );

        if (!$ehMercadoPago) {
            return null;
        }

        if ($tipo === '' && $topic !== '') {
            $tipo = $topic;
        }

        $paymentId = trim((string)($body['data']['id'] ?? ''));
        if ($paymentId === '') {
            $paymentId = trim((string)($rawDataId !== '' ? $rawDataId : ($queryParams['data.id'] ?? $queryParams['data_id'] ?? '')));
        }
        if ($paymentId === '' && $topic === 'payment') {
            $paymentId = trim((string)($queryParams['id'] ?? $body['id'] ?? ''));
        }

        $isPayment = ($tipo === 'payment' || str_starts_with($acao, 'payment.')) && $paymentId !== '';

        return [
            'tipo'       => $tipo,
            'acao'       => $acao,
            'payment_id' => $paymentId,
            'is_payment' => $isPayment,
        ];
    }

    /**
     * Extrai data.id preservando o nome original na QUERY_STRING antes da conversão para underscore do PHP
     */
    private static function extrairDataIdQueryString(string $rawQueryString): string
    {
        if ($rawQueryString === '') {
            return '';
        }
        if (preg_match('/(?:^|&)data\.id=([^&]+)/i', $rawQueryString, $matches)) {
            return urldecode($matches[1]);
        }
        return '';
    }

    /**
     * Executa chamada HTTP autenticada para a API REST do Mercado Pago
     */
    private static function request(
        string $method,
        string $path,
        ?array $body = null,
        array $extraHeaders = []
    ): array {
        $pixConfig = self::getPixConfig();
        $timeout = max(5, (int)($pixConfig['timeout'] ?? 15));
        $token = self::getAccessToken();
        $url = self::API_BASE_URL . $path;

        $headersAssoc = array_merge([
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ], $extraHeaders);

        $jsonBody = null;
        if ($body !== null) {
            $jsonBody = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $headersAssoc['Content-Type'] = 'application/json';
        }

        if (self::$httpClient !== null) {
            $resultado = (self::$httpClient)(strtoupper($method), $url, $headersAssoc, $jsonBody);
            return [
                'status' => (int)($resultado['status'] ?? 0),
                'body'   => (string)($resultado['body'] ?? ''),
                'error'  => $resultado['error'] ?? null,
            ];
        }

        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Extensão PHP cURL não disponível no servidor.');
        }

        $headersCurl = [];
        foreach ($headersAssoc as $k => $v) {
            $headersCurl[] = "{$k}: {$v}";
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(10, $timeout));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headersCurl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        if ($jsonBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
        }

        $responseBody = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErrno !== 0 || $responseBody === false) {
            error_log(sprintf('[MERCADO_PAGO_CURL_ERROR] (%d) %s', $curlErrno, $curlError));
            throw new \RuntimeException('Falha de comunicação com o Mercado Pago: ' . $curlError);
        }

        return [
            'status' => $httpStatus,
            'body'   => (string)$responseBody,
            'error'  => null,
        ];
    }
}
