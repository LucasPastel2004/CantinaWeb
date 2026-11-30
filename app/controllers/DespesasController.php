<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controller: DespesasController
 * 
 * Gerenciamento administrativo de despesas operacionais da cantina (CRUD, filtros, liquidações).
 * 
 * Fase 24 — Módulo Financeiro de Despesas, DRE Gerencial Completo e Painel de Gráficos Interativos
 * Conforme docs/FSD.md, docs/DESIGN.md e Planilha_DRE_Modelo_Aethos_Sistemas.pdf
 */

namespace App\Controllers;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Controller;
use App\Core\Session;
use App\Core\Auth;
use App\Core\RBAC;
use App\Models\DespesaOperacional;
use App\Models\Configuracao;

class DespesasController extends Controller
{
    private DespesaOperacional $model;

    public function __construct()
    {
        if (PHP_SAPI !== 'cli') {
            (RBAC::requireRole(RBAC::ROLE_ADMINISTRADOR))();
        }
        $this->model = new DespesaOperacional();
    }

    /**
     * Tela principal de gestão e listagem de despesas operacionais.
     */
    public function index(): void
    {
        $ano = isset($_GET['ano']) && is_string($_GET['ano']) ? trim($_GET['ano']) : '';
        if (!preg_match('/^\d{4}$/', $ano)) {
            $ano = '';
        }

        $mes = isset($_GET['mes']) && is_string($_GET['mes']) ? trim($_GET['mes']) : '';
        if (!preg_match('/^(0[1-9]|1[0-2])$/', $mes)) {
            $mes = '';
        }

        // Retrocompatibilidade com URLs/parâmetros legados ?competencia=YYYY-MM
        $competenciaParam = isset($_GET['competencia']) && is_string($_GET['competencia']) ? trim($_GET['competencia']) : '';
        if ($ano === '' && $mes === '' && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $competenciaParam, $matchComp)) {
            $ano = $matchComp[1];
            $mes = $matchComp[2];
        }

