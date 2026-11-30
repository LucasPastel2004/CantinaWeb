<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador: PdvController (Ponto de Venda e Operação de Balcão)
 * 
 * Conforme docs/FSD.md (Área 4, Módulo 5) e docs/DESIGN.md
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Auditoria;
use App\Models\CobrancaPix;
use App\Models\VendaBalcao;
use App\Models\SessaoCaixa;
use App\Models\Produto;
use App\Models\Categoria;
use App\Models\Colaborador;
use App\Models\Aluno;
use App\Models\Ticket;
use App\Services\PixService;
use App\Services\PdfService;

if (!class_exists(Auditoria::class)) {
    require_once __DIR__ . '/../models/Auditoria.php';
}
if (!class_exists(CobrancaPix::class)) {
    require_once __DIR__ . '/../models/CobrancaPix.php';
}

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

class PdvController extends Controller
{
    /**
     * Tela principal do Ponto de Venda (PDV)
     */
    public function index(): void
    {
        $turnoAtual = $_GET['turno'] ?? SessaoCaixa::inferirTurnoAtual();
        if (!in_array($turnoAtual, [SessaoCaixa::TURNO_MATUTINO, SessaoCaixa::TURNO_VESPERTINO], true)) {
            $turnoAtual = SessaoCaixa::inferirTurnoAtual();
        }

        // Obtém ESTRITAMENTE a sessão do turno operacional ativo
        $sessaoAberta = SessaoCaixa::obterSessaoAberta($turnoAtual);

        // Verifica se o outro turno foi deixado aberto sem fechamento
        $outroTurno = ($turnoAtual === SessaoCaixa::TURNO_MATUTINO) ? SessaoCaixa::TURNO_VESPERTINO : SessaoCaixa::TURNO_MATUTINO;
        $sessaoOutroTurno = SessaoCaixa::obterSessaoAberta($outroTurno);

        $categorias = Categoria::listarTodas(true);
        $produtos = Produto::listarParaPdv();
        $sessaoId = $sessaoAberta ? (int)$sessaoAberta['id'] : null;

        $vendasRecentes = VendaBalcao::listarRecentes(10, $sessaoId);
        $metricas = VendaBalcao::obterMetricasHoje($sessaoId);

        $this->render('operacional/pdv', [
            'activeMenu'        => 'pdv',
            'pageTitle'         => 'PDV Balcão - Frente de Caixa',
            'pageHeading'       => 'PDV Balcão - Frente de Caixa',
            'turnoAtivo'        => ucfirst($turnoAtual),
            'statusCaixa'       => $sessaoAberta ? 'Aberto' : 'Fechado',
            'sessaoAberta'      => $sessaoAberta,
            'turnoAtual'        => $turnoAtual,
            'sessaoOutroTurno'  => $sessaoOutroTurno,
            'outroTurnoNome'    => ucfirst($outroTurno),
            'categorias'        => $categorias,
            'produtos'          => $produtos,
            'vendasRecentes'    => $vendasRecentes,
            'metricas'          => $metricas,
            'title'             => 'PDV Balcão - Frente de Caixa — Cantina Web'
        ], 'admin');
    }

    /**
     * Abre uma sessão de caixa rápida diretamente no terminal de PDV
     */
    public function abrirCaixaRapido(): void
    {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!Session::validateCsrfToken($csrfToken)) {
            Session::setFlash('danger', 'Token de segurança inválido. Tente novamente.');
            $this->redirect('/operacional/pdv');
            return;
        }

        $turno = trim($_POST['turno'] ?? SessaoCaixa::inferirTurnoAtual());
        $fundoTroco = $this->parseMoney($_POST['fundo_troco_inicial'] ?? '0');
        $operadorId = (int)Auth::id();

        // Validação preventiva no Controller: verificar se há qualquer sessão de caixa aberta
        $sessaoAbertaAtual = SessaoCaixa::obterQualquerSessaoAberta();
        if ($sessaoAbertaAtual) {
            if ($sessaoAbertaAtual['turno'] === $turno) {
                Session::setFlash('info', "O caixa do turno " . ucfirst($turno) . " já está aberto.");
            } else {
                Session::setFlash('danger', "Operação bloqueada: Não é permitido abrir o caixa do turno " . ucfirst($turno) . " enquanto o caixa do turno " . ucfirst($sessaoAbertaAtual['turno']) . " (Sessão #{$sessaoAbertaAtual['id']}) ainda estiver aberto. É obrigatório fechar o turno anterior primeiro.");
            }
            $this->redirect('/operacional/pdv?turno=' . urlencode($turno));
            return;
        }

