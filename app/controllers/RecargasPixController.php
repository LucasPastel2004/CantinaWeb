<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador Financeiro: Conferência e Aprovação Manual de Recargas Pix
 *
 * Permite aos operadores e administradores conferir transferências Pix enviadas
 * pelos responsáveis (ex: Nubank), visualizar comprovantes privados com segurança,
 * aprovar (com crédito atômico em carteira) ou rejeitar com justificativa auditada.
 */

namespace App\Controllers;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\CobrancaPix;
use App\Models\Configuracao;

if (!class_exists(CobrancaPix::class)) {
    require_once __DIR__ . '/../models/CobrancaPix.php';
}
if (!class_exists(Configuracao::class)) {
    require_once __DIR__ . '/../models/Configuracao.php';
}

class RecargasPixController extends Controller
{
    /**
     * Painel de conferência e aprovação manual de recargas Pix
     * Rota: GET /financeiro/recargas-pix
     */
    public function index(): void
    {
        $usuario = Auth::user();
        $status = trim((string)$this->input('status', CobrancaPix::STATUS_AGUARDANDO_APROVACAO));
        $busca = trim((string)$this->input('busca', ''));
        $dataInicioRaw = trim((string)$this->input('data_inicio', ''));
        $dataFimRaw = trim((string)$this->input('data_fim', ''));

        $dataInicio = $dataInicioRaw !== '' ? $this->sanitizeDate($dataInicioRaw, '') : '';
        $dataFim = $dataFimRaw !== '' ? $this->sanitizeDate($dataFimRaw, '') : '';
        $pagina = max(1, (int)$this->input('pagina', 1));
        $porPagina = Configuracao::getItensPorPagina();

        $listagem = CobrancaPix::listarParaAprovacao([
            'status'      => $status,
            'busca'       => $busca,
            'data_inicio' => $dataInicio,
            'data_fim'    => $dataFim,
        ], $pagina, $porPagina);

        $dadosPix = Configuracao::obterDadosPix();

        $this->render('financeiro/recargas_pix', [
            'pageTitle'    => 'Aprovação de Recargas Pix',
            'pageHeading'  => 'Aprovação de Recargas Pix (Manual)',
            'activeMenu'   => 'recargas_pix',
            'user'         => $usuario,
            'usuario'      => $usuario,
            'filtros'      => [
                'status'      => $status,
                'busca'       => $busca,
                'data_inicio' => $dataInicio,
                'data_fim'    => $dataFim,
            ],
            'listagem'     => $listagem,
            'contadores'   => $listagem['contadores'],
            'dadosPix'     => $dadosPix,
        ], 'admin');
    }

