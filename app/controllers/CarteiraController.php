<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador do Portal da Família: Carteira Digital e Recargas Pix
 * 
 * Gerencia a visualização do saldo unificado familiar, geração de cobranças Pix
 * com QR Code dinâmico, polling em tempo real e extrato contábil analítico.
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Controllers;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\CobrancaPix;
use App\Models\TransacaoCarteira;
use App\Models\Responsavel;
use App\Models\Configuracao;
use App\Services\PixService;
use App\Services\EmailService;

if (!class_exists(CobrancaPix::class)) {
    require_once __DIR__ . '/../models/CobrancaPix.php';
}

class CarteiraController extends Controller
{
    /**
     * Painel da Carteira Digital Familiar e Extrato Analítico
     * Rota: GET /portal/carteira
     */
    public function index(): void
    {
        $user = Auth::user();
        $responsavelId = (int)$user['id'];

        // Sincroniza o saldo mais recente na sessão
        $saldoReal = Responsavel::consultarSaldo($responsavelId);
        Session::set('_auth_saldo', $saldoReal);

        // Resumo consolidado da carteira
        $resumo = TransacaoCarteira::obterResumoCarteira($responsavelId);

        // Dependentes vinculados
        $responsavelModel = new Responsavel();
        $dependentes = $responsavelModel->getDependentes($responsavelId);

        // Filtros de busca do extrato
        $filtros = [
            'aluno_id'       => !empty($_GET['aluno_id']) ? (int)$_GET['aluno_id'] : null,
            'tipo_transacao' => !empty($_GET['tipo_transacao']) ? trim($_GET['tipo_transacao']) : null,
            'data_inicio'    => !empty($_GET['data_inicio']) ? trim($_GET['data_inicio']) : null,
            'data_fim'       => !empty($_GET['data_fim']) ? trim($_GET['data_fim']) : null,
        ];

        // Carga sob demanda: inicia vazia por padrão, exibe todos ou filtrados ao clicar em Filtrar
        $filtrar    = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));
        $jaFiltrado = $filtrar || !empty($filtros['aluno_id']) || !empty($filtros['tipo_transacao']) || !empty($filtros['data_inicio']) || !empty($filtros['data_fim']) || isset($_GET['pagina']);
        $pagina     = max(1, (int)($_GET['pagina'] ?? 1));
        $porPagina  = 20; // Máximo 20 itens por página conforme padrão do sistema

        if ($jaFiltrado) {
            $extrato = TransacaoCarteira::obterExtrato($responsavelId, $filtros, $pagina, $porPagina);
        } else {
            $extrato = [
                'itens'         => [],
                'total'         => 0,
                'pagina'        => 1,
                'por_pagina'    => $porPagina,
                'total_paginas' => 1
            ];
        }

        $contaFamiliarId = $responsavelModel->getContaFamiliarId($responsavelId);

        // Cobrança Pix ativa pendente (restaura no F5 se ainda válida e liquida se já paga)
        $pixAtivo = PixService::obterCobrancaPendenteResponsavel($responsavelId);
        $modoManual = PixService::isModoManual();
        $dadosPix = PixService::obterDadosContaPix();

        if ($pixAtivo) {
            $pixAtivo['is_dev'] = PixService::isModoSimulacaoPermitido();
            $pixAtivo['provedor'] = $pixAtivo['provedor'] ?? PixService::getProvedor();
            $pixAtivo['modo_manual'] = $pixAtivo['modo_manual'] ?? $modoManual;
        }

        // Caso a verificação ativa tenha acabado de liquidar a cobrança pendente, atualiza saldo exibido
        $saldoAtualizado = Responsavel::consultarSaldo($responsavelId);
        if (abs($saldoAtualizado - $saldoReal) > 0.001) {
            Session::set('_auth_saldo', $saldoAtualizado);
            $resumo = TransacaoCarteira::obterResumoCarteira($responsavelId);
        }

        // Histórico recente de solicitações Pix (para acompanhar aprovação manual e comprovantes)
        $solicitacoesPix = CobrancaPix::listarRecentesPorResponsavel($contaFamiliarId, 10);
        $qtdAguardandoAprovacao = count(array_filter(
            $solicitacoesPix,
            static fn(array $item): bool => ($item['status'] ?? '') === CobrancaPix::STATUS_AGUARDANDO_APROVACAO
        ));

        $this->render('portal/carteira', [
            'title'                   => 'Carteira Familiar & Extrato — Cantina Web',
            'activeMenu'              => 'carteira',
            'user'                    => $user,
            'responsavelNome'         => $user['nome'] ?? 'Responsável',
            'saldoAtual'              => $resumo['saldo_atual'],
            'resumo'                  => $resumo,
            'dependentes'             => $dependentes,
            'extrato'                 => $extrato,
            'filtros'                 => $filtros,
            'pagina'                  => $pagina,
            'porPagina'               => $porPagina,
            'jaFiltrado'              => $jaFiltrado,
            'pixAtivo'                => $pixAtivo,
            'modoManual'              => $modoManual,
            'dadosPix'                => $dadosPix,
            'solicitacoesPix'         => $solicitacoesPix,
            'qtdAguardandoAprovacao'  => $qtdAguardandoAprovacao,
        ], 'portal');
    }

    /**
     * Geração de Cobrança Pix Dinâmica com QR Code e Copia e Cola
     * Rota: POST /portal/recarga/gerar
     */
    public function gerarPix(): void
    {
        $user = Auth::user();
        $responsavelId = (int)$user['id'];

        // 1. Validação de Token CSRF
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Session::validateCsrfToken($token)) {
            $this->responderErro('Token de segurança expirado. Por favor, atualize a página.', 403);
            return;
        }

        // 2. Extração e sanitização do valor monetário
        $valorBruto = $_POST['valor'] ?? '';
        $valorLimpo = $this->sanitizarValorMonetario($valorBruto);

        // 3. Validação do valor da recarga respeitando recarga_minima_pix de configuracoes_globais
        $configGlobal = Configuracao::obter();
        $recargaMinimaPix = max(0.00, (float)($configGlobal['recarga_minima_pix'] ?? 0.00));

        if ($valorLimpo <= 0) {
            $this->responderErro('Por favor, informe um valor válido para a recarga.', 422);
            return;
        }

        if ($recargaMinimaPix > 0.00 && ($valorLimpo + 0.0001) < $recargaMinimaPix) {
            $this->responderErro(
                'O valor mínimo para recarga via Pix é de R$ ' . number_format($recargaMinimaPix, 2, ',', '.') . '.',
                422
            );
            return;
        }

        if ($valorLimpo > 5000.00) {
            $this->responderErro('Por razões de segurança escolar, o valor máximo por recarga é de R$ 5.000,00.', 422);
            return;
        }

        try {
            $respDados = Responsavel::buscarPorId($responsavelId) ?: [];
            $nomeTitular = $respDados['nome'] ?? ($user['nome'] ?? ($user['name'] ?? 'Titular'));
            $descricao = sprintf('Recarga Cantina - %s', substr($nomeTitular, 0, 20));

            $cobranca = PixService::gerarCobrancaPix(
                $responsavelId,
                $valorLimpo,
                $descricao,
                [
                    'nome'     => $nomeTitular,
                    'cpf'      => $respDados['cpf'] ?? ($user['cpf'] ?? ''),
                    'email'    => $respDados['email'] ?? ($user['email'] ?? ''),
                    'whatsapp' => $respDados['whatsapp'] ?? ($user['whatsapp'] ?? ''),
                ]
            );

            // Vincula o txid ativo à sessão do responsável para recuperação em F5
            Session::set('_pix_ativo_txid_' . $responsavelId, $cobranca['txid']);

            $isDev = PixService::isModoSimulacaoPermitido();
            $provedor = $cobranca['provedor'] ?? PixService::getProvedor();
            $modoManual = $cobranca['modo_manual'] ?? PixService::isModoManual();

            $this->json([
                'sucesso'            => true,
                'txid'               => $cobranca['txid'],
                'provedor'           => $provedor,
                'modo_manual'        => $modoManual,
                'chave_pix'          => $cobranca['chave_pix'] ?? '',
                'pix_titular'        => $cobranca['pix_titular'] ?? '',
                'pix_banco'          => $cobranca['pix_banco'] ?? '',
                'pix_instrucoes'     => $cobranca['pix_instrucoes'] ?? '',
                'valor'              => $cobranca['valor'],
                'valor_formatado'    => $cobranca['valor_formatado'],
                'copia_e_cola'       => $cobranca['copia_e_cola'],
                'qr_code_svg'        => $cobranca['qr_code_svg'],
                'qr_code_data_uri'   => $cobranca['qr_code_data_uri'],
                'expira_em_segundos' => $cobranca['expira_em_segundos'],
                'expira_em'          => $cobranca['expira_em'],
                'is_dev'             => $isDev,
            ], 200);
        } catch (\Throwable $e) {
            $this->responderErro($this->mensagemErroSeguro($e, 'Falha ao gerar cobrança Pix no momento. Tente novamente.', 'CARTEIRA_GERAR_PIX'), 500);
        }
    }

    /**
     * Endpoint de polling assíncrono para verificar se a cobrança foi liquidada
     * Rota: GET /portal/recarga/status/{txid}
     */
    public function statusPix(array $params = []): void
    {
        $user = Auth::user();
        $responsavelId = (int)$user['id'];
        $txid = $params['txid'] ?? $_GET['txid'] ?? '';

        if (empty($txid) || !preg_match('/^[A-Za-z0-9_-]{10,50}$/', $txid)) {
            $this->json([
                'status'   => 'invalido',
                'mensagem' => 'Identificador de transação Pix inválido.'
            ], 400);
            return;
        }

        // Proteção IDOR: garante que a cobrança consultada pertence à conta familiar logada
        $respModel = new Responsavel();
        $contaFamiliarLogada = $respModel->getContaFamiliarId($responsavelId);
        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        $cobrancaOwnerCheck = PixService::obterCobrancaCache($txid);

        if ($cobrancaDb) {
            $donoDb = !empty($cobrancaDb['responsavel_id'])
                ? $respModel->getContaFamiliarId((int)$cobrancaDb['responsavel_id'])
                : 0;
            if (($cobrancaDb['origem'] ?? '') !== CobrancaPix::ORIGEM_PORTAL_RECARGA || $donoDb !== $contaFamiliarLogada) {
                Auth::logSecurityEvent('acesso_negado_idor', $user['username'] ?? $user['cpf'] ?? null, [
                    'rota'           => '/portal/recarga/status/' . $txid,
                    'responsavel_id' => $responsavelId,
                    'conta_familiar' => $contaFamiliarLogada,
                ]);
                $this->json(['status' => 'negado', 'mensagem' => 'Acesso negado a esta cobrança Pix.'], 403);
                return;
            }
        } elseif ($cobrancaOwnerCheck && !empty($cobrancaOwnerCheck['responsavel_id'])) {
            $donoFamilia = $respModel->getContaFamiliarId((int)$cobrancaOwnerCheck['responsavel_id']);
            if ($donoFamilia !== $contaFamiliarLogada) {
                Auth::logSecurityEvent('acesso_negado_idor', $user['username'] ?? $user['cpf'] ?? null, [
                    'rota'            => '/portal/recarga/status/' . $txid,
                    'responsavel_id'  => $responsavelId,
                    'conta_familiar'  => $contaFamiliarLogada,
                ]);
                $this->json(['status' => 'negado', 'mensagem' => 'Acesso negado a esta cobrança Pix.'], 403);
                return;
            }
        } else {
            $transacaoExistente = TransacaoCarteira::buscarPorReferencia($txid);
            if ($transacaoExistente && !empty($transacaoExistente['responsavel_id'])) {
                $donoFamilia = $respModel->getContaFamiliarId((int)$transacaoExistente['responsavel_id']);
                if ($donoFamilia !== $contaFamiliarLogada) {
                    Auth::logSecurityEvent('acesso_negado_idor', $user['username'] ?? $user['cpf'] ?? null, [
                        'rota'            => '/portal/recarga/status/' . $txid,
                        'responsavel_id'  => $responsavelId,
                        'conta_familiar'  => $contaFamiliarLogada,
                    ]);
                    $this->json(['status' => 'negado', 'mensagem' => 'Acesso negado a esta cobrança Pix.'], 403);
                    return;
                }
            }
        }

        $status = PixService::consultarStatus($txid);

        // Se o status for 'pago', atualiza o saldo na sessão imediatamente e limpa pendência
        if ($status['status'] === 'pago') {
            $novoSaldo = Responsavel::consultarSaldo($responsavelId);
            Session::set('_auth_saldo', $novoSaldo);
            Session::remove('_pix_ativo_txid_' . $responsavelId);
            Session::remove('_pix_ativo_txid_' . $contaFamiliarLogada);
            $resumoAtualizado = TransacaoCarteira::obterResumoCarteira($responsavelId);

            $status['novo_saldo'] = $novoSaldo;
            $status['novo_saldo_fmt'] = 'R$ ' . number_format($novoSaldo, 2, ',', '.');
            $status['saldo_disponivel'] = (float)$resumoAtualizado['saldo_disponivel'];
            $status['saldo_disponivel_fmt'] = 'R$ ' . number_format((float)$resumoAtualizado['saldo_disponivel'], 2, ',', '.');
        } elseif (in_array($status['status'], ['expirado', 'cancelado', 'rejeitado'], true)) {
            Session::remove('_pix_ativo_txid_' . $responsavelId);
            Session::remove('_pix_ativo_txid_' . $contaFamiliarLogada);
        }

        $this->json($status, 200);
    }

    /**
     * Cancela a cobrança Pix pendente do responsável
     * Rota: POST /portal/recarga/cancelar
     */
    public function cancelarPix(array $params = []): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf()) {
                return;
            }
        }

        $user = Auth::user();
        $responsavelId = (int)$user['id'];
        $respModel = new Responsavel();
        $contaFamiliarLogada = $respModel->getContaFamiliarId($responsavelId);
        $txid = $params['txid'] ?? $_POST['txid'] ?? '';

        if (!empty($txid)) {
            $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
            $cobranca = PixService::obterCobrancaCache($txid);
            $donoIdBruto = !empty($cobrancaDb['responsavel_id'])
                ? (int)$cobrancaDb['responsavel_id']
                : (!empty($cobranca['responsavel_id']) ? (int)$cobranca['responsavel_id'] : 0);

            if ($cobrancaDb && ($cobrancaDb['origem'] ?? '') !== CobrancaPix::ORIGEM_PORTAL_RECARGA) {
                $this->json(['sucesso' => false, 'mensagem' => 'Acesso negado: cobrança não pertence à sua família.'], 403);
                return;
            }

            if ($donoIdBruto > 0 && $respModel->getContaFamiliarId($donoIdBruto) !== $contaFamiliarLogada) {
                $this->json(['sucesso' => false, 'mensagem' => 'Acesso negado: cobrança não pertence à sua família.'], 403);
                return;
            }
            $donoId = $donoIdBruto > 0 ? $donoIdBruto : $responsavelId;
            PixService::cancelarCobranca($txid, $donoId);
        } else {
            $pendente = PixService::obterCobrancaPendenteResponsavel($responsavelId);
            if ($pendente && !empty($pendente['txid'])) {
                PixService::cancelarCobranca($pendente['txid'], $responsavelId);
            }
        }
        Session::remove('_pix_ativo_txid_' . $responsavelId);
        Session::remove('_pix_ativo_txid_' . $contaFamiliarLogada);

        $this->json(['sucesso' => true, 'mensagem' => 'Cobrança cancelada com sucesso.'], 200);
    }

    /**
     * Registra o aviso manual "Já fiz o Pix" com upload opcional de comprovante
     * Rota: POST /portal/recarga/confirmar-manual
     */
    public function confirmarPixManual(): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!Session::validateCsrfToken($token)) {
                $this->json(['sucesso' => false, 'erro' => 'Token de segurança expirado. Atualize a página e tente novamente.'], 403);
                return;
            }
        }

        $user = Auth::user();
        $responsavelId = (int)$user['id'];
        $respModel = new Responsavel();
        $contaFamiliarLogada = $respModel->getContaFamiliarId($responsavelId);

        $txid = trim((string)($_POST['txid'] ?? ''));
        if ($txid === '' || !preg_match('/^[A-Za-z0-9_-]{10,50}$/', $txid)) {
            $this->json(['sucesso' => false, 'erro' => 'Identificador de cobrança Pix inválido.'], 422);
            return;
        }

        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        if (!$cobrancaDb || ($cobrancaDb['origem'] ?? '') !== CobrancaPix::ORIGEM_PORTAL_RECARGA) {
            $this->json(['sucesso' => false, 'erro' => 'Solicitação Pix não encontrada.'], 404);
            return;
        }

        $donoFamilia = !empty($cobrancaDb['responsavel_id'])
            ? $respModel->getContaFamiliarId((int)$cobrancaDb['responsavel_id'])
            : 0;
        if ($donoFamilia !== $contaFamiliarLogada) {
            Auth::logSecurityEvent('acesso_negado_idor', $user['username'] ?? $user['cpf'] ?? null, [
                'rota'           => '/portal/recarga/confirmar-manual',
                'txid'           => $txid,
                'responsavel_id' => $responsavelId,
            ]);
            $this->json(['sucesso' => false, 'erro' => 'Acesso negado a esta solicitação Pix.'], 403);
            return;
        }

        $comprovanteInfo = null;
        if (isset($_FILES['comprovante']) && ($_FILES['comprovante']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $comprovanteInfo = $this->processarUploadComprovanteManual($_FILES['comprovante']);
            } catch (\InvalidArgumentException|\RuntimeException $upErr) {
                $this->json(['sucesso' => false, 'erro' => $upErr->getMessage()], 422);
                return;
            }
        }

        $observacao = trim((string)($_POST['observacao_pagador'] ?? ''));

        try {
            $resultado = CobrancaPix::informarPagamentoManual(
                $txid,
                $contaFamiliarLogada,
                $comprovanteInfo,
                $observacao !== '' ? $observacao : null
            );

            Session::remove('_pix_ativo_txid_' . $responsavelId);
            Session::remove('_pix_ativo_txid_' . $contaFamiliarLogada);

            $this->json([
                'sucesso'         => true,
                'ja_pago'         => (bool)($resultado['ja_pago'] ?? false),
                'status'          => $resultado['status'],
                'txid'            => $txid,
                'tem_comprovante' => (bool)($resultado['tem_comprovante'] ?? false),
                'mensagem'        => $resultado['mensagem'],
            ], 200);
        } catch (\Throwable $e) {
            $this->json(['sucesso' => false, 'erro' => $this->mensagemErroSeguro($e, 'Não foi possível registrar a solicitação de recarga.', 'CARTEIRA_CONFIRMAR_MANUAL')], 422);
        }
    }

    /**
     * Serve com segurança o comprovante privado enviado pelo próprio responsável
     * Rota: GET /portal/recarga/comprovante/{txid}
     */
    public function verComprovante(array $params = []): void
    {
        $user = Auth::user();
        $responsavelId = (int)$user['id'];
        $respModel = new Responsavel();
        $contaFamiliarLogada = $respModel->getContaFamiliarId($responsavelId);
        $txid = trim((string)($params['txid'] ?? ''));

        if ($txid === '' || !preg_match('/^[A-Za-z0-9_-]{10,50}$/', $txid)) {
            if (!headers_sent()) {
                http_response_code(400);
            }
            echo 'Solicitação inválida.';
            return;
        }

        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        if (!$cobrancaDb || ($cobrancaDb['origem'] ?? '') !== CobrancaPix::ORIGEM_PORTAL_RECARGA) {
            if (!headers_sent()) {
                http_response_code(404);
            }
            echo 'Comprovante não encontrado.';
            return;
        }

        $donoFamilia = !empty($cobrancaDb['responsavel_id'])
            ? $respModel->getContaFamiliarId((int)$cobrancaDb['responsavel_id'])
            : 0;
        if ($donoFamilia !== $contaFamiliarLogada) {
            Auth::logSecurityEvent('acesso_negado_idor', $user['username'] ?? $user['cpf'] ?? null, [
                'rota'           => '/portal/recarga/comprovante/' . $txid,
                'responsavel_id' => $responsavelId,
            ]);
            if (!headers_sent()) {
                http_response_code(403);
            }
            echo 'Acesso negado.';
            return;
        }

        $this->servirArquivoComprovantePrivado($cobrancaDb);
    }

    /**
     * Valida e grava upload de comprovante Pix em storage/uploads/private/comprovantes_pix/
     */
    private function processarUploadComprovanteManual(array $file): array
    {
        $erro = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($erro !== UPLOAD_ERR_OK) {
            if (in_array($erro, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                throw new \InvalidArgumentException('O comprovante excede o tamanho máximo permitido de 5 MB.');
            }
            throw new \InvalidArgumentException('Falha no envio do arquivo de comprovante. Tente novamente.');
        }

        $tamanho = (int)($file['size'] ?? 0);
        if ($tamanho <= 0 || $tamanho > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('O comprovante deve ter tamanho entre 1 byte e 5 MB.');
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new \InvalidArgumentException('Arquivo temporário do comprovante inválido.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo ? (string)finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $mimesPermitidos = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];
        if (!isset($mimesPermitidos[$mimeReal])) {
            throw new \InvalidArgumentException('Formato inválido. Envie o comprovante em JPG, PNG, WebP ou PDF.');
        }

        if (str_starts_with($mimeReal, 'image/')) {
            if (@getimagesize($tmpPath) === false) {
                throw new \InvalidArgumentException('A imagem enviada está corrompida ou não é válida.');
            }
        } elseif ($mimeReal === 'application/pdf') {
            $fp = @fopen($tmpPath, 'rb');
            $cabecalho = $fp ? (string)fread($fp, 5) : '';
            if ($fp) {
                fclose($fp);
            }
            if ($cabecalho !== '%PDF-') {
                throw new \InvalidArgumentException('O arquivo PDF enviado não possui assinatura válida.');
            }
        }

        $destDir = __DIR__ . '/../../storage/uploads/private/comprovantes_pix';
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }
        $htaccess = $destDir . '/.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
        }

        $ext = $mimesPermitidos[$mimeReal];
        $nomeArquivo = sprintf('pix_%s_%s.%s', date('YmdHis'), bin2hex(random_bytes(8)), $ext);
        $destinoCompleto = $destDir . '/' . $nomeArquivo;

        $isTestMode = defined('CANTINA_TEST_MODE') && CANTINA_TEST_MODE;
        $movido = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $destinoCompleto)
            : ($isTestMode ? copy($tmpPath, $destinoCompleto) : false);

        if (!$movido) {
            throw new \RuntimeException('Não foi possível salvar o comprovante no armazenamento privado.');
        }

        @chmod($destinoCompleto, 0640);

        return [
            'path'          => $nomeArquivo,
            'nome_original' => basename((string)($file['name'] ?? $nomeArquivo)),
            'mime'          => $mimeReal,
        ];
    }

    /**
     * Simula a liquidação de um Pix para testes e homologação local
     * Rota: POST /portal/recarga/simular/{txid}
     */
    public function simularPagamento(array $params = []): void
    {
        // Permitido estritamente em ambiente de desenvolvimento local COM provedor mock
        if (!PixService::isModoSimulacaoPermitido()) {
            $this->json(['sucesso' => false, 'erro' => 'Operação permitida apenas em ambiente de testes e desenvolvimento local com provedor mock.'], 403);
            return;
        }

        // Validação de token CSRF
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf()) {
                return;
            }
        }

        $user = Auth::user();
        $responsavelId = (int)$user['id'];
        $respModel = new Responsavel();
        $contaFamiliarLogada = $respModel->getContaFamiliarId($responsavelId);
        $txid = $params['txid'] ?? $_POST['txid'] ?? '';

        if (empty($txid)) {
            $this->json(['sucesso' => false, 'erro' => 'txid não informado.'], 400);
            return;
        }

        $cobranca = PixService::obterCobrancaCache($txid);
        if ($cobranca && isset($cobranca['responsavel_id']) && $respModel->getContaFamiliarId((int)$cobranca['responsavel_id']) !== $contaFamiliarLogada) {
            $this->json(['sucesso' => false, 'erro' => 'Acesso negado: cobrança não pertence à sua família.'], 403);
            return;
        }
        if (!$cobranca) {
            // Em ambiente de desenvolvimento local, reconstitui a cobrança defensivamente
            $valorPost = $_POST['valor'] ?? '50.00';
            $valorFloat = $this->sanitizarValorMonetario((string)$valorPost);
            if ($valorFloat < 1.00) {
                $valorFloat = 50.00;
            }
            $cobranca = [
                'txid'            => $txid,
                'responsavel_id'  => $responsavelId,
                'valor'           => $valorFloat,
                'status'          => 'pendente',
            ];
            PixService::salvarCobrancaCache($txid, $cobranca);
        }

        try {
            // Liquida simulando a confirmação do pagamento em ambiente dev (mock)
            $transacao = TransacaoCarteira::creditar(
                $responsavelId,
                (float)$cobranca['valor'],
                TransacaoCarteira::TIPO_RECARGA_PIX,
                sprintf('Recarga Pix (Simulação Local) - Ref: %s', $txid),
                $txid
            );

            $cobranca['status'] = 'pago';
            $cobranca['liquidado_em'] = date('Y-m-d H:i:s');
            $cobranca['transacao_id'] = $transacao['id'];
            PixService::salvarCobrancaCache($txid, $cobranca);

            // Sincroniza sessão e limpa pendência ativa
            Session::set('_auth_saldo', (float)$transacao['saldo_resultante']);
            Session::remove('_pix_ativo_txid_' . $responsavelId);

            // Notificação de recarga confirmada via E-mail institucional
            $resp = Responsavel::fetchOne("SELECT nome, email, whatsapp FROM responsaveis WHERE id = :id LIMIT 1", ['id' => $responsavelId]);
            if ($resp && !empty($resp['email'])) {
                try {
                    (new EmailService())->sendRecargaConfirmada(
                        $resp['email'],
                        (float)$cobranca['valor'],
                        (float)$transacao['saldo_resultante'],
                        $resp['nome'] ?? ''
                    );
                } catch (\Throwable $e) {
                    error_log('[EMAIL_RECARGA_ERROR] ' . $e->getMessage());
                }
            }

            $this->json([
                'sucesso'          => true,
                'status'           => 'liquidado',
                'mensagem'         => 'Pagamento simulado com sucesso! Saldo creditado na carteira familiar.',
                'saldo_resultante' => $transacao['saldo_resultante'],
                'saldo_fmt'        => 'R$ ' . number_format($transacao['saldo_resultante'], 2, ',', '.')
            ], 200);
        } catch (\Throwable $e) {
            $this->json(['sucesso' => false, 'erro' => $this->mensagemErroSeguro($e, 'Não foi possível simular o pagamento Pix.', 'CARTEIRA_SIMULAR_PIX')], 500);
        }
    }

    /**
     * Sanitiza valores monetários com máscara (ex: "R$ 50,00" -> 50.00)
     */
    private function sanitizarValorMonetario(string $valor): float
    {
        $limpo = trim(str_replace(['R$', ' ', ' '], '', $valor));
        // Se contém vírgula, assume padrão brasileiro (pontos são milhar, vírgula é decimal)
        if (str_contains($limpo, ',')) {
            $limpo = str_replace('.', '', $limpo);
            $limpo = str_replace(',', '.', $limpo);
        }
        return round((float)$limpo, 2);
    }

    /**
     * Despacha resposta de erro estruturada em JSON ou Flash
     */
    private function responderErro(string $mensagem, int $statusCode = 400): void
    {
        if ($this->isJsonRequest()) {
            $this->json(['sucesso' => false, 'erro' => $mensagem], $statusCode);
        } else {
            Session::setFlash('danger', $mensagem);
            $this->redirect('/portal/carteira');
        }
    }

    /**
     * Verifica se a requisição atual espera resposta JSON
     */
    private function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xRequested = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        return str_contains($accept, 'application/json') ||
               strtolower($xRequested) === 'xmlhttprequest' ||
               str_contains($contentType, 'application/json');
    }
}