        try {
            $sessaoId = SessaoCaixa::abrir($operadorId, $turno, $fundoTroco, 'Abertura rápida no terminal de PDV');
            Session::setFlash('success', "Caixa do turno " . ucfirst($turno) . " aberto com sucesso! Fundo de troco: R$ " . number_format($fundoTroco, 2, ',', '.'));
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível abrir o caixa no PDV.', 'PDV_ABRIR_CAIXA'));
        }

        $this->redirect('/operacional/pdv?turno=' . urlencode($turno));
    }

    /**
     * Finaliza atomicamente uma venda no PDV (Dinheiro, Pix Balcão ou Desconto em Folha)
     */
    public function finalizarVenda(): void
    {
        $isAjax = $this->isAjax();

        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!Session::validateCsrfToken($csrfToken)) {
            $msg = 'Sessão expirada ou token de segurança inválido.';
            if ($isAjax) {
                $this->json(['sucesso' => false, 'mensagem' => $msg], 403);
                return;
            }
            Session::setFlash('danger', $msg);
            $this->redirect('/operacional/pdv');
            return;
        }

        $sessaoCaixaId = (int)($_POST['sessao_caixa_id'] ?? 0);
        $formaPagamento = trim($_POST['forma_pagamento'] ?? 'dinheiro');
        $tipoVenda = trim($_POST['tipo_venda'] ?? 'avulso_aluno');
        $colaboradorId = !empty($_POST['colaborador_id']) ? (int)$_POST['colaborador_id'] : null;
        $alunoId = !empty($_POST['aluno_id']) ? (int)$_POST['aluno_id'] : null;
        $operadorId = (int)Auth::id();

        // Tratamento de itens (podem vir via JSON string ou array POST)
        $itensBrutos = $_POST['itens'] ?? '[]';
        if (is_string($itensBrutos)) {
            $itens = json_decode($itensBrutos, true) ?? [];
        } else {
            $itens = (array)$itensBrutos;
        }

        // Segurança Contábil: Ignora preço unitário enviado pelo navegador para usar sempre o catálogo oficial do banco
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            foreach ($itens as &$itRef) {
                if (is_array($itRef)) {
                    unset($itRef['preco_unitario']);
                }
            }
            unset($itRef);
        }

        if (empty($itens)) {
            $msg = 'Adicione ao menos um item na cesta antes de finalizar.';
            if ($isAjax) {
                $this->json(['sucesso' => false, 'mensagem' => $msg], 400);
                return;
            }
            Session::setFlash('warning', $msg);
            $this->redirect('/operacional/pdv');
            return;
        }

        // Validação da forma de pagamento
        if ($formaPagamento === VendaBalcao::FORMA_DESCONTO_FOLHA) {
            $msg = 'A opção de pagamento em folha não está mais disponível no sistema.';
            if ($isAjax) {
                $this->json(['sucesso' => false, 'mensagem' => $msg], 400);
                return;
            }
            Session::setFlash('danger', $msg);
            $this->redirect('/operacional/pdv');
            return;
        }

        if ($formaPagamento === VendaBalcao::FORMA_SALDO) {
            $tipoVenda = VendaBalcao::TIPO_AVULSO_ALUNO;
            if (!$alunoId) {
                $msg = 'Para pagamentos com saldo da carteira familiar, é obrigatório selecionar o aluno.';
                if ($isAjax) {
                    $this->json(['sucesso' => false, 'mensagem' => $msg], 400);
                    return;
                }
                Session::setFlash('danger', $msg);
                $this->redirect('/operacional/pdv');
                return;
            }
        } elseif ($colaboradorId) {
            $tipoVenda = VendaBalcao::TIPO_AVULSO_COLABORADOR;
        }

        $valorRecebido = 0.0;
        if ($formaPagamento === VendaBalcao::FORMA_DINHEIRO) {
            $valorRecebido = $this->parseMoney($_POST['valor_dinheiro_recebido'] ?? '0');
        }

        $pixTxid = trim((string)($_POST['pix_txid'] ?? ''));
        $confirmacaoManual = ($_POST['pix_confirmacao_manual'] ?? '') === '1';

        try {
            $venda = VendaBalcao::criarVenda([
                'tipo_venda'              => $tipoVenda,
                'forma_pagamento'         => $formaPagamento,
                'aluno_id'                => $alunoId,
                'colaborador_id'          => $colaboradorId,
                'valor_dinheiro_recebido' => $valorRecebido
            ], $itens, $operadorId, $sessaoCaixaId);

            if ($formaPagamento === VendaBalcao::FORMA_PIX_BALCAO && $pixTxid !== '') {
                if (PixService::isModoManual()) {
                    CobrancaPix::marcarPagoPdvManual($pixTxid, (int)$venda['id'], $operadorId);
                } else {
                    CobrancaPix::vincularVendaBalcao($pixTxid, (int)$venda['id']);
                }

                if ($confirmacaoManual || PixService::isModoManual()) {
                    try {
                        Auditoria::registrar(
                            $operadorId,
                            'pdv_pix_confirmacao_manual',
                            'vendas_balcao',
                            (int)$venda['id'],
                            "Confirmação manual de pagamento Pix no PDV (Ref: {$pixTxid})",
                            Auth::getClientIp()
                        );
                    } catch (\Throwable $ae) {
                        error_log('[PDV_PIX_AUDIT_ERROR] ' . $ae->getMessage());
                    }
                }
            }

            $msgSucesso = sprintf("Venda #%d concluída com sucesso! Total: R$ %s", $venda['id'], number_format((float)$venda['valor_total'], 2, ',', '.'));

            if ($isAjax) {
                $this->json([
                    'sucesso'   => true,
                    'mensagem'  => $msgSucesso,
                    'venda_id'  => $venda['id'],
                    'total'     => $venda['valor_total'],
                    'troco'     => $venda['troco_devolvido'] ?? 0.0,
                    'venda'     => $venda
                ]);
                return;
            }

            Session::setFlash('success', $msgSucesso);
            $this->redirect('/operacional/pdv');
        } catch (\Throwable $e) {
            $msgErro = $this->mensagemErroSeguro($e, 'Não foi possível concluir a venda no PDV.', 'PDV_FINALIZAR_VENDA');
            if ($isAjax) {
                $this->json(['sucesso' => false, 'mensagem' => $msgErro], 400);
                return;
            }
            Session::setFlash('danger', $msgErro);
            $this->redirect('/operacional/pdv');
        }
    }

    /**
     * Gera cobrança Pix dinâmica para pagamento no balcão
     */
    public function pixGerar(): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf()) {
                return;
            }
        }

        $valor = $this->parseMoney($_POST['valor'] ?? '0');

        if ($valor <= 0) {
            $this->json(['sucesso' => false, 'mensagem' => 'Valor da cobrança deve ser maior que zero.'], 400);
            return;
        }

        $txid = 'PDV' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $descricao = 'Cantina Monteiro Lobato - Venda Balcão PDV';

        try {
            $cobranca = PixService::gerarCobranca($valor, $txid, $descricao, 900, Auth::id());
            $qrCodeUri = $cobranca['qr_code_data_uri'] ?? PixService::gerarQrCodeDataUri($cobranca['payload_brcode']);

            $this->json([
                'sucesso'            => true,
                'txid'               => $cobranca['txid'],
                'provedor'           => $cobranca['provedor'] ?? PixService::getProvedor(),
                'modo_manual'        => $cobranca['modo_manual'] ?? PixService::isModoManual(),
                'chave_pix'          => $cobranca['chave_pix'] ?? '',
                'pix_titular'        => $cobranca['pix_titular'] ?? '',
                'pix_banco'          => $cobranca['pix_banco'] ?? '',
                'is_dev'             => PixService::isModoSimulacaoPermitido(),
                'brcode'             => $cobranca['payload_brcode'],
                'qr_code_uri'        => $qrCodeUri,
                'expira_em_segundos' => $cobranca['expira_em_segundos'] ?? 900,
                'valor'              => $valor,
                'valor_formatado'    => number_format($valor, 2, ',', '.')
            ]);
        } catch (\Throwable $e) {
            $this->json(['sucesso' => false, 'mensagem' => $this->mensagemErroSeguro($e, 'Não foi possível gerar a cobrança Pix no PDV.', 'PDV_PIX_GERAR')], 500);
        }
    }

    /**
     * Consulta status do Pix dinâmico do balcão
     */
    public function pixStatus(mixed $params): void
    {
        $txid = is_array($params) ? ($params['txid'] ?? '') : (string)$params;
        $info = PixService::consultarStatus($txid);
        $status = $info['status'] ?? 'pendente';

        $this->json([
            'sucesso'           => true,
            'txid'              => $txid,
            'status'            => $status,
            'pago'              => ($status === 'pago'),
            'mensagem'          => $info['mensagem'] ?? '',
            'restante_segundos' => $info['restante_segundos'] ?? 0,
        ]);
    }

    /**
     * Cancela uma cobrança Pix pendente gerada no PDV Balcão
     */
    public function pixCancelar(): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf()) {
                return;
            }
        }

        $txid = trim((string)($_POST['txid'] ?? ''));
        if ($txid === '') {
            $this->json(['sucesso' => false, 'mensagem' => 'Identificador txid não informado.'], 400);
            return;
        }

        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        if ($cobrancaDb && ($cobrancaDb['origem'] ?? '') !== CobrancaPix::ORIGEM_PDV_BALCAO) {
            $this->json(['sucesso' => false, 'mensagem' => 'Cobrança não pertence ao PDV Balcão.'], 403);
            return;
        }

        PixService::cancelarCobranca($txid);

        $this->json([
            'sucesso' => true,
            'txid'    => $txid,
        ]);
    }

    /**
     * Busca rápida de colaboradores por matrícula ou nome com dados de foto e cargo
     */
    public function buscarColaborador(): void
    {
        $termo = (isset($_GET['busca']) && is_string($_GET['busca'])) ? trim(strip_tags($_GET['busca'])) : '';
        $colaboradores = Colaborador::buscarParaPdv($termo, 8);

        $this->json([
            'sucesso' => true,
            'dados'   => $colaboradores
        ]);
    }

    /**
     * Busca rápida de alunos para verificação preventiva de alérgenos no PDV
     */
    public function buscarAluno(): void
    {
        $termo = (isset($_GET['busca']) && is_string($_GET['busca'])) ? trim(strip_tags($_GET['busca'])) : '';
        if (empty($termo)) {
            $this->json(['sucesso' => true, 'dados' => []]);
            return;
        }

        $alunos = Aluno::listarComTurma([
            'busca'         => $termo,
            'status'        => 'ativo',
            'somente_aluno' => true
        ], 8);

        foreach ($alunos as &$a) {
            $saldoNum = (float)($a['saldo_atual'] ?? 0.0);
            $a['saldo_atual'] = $saldoNum;
            $a['saldo_atual_formatado'] = number_format($saldoNum, 2, ',', '.');
            $a['restricoes_nomes'] = $a['alergenos_resumo'] ?? '';

            $idsCsv = (string)($a['alergenos_ids_csv'] ?? '');
            $restricaoIds = [];
            if ($idsCsv !== '') {
                $restricaoIds = array_values(array_unique(array_filter(
                    array_map('intval', explode(',', $idsCsv)),
                    static fn(int $id): bool => $id > 0
                )));
            }
            $a['restricao_ids'] = $restricaoIds;
            $a['alergenos_ids'] = $restricaoIds;
        }
        unset($a);

        $this->json([
            'sucesso' => true,
            'dados'   => $alunos
        ]);
    }

    /**
     * Processa o cancelamento / estorno de ticket no balcão com crédito imediato à família
     */
    public function estornoBalcao(): void
    {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!Session::validateCsrfToken($csrfToken)) {
            Session::setFlash('danger', 'Token de segurança inválido.');
            $this->redirect('/operacional/pdv');
            return;
        }

        $codigoTicket = trim($_POST['codigo_ticket'] ?? '');
        $motivo = trim($_POST['motivo'] ?? '');
        $justificativa = trim($_POST['justificativa'] ?? '');
        $operadorId = (int)Auth::id();
        $ip = Auth::getClientIp();

        if (empty($codigoTicket)) {
            Session::setFlash('warning', 'Informe o código do ticket para estorno.');
            $this->redirect('/operacional/pdv');
            return;
        }

        $ticket = Ticket::buscarPorCodigo($codigoTicket);
        if (!$ticket) {
            Session::setFlash('danger', "Ticket com código '{$codigoTicket}' não foi localizado.");
            $this->redirect('/operacional/pdv');
            return;
        }

        try {
            $resultado = Ticket::estornarNoBalcao((int)$ticket['ticket_id'], $operadorId, $motivo, $justificativa, $ip);
            $valorDevolvido = number_format((float)($resultado['transacao_estorno']['valor'] ?? 0.0), 2, ',', '.');
            Session::setFlash('success', "Ticket {$codigoTicket} estornado com sucesso! Valor de R$ {$valorDevolvido} devolvido imediatamente à carteira da família.");
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível estornar o ticket no balcão.', 'PDV_ESTORNO_BALCAO'));
        }

        $this->redirect('/operacional/pdv');
    }

    /**
     * Lista lanches de alunos ausentes do turno corrente para aproveitamento de sobras
     */
    public function sobras(): void
    {
        $turno = (isset($_GET['turno']) && is_string($_GET['turno'])) ? trim($_GET['turno']) : SessaoCaixa::inferirTurnoAtual();
        $data = (isset($_GET['data']) && is_string($_GET['data'])) ? trim($_GET['data']) : date('Y-m-d');

        $sobras = Ticket::listarNaoRetiradosTurno($data, $turno);

        $this->json([
            'sucesso' => true,
            'data'    => $data,
            'turno'   => $turno,
            'dados'   => $sobras
        ]);
    }

    /**
     * Transfere as sobras de lanches não retirados para a venda avulsa do PDV
     */
    public function transferirSobras(): void
    {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!Session::validateCsrfToken($csrfToken)) {
            Session::setFlash('danger', 'Token de segurança inválido.');
            $this->redirect('/operacional/pdv');
            return;
        }

        $ticketIds = $_POST['ticket_ids'] ?? [];
        if (empty($ticketIds) || !is_array($ticketIds)) {
            Session::setFlash('warning', 'Selecione ao menos um ticket de sobra para transferir.');
            $this->redirect('/operacional/pdv');
            return;
        }

        $operadorId = (int)Auth::id();
        $ip = Auth::getClientIp();

        try {
            $resultado = Ticket::transferirSobrasNaoRetiradasParaBalcao($ticketIds, $operadorId, $ip);
            Session::setFlash('success', "{$resultado['total_pecas_transferidas']} itens de sobra transferidos com sucesso para a venda avulsa no PDV!");
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível transferir as sobras para o PDV.', 'PDV_TRANSFERIR_SOBRAS'));
        }

        $this->redirect('/operacional/pdv');
    }

    /**
     * Espelho HTML de impressão do comprovante térmico de 80mm
     */
    public function comprovanteHtml(mixed $params): void
    {
        $id = is_array($params) ? (int)($params['id'] ?? 0) : (int)$params;
        $venda = VendaBalcao::buscarPorId($id);

        if (!$venda) {
            http_response_code(404);
            echo "Venda #{$id} não localizada.";
            return;
        }

        echo PdfService::gerarEspelhoComprovanteVendaBalcaoHtml($venda);
    }

    /**
     * Emissão do comprovante térmico de 80mm via Print to PDF nativo
     */
    public function comprovantePdf(mixed $params): void
    {
        $id = is_array($params) ? (int)($params['id'] ?? 0) : (int)$params;
        $venda = VendaBalcao::buscarPorId($id);

        if (!$venda) {
            http_response_code(404);
            echo "Venda #{$id} não localizada.";
            return;
        }

        $html = PdfService::gerarEspelhoComprovanteVendaBalcaoHtml($venda);
        $html = PdfService::injetarAutoPrint($html);

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
        }

        echo $html;
        if (!defined('CANTINA_TEST_MODE')) {
            exit;
        }
    }
}