    /**
     * Aprova manualmente uma recarga Pix e credita o saldo na carteira familiar
     * Rota: POST /financeiro/recargas-pix/aprovar
     */
    public function aprovar(): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf(null, '/financeiro/recargas-pix')) {
                return;
            }
        }

        $cobrancaId = (int)$this->input('cobranca_id', 0);
        $statusRetorno = $this->normalizarStatusRetorno((string)$this->input('status_retorno', CobrancaPix::STATUS_AGUARDANDO_APROVACAO));
        $confirmouExtrato = ($this->input('confirmou_extrato', '') === '1');
        $valorRaw = trim((string)$this->input('valor_confirmado', ''));
        $valorConfirmado = ($valorRaw !== '') ? $this->parseMoney($valorRaw) : null;
        $observacaoOperador = trim((string)$this->input('observacao_operador', ''));

        if ($cobrancaId <= 0) {
            $this->responderFluxoAprovacao(false, 'Solicitação Pix inválida para aprovação.', $statusRetorno, 422);
            return;
        }

        if (!$confirmouExtrato) {
            $this->responderFluxoAprovacao(false, 'Marque a confirmação de que o recebimento foi conferido no aplicativo do banco antes de aprovar.', $statusRetorno, 422);
            return;
        }

        try {
            $resultado = CobrancaPix::aprovarManual(
                $cobrancaId,
                (int)Auth::id(),
                $valorConfirmado,
                $observacaoOperador !== '' ? $observacaoOperador : null
            );

            $valorFmt = number_format((float)($resultado['valor'] ?? 0), 2, ',', '.');
            if (!empty($resultado['ja_processado'])) {
                $msg = "Esta solicitação (R$ {$valorFmt}) já havia sido aprovada anteriormente; nenhum crédito duplicado foi gerado.";
                $this->responderFluxoAprovacao(true, $msg, $statusRetorno, 200, 'warning', $resultado);
                return;
            }

            $msg = "Recarga Pix aprovada! R$ {$valorFmt} creditados imediatamente na carteira familiar.";
            $this->responderFluxoAprovacao(true, $msg, $statusRetorno, 200, 'success', $resultado);
        } catch (\Throwable $e) {
            $this->responderFluxoAprovacao(false, $this->mensagemErroSeguro($e, 'Não foi possível rejeitar a solicitação Pix.', 'RECARGA_PIX_REJEITAR'), $statusRetorno, 422);
        }
    }

    /**
     * Rejeita manualmente uma solicitação Pix com justificativa obrigatória
     * Rota: POST /financeiro/recargas-pix/rejeitar
     */
    public function rejeitar(): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf(null, '/financeiro/recargas-pix')) {
                return;
            }
        }

        $cobrancaId = (int)$this->input('cobranca_id', 0);
        $statusRetorno = $this->normalizarStatusRetorno((string)$this->input('status_retorno', CobrancaPix::STATUS_AGUARDANDO_APROVACAO));
        $motivo = trim((string)$this->input('motivo_rejeicao', ''));

        if ($cobrancaId <= 0) {
            $this->responderFluxoAprovacao(false, 'Solicitação Pix inválida para rejeição.', $statusRetorno, 422);
            return;
        }

        try {
            $resultado = CobrancaPix::rejeitarManual($cobrancaId, (int)Auth::id(), $motivo);
            $msg = 'Solicitação de recarga Pix marcada como não aprovada e registrada na auditoria.';
            $this->responderFluxoAprovacao(true, $msg, $statusRetorno, 200, 'success', $resultado);
        } catch (\Throwable $e) {
            $this->responderFluxoAprovacao(false, $this->mensagemErroSeguro($e, 'Não foi possível rejeitar a solicitação Pix.', 'RECARGA_PIX_REJEITAR'), $statusRetorno, 422);
        }
    }

    /**
     * Entrega o comprovante privado de uma solicitação Pix para visualização autenticada da equipe
     * Rota: GET /financeiro/recargas-pix/comprovante/{id}
     */
    public function comprovante(array $params = []): void
    {
        $id = (int)($params['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            if (!headers_sent()) {
                http_response_code(400);
            }
            echo 'Solicitação inválida.';
            return;
        }

        $cobrancaDb = CobrancaPix::buscarPorId($id);
        if (!$cobrancaDb || ($cobrancaDb['origem'] ?? '') !== CobrancaPix::ORIGEM_PORTAL_RECARGA) {
            if (!headers_sent()) {
                http_response_code(404);
            }
            echo 'Comprovante não encontrado.';
            return;
        }

        $this->servirArquivoComprovantePrivado($cobrancaDb);
    }

    private function responderFluxoAprovacao(
        bool $sucesso,
        string $mensagem,
        string $statusRetorno,
        int $httpCode = 200,
        string $flashTipo = 'success',
        array $extra = []
    ): void {
        if ($this->isAjax()) {
            $this->json(array_merge([
                'sucesso'  => $sucesso,
                'mensagem' => $mensagem,
            ], $extra), $httpCode);
            return;
        }

        Session::setFlash($sucesso ? $flashTipo : 'danger', $mensagem);
        $this->redirect('/financeiro/recargas-pix?status=' . urlencode($statusRetorno));
    }

    private function normalizarStatusRetorno(string $status): string
    {
        $validos = ['aguardando_aprovacao', 'pendente', 'pago', 'devolvido_med', 'rejeitado', 'expirado', 'cancelado', 'todos'];
        $limpo = trim($status);
        return in_array($limpo, $validos, true) ? $limpo : CobrancaPix::STATUS_AGUARDANDO_APROVACAO;
    }
}