        $competencia = ($ano !== '' && $mes !== '') ? "{$ano}-{$mes}" : 'todas';
        $categoria = isset($_GET['categoria']) && is_string($_GET['categoria']) ? trim($_GET['categoria']) : '';
        $status = isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '';
        $busca = isset($_GET['busca']) && is_string($_GET['busca']) ? trim($_GET['busca']) : '';
        $filtrar = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));
        $pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
        $limite = 20;

        // Determina se houve interação com os filtros para carga sob demanda
        $jaFiltrado = $filtrar
            || $ano !== ''
            || $mes !== ''
            || !empty($categoria)
            || !empty($status)
            || !empty($busca)
            || isset($_GET['pagina'])
            || ($competenciaParam !== '' && $competenciaParam !== 'todas');

        $filtros = [
            'ano'         => $ano,
            'mes'         => $mes,
            'competencia' => $competencia !== 'todas' ? $competencia : '',
            'categoria'   => $categoria,
            'status'      => $status,
            'busca'       => $busca,
        ];

        if ($jaFiltrado) {
            $totalRegistros = $this->model->contar($filtros);
            $totalPaginas = max(1, (int)ceil($totalRegistros / $limite));
            if ($pagina > $totalPaginas) {
                $pagina = $totalPaginas;
            }
            $offset = ($pagina - 1) * $limite;
            $despesas = $this->model->listar($filtros, $limite, $offset);
        } else {
            $despesas = [];
            $totalRegistros = 0;
            $totalPaginas = 1;
        }

        $resumoCompetencia = $this->model->obterResumoPeriodo($ano !== '' ? $ano : null, $mes !== '' ? $mes : null);
        $anosDisponiveis = $this->model->obterAnosDisponiveis();
        $mesesLista = DespesaOperacional::getMeses();

        if ($ano !== '' && $mes !== '') {
            $rotuloPeriodo = ($mesesLista[$mes] ?? $mes) . '/' . $ano;
        } elseif ($ano !== '') {
            $rotuloPeriodo = "Ano de {$ano}";
        } elseif ($mes !== '') {
            $rotuloPeriodo = ($mesesLista[$mes] ?? $mes) . ' (Todos os Anos)';
        } else {
            $rotuloPeriodo = 'Todos os Períodos';
        }

        $this->render('financeiro/despesas', [
            'title'            => 'Despesas Operacionais — Colégio Monteiro Lobato',
            'activeMenu'       => 'despesas',
            'jaFiltrado'       => $jaFiltrado,
            'despesas'         => $despesas,
            'totalRegistros'   => $totalRegistros,
            'paginaAtual'      => $pagina,
            'totalPaginas'     => $totalPaginas,
            'filtros'          => $filtros,
            'anoAtual'         => $ano,
            'mesAtual'         => $mes,
            'competenciaAtual' => $competencia,
            'rotuloPeriodo'    => $rotuloPeriodo,
            'resumo'           => $resumoCompetencia,
            'anosDisponiveis'  => $anosDisponiveis,
            'mesesLista'       => $mesesLista,
            'categorias'       => DespesaOperacional::getCategorias(),
            'statusList'       => DespesaOperacional::getStatusList(),
            'csrf_token'       => Session::getCsrfToken(),
            'csrf_field'       => Session::csrfField(),
        ], 'admin');
    }

    /**
     * Gravação de nova despesa operacional via POST.
     */
    public function salvar(): void
    {
        if (!$this->validateCsrf(null, '/financeiro/despesas')) {
            return;
        }

        try {
            $dados = $this->sanitizarDadosFormulario();
            $usuario = Auth::user();
            $usuarioId = $usuario['id'] ?? null;

            $this->model->criar($dados, $usuarioId);
            Session::setFlash('success', 'Despesa operacional cadastrada com sucesso!');
        } catch (\InvalidArgumentException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Ocorreu um erro interno ao salvar a despesa.', 'DESPESA_SALVAR'));
        }

        $competencia = $_POST['competencia_mes_ano'] ?? date('Y-m');
        $this->redirect($this->montarUrlRedirecionamentoPorCompetencia($competencia));
    }

    /**
     * Retorna dados de uma despesa em JSON para preenchimento do modal de edição via AJAX.
     */
    public function editarJson(array $params = []): void
    {
        $id = (int)($params['id'] ?? ($_GET['id'] ?? 0));
        $despesa = $this->model->buscarPorId($id);

        if (!$despesa) {
            $this->json(['sucesso' => false, 'mensagem' => 'Despesa não localizada.'], 404);
            return;
        }

        if (!empty($despesa['fornecedor_recibo_id'])) {
            $this->json([
                'sucesso'  => false,
                'mensagem' => 'Esta despesa foi gerada automaticamente por um Recibo de Fornecedor e é somente leitura. Para alterar ou cancelar, gerencie o recibo em Estoque → Fornecedores.',
            ], 403);
            return;
        }

        $this->json([
            'sucesso' => true,
            'despesa' => $despesa,
        ]);
    }

    /**
     * Atualização de despesa operacional existente via POST.
     */
    public function atualizar(): void
    {
        if (!$this->validateCsrf(null, '/financeiro/despesas')) {
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::setFlash('danger', 'Identificador de despesa inválido.');
            $this->redirect('/financeiro/despesas');
            return;
        }

        try {
            $dados = $this->sanitizarDadosFormulario();
            $usuario = Auth::user();
            $usuarioId = $usuario['id'] ?? null;

            $this->model->atualizar($id, $dados, $usuarioId);
            Session::setFlash('success', 'Despesa operacional atualizada com sucesso!');
        } catch (\DomainException $e) {
            Session::setFlash('warning', $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Ocorreu um erro interno ao atualizar a despesa.', 'DESPESA_ATUALIZAR'));
        }

        $competencia = $_POST['competencia_mes_ano'] ?? date('Y-m');
        $this->redirect($this->montarUrlRedirecionamentoPorCompetencia($competencia));
    }

    /**
     * Ação rápida para marcar uma despesa como paga.
     */
    public function pagar(): void
    {
        if (!$this->validateCsrf(null, '/financeiro/despesas')) {
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $dataPagamento = !empty($_POST['data_pagamento']) ? trim($_POST['data_pagamento']) : date('Y-m-d');
        $formaPagamento = !empty($_POST['forma_pagamento']) ? trim($_POST['forma_pagamento']) : null;
        $urlRetorno = $this->montarUrlRedirecionamentoPost();

        if ($id <= 0) {
            Session::setFlash('danger', 'Identificador de despesa inválido.');
            $this->redirect('/financeiro/despesas');
            return;
        }

        try {
            $usuario = Auth::user();
            $usuarioId = $usuario['id'] ?? null;

            $sucesso = $this->model->marcarComoPaga($id, $dataPagamento, $formaPagamento, $usuarioId);
            if ($sucesso) {
                Session::setFlash('success', 'Despesa marcada como PAGA com sucesso!');
            } else {
                Session::setFlash('danger', 'Não foi possível liquidar a despesa.');
            }
        } catch (\DomainException $e) {
            Session::setFlash('warning', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Ocorreu um erro ao liquidar a despesa.', 'DESPESA_PAGAR'));
        }

        $this->redirect($urlRetorno);
    }

    /**
     * Exclusão lógica (soft delete) de despesa operacional via POST.
     */
    public function excluir(): void
    {
        if (!$this->validateCsrf(null, '/financeiro/despesas')) {
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $urlRetorno = $this->montarUrlRedirecionamentoPost();

        if ($id <= 0) {
            Session::setFlash('danger', 'Identificador de despesa inválido.');
            $this->redirect('/financeiro/despesas');
            return;
        }

        try {
            $usuario = Auth::user();
            $usuarioId = $usuario['id'] ?? null;

            $sucesso = $this->model->excluir($id, $usuarioId);
            if ($sucesso) {
                Session::setFlash('success', 'Despesa operacional removida com sucesso!');
            } else {
                Session::setFlash('danger', 'Não foi possível remover a despesa.');
            }
        } catch (\DomainException $e) {
            Session::setFlash('warning', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Ocorreu um erro ao remover a despesa.', 'DESPESA_EXCLUIR'));
        }

        $this->redirect($urlRetorno);
    }

    /**
     * Monta a URL de retorno preservando ano e mês a partir de uma competência YYYY-MM.
     */
    private function montarUrlRedirecionamentoPorCompetencia(string $competencia): string
    {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', trim($competencia), $m)) {
            return '/financeiro/despesas?filtrar=1&ano=' . urlencode($m[1]) . '&mes=' . urlencode($m[2]);
        }

        return '/financeiro/despesas?filtrar=1';
    }

    /**
     * Monta a URL de retorno preservando ano_redirect e mes_redirect (ou competencia_redirect).
     */
    private function montarUrlRedirecionamentoPost(): string
    {
        $ano = trim((string)($_POST['ano_redirect'] ?? ''));
        $mes = trim((string)($_POST['mes_redirect'] ?? ''));

        if ($ano === '' && $mes === '' && !empty($_POST['competencia_redirect'])) {
            $comp = trim((string)$_POST['competencia_redirect']);
            if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $comp, $m)) {
                $ano = $m[1];
                $mes = $m[2];
            }
        }

        $query = ['filtrar' => '1'];
        if (preg_match('/^\d{4}$/', $ano)) {
            $query['ano'] = $ano;
        }
        if (preg_match('/^(0[1-9]|1[0-2])$/', $mes)) {
            $query['mes'] = $mes;
        }

        return '/financeiro/despesas?' . http_build_query($query);
    }

    /**
     * Sanitiza os dados recebidos do formulário de despesa.
     */
    private function sanitizarDadosFormulario(): array
    {
        $descricao = trim($_POST['descricao'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $subcategoria = trim($_POST['subcategoria'] ?? '');
        $competencia = trim($_POST['competencia_mes_ano'] ?? date('Y-m'));
        $dataVencimento = trim($_POST['data_vencimento'] ?? '');
        $dataPagamento = trim($_POST['data_pagamento'] ?? '');
        $status = trim($_POST['status'] ?? DespesaOperacional::STATUS_PENDENTE);
        $formaPagamento = trim($_POST['forma_pagamento'] ?? '');
        $documentoReferencia = trim($_POST['documento_referencia'] ?? '');
        $observacoes = trim($_POST['observacoes'] ?? '');

        // Trata valor em reais (formato brasileiro 1.234,56 ou 1234.56)
        $valorRaw = str_replace(['R$', ' ', '.'], '', $_POST['valor'] ?? '0');
        $valorRaw = str_replace(',', '.', $valorRaw);
        $valor = (float)$valorRaw;

        return [
            'descricao'            => $descricao,
            'categoria'            => $categoria,
            'subcategoria'         => $subcategoria,
            'valor'                => $valor,
            'competencia_mes_ano'  => $competencia,
            'data_vencimento'      => $dataVencimento,
            'data_pagamento'       => !empty($dataPagamento) ? $dataPagamento : null,
            'status'               => $status,
            'forma_pagamento'      => $formaPagamento,
            'documento_referencia' => $documentoReferencia,
            'observacoes'          => $observacoes,
        ];
    }
}
