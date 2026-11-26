<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Adaptador de Integração: Gateway Pix Dinâmico e BR Code
 * 
 * Implementação do padrão oficial de Pix Dinâmico / BR Code (Banco Central / EMVCo),
 * geração de QR Code nativo, código Copia e Cola, controle de expiração (15 minutos)
 * e validação de Webhooks bancários.
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Services;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Models\CobrancaPix;
use App\Models\Configuracao;
use App\Models\Responsavel;
use App\Models\TransacaoCarteira;

if (!class_exists(CobrancaPix::class)) {
    require_once __DIR__ . '/../models/CobrancaPix.php';
}
if (!class_exists(Configuracao::class)) {
    require_once __DIR__ . '/../models/Configuracao.php';
}
if (!class_exists(Responsavel::class)) {
    require_once __DIR__ . '/../models/Responsavel.php';
}
if (!class_exists(TransacaoCarteira::class)) {
    require_once __DIR__ . '/../models/TransacaoCarteira.php';
}
if (!class_exists(MercadoPagoService::class)) {
    require_once __DIR__ . '/MercadoPagoService.php';
}
if (!class_exists(QrCodeService::class)) {
    require_once __DIR__ . '/QrCodeService.php';
}

class PixService
{
    private static ?array $config = null;
    private static ?array $fullConfigOverride = null;

    /**
     * Define override temporário de configuração (utilizado em testes automatizados)
     */
    public static function setConfigOverride(?array $config): void
    {
        self::$fullConfigOverride = $config;
        self::$config = null;

        MercadoPagoService::setConfigOverride($config);
    }

    /**
     * Carrega a configuração completa da aplicação considerando overrides de teste
     */
    private static function getFullConfig(): array
    {
        $configFile = __DIR__ . '/../../config/config.php';
        $fullConfig = file_exists($configFile) ? require $configFile : [];
        if (!is_array($fullConfig)) {
            $fullConfig = [];
        }

        if (self::$fullConfigOverride !== null) {
            if (isset(self::$fullConfigOverride['integracoes']) || isset(self::$fullConfigOverride['app'])) {
                $fullConfig = array_replace_recursive($fullConfig, self::$fullConfigOverride);
            } else {
                $fullConfig['integracoes']['pix'] = array_merge(
                    $fullConfig['integracoes']['pix'] ?? [],
                    self::$fullConfigOverride
                );
            }
        }

        return $fullConfig;
    }

    /**
     * Carrega a configuração do gateway Pix
     */
    private static function getConfig(): array
    {
        if (self::$config === null) {
            $fullConfig = self::getFullConfig();
            self::$config = $fullConfig['integracoes']['pix'] ?? [];
        }
        return self::$config;
    }

    /**
     * Retorna o provedor Pix ativo ('manual', 'mercado_pago', 'efi', 'mock')
     */
    public static function getProvedor(): string
    {
        $config = self::getConfig();
        $provedor = strtolower(trim((string)($config['provedor'] ?? 'manual')));
        return $provedor !== '' ? $provedor : 'manual';
    }

    /**
     * Indica se o recebimento Pix opera no modo 100% manual (sem gateway automático)
     */
    public static function isModoManual(): bool
    {
        $fullConfig = self::getFullConfig();
        $appEnv = strtolower(trim((string)($fullConfig['app']['env'] ?? 'development')));
        $provedor = self::getProvedor();

        if ($provedor === 'manual') {
            return true;
        }

        return $appEnv === 'production' && !in_array($provedor, ['mercado_pago', 'efi'], true);
    }

    /**
     * Indica se o botão/atalho de simulação em desenvolvimento está habilitado
     */
    public static function isModoSimulacaoPermitido(): bool
    {
        $fullConfig = self::getFullConfig();
        $appEnv = strtolower(trim((string)($fullConfig['app']['env'] ?? 'development')));
        return $appEnv === 'development' && self::getProvedor() === 'mock';
    }

    /**
     * Retorna os dados da conta Pix receptora (Nubank / banco configurado no painel ou config)
     */
    public static function obterDadosContaPix(): array
    {
        $configPix = self::getConfig();
        $overrideChave = null;
        if (self::$fullConfigOverride !== null) {
            $overrideChave = self::$fullConfigOverride['integracoes']['pix']['chave_pix']
                ?? self::$fullConfigOverride['chave_pix']
                ?? null;
        }

        $dadosDb = [];
        try {
            if (class_exists(Configuracao::class)) {
                $dadosDb = Configuracao::obterDadosPix();
            }
        } catch (\Throwable $e) {
            $dadosDb = [];
        }

        $chaveConfig = trim((string)($configPix['chave_pix'] ?? ''));
        $chave = (!empty($overrideChave))
            ? trim((string)$overrideChave)
            : (!empty($dadosDb['chave_pix']) ? trim((string)$dadosDb['chave_pix']) : ($chaveConfig !== '' ? $chaveConfig : 'colegioml@hotmail.com'));

        $titular = !empty($dadosDb['titular']) ? trim((string)$dadosDb['titular']) : 'COLEGIO MONTEIRO LOBATO';
        $cidade = !empty($dadosDb['cidade']) ? trim((string)$dadosDb['cidade']) : 'SAO PAULO';
        $banco = !empty($dadosDb['banco']) ? trim((string)$dadosDb['banco']) : 'Nubank';
        $instrucoes = !empty($dadosDb['instrucoes'])
            ? trim((string)$dadosDb['instrucoes'])
            : 'Realize o Pix no aplicativo do seu banco usando o QR Code ou a chave abaixo. Em seguida, clique em "Já fiz o Pix" e anexe o comprovante para agilizar a liberação do saldo pela cantina.';

        return [
            'chave_pix'  => $chave,
            'titular'    => $titular,
            'cidade'     => $cidade,
            'banco'      => $banco,
            'instrucoes' => $instrucoes,
        ];
    }

    /**
     * Diretório seguro de cache para persistência de cobranças temporárias
     */
    private static function getCacheDir(): string
    {
        $dir = __DIR__ . '/../../storage/cache/pix';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
            @chmod(dirname($dir), 0755);
            @chmod($dir, 0755);
            $htaccess = $dir . '/.htaccess';
            if (!file_exists($htaccess)) {
                @file_put_contents($htaccess, "Require all denied\n");
            }
        } elseif (!is_writable($dir)) {
            @chmod($dir, 0755);
        }
        return $dir;
    }

    /**
     * Gera uma nova cobrança Pix dinâmica para recarga da carteira familiar
     * 
     * @param int $responsavelId ID do titular da carteira
     * @param float $valor Valor da recarga em reais
     * @param string $descricao Descrição da operação
     * @param array $dadosResponsavel Informações adicionais do titular (nome, cpf, whatsapp)
     * @return array Dados estruturados da cobrança gerada
     */
    public static function gerarCobrancaPix(
        int $responsavelId,
        float $valor,
        string $descricao = 'Recarga Carteira Cantina',
        array $dadosResponsavel = []
    ): array {
        if ($valor <= 0) {
            throw new \InvalidArgumentException('O valor para recarga via Pix deve ser maior que zero.');
        }

        $contaFamiliarId = $responsavelId;
        try {
            $contaFamiliarId = (new Responsavel())->getContaFamiliarId($responsavelId);
        } catch (\Throwable $e) {
            $contaFamiliarId = $responsavelId;
        }

        // Gera identificador único de transação (txid) de até 25 caracteres alfanuméricos
        $txid = 'PIX' . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)));

        // Cancela qualquer cobrança pendente anterior da mesma conta familiar
        $cobrancaAnterior = self::obterCobrancaPendenteResponsavel($contaFamiliarId);
        if ($cobrancaAnterior && !empty($cobrancaAnterior['txid']) && $cobrancaAnterior['txid'] !== $txid) {
            self::cancelarCobranca($cobrancaAnterior['txid'], $contaFamiliarId);
        }

        $provedor = self::getProvedor();
        $modoManual = self::isModoManual();
        $dadosConta = self::obterDadosContaPix();
        $chavePix = $dadosConta['chave_pix'];
        $agora = time();
        $gatewayPaymentId = null;
        $payloadResposta = null;
        $qrCodeBase64 = '';

        if ($provedor === 'mercado_pago') {
            $respDb = null;
            if (empty($dadosResponsavel['cpf']) || empty($dadosResponsavel['email']) || empty($dadosResponsavel['nome'])) {
                try {
                    $respDb = Responsavel::buscarPorId($responsavelId);
                } catch (\Throwable $e) {
                    $respDb = null;
                }
            }

            $mpResp = MercadoPagoService::criarPagamentoPix([
                'txid'               => $txid,
                'responsavel_id'     => $contaFamiliarId,
                'valor'              => $valor,
                'descricao'          => $descricao,
                'expira_em_segundos' => 1800,
                'payer_nome'         => $dadosResponsavel['nome'] ?? ($respDb['nome'] ?? 'Titular'),
                'payer_cpf'          => $dadosResponsavel['cpf'] ?? ($respDb['cpf'] ?? ''),
                'payer_email'        => $dadosResponsavel['email'] ?? ($respDb['email'] ?? ''),
            ]);

            $payloadBrCode = $mpResp['copia_e_cola'];
            $gatewayPaymentId = $mpResp['gateway_payment_id'];
            $expiraEmSegundos = (int)$mpResp['expira_em_segundos'];
            $expiraTimestamp = (int)$mpResp['expira_em'];
            $qrCodeBase64 = (string)($mpResp['qr_code_base64'] ?? '');
            $payloadResposta = $mpResp['raw'] ?? null;
        } else {
            $nomeRecebedor = $dadosConta['titular'] ?: 'COLEGIO MONTEIRO LOBATO';
            $cidadeRecebedor = $dadosConta['cidade'] ?: 'SAO PAULO';
            $payloadBrCode = self::montarPayloadBrCode($chavePix, $nomeRecebedor, $cidadeRecebedor, $valor, $txid, $descricao);
            $expiraEmSegundos = 15 * 60;
            $expiraTimestamp = $agora + $expiraEmSegundos;
        }

        $qrCodeSvg = QrCodeService::svg($payloadBrCode, 260);
        $qrCodeDataUri = QrCodeService::dataUri($payloadBrCode, 260);
        if (empty($qrCodeDataUri) && $qrCodeBase64 !== '') {
            $qrCodeDataUri = 'data:image/png;base64,' . $qrCodeBase64;
        }

        try {
            CobrancaPix::registrar([
                'txid'                  => $txid,
                'provedor'              => $provedor,
                'origem'                => CobrancaPix::ORIGEM_PORTAL_RECARGA,
                'gateway_payment_id'    => $gatewayPaymentId,
                'responsavel_id'        => $contaFamiliarId,
                'autor_responsavel_id'  => $responsavelId,
                'valor'                 => round($valor, 2),
                'descricao'             => $descricao,
                'copia_e_cola'          => $payloadBrCode,
                'status'                => CobrancaPix::STATUS_PENDENTE,
                'expira_em'             => $expiraTimestamp,
                'payload_resposta_json' => $payloadResposta,
            ]);
        } catch (\Throwable $e) {
            error_log('[COBRANCA_PIX_DB_SAVE_ERROR] ' . $e->getMessage());
        }

        $cobrancaData = [
            'txid'                 => $txid,
            'provedor'             => $provedor,
            'modo_manual'          => $modoManual,
            'origem'               => CobrancaPix::ORIGEM_PORTAL_RECARGA,
            'gateway_payment_id'   => $gatewayPaymentId,
            'responsavel_id'       => $contaFamiliarId,
            'autor_responsavel_id' => $responsavelId,
            'valor'                => round($valor, 2),
            'valor_formatado'      => 'R$ ' . number_format($valor, 2, ',', '.'),
            'descricao'            => $descricao,
            'chave_pix'            => $chavePix,
            'pix_titular'          => $dadosConta['titular'],
            'pix_banco'            => $dadosConta['banco'],
            'pix_instrucoes'       => $dadosConta['instrucoes'],
            'copia_e_cola'         => $payloadBrCode,
            'qr_code_svg'          => $qrCodeSvg,
            'qr_code_data_uri'     => $qrCodeDataUri,
            'dados_responsavel'    => $dadosResponsavel,
            'status'               => 'pendente',
            'created_at'           => $agora,
            'created_at_fmt'       => date('Y-m-d H:i:s', $agora),
            'expira_em'            => $expiraTimestamp,
            'expira_em_fmt'        => date('Y-m-d H:i:s', $expiraTimestamp),
            'expira_em_segundos'   => $expiraEmSegundos,
        ];

        self::salvarCobrancaCache($txid, $cobrancaData);

        $pointerFile = self::getCacheDir() . '/responsavel_' . (int)$contaFamiliarId . '.json';
        @file_put_contents($pointerFile, json_encode(['txid' => $txid, 'expira_em' => $expiraTimestamp]));

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_pix_ativo_txid_' . $contaFamiliarId] = $txid;
            $_SESSION['_pix_ativo_txid'] = $txid;
        }

        return [
            'sucesso'            => true,
            'txid'               => $txid,
            'provedor'           => $provedor,
            'modo_manual'        => $modoManual,
            'chave_pix'          => $chavePix,
            'pix_titular'        => $dadosConta['titular'],
            'pix_banco'          => $dadosConta['banco'],
            'pix_instrucoes'     => $dadosConta['instrucoes'],
            'gateway_payment_id' => $gatewayPaymentId,
            'valor'              => round($valor, 2),
            'valor_formatado'    => 'R$ ' . number_format($valor, 2, ',', '.'),
            'copia_e_cola'       => $payloadBrCode,
            'qr_code_svg'        => $qrCodeSvg,
            'qr_code_data_uri'   => $qrCodeDataUri,
            'expira_em_segundos' => $expiraEmSegundos,
            'expira_em'          => date('Y-m-d H:i:s', $expiraTimestamp),
        ];
    }

    /**
     * Gera uma cobrança Pix dinâmica para pagamentos gerais (ex: Balcão PDV)
     * Não restringe pelo valor mínimo de recarga familiar
     *
     * @param float $valor Valor da cobrança em reais (> 0)
     * @param string|null $txid Identificador da transação (opcional)
     * @param string $descricao Descrição da operação
     * @param int $expiraEmSegundos Tempo de expiração em segundos (padrão 900 = 15min)
     * @param int|null $operadorId Operador autenticado no PDV (opcional)
     * @return array Dados estruturados da cobrança gerada
     */
    public static function gerarCobranca(
        float $valor,
        ?string $txid = null,
        string $descricao = 'Cantina Monteiro Lobato - Venda Balcão PDV',
        int $expiraEmSegundos = 900,
        ?int $operadorId = null
    ): array {
        if ($valor <= 0) {
            throw new \InvalidArgumentException('O valor da cobrança Pix deve ser maior que zero.');
        }

        if (empty($txid)) {
            $txid = 'PDV' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        }

        $provedor = self::getProvedor();
        $modoManual = self::isModoManual();
        $dadosConta = self::obterDadosContaPix();
        $chavePix = $dadosConta['chave_pix'];
        $agora = time();
        $gatewayPaymentId = null;
        $payloadResposta = null;
        $qrCodeBase64 = '';

        if ($provedor === 'mercado_pago') {
            $mpResp = MercadoPagoService::criarPagamentoPix([
                'txid'               => $txid,
                'valor'              => $valor,
                'descricao'          => $descricao,
                'expira_em_segundos' => max(1800, $expiraEmSegundos),
                'payer_email'        => 'cliente.pdv@cantinawebmonteirolobato.com.br',
                'payer_nome'         => 'Cliente Balcão Cantina',
            ]);

            $payloadBrCode = $mpResp['copia_e_cola'];
            $gatewayPaymentId = $mpResp['gateway_payment_id'];
            $expiraEmSegundos = (int)$mpResp['expira_em_segundos'];
            $expiraTimestamp = (int)$mpResp['expira_em'];
            $qrCodeBase64 = (string)($mpResp['qr_code_base64'] ?? '');
            $payloadResposta = $mpResp['raw'] ?? null;
        } else {
            $nomeRecebedor = $dadosConta['titular'] ?: 'COLEGIO MONTEIRO LOBATO';
            $cidadeRecebedor = $dadosConta['cidade'] ?: 'SAO PAULO';
            $payloadBrCode = self::montarPayloadBrCode($chavePix, $nomeRecebedor, $cidadeRecebedor, $valor, $txid, $descricao);
            $expiraTimestamp = $agora + $expiraEmSegundos;
        }

        $qrCodeSvg = QrCodeService::svg($payloadBrCode, 260);
        $qrCodeDataUri = QrCodeService::dataUri($payloadBrCode, 260);
        if (empty($qrCodeDataUri) && $qrCodeBase64 !== '') {
            $qrCodeDataUri = 'data:image/png;base64,' . $qrCodeBase64;
        }

        try {
            CobrancaPix::registrar([
                'txid'                  => $txid,
                'provedor'              => $provedor,
                'origem'                => CobrancaPix::ORIGEM_PDV_BALCAO,
                'gateway_payment_id'    => $gatewayPaymentId,
                'responsavel_id'        => null,
                'operador_id'           => $operadorId,
                'valor'                 => round($valor, 2),
                'descricao'             => $descricao,
                'copia_e_cola'          => $payloadBrCode,
                'status'                => CobrancaPix::STATUS_PENDENTE,
                'expira_em'             => $expiraTimestamp,
                'payload_resposta_json' => $payloadResposta,
            ]);
        } catch (\Throwable $e) {
            error_log('[COBRANCA_PIX_PDV_DB_ERROR] ' . $e->getMessage());
        }

        $cobrancaData = [
            'txid'               => $txid,
            'provedor'           => $provedor,
            'modo_manual'        => $modoManual,
            'origem'             => CobrancaPix::ORIGEM_PDV_BALCAO,
            'gateway_payment_id' => $gatewayPaymentId,
            'responsavel_id'     => 0,
            'operador_id'        => $operadorId,
            'valor'              => round($valor, 2),
            'descricao'          => $descricao,
            'chave_pix'          => $chavePix,
            'pix_titular'        => $dadosConta['titular'],
            'pix_banco'          => $dadosConta['banco'],
            'copia_e_cola'       => $payloadBrCode,
            'qr_code_svg'        => $qrCodeSvg,
            'qr_code_data_uri'   => $qrCodeDataUri,
            'status'             => 'pendente',
            'created_at'         => $agora,
            'created_at_fmt'     => date('Y-m-d H:i:s', $agora),
            'expira_em'          => $expiraTimestamp,
            'expira_em_fmt'      => date('Y-m-d H:i:s', $expiraTimestamp),
            'expira_em_segundos' => $expiraEmSegundos,
        ];

        self::salvarCobrancaCache($txid, $cobrancaData);

        return [
            'sucesso'            => true,
            'txid'               => $txid,
            'provedor'           => $provedor,
            'modo_manual'        => $modoManual,
            'chave_pix'          => $chavePix,
            'pix_titular'        => $dadosConta['titular'],
            'pix_banco'          => $dadosConta['banco'],
            'gateway_payment_id' => $gatewayPaymentId,
            'valor'              => round($valor, 2),
            'valor_formatado'    => 'R$ ' . number_format($valor, 2, ',', '.'),
            'payload_brcode'     => $payloadBrCode,
            'copia_e_cola'       => $payloadBrCode,
            'brcode'             => $payloadBrCode,
            'qr_code_svg'        => $qrCodeSvg,
            'qr_code_data_uri'   => $qrCodeDataUri,
            'qr_code_uri'        => $qrCodeDataUri,
            'expira_em_segundos' => $expiraEmSegundos,
            'expira_em'          => date('Y-m-d H:i:s', $expiraTimestamp),
        ];
    }

    /**
     * Gera a representação Data URI em base64 do QR Code para um payload Pix
     * 
     * @param string $payload Código Pix Copia e Cola / BR Code
     * @param int $size Tamanho da imagem
     * @return string Data URI com o SVG
     */
    public static function gerarQrCodeDataUri(string $payload, int $size = 260): string
    {
        return QrCodeService::dataUri($payload, $size);
    }

    /**
     * Consulta o status resumido de uma cobrança Pix (ex: 'pendente', 'pago', 'expirado')
     * 
     * @param string $txid Identificador da cobrança
     * @return string Status da cobrança
     */
    public static function consultarStatusCobranca(string $txid): string
    {
        $info = self::consultarStatus($txid);
        return $info['status'] ?? 'pendente';
    }

    /**
     * Consulta o status em tempo real de uma cobrança Pix
     * 
     * @param string $txid Identificador da cobrança
     * @return array Informações do status
     */
    public static function consultarStatus(string $txid): array
    {
        $txid = trim($txid);
        if ($txid === '') {
            return [
                'status'   => 'nao_encontrado',
                'mensagem' => 'Cobrança não localizada ou inexistente.'
            ];
        }

        // 1. Verifica se já foi liquidada e registrada na tabela oficial transacoes_carteira
        $transacao = TransacaoCarteira::buscarPorReferencia($txid);
        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        $cobrancaCache = self::obterCobrancaCache($txid);

        if ($transacao) {
            $respId = (int)($transacao['responsavel_id'] ?? ($cobrancaDb['responsavel_id'] ?? ($cobrancaCache['responsavel_id'] ?? 0)));
            self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);

            if ($cobrancaDb && ($cobrancaDb['status'] ?? '') === CobrancaPix::STATUS_PENDENTE) {
                CobrancaPix::atualizarStatus($txid, CobrancaPix::STATUS_PAGO, [
                    'pago_em'               => $transacao['created_at'] ?? date('Y-m-d H:i:s'),
                    'transacao_carteira_id' => (int)$transacao['id'],
                ]);
            }

            return [
                'status'       => 'pago',
                'mensagem'     => 'Pagamento confirmado e creditado na carteira familiar!',
                'valor'        => (float)$transacao['valor'],
                'liquidado_em' => $transacao['created_at'],
                'transacao_id' => (int)$transacao['id']
            ];
        }

        // 2. Consulta registro persistido no banco ou cache
        if (!$cobrancaDb && !$cobrancaCache) {
            return [
                'status'   => 'nao_encontrado',
                'mensagem' => 'Cobrança não localizada ou inexistente.'
            ];
        }

        $statusAtual = $cobrancaDb['status'] ?? ($cobrancaCache['status'] ?? 'pendente');
        $statusCache = $cobrancaCache['status'] ?? null;
        if ($statusAtual === 'pendente' && in_array($statusCache, ['pago', 'aguardando_aprovacao', 'cancelado', 'rejeitado', 'devolvido_med', 'expirado'], true)) {
            $statusAtual = $statusCache;
            CobrancaPix::atualizarStatus($txid, $statusCache);
        }

        $origem = $cobrancaDb['origem'] ?? ($cobrancaCache['origem'] ?? CobrancaPix::ORIGEM_PORTAL_RECARGA);
        $provedor = $cobrancaDb['provedor'] ?? ($cobrancaCache['provedor'] ?? self::getProvedor());
        $gatewayPaymentId = $cobrancaDb['gateway_payment_id'] ?? ($cobrancaCache['gateway_payment_id'] ?? null);
        $valor = (float)($cobrancaDb['valor'] ?? ($cobrancaCache['valor'] ?? 0.0));
        $respId = (int)($cobrancaDb['responsavel_id'] ?? ($cobrancaCache['responsavel_id'] ?? 0));
        $dbExpiraTs = !empty($cobrancaDb['expira_em']) ? (int)strtotime((string)$cobrancaDb['expira_em']) : 0;
        $cacheExpiraTs = !empty($cobrancaCache['expira_em']) ? (int)$cobrancaCache['expira_em'] : 0;
        if ($dbExpiraTs > 0 && $cacheExpiraTs > 0) {
            $expiraTs = min($dbExpiraTs, $cacheExpiraTs);
        } else {
            $expiraTs = max($dbExpiraTs, $cacheExpiraTs);
        }

        // 3. Verifica estados finais já conhecidos
        if ($statusAtual === 'aguardando_aprovacao') {
            self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);
            return [
                'status'            => 'aguardando_aprovacao',
                'mensagem'          => 'Pagamento informado! A cantina conferirá no banco e liberará o saldo na carteira.',
                'valor'             => $valor,
                'informado_pago_em' => $cobrancaDb['informado_pago_em'] ?? ($cobrancaCache['informado_pago_em'] ?? null),
                'tem_comprovante'   => !empty($cobrancaDb['comprovante_path']) || !empty($cobrancaCache['tem_comprovante']),
                'modo_manual'       => self::isModoManual(),
            ];
        }

        if ($statusAtual === 'cancelado') {
            self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);
            return [
                'status'   => 'cancelado',
                'mensagem' => 'Cobrança cancelada pelo usuário.'
            ];
        }

        if ($statusAtual === 'rejeitado') {
            self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);
            $motivoRej = $cobrancaDb['motivo_rejeicao'] ?? ($cobrancaCache['motivo_rejeicao'] ?? null);
            return [
                'status'          => 'rejeitado',
                'motivo_rejeicao' => $motivoRej,
                'mensagem'        => !empty($motivoRej)
                    ? ('Recarga não aprovada: ' . $motivoRej)
                    : 'Pagamento Pix rejeitado ou não localizado.',
            ];
        }

        if ($statusAtual === 'devolvido_med') {
            self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);
            return [
                'status'   => 'devolvido_med',
                'mensagem' => 'Pagamento devolvido ou contestado (MED).'
            ];
        }

        if ($statusAtual === 'pago') {
            self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);
            $msgPago = $origem === CobrancaPix::ORIGEM_PDV_BALCAO
                ? 'Pagamento Pix confirmado pelo banco!'
                : 'Pagamento confirmado e creditado na carteira familiar!';

            return [
                'status'       => 'pago',
                'mensagem'     => $msgPago,
                'valor'        => $valor,
                'liquidado_em' => $cobrancaDb['pago_em'] ?? ($cobrancaCache['pago_em'] ?? ($cobrancaCache['liquidado_em'] ?? date('Y-m-d H:i:s'))),
                'transacao_id' => (int)($cobrancaDb['transacao_carteira_id'] ?? ($cobrancaCache['transacao_id'] ?? 0))
            ];
        }

        // 4. Consulta ativa em tempo real no Mercado Pago quando pendente
        if ($statusAtual === 'pendente' && $provedor === 'mercado_pago' && !empty($gatewayPaymentId)) {
            try {
                $mp = MercadoPagoService::consultarPagamento((string)$gatewayPaymentId);
                if ($mp['status'] === 'pago') {
                    $liq = CobrancaPix::liquidarPagamentoConfirmado(
                        $txid,
                        (float)$mp['valor'],
                        $mp['end_to_end_id'],
                        $mp['raw'],
                        $respId > 0 ? $respId : null
                    );

                    self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);
                    $msgPago = $origem === CobrancaPix::ORIGEM_PDV_BALCAO
                        ? 'Pagamento Pix confirmado pelo banco!'
                        : 'Pagamento confirmado e creditado na carteira familiar!';

                    return [
                        'status'       => 'pago',
                        'mensagem'     => $msgPago,
                        'valor'        => (float)$liq['valor'],
                        'liquidado_em' => date('Y-m-d H:i:s'),
                        'transacao_id' => (int)($liq['transacao']['id'] ?? 0)
                    ];
                }

                if (in_array($mp['status'], ['cancelado', 'rejeitado'], true)) {
                    CobrancaPix::atualizarStatus($txid, $mp['status'], ['payload_resposta_json' => $mp['raw']]);
                    if ($cobrancaCache) {
                        $cobrancaCache['status'] = $mp['status'];
                        self::salvarCobrancaCache($txid, $cobrancaCache);
                    }
                    self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);

                    return [
                        'status'   => $mp['status'],
                        'mensagem' => $mp['status'] === 'rejeitado'
                            ? 'Pagamento Pix rejeitado pelo banco emissor.'
                            : 'Cobrança cancelada no gateway de pagamento.'
                    ];
                }

                if ($mp['status'] === 'devolvido_med') {
                    CobrancaPix::atualizarStatus($txid, 'devolvido_med', ['payload_resposta_json' => $mp['raw']]);
                    if ($cobrancaCache) {
                        $cobrancaCache['status'] = 'devolvido_med';
                        self::salvarCobrancaCache($txid, $cobrancaCache);
                    }
                    self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);

                    return [
                        'status'   => 'devolvido_med',
                        'mensagem' => 'Pagamento devolvido ou contestado (MED).'
                    ];
                }
            } catch (\Throwable $e) {
                error_log('[PIX_POLLING_MP_ERROR] ' . $e->getMessage());
            }
        }

        // 5. Verifica expiração
        if ($expiraTs > 0 && time() > $expiraTs) {
            CobrancaPix::atualizarStatus($txid, CobrancaPix::STATUS_EXPIRADO);
            if ($cobrancaCache) {
                $cobrancaCache['status'] = 'expirado';
                self::salvarCobrancaCache($txid, $cobrancaCache);
            }
            self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);

            return [
                'status'   => 'expirado',
                'mensagem' => 'O prazo para pagamento deste Pix expirou.'
            ];
        }

        // 6. Cobrança continua pendente
        return [
            'status'            => 'pendente',
            'mensagem'          => self::isModoManual()
                ? 'Realize o Pix e clique em "Já fiz o Pix" para enviar à cantina.'
                : 'Aguardando confirmação de pagamento...',
            'valor'             => $valor,
            'restante_segundos' => max(0, $expiraTs - time()),
            'provedor'          => $provedor,
            'modo_manual'       => self::isModoManual(),
        ];
    }

    /**
     * Localiza uma cobrança Pix ativa e pendente para a conta familiar informada.
     * Permite restaurar o QR Code no F5 e liquida automaticamente caso já paga no gateway.
     */
    public static function obterCobrancaPendenteResponsavel(int $responsavelId): ?array
    {
        $contaFamiliarId = $responsavelId;
        try {
            $contaFamiliarId = (new Responsavel())->getContaFamiliarId($responsavelId);
        } catch (\Throwable $e) {
            $contaFamiliarId = $responsavelId;
        }

        $cobranca = null;

        // 1. Consulta prioritária no banco de dados (compartilhada entre dispositivos e co-responsáveis)
        $cobrancaDb = CobrancaPix::buscarPendentePorResponsavel($contaFamiliarId);
        if ($cobrancaDb) {
            $cobrancaCache = self::obterCobrancaCache((string)$cobrancaDb['txid']);
            $dbExpira = (int)strtotime((string)$cobrancaDb['expira_em']);
            $cacheExpira = !empty($cobrancaCache['expira_em']) ? (int)$cobrancaCache['expira_em'] : 0;
            $expiraEfetivo = ($cacheExpira > 0) ? min($dbExpira, $cacheExpira) : $dbExpira;
            $cobranca = [
                'txid'               => $cobrancaDb['txid'],
                'provedor'           => $cobrancaDb['provedor'],
                'origem'             => $cobrancaDb['origem'],
                'gateway_payment_id' => $cobrancaDb['gateway_payment_id'],
                'responsavel_id'     => (int)$cobrancaDb['responsavel_id'],
                'valor'              => (float)$cobrancaDb['valor'],
                'valor_formatado'    => 'R$ ' . number_format((float)$cobrancaDb['valor'], 2, ',', '.'),
                'descricao'          => $cobrancaDb['descricao'],
                'copia_e_cola'       => $cobrancaDb['copia_e_cola'],
                'qr_code_svg'        => $cobrancaCache['qr_code_svg'] ?? '',
                'qr_code_data_uri'   => $cobrancaCache['qr_code_data_uri'] ?? '',
                'status'             => $cobrancaCache['status'] ?? $cobrancaDb['status'],
                'expira_em'          => $expiraEfetivo,
                'expira_em_fmt'      => $cobrancaDb['expira_em'],
            ];
        }

        // 2. Fallback por sessão ou ponteiro em disco
        if (!$cobranca) {
            $txidAtivo = null;
            if (session_status() === PHP_SESSION_ACTIVE) {
                $txidAtivo = $_SESSION['_pix_ativo_txid_' . $contaFamiliarId]
                    ?? $_SESSION['_pix_ativo_txid_' . $responsavelId]
                    ?? $_SESSION['_pix_ativo_txid']
                    ?? null;
            }

            if (!empty($txidAtivo)) {
                $cobranca = self::obterCobrancaCache((string)$txidAtivo);
            }

            $pointerFile = self::getCacheDir() . '/responsavel_' . (int)$contaFamiliarId . '.json';
            if (!$cobranca && file_exists($pointerFile)) {
                $ptrJson = @file_get_contents($pointerFile);
                if ($ptrJson) {
                    $ptr = json_decode($ptrJson, true);
                    if (is_array($ptr) && !empty($ptr['txid']) && ($ptr['expira_em'] ?? 0) > time()) {
                        $cobranca = self::obterCobrancaCache((string)$ptr['txid']);
                    }
                }
            }
        }

        if (!$cobranca) {
            self::limparPendenciaSessaoEPonteiro($contaFamiliarId);
            return null;
        }

        // Validação estrita de titularidade familiar
        $donoId = (int)($cobranca['responsavel_id'] ?? 0);
        if ($donoId !== $contaFamiliarId && $donoId !== $responsavelId) {
            return null;
        }

        $txid = (string)($cobranca['txid'] ?? '');
        if ($txid === '') {
            return null;
        }

        // Consulta status em tempo real (verifica pagamento no gateway, cancelamento ou expiração)
        $statusInfo = self::consultarStatus($txid);
        if ($statusInfo['status'] !== 'pendente') {
            self::limparPendenciaSessaoEPonteiro($contaFamiliarId);
            return null;
        }

        $agora = time();
        if ($agora >= ($cobranca['expira_em'] ?? 0)) {
            self::limparPendenciaSessaoEPonteiro($contaFamiliarId);
            return null;
        }

        // Reconstrói QR Code caso ausente em cache
        $dadosConta = self::obterDadosContaPix();
        if (empty($cobranca['copia_e_cola'])) {
            $cobranca['copia_e_cola'] = self::montarPayloadBrCode(
                $dadosConta['chave_pix'],
                $dadosConta['titular'] ?: 'COLEGIO MONTEIRO LOBATO',
                $dadosConta['cidade'] ?: 'SAO PAULO',
                (float)$cobranca['valor'],
                $txid,
                $cobranca['descricao'] ?? ''
            );
        }

        $cobranca['modo_manual'] = self::isModoManual();
        $cobranca['chave_pix'] = $cobranca['chave_pix'] ?? $dadosConta['chave_pix'];
        $cobranca['pix_titular'] = $cobranca['pix_titular'] ?? $dadosConta['titular'];
        $cobranca['pix_banco'] = $cobranca['pix_banco'] ?? $dadosConta['banco'];
        $cobranca['pix_instrucoes'] = $cobranca['pix_instrucoes'] ?? $dadosConta['instrucoes'];

        if (empty($cobranca['qr_code_svg'])) {
            $cobranca['qr_code_svg'] = QrCodeService::svg($cobranca['copia_e_cola'], 260);
            $cobranca['qr_code_data_uri'] = QrCodeService::dataUri($cobranca['copia_e_cola'], 260);
        }

        if (empty($cobranca['valor_formatado'])) {
            $cobranca['valor_formatado'] = 'R$ ' . number_format((float)$cobranca['valor'], 2, ',', '.');
        }

        $cobranca['segundos_restantes'] = max(0, ($cobranca['expira_em'] ?? $agora) - $agora);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_pix_ativo_txid_' . $contaFamiliarId] = $txid;
        }

        return $cobranca;
    }

    /**
     * Cancela uma cobrança Pix pendente no sistema e no gateway quando aplicável
     */
    public static function cancelarCobranca(string $txid, ?int $responsavelId = null): bool
    {
        $txid = trim($txid);
        $contaLogada = null;
        if ($responsavelId !== null) {
            try {
                $contaLogada = (new Responsavel())->getContaFamiliarId($responsavelId);
            } catch (\Throwable $e) {
                $contaLogada = $responsavelId;
            }
        }

        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        $cobrancaCache = self::obterCobrancaCache($txid);

        if (!$cobrancaDb && !$cobrancaCache) {
            self::limparPendenciaSessaoEPonteiro($contaLogada ?? $responsavelId);
            return false;
        }

        $donoId = (int)($cobrancaDb['responsavel_id'] ?? ($cobrancaCache['responsavel_id'] ?? 0));
        if ($contaLogada !== null && $donoId > 0) {
            $contaDono = $donoId;
            try {
                $contaDono = (new Responsavel())->getContaFamiliarId($donoId);
            } catch (\Throwable $e) {
                $contaDono = $donoId;
            }
            if ($contaDono !== $contaLogada) {
                return false;
            }
        }

        $provedor = $cobrancaDb['provedor'] ?? ($cobrancaCache['provedor'] ?? self::getProvedor());
        $gatewayPaymentId = $cobrancaDb['gateway_payment_id'] ?? ($cobrancaCache['gateway_payment_id'] ?? null);

        if ($provedor === 'mercado_pago' && !empty($gatewayPaymentId)) {
            try {
                MercadoPagoService::cancelarPagamento((string)$gatewayPaymentId);
            } catch (\Throwable $e) {
                error_log('[PIX_CANCEL_MP_ERROR] ' . $e->getMessage());
            }
        }

        CobrancaPix::atualizarStatus($txid, CobrancaPix::STATUS_CANCELADO);

        if ($cobrancaCache) {
            $cobrancaCache['status'] = 'cancelado';
            self::salvarCobrancaCache($txid, $cobrancaCache);
        }

        self::limparPendenciaSessaoEPonteiro($donoId > 0 ? $donoId : ($contaLogada ?? $responsavelId));

        return true;
    }

    /**
     * Sincroniza o cache local quando uma cobrança é liquidada no banco de dados
     */
    public static function sincronizarCachePago(string $txid, array $dados = []): void
    {
        $cobrancaCache = self::obterCobrancaCache($txid);
        $respId = (int)($dados['responsavel_id'] ?? ($cobrancaCache['responsavel_id'] ?? 0));

        if ($cobrancaCache) {
            $cobrancaCache['status'] = 'pago';
            $cobrancaCache['pago_em'] = $dados['pago_em'] ?? date('Y-m-d H:i:s');
            $cobrancaCache['liquidado_em'] = $cobrancaCache['pago_em'];
            if (!empty($dados['transacao_id'])) {
                $cobrancaCache['transacao_id'] = (int)$dados['transacao_id'];
            }
            self::salvarCobrancaCache($txid, $cobrancaCache);
        }

        self::limparPendenciaSessaoEPonteiro($respId > 0 ? $respId : null);
    }

    /**
     * Remove ponteiro em disco e chaves de sessão da cobrança Pix pendente
     */
    public static function limparPendenciaSessaoEPonteiro(?int $responsavelId = null): void
    {
        if ($responsavelId !== null && $responsavelId > 0) {
            $ptrFile = self::getCacheDir() . '/responsavel_' . $responsavelId . '.json';
            if (file_exists($ptrFile)) {
                @unlink($ptrFile);
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            if ($responsavelId !== null && $responsavelId > 0) {
                unset($_SESSION['_pix_ativo_txid_' . $responsavelId]);
            }
            unset($_SESSION['_pix_ativo_txid']);
        }
    }

    /**
     * Valida a autenticidade da requisição do Webhook bancário
     * 
     * @param array $headers Cabeçalhos HTTP da requisição
     * @param string $rawBody Corpo bruto da requisição
     * @param string|null $queryToken Token opcional passado via query string
     * @return bool True se autenticado, False caso contrário
     */
    public static function validarWebhook(array $headers, string $rawBody, ?string $queryToken = null): bool
    {
        $fullConfig = self::getFullConfig();
        $appEnv = $fullConfig['app']['env'] ?? 'development';
        $config = self::getConfig();
        $expectedSecret = (string)($config['webhook_secret'] ?? '');

        // Em ambiente de produção: PROIBIDO bypass e PROIBIDO secret vazio ou padrão de exemplo
        if ($appEnv === 'production') {
            if (empty($expectedSecret) || $expectedSecret === 'SEU_WEBHOOK_SECRET' || ($config['provedor'] ?? '') === 'mock') {
                return false;
            }
        } else {
            // Em ambiente de desenvolvimento local: permite testes com provedor mock ou sem secret configurado
            if (empty($expectedSecret) || $expectedSecret === 'SEU_WEBHOOK_SECRET' || ($config['provedor'] ?? '') === 'mock') {
                return true;
            }
        }

        // Normaliza chaves de cabeçalho para minúsculas
        $headers = array_change_key_case($headers, CASE_LOWER);

        // 1. Checagem via Header X-Webhook-Secret ou X-Webhook-Token
        $receivedHeader = $headers['x-webhook-secret'] ?? $headers['x-webhook-token'] ?? $headers['authorization'] ?? null;
        if (!empty($receivedHeader)) {
            $receivedHeader = str_replace('Bearer ', '', $receivedHeader);
            if (hash_equals($expectedSecret, trim($receivedHeader))) {
                return true;
            }
        }

        // 2. Checagem via query param
        if (!empty($queryToken) && hash_equals($expectedSecret, trim($queryToken))) {
            return true;
        }

        // 3. Checagem via HMAC SHA-256 no header X-Signature caso o gateway suporte
        $signature = $headers['x-signature'] ?? null;
        if (!empty($signature)) {
            $expectedSignature = hash_hmac('sha256', $rawBody, $expectedSecret);
            if (hash_equals($expectedSignature, trim($signature))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extrai e normaliza os dados de pagamento do payload de Webhook
     * 
     * @param string $rawBody Corpo JSON da notificação
     * @return array|null Array com txid, valor, endToEndId ou null se inválido
     */
    public static function parseWebhookPayload(string $rawBody): ?array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            return null;
        }

        // Formato Padrão BACEN / Efí (pix array com txid e endToEndId)
        if (isset($data['pix'][0])) {
            $pixItem = $data['pix'][0];
            return [
                'txid'          => $pixItem['txid'] ?? '',
                'valor'         => (float)($pixItem['valor'] ?? 0.0),
                'end_to_end_id' => $pixItem['endToEndId'] ?? '',
                'horario'       => $pixItem['horario'] ?? date('Y-m-d H:i:s'),
                'status'        => 'CONCLUIDA'
            ];
        }

        // Formato Genérico Direto (ex: { "txid": "...", "valor": 50.00, "endToEndId": "..." })
        if (isset($data['txid'])) {
            return [
                'txid'          => (string)$data['txid'],
                'valor'         => (float)($data['valor'] ?? 0.0),
                'end_to_end_id' => (string)($data['endToEndId'] ?? $data['end_to_end_id'] ?? ('E' . date('YmdHis'))),
                'horario'       => $data['horario'] ?? date('Y-m-d H:i:s'),
                'status'        => strtoupper($data['status'] ?? 'CONCLUIDA')
            ];
        }

        return null;
    }

    /**
     * Verifica se o corpo da notificação de webhook corresponde a uma devolução ou estorno MED
     * 
     * @param string $rawBody Corpo JSON da notificação
     * @return bool True se for devolução/MED
     */
    public static function isPayloadDevolucao(string $rawBody): bool
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            return false;
        }

        // 1. Array de devoluções dentro do padrão BACEN pix[0]['devolucoes']
        if (isset($data['pix'][0]['devolucoes']) && !empty($data['pix'][0]['devolucoes'])) {
            return true;
        }

        // 2. Chave explícita devolucao ou devolucoes no primeiro nível
        if (!empty($data['devolucao']) || !empty($data['devolucoes'])) {
            return true;
        }

        // 3. Evento ou natureza tipificada como devolução ou MED
        $evento = strtolower((string)($data['evento'] ?? $data['tipo_evento'] ?? $data['natureza'] ?? ''));
        if (str_contains($evento, 'devolucao') || str_contains($evento, 'med') || str_contains($evento, 'estorno')) {
            return true;
        }

        // 4. Identificador de devolução rtrId no payload
        if (!empty($data['rtrId']) || !empty($data['rtr_id'])) {
            return true;
        }

        return false;
    }

    /**
     * Extrai e normaliza os dados de devolução/estorno MED do payload de Webhook
     * 
     * @param string $rawBody Corpo JSON da notificação
     * @return array|null Array com txid, rtr_id, valor, motivo, end_to_end_id ou null
     */
    public static function parseWebhookDevolucaoPayload(string $rawBody): ?array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            return null;
        }

        // Formato 1: Padrão BACEN / Efí (pix[0]['devolucoes'][0])
        if (isset($data['pix'][0])) {
            $pixItem = $data['pix'][0];
            $txid = $pixItem['txid'] ?? '';
            $e2e = $pixItem['endToEndId'] ?? '';

            if (isset($pixItem['devolucoes'][0])) {
                $dev = $pixItem['devolucoes'][0];
                $rtrId = (string)($dev['rtrId'] ?? $dev['id'] ?? ('RTR' . date('YmdHis')));
                $horarioRaw = $dev['horario'] ?? $pixItem['horario'] ?? date('Y-m-d H:i:s');
                $horarioStr = is_array($horarioRaw) ? ($horarioRaw['liquidacao'] ?? $horarioRaw['solicitacao'] ?? date('Y-m-d H:i:s')) : (string)$horarioRaw;

                return [
                    'txid'          => $txid,
                    'end_to_end_id' => $e2e,
                    'rtr_id'        => $rtrId,
                    'rtrId'         => $rtrId,
                    'valor'         => (float)($dev['valor'] ?? $pixItem['valor'] ?? 0.0),
                    'motivo'        => (string)($dev['motivo'] ?? 'Mecanismo Especial de Devolução (MED) - Banco Central'),
                    'status'        => strtoupper((string)($dev['status'] ?? 'DEVOLVIDO')),
                    'horario'       => $horarioStr
                ];
            }
        }

        // Formato 2: Chave 'devolucao' aninhada
        if (isset($data['devolucao']) && is_array($data['devolucao'])) {
            $dev = $data['devolucao'];
            $rtrId = (string)($dev['rtrId'] ?? $dev['rtr_id'] ?? $dev['id'] ?? $data['rtrId'] ?? ('RTR' . date('YmdHis')));
            $horarioRaw = $dev['horario'] ?? date('Y-m-d H:i:s');
            $horarioStr = is_array($horarioRaw) ? ($horarioRaw['liquidacao'] ?? $horarioRaw['solicitacao'] ?? date('Y-m-d H:i:s')) : (string)$horarioRaw;

            return [
                'txid'          => (string)($data['txid'] ?? $dev['txid'] ?? ''),
                'end_to_end_id' => (string)($data['endToEndId'] ?? $data['end_to_end_id'] ?? $dev['endToEndId'] ?? ''),
                'rtr_id'        => $rtrId,
                'rtrId'         => $rtrId,
                'valor'         => (float)($dev['valor'] ?? $data['valor'] ?? 0.0),
                'motivo'        => (string)($dev['motivo'] ?? $data['motivo'] ?? 'Contestação Bancária MED'),
                'status'        => strtoupper((string)($dev['status'] ?? 'DEVOLVIDO')),
                'horario'       => $horarioStr,
                'cpf'           => $data['cpf'] ?? null,
                'responsavel_id'=> $data['responsavel_id'] ?? null
            ];
        }

        // Formato 3: Payload plano de devolução/MED
        if (isset($data['rtrId']) || isset($data['rtr_id']) || (isset($data['evento']) && str_contains(strtolower($data['evento']), 'med'))) {
            $rtrId = (string)($data['rtrId'] ?? $data['rtr_id'] ?? ('RTR' . date('YmdHis')));
            $horarioRaw = $data['horario'] ?? date('Y-m-d H:i:s');
            $horarioStr = is_array($horarioRaw) ? ($horarioRaw['liquidacao'] ?? $horarioRaw['solicitacao'] ?? date('Y-m-d H:i:s')) : (string)$horarioRaw;

            return [
                'txid'          => (string)($data['txid'] ?? $data['original_txid'] ?? ''),
                'end_to_end_id' => (string)($data['endToEndId'] ?? $data['end_to_end_id'] ?? ''),
                'rtr_id'        => $rtrId,
                'rtrId'         => $rtrId,
                'valor'         => (float)($data['valor'] ?? 0.0),
                'motivo'        => (string)($data['motivo'] ?? 'Contestação Bancária / Fraude MED'),
                'status'        => strtoupper((string)($data['status'] ?? 'DEVOLVIDO')),
                'horario'       => $horarioStr,
                'cpf'           => $data['cpf'] ?? null,
                'responsavel_id'=> $data['responsavel_id'] ?? null
            ];
        }

        return null;
    }


    /**
     * Localiza os dados de uma cobrança no cache temporário (disco com fallback em sessão)
     */
    public static function obterCobrancaCache(string $txid): ?array
    {
        $filename = self::getCacheDir() . '/pix_' . preg_replace('/[^A-Za-z0-9_-]/', '', $txid) . '.json';
        if (file_exists($filename)) {
            $content = @file_get_contents($filename);
            if ($content) {
                $decoded = json_decode($content, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        // Fallback resiliente: recupera da sessão do usuário se disponível
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['_pix_cache'][$txid])) {
            return $_SESSION['_pix_cache'][$txid];
        }

        return null;
    }

    /**
     * Grava dados de cobrança no cache temporário (disco e sessão)
     */
    public static function salvarCobrancaCache(string $txid, array $data): bool
    {
        $dir = self::getCacheDir();
        $filename = $dir . '/pix_' . preg_replace('/[^A-Za-z0-9_-]/', '', $txid) . '.json';
        $saved = @file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT)) !== false;
        if ($saved) {
            @chmod($filename, 0644);
        }

        // Salva simultaneamente na sessão para resiliência imediata
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!isset($_SESSION['_pix_cache'])) {
                $_SESSION['_pix_cache'] = [];
            }
            $_SESSION['_pix_cache'][$txid] = $data;
        }

        return $saved;
    }

    /**
     * Monta a string do padrão BR Code / EMVCo com todos os campos TLV e cálculo de CRC16
     */
    public static function montarPayloadBrCode(
        string $chavePix,
        string $nomeRecebedor,
        string $cidadeRecebedor,
        float $valor,
        string $txid,
        string $descricao = ''
    ): string {
        // Normalização de textos para o padrão EMV (sem acentos e caracteres especiais)
        $nomeLimpo = substr(strtoupper(self::removerAcentos($nomeRecebedor)), 0, 25);
        $cidadeLimpa = substr(strtoupper(self::removerAcentos($cidadeRecebedor)), 0, 15);
        $valorFmt = number_format($valor, 2, '.', '');

        // 1. Merchant Account Information (Tag 26)
        // Conforme o Manual de Iniciação do Pix do Banco Central:
        // GUI deve ser estritamente 'br.gov.bcb.pix' em minúsculas para 100% de compatibilidade
        $gui = self::formatarTlv('00', 'br.gov.bcb.pix');
        $chave = self::formatarTlv('01', trim($chavePix));
        $merchantAccountInfo = self::formatarTlv('26', $gui . $chave);

        // 2. Additional Data Field Template (Tag 62)
        // Para QR Code estático com chave Pix direta, o padrão regulamentar oficial
        // do Banco Central para o subcampo 05 é '***' (ausência de txid de API PSP).
        // Isso garante que todos os bancos (Nubank, Itaú, Bradesco, BB, Inter, Caixa, etc.)
        // reconheçam o código instantaneamente sem tentar consultar APIs dinâmicas.
        $referenceLabel = self::formatarTlv('05', '***');
        $additionalDataField = self::formatarTlv('62', $referenceLabel);

        // 3. Montagem dos campos TLV raiz
        // Tag 01: Point of Initiation Method:
        // '11' = QR Code Estático / Chave Direta Reutilizável com valor pré-definido.
        // Conforme a regulamentação do Banco Central, o valor '12' exige obrigatoriamente
        // o subcampo 25 (URL de cobrança imediata via API). Para chave direta, deve ser '11'.
        $payload = self::formatarTlv('00', '01') .                 // Payload Format Indicator
                   self::formatarTlv('01', '11') .                 // Point of Initiation Method (11 = Estático/Chave)
                   $merchantAccountInfo .                          // Conta do comerciante
                   self::formatarTlv('52', '0000') .               // Merchant Category Code
                   self::formatarTlv('53', '986') .                // Moeda (986 = Real Brasileiro)
                   self::formatarTlv('54', $valorFmt) .            // Valor da transação
                   self::formatarTlv('58', 'BR') .                 // Código do País
                   self::formatarTlv('59', $nomeLimpo) .           // Nome do Comerciante
                   self::formatarTlv('60', $cidadeLimpa) .         // Cidade do Comerciante
                   $additionalDataField;                           // Dados adicionais (txid)

        // 4. Adiciona o identificador da tag CRC16 (Tag 63, tamanho 04)
        $payloadComCrcTag = $payload . '6304';

        // 5. Calcula o CRC16-CCITT (0xFFFF) e anexa ao final
        $crc16 = self::calcularCrc16($payloadComCrcTag);

        return $payloadComCrcTag . $crc16;
    }

    /**
     * Formata um campo no padrão TLV (Tag-Length-Value)
     */
    public static function formatarTlv(string $tag, string $value): string
    {
        $len = strlen($value);
        return sprintf('%s%02d%s', $tag, $len, $value);
    }

    /**
     * Calcula o CRC16-CCITT (polinômio 0x1021, valor inicial 0xFFFF)
     * conforme especificação oficial do Banco Central do Brasil para o Pix
     */
    public static function calcularCrc16(string $payload): string
    {
        $polinomio = 0x1021;
        $resultado = 0xFFFF;

        $length = strlen($payload);
        for ($i = 0; $i < $length; $i++) {
            $resultado ^= (ord($payload[$i]) << 8);
            for ($bit = 0; $bit < 8; $bit++) {
                if (($resultado & 0x8000) !== 0) {
                    $resultado = (($resultado << 1) ^ $polinomio) & 0xFFFF;
                } else {
                    $resultado = ($resultado << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($resultado), 4, '0', STR_PAD_LEFT));
    }

    /**
     * Remove acentos e caracteres fora do alfabeto básico para compatibilidade EMV
     */
    public static function removerAcentos(string $str): string
    {
        return \App\Core\Sanitizer::removerAcentos($str);
    }
}
