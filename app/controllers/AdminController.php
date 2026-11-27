<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador da Retaguarda e Administração da Cantina
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Controllers;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Configuracao;
use App\Models\Categoria;
use App\Models\Produto;
use App\Models\RestricaoAlimentar;
use App\Models\Colaborador;
use App\Models\Fornecedor;
use App\Models\Turma;
use App\Models\Aluno;
use App\Models\Responsavel;
use App\Models\TransacaoCarteira;
use App\Models\CalendarioEscolar;
use App\Models\SessaoCaixa;
use App\Models\Pedido;
use App\Models\CobrancaPix;
use App\Models\Usuario;
use App\Models\Auditoria;
use App\Services\SpreadsheetService;
use App\Services\PdfService;

if (!class_exists(CobrancaPix::class)) {
    require_once __DIR__ . '/../models/CobrancaPix.php';
}

class AdminController extends Controller
{
    /**
     * Painel inicial operacional e administrativo da cantina
     */
    public function index(): void
    {
        $usuario = Auth::user();
        $hoje = date('Y-m-d');

        // 1. Turno ativo e status do caixa
        $turnoAtivo = SessaoCaixa::inferirTurnoAtual();
        $sessaoCaixa = SessaoCaixa::obterSessaoAberta($turnoAtivo);
        $statusCaixa = $sessaoCaixa ? 'Aberto' : 'Fechado';

        // 2. Horários e status do corte do turno
        $horarioCorte = ($turnoAtivo === SessaoCaixa::TURNO_VESPERTINO) ? '13:30' : '08:00';
        $horarioCaixa = ($turnoAtivo === SessaoCaixa::TURNO_VESPERTINO) ? 'Fechamento 16:00' : 'Fechamento 11:00';
        $statusCorte = Pedido::obterStatusCorte($hoje, $turnoAtivo);

        // 3. Encomendas do turno
        $corteHoje = Pedido::consolidarCorte($hoje, $turnoAtivo);
        $totalEncomendasTurno = (int)($corteHoje['total_pecas'] ?? 0);
        $totalValorEstimadoCorte = (float)($corteHoje['total_valor_estimado'] ?? 0.0);

        // 4. Quantidade de alunos ativos
        $totalAlunos = 0;
        try {
            $pdo = \Database::getInstance();
            $totalAlunos = (int)$pdo->query("SELECT COUNT(*) FROM alunos WHERE deleted_at IS NULL AND ativo = 1")->fetchColumn();
        } catch (\Throwable $e) {
            $totalAlunos = 0;
        }

        // 4.1. Recargas Pix aguardando conferência manual
        $recargasPixPendentes = 0;
        try {
            $recargasPixPendentes = CobrancaPix::contarAguardandoAprovacao();
        } catch (\Throwable $e) {
            $recargasPixPendentes = 0;
        }

        // 5. Faixa de métricas de alta densidade
        $statItems = [
            [
                'label'   => 'TURNO VIGENTE',
                'value'   => ucfirst($turnoAtivo),
                'subtext' => 'Corte rígido às ' . $horarioCorte,
                'status'  => 'primary'
            ],
            [
                'label'   => 'SESSÃO DE CAIXA',
                'value'   => $statusCaixa,
                'subtext' => $sessaoCaixa ? 'Operador: ' . ($sessaoCaixa['operador_nome'] ?? 'Ativo') : $horarioCaixa,
                'status'  => ($statusCaixa === 'Aberto' ? 'success' : 'secondary')
            ],
            [
                'label'   => 'STATUS DO CORTE',
                'value'   => $statusCorte['rotulo'] ?? 'Corte',
                'subtext' => !empty($statusCorte['minutos_restantes']) ? ($statusCorte['minutos_restantes'] . ' min restantes') : ('Limite ' . $horarioCorte),
                'status'  => (!empty($statusCorte['pode_alterar']) ? 'warning' : 'secondary')
            ],
            [
                'label'   => 'ENCOMENDAS DO TURNO',
                'value'   => $totalEncomendasTurno . ' un',
                'subtext' => 'R$ ' . number_format($totalValorEstimadoCorte, 2, ',', '.'),
                'status'  => 'primary'
            ],
            [
                'label'   => 'BASE DE ALUNOS',
                'value'   => (string)$totalAlunos,
                'subtext' => 'Unidade física única',
                'status'  => 'secondary'
            ]
        ];

        $this->render('admin/index', [
            'pageTitle'            => 'Painel da Cantina — Visão Geral',
            'pageHeading'          => 'Painel da Cantina',
            'activeMenu'           => 'visao_geral',
            'usuario'              => $usuario,
            'user'                 => $usuario,
            'turnoAtivo'           => $turnoAtivo,
            'sessaoCaixa'          => $sessaoCaixa,
            'statusCaixa'          => $statusCaixa,
            'statusCorte'          => $statusCorte,
            'horarioCorte'         => $horarioCorte,
            'horarioCaixa'         => $horarioCaixa,
            'totalEncomendasTurno' => $totalEncomendasTurno,
            'totalValorCorte'      => $totalValorEstimadoCorte,
            'totalAlunos'          => $totalAlunos,
            'recargasPixPendentes' => $recargasPixPendentes,
            'statItems'            => $statItems
        ], 'admin');
    }

    // =========================================================================
    // CONFIGURAÇÕES GLOBAIS
    // =========================================================================

    /**
     * Tela de visualização e edição de configurações globais da cantina
     */
    public function configuracoes(): void
    {
        $configuracoes = Configuracao::obter();
        $usuario = Auth::user();

        $this->render('admin/configuracoes', [
            'pageTitle'     => 'Configurações Globais',
            'pageHeading'   => 'Configurações Globais e Parâmetros',
            'activeMenu'    => 'configuracoes',
            'configuracoes' => $configuracoes,
            'usuario'       => $usuario,
            'user'          => $usuario
        ], 'admin');
    }

    /**
     * Salva alterações nas configurações globais da cantina
     */
    public function configuracoesSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/configuracoes');
            return;
        }

        $razaoSocial           = trim((string)$this->input('razao_social', ''));
        $nomeFantasia          = trim((string)$this->input('nome_fantasia', ''));
        $cnpj                  = trim((string)$this->input('cnpj', ''));
        $telefoneContato       = trim((string)$this->input('telefone_contato', ''));
        $recargaMinimaPix      = $this->parseMoney($this->input('recarga_minima_pix', '0.01'));
        $alertaSaldoBaixo      = $this->parseMoney($this->input('alerta_saldo_baixo', '5.00'));
        $timeoutSessaoMinutos  = (int)$this->input('timeout_sessao_minutos', 60);
        $limiteTentativasLogin = (int)$this->input('limite_tentativas_login', 5);
        $itensPorPagina        = (int)$this->input('itens_por_pagina', 25);

        if (empty($razaoSocial) || empty($nomeFantasia) || empty($cnpj)) {
            Session::setFlash('danger', 'Razão Social, Nome Fantasia e CNPJ são campos obrigatórios.');
            $this->redirect('/admin/configuracoes');
            return;
        }

        if ($recargaMinimaPix < 0.00) {
            Session::setFlash('danger', 'O valor mínimo de recarga Pix não pode ser negativo.');
            $this->redirect('/admin/configuracoes');
            return;
        }

        $dados = [
            'razao_social'            => $razaoSocial,
            'nome_fantasia'           => $nomeFantasia,
            'cnpj'                    => $cnpj,
            'telefone_contato'        => $telefoneContato,
            'recarga_minima_pix'      => $recargaMinimaPix,
            'alerta_saldo_baixo'      => $alertaSaldoBaixo,
            'timeout_sessao_minutos'  => max(5, $timeoutSessaoMinutos),
            'limite_tentativas_login' => max(3, $limiteTentativasLogin),
            'itens_por_pagina'        => max(10, $itensPorPagina)
        ];

        $camposPix = ['pix_chave', 'pix_titular', 'pix_cidade', 'pix_banco', 'pix_instrucoes'];
        foreach ($camposPix as $campoPix) {
            if (array_key_exists($campoPix, $_POST)) {
                $valPix = trim((string)$this->input($campoPix, ''));
                $maxLen = ($campoPix === 'pix_instrucoes') ? 255 : (($campoPix === 'pix_chave') ? 140 : 100);
                $dados[$campoPix] = mb_substr($valPix, 0, $maxLen, 'UTF-8');
            }
        }

        // Processa upload de novo logotipo caso tenha sido enviado
        $novoLogo = $this->uploadImagem('logo', 'logo');
        if ($novoLogo !== null) {
            $dados['logo_path'] = $novoLogo;
        }

        Configuracao::salvar($dados);

        Session::setFlash('success', 'Configurações institucionais atualizadas com sucesso.');
        $this->redirect('/admin/configuracoes');
    }

    // =========================================================================
    // CATEGORIAS DE CARDÁPIO
    // =========================================================================

    /**
     * Listagem e gestão de categorias
     */
    public function categorias(): void
    {
        $categorias = Categoria::listarTodas(false);
        $usuario = Auth::user();

        $this->render('admin/categorias', [
            'pageTitle'   => 'Categorias de Cardápio',
            'pageHeading' => 'Categorias de Alimentos',
            'activeMenu'  => 'categorias',
            'categorias'  => $categorias,
            'usuario'     => $usuario,
            'user'        => $usuario
        ], 'admin');
    }

    /**
     * Criação ou atualização de categoria
     */
    public function categoriasSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/categorias');
            return;
        }

        $id            = (int)$this->input('id', 0);
        $nome          = trim((string)$this->input('nome', ''));
        $ordemExibicao = (int)$this->input('ordem_exibicao', 0);
        $ativo         = (int)$this->input('ativo', 1);

        if (empty($nome)) {
            Session::setFlash('danger', 'O nome da categoria é obrigatório.');
            $this->redirect('/admin/categorias');
            return;
        }

        $usuarioId = Auth::id();

        if ($id > 0) {
            Categoria::atualizar($id, [
                'nome'           => $nome,
                'ordem_exibicao' => $ordemExibicao,
                'ativo'          => $ativo
            ], $usuarioId);
            Session::setFlash('success', "Categoria [{$nome}] atualizada com sucesso.");
        } else {
            Categoria::criar([
                'nome'           => $nome,
                'ordem_exibicao' => $ordemExibicao,
                'ativo'          => $ativo
            ], $usuarioId);
            Session::setFlash('success', "Categoria [{$nome}] cadastrada com sucesso.");
        }

        $this->redirect('/admin/categorias');
    }

    /**
     * Exclusão lógica (soft delete) de categoria
     */
    public function categoriasExcluir(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/categorias');
            return;
        }

        $id = (int)$this->input('id', 0);
        $categoria = Categoria::buscarPorId($id);

        if (!$categoria) {
            Session::setFlash('danger', 'Categoria não encontrada.');
            $this->redirect('/admin/categorias');
            return;
        }

        $totalProdutos = Categoria::contarProdutosVinculados($id);
        if ($totalProdutos > 0) {
            Session::setFlash('warning', "A categoria [{$categoria['nome']}] possui {$totalProdutos} produto(s) vinculado(s) e não pode ser excluída. Inative-a ou desvincule os produtos antes.");
            $this->redirect('/admin/categorias');
            return;
        }

        Categoria::excluir($id, Auth::id());
        Session::setFlash('success', "Categoria [{$categoria['nome']}] removida com sucesso (exclusão lógica).");
        $this->redirect('/admin/categorias');
    }

    // =========================================================================
    // PRODUTOS E CARDÁPIO
    // =========================================================================

    /**
     * Listagem geral de produtos com filtros e ações rápidas
     */
    public function produtos(): void
    {
        $filtros = [
            'categoria_id' => $this->input('categoria_id'),
            'tipo'         => $this->input('tipo'),
            'turno'        => $this->input('turno'),
            'status_pausa' => $this->input('status_pausa'),
            'busca'        => $this->input('busca')
        ];

        $paginaAtual    = max(1, (int)$this->input('pagina', 1));
        $itensPorPagina = Configuracao::getItensPorPagina();
        $totalProdutos  = Produto::contarTodos($filtros);
        $totalPaginas   = max(1, (int)ceil($totalProdutos / $itensPorPagina));
        if ($paginaAtual > $totalPaginas) {
            $paginaAtual = $totalPaginas;
        }
        $offset = ($paginaAtual - 1) * $itensPorPagina;

        $produtos     = Produto::listarTodos($filtros, $itensPorPagina, $offset);
        $categorias   = Categoria::listarTodas(true);
        $alergenos    = RestricaoAlimentar::listarTodas();
        $fornecedores = Fornecedor::listarTodos('1', '');
        $usuario      = Auth::user();

        $this->render('admin/produtos', [
            'pageTitle'      => 'Cardápio e Produtos',
            'pageHeading'    => 'Gestão de Cardápio e Produtos',
            'activeMenu'     => 'produtos',
            'produtos'       => $produtos,
            'categorias'     => $categorias,
            'alergenos'      => $alergenos,
            'fornecedores'   => $fornecedores,
            'filtros'        => $filtros,
            'paginaAtual'    => $paginaAtual,
            'totalPaginas'   => $totalPaginas,
            'totalRegistros' => $totalProdutos,
            'itensPorPagina' => $itensPorPagina,
            'usuario'        => $usuario,
            'user'           => $usuario
        ], 'admin');
    }

    /**
     * Criação ou atualização de produto
     */
    public function produtosSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/produtos');
            return;
        }

        $id                   = (int)$this->input('id', 0);
        $categoriaId          = (int)$this->input('categoria_id', 0);
        $codigoInterno        = strtoupper(trim((string)$this->input('codigo_interno', '')));
        $descricao            = trim((string)$this->input('descricao', ''));
        $precoVendaRaw        = (string)$this->input('preco_venda', '0,00');
        $precoCustoRaw        = (string)$this->input('preco_custo', '0,00');
        $tipo                 = (string)$this->input('tipo', 'salgado_diario');
        $turnoDisponibilidade = (string)$this->input('turno_disponibilidade', 'ambos');
        $estoqueAtual         = (int)$this->input('estoque_atual', 0);
        $estoqueMinimo        = (int)$this->input('estoque_minimo', 5);
        $statusPausa             = (string)$this->input('status_pausa', 'ativo');
        $fracionadoSalgadoGrande = !empty($this->input('fracionado_salgado_grande')) ? 1 : 0;
        $alergenosIds            = $_POST['alergenos'] ?? [];
        $sincronizarFornecedores = ((int)$this->input('sincronizar_fornecedores', 0) === 1) || isset($_POST['fornecedores']);
        $fornecedoresIdsRaw      = $_POST['fornecedores'] ?? [];
        $fornecedoresIds         = $sincronizarFornecedores
            ? (is_array($fornecedoresIdsRaw) ? array_map('intval', $fornecedoresIdsRaw) : [])
            : null;

        // Converte formato monetário 'R$ 8,50', '1.250,00' ou '8,50' para float
        $precoVenda = $this->parseMoney($precoVendaRaw);
        $precoCusto = max(0.00, round($this->parseMoney($precoCustoRaw), 2));

        if (empty($codigoInterno) || empty($descricao) || $categoriaId <= 0) {
            Session::setFlash('danger', 'Código interno, descrição e categoria são campos obrigatórios.');
            $this->redirect('/admin/produtos');
            return;
        }

        // Verifica duplicidade de código interno
        $existente = Produto::buscarPorCodigo($codigoInterno, $id > 0 ? $id : null);
        if ($existente) {
            Session::setFlash('danger', "O código de produto [{$codigoInterno}] já está em uso pelo item [{$existente['descricao']}].");
            $this->redirect('/admin/produtos');
            return;
        }

        $dados = [
            'categoria_id'              => $categoriaId,
            'codigo_interno'            => $codigoInterno,
            'descricao'                 => $descricao,
            'preco_venda'               => max(0.01, $precoVenda),
            'preco_custo'               => $precoCusto,
            'tipo'                      => in_array($tipo, ['salgado_diario', 'industrializado_continuo']) ? $tipo : 'salgado_diario',
            'fracionado_salgado_grande' => $fracionadoSalgadoGrande,
            'turno_disponibilidade'     => in_array($turnoDisponibilidade, ['matutino', 'vespertino', 'ambos']) ? $turnoDisponibilidade : 'ambos',
            'estoque_minimo'            => max(0, $estoqueMinimo),
            'status_pausa'              => ($statusPausa === 'pausado') ? 'pausado' : 'ativo'
        ];
        if ($id <= 0) {
            $dados['estoque_atual'] = max(0, $estoqueAtual);
        }

        // Processa upload de imagem opcional do produto
        $fotoUrl = $this->uploadImagem('foto', 'prod');
        if ($fotoUrl !== null) {
            $dados['foto_url'] = $fotoUrl;
        }

        $usuarioId = Auth::id();

        if ($id > 0) {
            Produto::atualizar($id, $dados, is_array($alergenosIds) ? $alergenosIds : [], $usuarioId, $fornecedoresIds);
            Session::setFlash('success', "Produto [{$descricao}] atualizado com sucesso.");
        } else {
            Produto::criar($dados, is_array($alergenosIds) ? $alergenosIds : [], $usuarioId, $fornecedoresIds);
            Session::setFlash('success', "Produto [{$descricao}] cadastrado com sucesso no cardápio.");
        }

        $this->redirect('/admin/produtos');
    }

    /**
     * Alterna rapidamente o status de pausa ("ativo" <-> "pausado")
     */
    public function produtosTogglePausa(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Token CSRF inválido.'], 403);
            }
            Session::setFlash('danger', 'Validação de segurança expirou.');
            $this->redirect('/admin/produtos');
            return;
        }

        $id = (int)$this->input('id', 0);
        $novoStatus = Produto::togglePausa($id, Auth::id());

        if (!$novoStatus) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Produto não encontrado.'], 404);
            }
            Session::setFlash('danger', 'Produto não encontrado.');
            $this->redirect('/admin/produtos');
            return;
        }

        if ($this->isAjax()) {
            $this->json([
                'success'     => true,
                'novo_status' => $novoStatus,
                'label'       => ucfirst($novoStatus)
            ]);
        }

        $msg = ($novoStatus === 'ativo') ? 'Produto ativado para vendas.' : 'Produto pausado temporariamente no cardápio.';
        Session::setFlash('info', $msg);
        $this->redirect('/admin/produtos');
    }

    /**
     * Exclusão lógica de produto
     */
    public function produtosExcluir(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/produtos');
            return;
        }

        $id = (int)$this->input('id', 0);
        $produto = Produto::buscarPorId($id);

        if (!$produto) {
            Session::setFlash('danger', 'Produto não encontrado.');
            $this->redirect('/admin/produtos');
            return;
        }

        Produto::excluir($id, Auth::id());
        Session::setFlash('success', "Produto [{$produto['descricao']}] inativado com sucesso (exclusão lógica preservada).");
        $this->redirect('/admin/produtos');
    }

    // =========================================================================
    // COLABORADORES (PROFESSORES E FUNCIONÁRIOS)
    // =========================================================================

    /**
     * Listagem e gestão de colaboradores
     */
    public function colaboradores(): void
    {
        $busca = (string)$this->input('busca', '');
        $filtrar = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));
        $jaFiltrado = $filtrar || !empty($busca) || isset($_GET['pagina']);

        $paginaAtual    = max(1, (int)$this->input('pagina', 1));
        $itensPorPagina = Configuracao::getItensPorPagina();

        if ($jaFiltrado) {
            $totalColabs  = Colaborador::contarTodos(false, $busca);
            $totalPaginas = max(1, (int)ceil($totalColabs / $itensPorPagina));
            if ($paginaAtual > $totalPaginas) {
                $paginaAtual = $totalPaginas;
            }
            $offset = ($paginaAtual - 1) * $itensPorPagina;
            $colaboradores = Colaborador::listarTodos(false, $busca, $itensPorPagina, $offset);
        } else {
            $totalColabs  = 0;
            $totalPaginas = 1;
            $colaboradores = [];
        }

        $usuario = Auth::user();

        $this->render('admin/colaboradores', [
            'pageTitle'      => 'Colaboradores Escolares',
            'pageHeading'    => 'Colaboradores e Professores',
            'activeMenu'     => 'colaboradores',
            'colaboradores'  => $colaboradores,
            'busca'          => $busca,
            'paginaAtual'    => $paginaAtual,
            'totalPaginas'   => $totalPaginas,
            'totalRegistros' => $totalColabs,
            'itensPorPagina' => $itensPorPagina,
            'jaFiltrado'     => $jaFiltrado,
            'usuario'        => $usuario,
            'user'           => $usuario
        ], 'admin');
    }

    /**
     * Criação ou atualização de colaborador
     */
    public function colaboradoresSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/colaboradores');
            return;
        }

        $id                 = (int)$this->input('id', 0);
        $matriculaFuncional = strtoupper(trim((string)$this->input('matricula_funcional', '')));
        $nome               = trim((string)$this->input('nome', ''));
        $cargo              = trim((string)$this->input('cargo', ''));
        $ativo              = (int)$this->input('ativo', 1);

        if (empty($matriculaFuncional) || empty($nome) || empty($cargo)) {
            Session::setFlash('danger', 'Matrícula funcional, nome completo e cargo são obrigatórios.');
            $this->redirect('/admin/colaboradores');
            return;
        }

        // Valida unicidade da matrícula funcional
        $existente = Colaborador::buscarPorMatricula($matriculaFuncional, $id > 0 ? $id : null);
        if ($existente) {
            Session::setFlash('danger', "A matrícula funcional [{$matriculaFuncional}] já está cadastrada para o colaborador [{$existente['nome']}].");
            $this->redirect('/admin/colaboradores');
            return;
        }

        $dados = [
            'matricula_funcional' => $matriculaFuncional,
            'nome'                => $nome,
            'cargo'               => $cargo,
            'ativo'               => $ativo
        ];

        // Processa upload de foto de identificação para o PDV
        $fotoUrl = $this->uploadImagem('foto', 'colab');
        if ($fotoUrl !== null) {
            $dados['foto_url'] = $fotoUrl;
        }

        $usuarioId = Auth::id();

        if ($id > 0) {
            Colaborador::atualizar($id, $dados, $usuarioId);
            Session::setFlash('success', "Colaborador [{$nome}] atualizado com sucesso.");
        } else {
            Colaborador::criar($dados, $usuarioId);
            Session::setFlash('success', "Colaborador [{$nome}] cadastrado com sucesso.");
        }

        $this->redirect('/admin/colaboradores?filtrar=1');
    }

    /**
     * Alterna o status ativo de um colaborador
     */
    public function colaboradoresToggleAtivo(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou.');
            $this->redirect('/admin/colaboradores');
            return;
        }

        $id = (int)$this->input('id', 0);
        $novoStatus = Colaborador::toggleAtivo($id, Auth::id());

        if ($novoStatus === null) {
            Session::setFlash('danger', 'Colaborador não encontrado.');
        } else {
            $msg = $novoStatus ? 'Colaborador ativado com sucesso.' : 'Colaborador inativado com sucesso.';
            Session::setFlash('info', $msg);
        }

        $this->redirect('/admin/colaboradores?filtrar=1');
    }

    /**
     * Exclusão lógica de colaborador
     */
    public function colaboradoresExcluir(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/colaboradores');
            return;
        }

        $id = (int)$this->input('id', 0);
        $colaborador = Colaborador::buscarPorId($id);

        if (!$colaborador) {
            Session::setFlash('danger', 'Colaborador não encontrado.');
            $this->redirect('/admin/colaboradores');
            return;
        }

        Colaborador::excluir($id, Auth::id());
        Session::setFlash('success', "Colaborador [{$colaborador['nome']}] removido com sucesso (histórico preservado).");
        $this->redirect('/admin/colaboradores?filtrar=1');
    }

    // =========================================================================
    // FORNECEDORES PARCEIROS
    // =========================================================================

    /**
     * Listagem e gestão de fornecedores parceiros
     */
    public function fornecedores(): void
    {
        $busca = (string)$this->input('busca', '');
        $status = (string)$this->input('status', '');
        $filtrar = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));
        $jaFiltrado = $filtrar || !empty($busca) || $status !== '' || isset($_GET['pagina']);

        $paginaAtual = max(1, (int)$this->input('pagina', 1));
        $itensPorPagina = Configuracao::getItensPorPagina();

        if ($jaFiltrado) {
            $totalFornecedores = Fornecedor::contarTodos($status, $busca);
            $totalPaginas = max(1, (int)ceil($totalFornecedores / $itensPorPagina));
            if ($paginaAtual > $totalPaginas) {
                $paginaAtual = $totalPaginas;
            }
            $offset = ($paginaAtual - 1) * $itensPorPagina;
            $fornecedores = Fornecedor::listarTodos($status, $busca, $itensPorPagina, $offset);
        } else {
            $totalFornecedores = 0;
            $totalPaginas = 1;
            $fornecedores = [];
        }

        $totalAtivos = Fornecedor::contarTodos('1', '');
        $totalGeral = Fornecedor::contarTodos('', '');
        $produtosCatalogo = Produto::listarTodos();
        $todosFornecedoresAtivos = Fornecedor::listarTodos('1', '');
        $usuario = Auth::user();

        $this->render('admin/fornecedores', [
            'pageTitle'               => 'Fornecedores Parceiros',
            'pageHeading'             => 'Gestão de Fornecedores',
            'activeMenu'              => 'fornecedores',
            'fornecedores'            => $fornecedores,
            'todosFornecedoresAtivos' => $todosFornecedoresAtivos,
            'produtosCatalogo'        => $produtosCatalogo,
            'busca'             => $busca,
            'status'            => $status,
            'jaFiltrado'        => $jaFiltrado,
            'paginaAtual'       => $paginaAtual,
            'totalPaginas'      => $totalPaginas,
            'totalRegistros'    => $totalFornecedores,
            'totalAtivos'       => $totalAtivos,
            'totalGeral'        => $totalGeral,
            'itensPorPagina'    => $itensPorPagina,
            'usuario'           => $usuario,
            'user'              => $usuario
        ], 'admin');
    }

    /**
     * Salva ou atualiza um fornecedor parceiro
     */
    public function fornecedoresSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/fornecedores');
            return;
        }

        $id = (int)$this->input('id', 0);
        $nomeFantasia = trim((string)$this->input('nome_fantasia', ''));
        $razaoSocial = trim((string)$this->input('razao_social', ''));
        $cnpjCpf = trim((string)$this->input('cnpj_cpf', ''));
        $telefone = trim((string)$this->input('telefone', ''));
        $email = trim((string)$this->input('email', ''));
        $contato = trim((string)$this->input('contato_responsavel', ''));
        $endereco = trim((string)$this->input('endereco', ''));
        $observacoes = trim((string)$this->input('observacoes', ''));
        $ativo = (int)$this->input('ativo', 1);
        $sincronizarProdutos = ((int)$this->input('sincronizar_produtos', 0) === 1) || isset($_POST['produtos']);
        $produtosIdsRaw = $_POST['produtos'] ?? [];

        if (mb_strlen($nomeFantasia, 'UTF-8') < 2) {
            Session::setFlash('danger', 'O nome do fornecedor deve conter pelo menos 2 caracteres.');
            $this->redirect('/admin/fornecedores');
            return;
        }

        $dados = [
            'id'                  => $id,
            'nome_fantasia'       => $nomeFantasia,
            'razao_social'        => $razaoSocial !== '' ? $razaoSocial : $nomeFantasia,
            'cnpj_cpf'            => $cnpjCpf,
            'telefone'            => $telefone,
            'email'               => $email,
            'contato_responsavel' => $contato,
            'endereco'            => $endereco,
            'observacoes'         => $observacoes,
            'ativo'               => $ativo
        ];

        if ($sincronizarProdutos) {
            $dados['produtos_ids'] = is_array($produtosIdsRaw) ? array_map('intval', $produtosIdsRaw) : [];
        }

        Fornecedor::salvar($dados, Auth::id());

        $msg = ($id > 0)
            ? "Fornecedor [{$nomeFantasia}] atualizado com sucesso."
            : "Fornecedor [{$nomeFantasia}] cadastrado com sucesso.";
        Session::setFlash('success', $msg);

        $this->redirect('/admin/fornecedores?filtrar=1');
    }

    /**
     * Exclui um fornecedor (soft delete com preservação de integridade)
     */
    public function fornecedoresExcluir(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/fornecedores?filtrar=1');
            return;
        }

        $id = (int)$this->input('id', 0);
        $fornecedor = Fornecedor::buscarPorId($id);

        if (!$fornecedor) {
            Session::setFlash('danger', 'Fornecedor não encontrado.');
            $this->redirect('/admin/fornecedores?filtrar=1');
            return;
        }

        Fornecedor::excluir($id, Auth::id());
        Session::setFlash('success', "Fornecedor [{$fornecedor['nome_fantasia']}] removido com sucesso.");
        $this->redirect('/admin/fornecedores?filtrar=1');
    }

    /**
     * Emite e salva um recibo de pagamento para fornecedor
     */
    public function fornecedoresReciboSalvar(): void
    {
        $isAjax = $this->isAjax();
        $responderErro = function (string $mensagem, int $statusCode = 422) use ($isAjax): void {
            if ($isAjax) {
                $this->json([
                    'sucesso'  => false,
                    'mensagem' => $mensagem,
                ], $statusCode);
                return;
            }
            Session::setFlash('danger', $mensagem);
            $this->redirect('/admin/fornecedores?filtrar=1');
        };

        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            $responderErro('Validação de segurança expirou. Recarregue a página e tente novamente.', 403);
            return;
        }

        $fornecedorId = (int)$this->input('fornecedor_id', 0);
        $fornecedor = \App\Models\Fornecedor::buscarPorId($fornecedorId);

        if (!$fornecedor) {
            $responderErro('Fornecedor parceiro não localizado.', 404);
            return;
        }

        $valor = $this->parseMoney($this->input('valor', '0'));
        if ($valor <= 0) {
            $responderErro('O valor do pagamento deve ser maior que zero.', 422);
            return;
        }

        $dataPagamento = $this->sanitizeDate((string)$this->input('data_pagamento', ''), date('Y-m-d'));
        $formaPagamento = strtolower(trim((string)$this->input('forma_pagamento', 'pix')));
        if (!in_array($formaPagamento, ['pix', 'dinheiro'], true)) {
            $formaPagamento = 'pix';
        }

        $produtosVinculados = \App\Models\Fornecedor::listarProdutosVinculados($fornecedorId);
        $origemModalProdutos = ((int)$this->input('origem_modal_produtos', 0) === 1);
        $produtosIdsRaw = $_POST['produtos_ids'] ?? [];
        $produtosIdsSelecionados = is_array($produtosIdsRaw)
            ? array_values(array_unique(array_filter(array_map('intval', $produtosIdsRaw), static fn(int $id): bool => $id > 0)))
            : [];
        $descricaoInformada = trim((string)$this->input('descricao', ''));

        if (!empty($produtosVinculados)) {
            $selecionadosNomes = [];
            foreach ($produtosVinculados as $pv) {
                if (in_array((int)$pv['id'], $produtosIdsSelecionados, true)) {
                    $selecionadosNomes[] = (string)$pv['descricao'];
                }
            }

            if (!empty($selecionadosNomes)) {
                $descricao = \App\Models\FornecedorRecibo::formatarDescricaoProdutos($selecionadosNomes);
            } elseif ($origemModalProdutos || !empty($produtosIdsSelecionados) || $descricaoInformada === '') {
                $responderErro('Selecione ao menos um produto vinculado ao fornecedor para emitir o recibo.', 422);
                return;
            } else {
                $descricao = $descricaoInformada;
            }
        } else {
            $descricao = $descricaoInformada !== ''
                ? $descricaoInformada
                : ('Pagamento a Fornecedor — ' . $fornecedor['nome_fantasia']);
        }

        $observacoes = trim((string)$this->input('observacoes', ''));
        $imprimirDireto = (bool)$this->input('imprimir_direto', false);

        try {
            $reciboId = \App\Models\FornecedorRecibo::criar([
                'fornecedor_id'   => $fornecedorId,
                'valor'           => $valor,
                'data_pagamento'  => $dataPagamento,
                'forma_pagamento' => $formaPagamento,
                'descricao'       => $descricao,
                'observacoes'     => $observacoes,
            ], Auth::id());

            $recibo = \App\Models\FornecedorRecibo::buscarPorId($reciboId);
            $numRecibo = $recibo['numero_recibo'] ?? "REC-{$reciboId}";
            $mensagemSucesso = "Recibo {$numRecibo} emitido com sucesso! Valor: R$ " . number_format($valor, 2, ',', '.') . " ({$fornecedor['nome_fantasia']}).";
            $imprimirUrl = $this->getBaseUrl() . "/admin/fornecedores/recibo/{$reciboId}/imprimir";

            if ($isAjax) {
                $this->json([
                    'sucesso'         => true,
                    'recibo_id'       => $reciboId,
                    'numero_recibo'   => $numRecibo,
                    'descricao'       => $descricao,
                    'mensagem'        => $mensagemSucesso,
                    'imprimir_url'    => $imprimirUrl,
                    'imprimir_direto' => $imprimirDireto,
                ]);
                return;
            }

            Session::setFlash('success', $mensagemSucesso);

            if ($imprimirDireto) {
                $this->redirect("/admin/fornecedores/recibo/{$reciboId}/imprimir");
                return;
            }

            $this->redirect('/admin/fornecedores?filtrar=1');
        } catch (\Throwable $e) {
            $responderErro($this->mensagemErroSeguro($e, 'Não foi possível emitir o recibo do fornecedor.', 'ADMIN_RECIBO_SALVAR'), 500);
        }
    }

    /**
     * Renderiza o espelho A4 de impressão oficial do recibo de fornecedor
     */
    public function fornecedoresReciboImprimir(int $id): void
    {
        $recibo = \App\Models\FornecedorRecibo::buscarPorId($id);

        if (!$recibo) {
            Session::setFlash('danger', 'Recibo de pagamento não encontrado.');
            $this->redirect('/admin/fornecedores?filtrar=1');
            return;
        }

        $fornecedor = \App\Models\Fornecedor::buscarPorId((int)$recibo['fornecedor_id']);
        $valorExtenso = \App\Models\FornecedorRecibo::valorPorExtenso((float)$recibo['valor']);

        $this->render('admin/recibo_fornecedor_pdf', [
            'recibo'       => $recibo,
            'fornecedor'   => $fornecedor,
            'valorExtenso' => $valorExtenso,
            'isPdf'        => false,
        ], null);
    }

    /**
     * Retorna lista de recibos de um fornecedor em formato JSON para o modal de histórico
     */
    public function fornecedoresRecibosJson(): void
    {
        $fornecedorId = (int)$this->input('fornecedor_id', 0);
        $recibos = \App\Models\FornecedorRecibo::listar([
            'fornecedor_id' => $fornecedorId > 0 ? $fornecedorId : null,
            'limit'         => 50
        ]);

        $this->json([
            'sucesso' => true,
            'recibos' => $recibos
        ]);
    }

    /**
     * Exclui (soft delete) um recibo de fornecedor
     */
    public function fornecedoresReciboExcluir(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/fornecedores?filtrar=1');
            return;
        }

        $id = (int)$this->input('id', 0);
        $recibo = \App\Models\FornecedorRecibo::buscarPorId($id);

        if (!$recibo) {
            Session::setFlash('danger', 'Recibo não encontrado.');
            $this->redirect('/admin/fornecedores?filtrar=1');
            return;
        }

        $motivo = trim((string)$this->input('motivo', ''));
        \App\Models\FornecedorRecibo::excluir($id, Auth::id(), $motivo !== '' ? $motivo : null, Auth::getClientIp());
        Session::setFlash('success', "Recibo [{$recibo['numero_recibo']}] cancelado/estornado com sucesso.");
        $this->redirect('/admin/fornecedores?filtrar=1');
    }

    // =========================================================================
    // TURMAS ESCOLARES
    // =========================================================================

    /**
     * Listagem e gestão de turmas
     */
    public function turmas(): void
    {
        $turno = (string)$this->input('turno', '');
        $busca = (string)$this->input('busca', '');
        $filtrar = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));
        $jaFiltrado = $filtrar || !empty($busca) || !empty($turno) || isset($_GET['pagina']);

        $paginaAtual    = max(1, (int)$this->input('pagina', 1));
        $itensPorPagina = Configuracao::getItensPorPagina();

        if ($jaFiltrado) {
            $totalTurmas  = Turma::contarTodas($turno, $busca);
            $totalPaginas = max(1, (int)ceil($totalTurmas / $itensPorPagina));
            if ($paginaAtual > $totalPaginas) {
                $paginaAtual = $totalPaginas;
            }
            $offset = ($paginaAtual - 1) * $itensPorPagina;
            $turmas = Turma::listarTodas($turno, $busca, $itensPorPagina, $offset);
        } else {
            $totalTurmas  = 0;
            $totalPaginas = 1;
            $turmas       = [];
        }

        $usuario = Auth::user();

        $this->render('admin/turmas', [
            'pageTitle'      => 'Turmas Escolares',
            'pageHeading'    => 'Turmas e Agrupamentos Escolares',
            'activeMenu'     => 'turmas',
            'turmas'         => $turmas,
            'turno'          => $turno,
            'busca'          => $busca,
            'paginaAtual'    => $paginaAtual,
            'totalPaginas'   => $totalPaginas,
            'totalRegistros' => $totalTurmas,
            'itensPorPagina' => $itensPorPagina,
            'jaFiltrado'     => $jaFiltrado,
            'usuario'        => $usuario,
            'user'           => $usuario
        ], 'admin');
    }

    /**
     * Criação ou atualização de turma
     */
    public function turmasSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/turmas');
            return;
        }

        $id             = (int)$this->input('id', 0);
        $serie          = trim((string)$this->input('serie', ''));
        $nomeTurma      = trim((string)$this->input('nome_turma', ''));
        $turno          = (string)$this->input('turno', 'matutino');
        $ordemImpressao = (int)$this->input('ordem_impressao', 0);

        if (empty($serie) || empty($nomeTurma)) {
            Session::setFlash('danger', 'Série e Nome da Turma são campos obrigatórios.');
            $this->redirect('/admin/turmas');
            return;
        }

        $dados = [
            'serie'           => $serie,
            'nome_turma'      => $nomeTurma,
            'turno'           => in_array($turno, ['matutino', 'vespertino']) ? $turno : 'matutino',
            'ordem_impressao' => max(0, $ordemImpressao)
        ];

        $usuarioId = Auth::id();

        if ($id > 0) {
            Turma::atualizar($id, $dados, $usuarioId);
            Session::setFlash('success', "Turma [{$nomeTurma}] atualizada com sucesso.");
        } else {
            Turma::criar($dados, $usuarioId);
            Session::setFlash('success', "Turma [{$nomeTurma}] cadastrada com sucesso.");
        }

        $this->redirect('/admin/turmas?filtrar=1');
    }

    /**
     * Exclusão lógica de turma
     */
    public function turmasExcluir(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/turmas');
            return;
        }

        $id = (int)$this->input('id', 0);
        $turma = Turma::buscarPorId($id);

        if (!$turma) {
            Session::setFlash('danger', 'Turma não encontrada.');
            $this->redirect('/admin/turmas');
            return;
        }

        $totalAlunos = Turma::contarAlunosVinculados($id);
        if ($totalAlunos > 0) {
            Session::setFlash('warning', "A turma [{$turma['nome_turma']}] possui {$totalAlunos} aluno(s) vinculado(s) e não pode ser excluída. Remaneje os alunos antes.");
            $this->redirect('/admin/turmas');
            return;
        }

        Turma::excluir($id, Auth::id());
        Session::setFlash('success', "Turma [{$turma['nome_turma']}] removida com sucesso (histórico preservado).");
        $this->redirect('/admin/turmas?filtrar=1');
    }

    // =========================================================================
    // IMPORTAÇÃO ESCOLAR EM LOTE (Fase 8 — FSD Área 7 & Módulo 9.1)
    // =========================================================================

    /**
     * Tela inicial de importação escolar em lote
     */
    public function importacaoEscolar(): void
    {
        $usuario = Auth::user();
        $previa  = Session::get('_import_previa', null);
        $arquivoTemp = Session::get('_import_temp_file', null);

        // Se não houver arquivo físico correspondente ao temp, limpa a prévia
        if ($arquivoTemp && !file_exists($arquivoTemp)) {
            Session::remove('_import_previa');
            Session::remove('_import_temp_file');
            $previa = null;
        }

        $this->render('admin/importacao_escolar', [
            'pageTitle'   => 'Importação Escolar em Lote',
            'pageHeading' => 'Carga e Atualização de Alunos e Turmas',
            'activeMenu'  => 'importacao',
            'usuario'     => $usuario,
            'user'        => $usuario,
            'previa'      => $previa
        ], 'admin');
    }

    /**
     * Processa upload e executa a conferência prévia (dry-run)
     */
    public function importacaoEscolarAnalisar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        if (!isset($_FILES['planilha']) || !is_array($_FILES['planilha']) || $_FILES['planilha']['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('danger', 'Selecione um arquivo CSV válido para realizar a importação.');
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        $file = $_FILES['planilha'];

        // Limite de 10 MB
        if ($file['size'] > 10 * 1024 * 1024) {
            Session::setFlash('danger', 'O arquivo excede o limite máximo permitido de 10 MB.');
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            Session::setFlash('danger', 'Formato de arquivo inválido. A importação suporta planilhas em formato CSV.');
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        // Salva temporariamente em storage/uploads/private/
        $privDir = dirname(__DIR__, 2) . '/storage/uploads/private';
        if (!is_dir($privDir)) {
            mkdir($privDir, 0750, true);
        }

        $tempNome = 'temp_previa_' . uniqid() . '_' . bin2hex(random_bytes(4)) . '.csv';
        $tempPath = $privDir . '/' . $tempNome;

        if (!move_uploaded_file($file['tmp_name'], $tempPath)) {
            Session::setFlash('danger', 'Falha ao processar arquivo temporário no servidor.');
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        // Executa análise prévia
        $previa = SpreadsheetService::analisarArquivo($tempPath);

        if (!$previa['valido']) {
            @unlink($tempPath);
            Session::setFlash('danger', implode('<br>', $previa['erros_estruturais']));
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        Session::set('_import_temp_file', $tempPath);
        Session::set('_import_previa', $previa);

        Session::setFlash('info', "Análise concluída: {$previa['linhas_validas']} linha(s) apta(s) para importação.");
        $this->redirect('/admin/importacao-escolar');
    }

    /**
     * Confirmação da conferência prévia e execução da importação atômica
     */
    public function importacaoEscolarProcessar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        $tempPath = Session::get('_import_temp_file');
        if (!$tempPath || !file_exists($tempPath)) {
            Session::setFlash('danger', 'Nenhuma conferência prévia ativa para processar. Envie a planilha novamente.');
            $this->redirect('/admin/importacao-escolar');
            return;
        }

        try {
            $resultado = SpreadsheetService::processarImportacao($tempPath, Auth::id());

            // Remove o arquivo temporário da prévia
            @unlink($tempPath);
            Session::remove('_import_temp_file');
            Session::remove('_import_previa');

            $msg = "Importação concluída com sucesso! Processados: {$resultado['linhas_processadas']} registro(s). ";
            $msg .= "({$resultado['novos_alunos']} novos alunos, {$resultado['alunos_atualizados']} alunos atualizados, ";
            $msg .= "{$resultado['novos_responsaveis']} novos responsáveis, {$resultado['novas_turmas']} novas turmas).";

            Session::setFlash('success', $msg);
            $this->redirect('/admin/alunos');
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Erro ao processar a importação escolar.', 'ADMIN_IMPORTACAO_ESCOLAR'));
            $this->redirect('/admin/importacao-escolar');
        }
    }

    /**
     * Cancela a conferência prévia atual e limpa a sessão
     */
    public function importacaoEscolarCancelar(): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf()) {
                return;
            }
        }

        $tempPath = Session::get('_import_temp_file');
        if ($tempPath && file_exists($tempPath)) {
            @unlink($tempPath);
        }
        Session::remove('_import_temp_file');
        Session::remove('_import_previa');

        Session::setFlash('info', 'Conferência prévia cancelada.');
        $this->redirect('/admin/importacao-escolar');
    }

    /**
     * Download do modelo CSV oficial de importação de alunos
     */
    public function importacaoEscolarModelo(): void
    {
        $csv = SpreadsheetService::gerarModeloCsv();
        $filename = 'modelo_importacao_alunos_monteiro_lobato.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($csv));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $csv;
        exit;
    }

    // =========================================================================
    // GESTÃO DE ALUNOS (Fase 8 — FSD Área 7 & Módulo 9.6)
    // =========================================================================

    /**
     * Listagem e busca de alunos com filtros
     */
    public function alunos(): void
    {
        $busca    = (string)$this->input('busca', '');
        $turmaId  = (int)$this->input('turma_id', 0);
        $turno    = (string)$this->input('turno', '');
        $status   = (string)$this->input('status', 'ativos');
        $filtrar  = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));

        // Carga sob demanda: ativa ao clicar em 'Filtrar' ou ao interagir com filtros/paginação
        $jaFiltrado = $filtrar || !empty($busca) || $turmaId > 0 || !empty($turno) || (isset($_GET['status']) && $_GET['status'] !== 'ativos') || isset($_GET['pagina']);

        $filtros = [
            'busca'    => $busca,
            'turma_id' => $turmaId,
            'turno'    => $turno,
            'status'   => in_array($status, ['ativos', 'inativos', 'todos']) ? $status : 'ativos'
        ];

        $paginaAtual    = max(1, (int)$this->input('pagina', 1));
        $itensPorPagina = Configuracao::getItensPorPagina();

        if ($jaFiltrado) {
            $totalAlunos  = Aluno::contarTodos($filtros);
            $totalPaginas = max(1, (int)ceil($totalAlunos / $itensPorPagina));
            if ($paginaAtual > $totalPaginas) {
                $paginaAtual = $totalPaginas;
            }
            $offset = ($paginaAtual - 1) * $itensPorPagina;
            $alunos = Aluno::listarTodos($filtros, $itensPorPagina, $offset);
        } else {
            $totalAlunos  = 0;
            $totalPaginas = 1;
            $alunos       = [];
        }

        $turmas       = Turma::listarTodas();
        $responsaveis = Responsavel::listarParaSelecao();
        $alergenos    = RestricaoAlimentar::listarTodas();
        $usuario      = Auth::user();

        $this->render('admin/alunos', [
            'pageTitle'      => 'Alunos e Matrículas',
            'pageHeading'    => 'Gestão de Alunos e Matrículas',
            'activeMenu'     => 'alunos',
            'usuario'        => $usuario,
            'user'           => $usuario,
            'alunos'         => $alunos,
            'turmas'         => $turmas,
            'responsaveis'   => $responsaveis,
            'alergenos'      => $alergenos,
            'filtros'        => $filtros,
            'jaFiltrado'     => $jaFiltrado,
            'paginaAtual'    => $paginaAtual,
            'totalPaginas'   => $totalPaginas,
            'totalRegistros' => $totalAlunos,
            'itensPorPagina' => $itensPorPagina
        ], 'admin');
    }

    /**
     * Salva ou atualiza os dados cadastrais de um aluno
     */
    public function alunosSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/alunos');
            return;
        }

        $id            = (int)$this->input('id', 0);
        $matricula     = trim((string)$this->input('matricula', ''));
        $nome          = trim((string)$this->input('nome', ''));
        $turmaId       = (int)$this->input('turma_id', 0);
        $responsavelId = (int)$this->input('responsavel_id', 0);
        $turno         = (string)$this->input('turno', 'matutino');
        $alergenos     = (array)($this->input('alergenos', []) ?: []);

        if (empty($matricula) || empty($nome) || $turmaId <= 0 || $responsavelId <= 0) {
            Session::setFlash('danger', 'Matrícula, Nome do Aluno, Turma e Responsável são campos obrigatórios.');
            $this->redirect('/admin/alunos');
            return;
        }

        // Verifica unicidade de matrícula
        $existente = Aluno::buscarPorMatricula($matricula, true);
        if ($existente && (int)$existente['id'] !== $id) {
            Session::setFlash('danger', "A matrícula [{$matricula}] já pertence a outro aluno cadastrado.");
            $this->redirect('/admin/alunos');
            return;
        }

        $dados = [
            'matricula'      => $matricula,
            'nome'           => $nome,
            'turma_id'       => $turmaId,
            'responsavel_id' => $responsavelId,
            'turno'          => in_array($turno, ['matutino', 'vespertino']) ? $turno : 'matutino',
            'alergenos'      => array_map('intval', $alergenos)
        ];

        $usuarioId = Auth::id();

        if ($id > 0) {
            Aluno::atualizar($id, $dados, $usuarioId);
            Session::setFlash('success', "Aluno [{$nome}] atualizado com sucesso.");
        } else {
            Aluno::criar($dados, $usuarioId);
            Session::setFlash('success', "Aluno [{$nome}] cadastrado com sucesso.");
        }

        $this->redirect('/admin/alunos?filtrar=1');
    }

    /**
     * Inativação lógica do aluno (bloqueia agendamentos mantendo históricos)
     */
    public function alunosInativar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/alunos');
            return;
        }

        $id = (int)$this->input('id', 0);
        $aluno = Aluno::buscarPorId($id);

        if (!$aluno) {
            Session::setFlash('danger', 'Aluno não encontrado.');
            $this->redirect('/admin/alunos');
            return;
        }

        Aluno::inativar($id, Auth::id());
        Session::setFlash('success', "Aluno [{$aluno['nome']}] foi inativado. Novos agendamentos foram bloqueados.");
        $this->redirect('/admin/alunos?filtrar=1');
    }

    /**
     * Reativa um aluno inativo
     */
    public function alunosReativar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/alunos');
            return;
        }

        $id = (int)$this->input('id', 0);
        $aluno = Aluno::buscarPorId($id);

        if (!$aluno) {
            Session::setFlash('danger', 'Aluno não encontrado.');
            $this->redirect('/admin/alunos');
            return;
        }

        Aluno::reativar($id, Auth::id());
        Session::setFlash('success', "Aluno [{$aluno['nome']}] reativado com sucesso.");
        $this->redirect('/admin/alunos?filtrar=1');
    }

    /**
     * Busca rápida em JSON de responsáveis para seleção em /admin/alunos
     */
    public function alunosBuscarResponsaveis(): void
    {
        $termo = trim((string)$this->input('q', ''));
        $responsaveis = Responsavel::listarParaSelecao($termo, 100);
        $this->json([
            'sucesso'      => true,
            'responsaveis' => $responsaveis
        ]);
    }

    // =========================================================================
    // GESTÃO DE USUÁRIOS DA EQUIPE DA CANTINA (LOG-09 / Fase 29)
    // =========================================================================

    /**
     * Tela de gerenciamento de usuários internos (operadores e administradores)
     */
    public function equipe(): void
    {
        $busca = trim((string)$this->input('busca', ''));
        $usuarios = Usuario::listarTodos(false, $busca);
        $todosParaResumo = ($busca === '') ? $usuarios : Usuario::listarTodos(false, '');

        $resumo = [
            'total'           => count($todosParaResumo),
            'ativos'          => 0,
            'administradores' => 0,
            'operadores'      => 0,
        ];
        foreach ($todosParaResumo as $u) {
            if (!empty($u['ativo'])) {
                $resumo['ativos']++;
            }
            if (($u['perfil'] ?? '') === 'administrador') {
                $resumo['administradores']++;
            } else {
                $resumo['operadores']++;
            }
        }

        $usuarioAtual = Auth::user();
        $this->render('admin/equipe', [
            'pageTitle'   => 'Equipe & Usuários da Cantina',
            'pageHeading' => 'Equipe & Usuários da Cantina',
            'activeMenu'  => 'equipe',
            'usuarios'    => $usuarios,
            'resumo'      => $resumo,
            'busca'       => $busca,
            'usuario'     => $usuarioAtual,
            'user'        => $usuarioAtual
        ], 'admin');
    }

    /**
     * Criação ou edição de usuário da equipe
     */
    public function equipeSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/equipe');
            return;
        }

        $id      = (int)$this->input('id', 0);
        $usuario = strtolower(trim((string)$this->input('usuario', '')));
        $nome    = trim((string)$this->input('nome', ''));
        $email   = trim((string)$this->input('email', ''));
        $perfil  = trim((string)$this->input('perfil', 'operador'));
        $ativo   = (int)$this->input('ativo', 1) === 1 ? 1 : 0;
        $senha   = (string)$this->input('senha', '');

        if ($usuario === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $usuario)) {
            Session::setFlash('danger', 'Informe um identificador de usuário válido (3 a 50 caracteres: letras, números, ".", "_" ou "-").');
            $this->redirect('/admin/equipe');
            return;
        }

        if ($nome === '' || mb_strlen($nome, 'UTF-8') < 3) {
            Session::setFlash('danger', 'O nome completo do integrante da equipe é obrigatório.');
            $this->redirect('/admin/equipe');
            return;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('danger', 'Informe um endereço de e-mail válido.');
            $this->redirect('/admin/equipe');
            return;
        }

        if (!in_array($perfil, ['operador', 'administrador'], true)) {
            $perfil = 'operador';
        }

        $usuarioModel = new Usuario();
        $duplicado = $usuarioModel->findByUsuario($usuario);
        if ($duplicado && (int)$duplicado['id'] !== $id) {
            Session::setFlash('danger', "O identificador de login [{$usuario}] já está em uso.");
            $this->redirect('/admin/equipe');
            return;
        }

        $operadorAtualId = Auth::id();
        $ip = Auth::getClientIp();

        try {
            if ($id > 0) {
                if ($operadorAtualId !== null && $id === $operadorAtualId && ($perfil !== 'administrador' || $ativo !== 1)) {
                    throw new \DomainException('Você não pode rebaixar ou inativar o seu próprio usuário enquanto estiver logado.');
                }
                if ($senha !== '' && mb_strlen($senha, 'UTF-8') < 8) {
                    throw new \InvalidArgumentException('A nova senha deve possuir no mínimo 8 caracteres.');
                }

                Usuario::atualizarDados($id, [
                    'usuario' => $usuario,
                    'nome'    => $nome,
                    'email'   => $email,
                    'perfil'  => $perfil,
                    'ativo'   => $ativo,
                    'senha'   => $senha !== '' ? $senha : null
                ], $operadorAtualId);

                if ($operadorAtualId) {
                    Auditoria::registrar(
                        $operadorAtualId,
                        Auditoria::ACAO_GESTAO_EQUIPE,
                        'usuarios',
                        $id,
                        "Atualização cadastral do usuário {$usuario} ({$perfil}, ativo={$ativo}).",
                        $ip
                    );
                }
                Session::setFlash('success', "Usuário [{$nome}] atualizado com sucesso.");
            } else {
                if (mb_strlen($senha, 'UTF-8') < 8) {
                    throw new \InvalidArgumentException('A senha inicial é obrigatória e deve ter no mínimo 8 caracteres.');
                }

                $novoId = $usuarioModel->createUsuario([
                    'usuario' => $usuario,
                    'nome'    => $nome,
                    'email'   => $email,
                    'senha'   => $senha,
                    'perfil'  => $perfil,
                    'ativo'   => $ativo
                ], $operadorAtualId);

                if ($operadorAtualId) {
                    Auditoria::registrar(
                        $operadorAtualId,
                        Auditoria::ACAO_GESTAO_EQUIPE,
                        'usuarios',
                        $novoId,
                        "Criação do usuário da equipe {$usuario} ({$perfil}).",
                        $ip
                    );
                }
                Session::setFlash('success', "Usuário [{$nome}] cadastrado com sucesso.");
            }
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível salvar os dados do usuário.', 'ADMIN_EQUIPE_SALVAR'));
        }

        $this->redirect('/admin/equipe');
    }

    /**
     * Ativa ou inativa um usuário da equipe
     */
    public function equipeToggleAtivo(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/equipe');
            return;
        }

        $id = (int)$this->input('id', 0);
        $operadorAtualId = Auth::id();
        if ($id <= 0) {
            Session::setFlash('danger', 'Usuário inválido.');
            $this->redirect('/admin/equipe');
            return;
        }

        if ($operadorAtualId !== null && $id === $operadorAtualId) {
            Session::setFlash('danger', 'Você não pode inativar o seu próprio usuário em uso.');
            $this->redirect('/admin/equipe');
            return;
        }

        try {
            $alvo = Usuario::buscarPorId($id);
            if (!$alvo) {
                throw new \DomainException('Usuário não encontrado.');
            }
            $novoStatus = ((int)$alvo['ativo'] !== 1);
            Usuario::alternarAtivo($id, $novoStatus, $operadorAtualId);

            if ($operadorAtualId) {
                $statusTexto = $novoStatus ? 'ativado' : 'inativado';
                Auditoria::registrar(
                    $operadorAtualId,
                    Auditoria::ACAO_GESTAO_EQUIPE,
                    'usuarios',
                    $id,
                    "Usuário {$alvo['usuario']} {$statusTexto}.",
                    Auth::getClientIp()
                );
            }
            Session::setFlash('success', "Status do usuário [{$alvo['nome']}] atualizado.");
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível alterar o status do usuário.', 'ADMIN_EQUIPE_STATUS'));
        }

        $this->redirect('/admin/equipe');
    }

    /**
     * Exclusão lógica (soft delete) de usuário da equipe
     */
    public function equipeExcluir(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/equipe');
            return;
        }

        $id = (int)$this->input('id', 0);
        $operadorAtualId = Auth::id();
        if ($id <= 0) {
            Session::setFlash('danger', 'Usuário inválido.');
            $this->redirect('/admin/equipe');
            return;
        }

        if ($operadorAtualId !== null && $id === $operadorAtualId) {
            Session::setFlash('danger', 'Você não pode excluir o próprio usuário enquanto estiver conectado.');
            $this->redirect('/admin/equipe');
            return;
        }

        try {
            $alvo = Usuario::buscarPorId($id);
            if (!$alvo) {
                throw new \DomainException('Usuário não encontrado.');
            }
            Usuario::excluirLogicamente($id, $operadorAtualId);

            if ($operadorAtualId) {
                Auditoria::registrar(
                    $operadorAtualId,
                    Auditoria::ACAO_GESTAO_EQUIPE,
                    'usuarios',
                    $id,
                    "Exclusão lógica do usuário {$alvo['usuario']}.",
                    Auth::getClientIp()
                );
            }
            Session::setFlash('success', "Usuário [{$alvo['nome']}] removido da equipe ativa.");
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível excluir o usuário.', 'ADMIN_EQUIPE_EXCLUIR'));
        }

        $this->redirect('/admin/equipe');
    }

    /**
     * Troca segura da própria senha pelo administrador autenticado (validando a senha atual)
     */
    public function equipeAlterarSenha(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/equipe');
            return;
        }

        $usuarioId = (int)(Auth::id() ?? 0);
        $senhaAtual = (string)$this->input('senha_atual', '');
        $novaSenha = (string)$this->input('nova_senha', '');
        $confirmarSenha = (string)$this->input('confirmar_senha', '');

        if ($usuarioId <= 0 || $senhaAtual === '' || $novaSenha === '') {
            Session::setFlash('danger', 'Informe a senha atual e a nova senha.');
            $this->redirect('/admin/equipe');
            return;
        }

        if ($novaSenha !== $confirmarSenha) {
            Session::setFlash('danger', 'A confirmação da nova senha não confere.');
            $this->redirect('/admin/equipe');
            return;
        }

        try {
            Usuario::trocarPropriaSenha($usuarioId, $senhaAtual, $novaSenha);
            Session::regenerate(true);
            Auditoria::registrar(
                $usuarioId,
                Auditoria::ACAO_ALTERACAO_SENHA,
                'usuarios',
                $usuarioId,
                'Alteração da própria senha pelo usuário autenticado.',
                Auth::getClientIp()
            );
            Auth::logSecurityEvent('senha_equipe_alterada', Auth::username(), ['usuario_id' => $usuarioId]);
            Session::setFlash('success', 'Sua senha foi alterada com sucesso.');
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível alterar a sua senha.', 'ADMIN_EQUIPE_SENHA'));
        }

        $this->redirect('/admin/equipe');
    }

    /**
     * Redefinição administrativa de senha de outro usuário da equipe
     */
    public function equipeRedefinirSenha(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/equipe');
            return;
        }

        $id = (int)$this->input('id', 0);
        $novaSenha = (string)$this->input('nova_senha', '');
        $confirmarSenha = (string)$this->input('confirmar_senha', '');

        if ($id <= 0 || mb_strlen($novaSenha, 'UTF-8') < 8) {
            Session::setFlash('danger', 'Informe uma nova senha com pelo menos 8 caracteres.');
            $this->redirect('/admin/equipe');
            return;
        }

        if ($novaSenha !== $confirmarSenha) {
            Session::setFlash('danger', 'A confirmação da nova senha não confere.');
            $this->redirect('/admin/equipe');
            return;
        }

        try {
            $alvo = Usuario::buscarPorId($id);
            if (!$alvo) {
                throw new \DomainException('Usuário não encontrado.');
            }
            $usuarioModel = new Usuario();
            $usuarioModel->updatePassword($id, $novaSenha);

            $operadorAtualId = Auth::id();
            if ($operadorAtualId) {
                Auditoria::registrar(
                    $operadorAtualId,
                    Auditoria::ACAO_ALTERACAO_SENHA,
                    'usuarios',
                    $id,
                    "Redefinição administrativa de senha do usuário {$alvo['usuario']}.",
                    Auth::getClientIp()
                );
            }
            Auth::logSecurityEvent('senha_equipe_redefinida', $alvo['usuario'], ['alvo_id' => $id, 'por_id' => $operadorAtualId]);
            Session::setFlash('success', "Senha do usuário [{$alvo['nome']}] redefinida com sucesso.");
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível redefinir a senha.', 'ADMIN_EQUIPE_REDEFINIR'));
        }

        $this->redirect('/admin/equipe');
    }

    // =========================================================================
    // UTILITÁRIOS INTERNOS
    // =========================================================================

    /**
     * Processa upload seguro de imagem estática para a pasta pública
     * 
     * @param string $fileKey Nome do campo input do tipo file
     * @param string $prefixo Prefixo para o nome único do arquivo
     * @return string|null Caminho relativo do arquivo gravado ou null se nenhum arquivo válido enviado
     */
    private function uploadImagem(string $fileKey, string $prefixo = 'img'): ?string
    {
        if (!isset($_FILES[$fileKey]) || !is_array($_FILES[$fileKey])) {
            return null;
        }

        $file = $_FILES[$fileKey];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        // Limite de 10 MB conforme Seção 9.6 do FSD
        $maxTamanho = 10 * 1024 * 1024;
        if ($file['size'] > $maxTamanho) {
            Session::setFlash('danger', 'O arquivo de imagem excede o tamanho máximo permitido de 10 MB.');
            return null;
        }

        // Validação estrita de extensão
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $extensoesPermitidas, true)) {
            Session::setFlash('danger', 'Formato de imagem inválido. Formatos aceitos: JPG, PNG e WebP.');
            return null;
        }

        // Validação estrita de MIME type
        $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $mimesPermitidos, true)) {
            Session::setFlash('danger', 'Assinatura MIME de arquivo inválida.');
            return null;
        }

        // Se for upload de logo institucional, pode salvar em assets/img ou storage/uploads/public
        $diretorioDestino = dirname(__DIR__, 2) . '/storage/uploads/public';
        if (!is_dir($diretorioDestino)) {
            mkdir($diretorioDestino, 0755, true);
        }

        // Renomeação criptográfica (hash/UUID) para neutralizar execução remota
        $nomeAleatorio = $prefixo . '_' . bin2hex(random_bytes(12)) . '.' . $ext;
        $caminhoCompleto = $diretorioDestino . '/' . $nomeAleatorio;

        if (move_uploaded_file($file['tmp_name'], $caminhoCompleto)) {
            return 'storage/uploads/public/' . $nomeAleatorio;
        }

        return null;
    }

    /**
     * Visualização e Gestão do Calendário Escolar
     */
    public function calendario(): void
    {
        $semanaParam = $this->input('semana');
        $dataBase = null;
        if (!empty($semanaParam) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $semanaParam)) {
            $dataBase = $semanaParam;
        }

        $diasSemana = CalendarioEscolar::obterDiasSemanaLetiva('atual', null, $dataBase);

        // Identifica a segunda-feira da semana em visualização
        $primeiroDia = $diasSemana[0]['data'] ?? date('Y-m-d');
        $dtSegunda = new \DateTimeImmutable($primeiroDia);
        $semanaAnterior = $dtSegunda->modify('-7 days')->format('Y-m-d');
        $semanaProxima = $dtSegunda->modify('+7 days')->format('Y-m-d');
        $semanaAtualHoje = date('Y-m-d');

        $anoAtual = (int)$dtSegunda->format('Y');
        $excecoesAno = CalendarioEscolar::listarExcecoes($anoAtual);
        $metricas = CalendarioEscolar::contarMetricasAno($anoAtual);

        $this->render('admin/calendario', [
            'pageTitle'       => 'Calendário Escolar & Dias Letivos',
            'pageHeading'     => 'Calendário Escolar',
            'activeMenu'      => 'calendario',
            'diasSemana'      => $diasSemana,
            'semanaAnterior'  => $semanaAnterior,
            'semanaProxima'   => $semanaProxima,
            'semanaAtualHoje' => $semanaAtualHoje,
            'dataSelecionada' => $primeiroDia,
            'excecoesAno'     => $excecoesAno,
            'metricas'        => $metricas,
            'anoAtual'        => $anoAtual,
            'hoje'            => date('Y-m-d'),
        ], 'admin');
    }

    /**
     * Cadastra ou atualiza uma exceção no calendário letivo (Feriado, Recesso ou Férias)
     */
    public function calendarioSalvar(): void
    {
        if (!$this->validateCsrf()) {
            return;
        }

        $data = (string)$this->input('data');
        $tipo = (string)$this->input('tipo');
        $descricao = (string)$this->input('descricao');

        if (empty($data) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            Session::setFlash('warning', 'Data inválida para o calendário.');
            $this->redirect('/admin/calendario');
            return;
        }

        try {
            $res = CalendarioEscolar::salvarExcecao($data, $tipo, $descricao, (int)Auth::id());
            Session::setFlash('success', $res['mensagem']);
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível salvar a data no calendário.', 'ADMIN_CALENDARIO_SALVAR'));
        }

        $this->redirect('/admin/calendario?semana=' . urlencode($data));
    }

    /**
     * Remove uma exceção do calendário, restaurando o dia ao padrão regular
     */
    public function calendarioExcluir(): void
    {
        if (!$this->validateCsrf()) {
            return;
        }

        $data = (string)$this->input('data');

        if (empty($data) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            Session::setFlash('warning', 'Data inválida.');
            $this->redirect('/admin/calendario');
            return;
        }

        try {
            CalendarioEscolar::removerExcecao($data);
            Session::setFlash('success', 'Exceção removida com sucesso. A data ' . date('d/m/Y', strtotime($data)) . ' voltou a operar normalmente.');
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível remover a data do calendário.', 'ADMIN_CALENDARIO_EXCLUIR'));
        }

        $this->redirect('/admin/calendario?semana=' . urlencode($data));
    }

    /**
     * Executa a rotina de Cancelamento Emergencial em Lote para uma data
     */
    public function calendarioEmergencial(): void
    {
        if (!$this->validateCsrf()) {
            return;
        }

        $data = (string)$this->input('data');
        $motivo = (string)$this->input('motivo');

        if (empty($data) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            Session::setFlash('warning', 'Informe uma data válida para a suspensão emergencial.');
            $this->redirect('/admin/calendario');
            return;
        }

        if (empty(trim($motivo))) {
            Session::setFlash('warning', 'A justificativa para suspensão emergencial é obrigatória.');
            $this->redirect('/admin/calendario?semana=' . urlencode($data));
            return;
        }

        try {
            $res = CalendarioEscolar::cancelamentoEmergencial($data, $motivo, (int)Auth::id(), Auth::getClientIp());
            Session::setFlash('success', $res['mensagem']);
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível processar o cancelamento emergencial.', 'ADMIN_CALENDARIO_EMERGENCIAL'));
        }

        $this->redirect('/admin/calendario?semana=' . urlencode($data));
    }

    /**
     * Painel de Gestão de Contestações Bancárias e Negativados MED (FSD Módulo 7.3 & Tela 8.4)
     */
    public function contestacoes(): void
    {
        $usuario = Auth::user();
        $busca   = trim((string)$this->input('busca', ''));
        $status  = trim((string)$this->input('status', ''));
        $filtrar = (bool)$this->input('filtrar', false);
        $pagina  = max(1, (int)$this->input('pagina', 1));

        $itensPorPagina = Configuracao::getItensPorPagina();

        // Determina se houve interação com os filtros para carga sob demanda
        $jaFiltrado = $filtrar || !empty($busca) || (!empty($status) && $status !== 'todos') || isset($_GET['pagina']);

        $filtros = [];
        if (!empty($busca)) {
            $filtros['busca'] = $busca;
        }
        if (!empty($status)) {
            $filtros['status'] = $status;
        }

        if ($jaFiltrado) {
            $resultado = Responsavel::listarNegativadosMed($filtros, $pagina, $itensPorPagina);
        } else {
            $resultado = [
                'itens' => [],
                'total' => 0,
                'pagina' => 1,
                'total_paginas' => 1,
                'por_pagina' => $itensPorPagina
            ];
        }

        // Métricas do Stat-Strip
        $totalNegativados   = Responsavel::contarNegativadosMed();
        $totalSaldoDevedor  = Responsavel::somarSaldoDevedorMed();
        $historicoEventos   = TransacaoCarteira::listarHistoricoMed([], 15);
        $totalContestacoes  = (int)(Responsavel::fetchOne("SELECT COUNT(*) AS total FROM transacoes_carteira WHERE tipo_transacao = 'debito_contestacao_med'")['total'] ?? 0);
        $totalRegularizados = (int)(Responsavel::fetchOne("SELECT COUNT(*) AS total FROM logs_auditoria WHERE acao IN ('desbloqueio_med', 'quitacao_med')")['total'] ?? 0);

        // Monta estrutura de paginação
        $paginacao = [
            'pagina_atual'  => $resultado['pagina'],
            'total_paginas' => $resultado['total_paginas'],
            'total_itens'   => $resultado['total'],
            'itens_por_pag' => $resultado['por_pagina'],
            'url_base'      => '/admin/contestacoes'
        ];

        // Responsáveis para o dropdown de lançamento manual
        $responsaveisParaSelecao = Responsavel::listarParaSelecao();
        $dadosPix = Configuracao::obterDadosPix();

        // Pré-preenchimento opcional vindo do atalho "Estornar / Contestar" em /financeiro/recargas-pix
        $estornarCobrancaId = (int)$this->input('estornar_cobranca', 0);
        $preenchimentoEstorno = null;
        if ($estornarCobrancaId > 0) {
            $cobranca = \App\Models\CobrancaPix::buscarPorId($estornarCobrancaId);
            if ($cobranca && ($cobranca['status'] ?? '') === \App\Models\CobrancaPix::STATUS_PAGO) {
                $contaFamiliarId = (new Responsavel())->getContaFamiliarId((int)$cobranca['responsavel_id']);
                $respAlvo = Responsavel::buscarPorId($contaFamiliarId);
                if ($respAlvo) {
                    $jaNaLista = false;
                    foreach ($responsaveisParaSelecao as $itemResp) {
                        if ((int)($itemResp['id'] ?? 0) === $contaFamiliarId) {
                            $jaNaLista = true;
                            break;
                        }
                    }
                    if (!$jaNaLista) {
                        array_unshift($responsaveisParaSelecao, $respAlvo);
                    }

                    $dataAprovRaw = $cobranca['pago_em'] ?? $cobranca['created_at'] ?? '';
                    $dataAprovFmt = !empty($dataAprovRaw) ? date('d/m/Y H:i', strtotime((string)$dataAprovRaw)) : '';

                    $preenchimentoEstorno = [
                        'cobranca_id'      => (int)$cobranca['id'],
                        'responsavel_id'   => $contaFamiliarId,
                        'responsavel_nome' => (string)($respAlvo['nome'] ?? ''),
                        'valor'            => number_format((float)$cobranca['valor'], 2, '.', ''),
                        'valor_fmt'        => number_format((float)$cobranca['valor'], 2, ',', '.'),
                        'protocolo'        => (string)($cobranca['txid'] ?? ''),
                        'data_aprovacao'   => $dataAprovFmt,
                    ];
                }
            } elseif ($cobranca && ($cobranca['status'] ?? '') === \App\Models\CobrancaPix::STATUS_DEVOLVIDO_MED) {
                $txidAviso = (string)($cobranca['txid'] ?? ('#' . $estornarCobrancaId));
                Session::setFlash('warning', 'A recarga Pix ' . $txidAviso . ' já consta como estornada/contestada.');
            }
        }

        $this->render('admin/contestacoes', [
            'pageTitle'            => 'Contestações, Estornos Pix & Pendências (MED)',
            'pageHeading'          => 'Contestações, Estornos Pix & Pendências (MED)',
            'activeMenu'           => 'contestacoes',
            'jaFiltrado'           => $jaFiltrado,
            'negativados'          => $resultado['itens'],
            'familias'             => $resultado['itens'],
            'totalNegativados'     => $totalNegativados,
            'saldoDevedorTotal'    => $totalSaldoDevedor,
            'totalSaldoDevedor'    => $totalSaldoDevedor,
            'totalEstornos'        => $totalContestacoes,
            'totalContestacoes'    => $totalContestacoes,
            'contasRegularizadas'  => $totalRegularizados,
            'totalRegularizados'   => $totalRegularizados,
            'historicoMed'         => $historicoEventos,
            'historicoEventos'     => $historicoEventos,
            'todosResponsaveis'    => $responsaveisParaSelecao,
            'responsaveisSelect'   => $responsaveisParaSelecao,
            'dadosPix'             => $dadosPix,
            'preenchimentoEstorno' => $preenchimentoEstorno,
            'filtroBusca'          => $busca,
            'busca'                => $busca,
            'filtroStatus'         => $status,
            'statusFiltro'         => $status,
            'pagina'               => $resultado['pagina'],
            'totalPaginas'         => $resultado['total_paginas'],
            'paginacao'            => $paginacao,
            'usuario'              => $usuario,
            'user'                 => $usuario
        ], 'admin');
    }

    /**
     * Processa o lançamento manual de contestação/estorno Pix pelo Administrador (FSD Tela 7.3)
     */
    public function contestacaoManualSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/contestacoes');
            return;
        }

        $responsavelId  = (int)$this->input('responsavel_id', 0);
        $valorRaw       = trim((string)$this->input('valor', ''));
        $rtrId          = trim((string)$this->input('rtr_id', ''));
        if ($rtrId === '') {
            $rtrId = trim((string)$this->input('protocolo', ''));
        }
        $tipoOcorrencia = trim((string)$this->input('tipo_ocorrencia', ''));
        $cobrancaId     = (int)$this->input('cobranca_id', 0);
        $motivo         = trim((string)$this->input('motivo', ''));
        $justificativa  = trim((string)$this->input('justificativa', ''));
        $notificar      = (bool)$this->input('notificar_email', (bool)$this->input('notificar_whatsapp', true));

        // Normalização de moeda
        $valor = $this->parseMoney($valorRaw);

        if ($responsavelId <= 0 || $valor <= 0) {
            Session::setFlash('danger', 'Selecione um responsável válido e informe um valor maior que zero.');
            $this->redirect('/admin/contestacoes');
            return;
        }

        $resp = Responsavel::buscarPorId($responsavelId);
        if (!$resp) {
            Session::setFlash('danger', 'Responsável titular não localizado no sistema.');
            $this->redirect('/admin/contestacoes');
            return;
        }

        if (empty($rtrId)) {
            $rtrId = 'MAN-MED-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
        }

        $dadosPix = Configuracao::obterDadosPix();
        $bancoPix = (string)($dadosPix['banco'] ?? 'Nubank');
        $rotulosOcorrencia = [
            'med_nubank'            => "Contestação Pix (MED) recebida no {$bancoPix}",
            'aprovacao_indevida'    => 'Estorno de recarga aprovada por engano / valor divergente',
            'comprovante_invalido'  => 'Pix agendado/cancelado ou comprovante não confirmado no extrato',
            'ajuste_administrativo' => 'Ajuste / débito administrativo',
        ];
        $prefixoTipo = $rotulosOcorrencia[$tipoOcorrencia] ?? '';

        $detalheMotivo = $motivo;
        if ($justificativa !== '') {
            $detalheMotivo = ($detalheMotivo !== '') ? ($detalheMotivo . ' - ' . $justificativa) : $justificativa;
        }

        if ($prefixoTipo !== '' && $detalheMotivo !== '') {
            $motivoCompleto = str_starts_with(mb_strtolower($detalheMotivo), mb_strtolower($prefixoTipo))
                ? $detalheMotivo
                : ($prefixoTipo . ': ' . $detalheMotivo);
        } elseif ($prefixoTipo !== '') {
            $motivoCompleto = $prefixoTipo;
        } elseif ($detalheMotivo !== '') {
            $motivoCompleto = $detalheMotivo;
        } else {
            $motivoCompleto = 'Estorno / Contestação Pix lançado manualmente pela Administração';
        }

        $operadorId = Auth::id() ?: 1;

        try {
            $res = TransacaoCarteira::processarEstornoMed(
                $responsavelId,
                $valor,
                $rtrId,
                $motivoCompleto,
                $operadorId,
                $notificar
            );

            if (!empty($res['ja_processado'])) {
                Session::setFlash('warning', "Este estorno/contestação já havia sido registrado anteriormente (Ref: {$rtrId}).");
            } else {
                if ($cobrancaId > 0) {
                    $cobrancaRef = \App\Models\CobrancaPix::buscarPorId($cobrancaId);
                    $respModel = new Responsavel();
                    $contaForm = $respModel->getContaFamiliarId($responsavelId);
                    if (
                        $cobrancaRef
                        && ($cobrancaRef['status'] ?? '') === \App\Models\CobrancaPix::STATUS_PAGO
                        && $respModel->getContaFamiliarId((int)$cobrancaRef['responsavel_id']) === $contaForm
                        && $valor >= ((float)$cobrancaRef['valor'] - 0.009)
                    ) {
                        \App\Models\CobrancaPix::marcarDevolvidoMed($cobrancaId, $motivoCompleto);
                    }
                }

                $statusMsg = $res['bloqueado_med']
                    ? "Estorno/contestação de R$ " . number_format($valor, 2, ',', '.') . " registrado com sucesso. A conta familiar ficou com saldo devedor e foi suspensa preventivamente."
                    : "Estorno/contestação de R$ " . number_format($valor, 2, ',', '.') . " debitado com sucesso da carteira familiar.";

                Session::setFlash('success', $statusMsg);
            }
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível registrar o estorno/contestação.', 'ADMIN_CONTESTACAO_MANUAL'));
        }

        $this->redirect('/admin/contestacoes');
    }

    /**
     * Processa a quitação de saldo devedor e regularização da família (FSD Tela 7.3)
     */
    public function quitacaoMedSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/contestacoes');
            return;
        }

        $responsavelId  = (int)$this->input('responsavel_id', 0);
        $valorRaw       = trim((string)$this->input('valor', ''));
        $formaPagamento = strtolower(trim((string)$this->input('forma_pagamento', 'dinheiro')));
        if (!in_array($formaPagamento, ['pix', 'dinheiro', 'cartao', 'presencial'], true)) {
            $formaPagamento = 'presencial';
        }
        $justificativa  = trim((string)$this->input('justificativa', ''));
        if ($justificativa === '') {
            $justificativa = trim((string)$this->input('motivo', ''));
        }
        $desbloquear    = (bool)$this->input('desbloquear_se_positivo', true);

        // Normalização de moeda
        $valor = $this->parseMoney($valorRaw);

        if ($responsavelId <= 0 || $valor <= 0) {
            Session::setFlash('danger', 'Informe um valor de quitação válido maior que zero.');
            $this->redirect('/admin/contestacoes');
            return;
        }

        $operadorId = Auth::id() ?: 1;

        try {
            $res = TransacaoCarteira::processarQuitacaoMed(
                $responsavelId,
                $valor,
                $formaPagamento,
                $justificativa,
                $operadorId,
                $desbloquear
            );

            $msg = "Quitação de R$ " . number_format($valor, 2, ',', '.') . " registrada com sucesso (Protocolo: {$res['protocolo']}).";
            if (!empty($res['desbloqueado'])) {
                $msg .= " A conta familiar foi devidamente regularizada e desbloqueada.";
            }

            Session::setFlash('success', $msg);
        } catch (\Throwable $e) {
            Session::setFlash('danger', $this->mensagemErroSeguro($e, 'Não foi possível registrar a quitação.', 'ADMIN_QUITACAO_MED'));
        }

        $this->redirect('/admin/contestacoes');
    }

    /**
     * Remove manualmente o bloqueio MED de uma família com justificativa
     */
    public function desbloquearContaMed(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/admin/contestacoes');
            return;
        }

        $responsavelId = (int)$this->input('responsavel_id', 0);
        $justificativa = trim((string)$this->input('justificativa', ''));
        $notificarEmail = (bool)$this->input('notificar_email', (bool)$this->input('notificar_whatsapp', false));

        if ($responsavelId <= 0 || empty($justificativa)) {
            Session::setFlash('danger', 'A justificativa de desbloqueio é de preenchimento obrigatório.');
            $this->redirect('/admin/contestacoes');
            return;
        }

        $operadorId = Auth::id() ?: 1;
        Responsavel::desbloquearMed($responsavelId, $operadorId, $justificativa);

        if ($notificarEmail) {
            $resp = Responsavel::buscarPorId($responsavelId);
            if ($resp && !empty($resp['email'])) {
                try {
                    $emailService = new \App\Services\EmailService();
                    $emailService->sendNotificacaoDesbloqueioMed($resp['email'], (float)$resp['saldo_atual'], $resp['nome'] ?? '');
                } catch (\Throwable $e) {}
            }
        }

        Session::setFlash('success', 'Suspensão preventiva MED removida com sucesso para o responsável.');
        $this->redirect('/admin/contestacoes');
    }

    /**
     * Retorna sugestões rápidas em JSON para autocomplete na busca de contestações MED
     */
    public function contestacoesSugestoes(): void
    {
        $termo = trim((string)$this->input('q', (string)$this->input('busca', '')));
        $limite = max(1, min(20, (int)$this->input('limite', 10)));

        $sugestoes = Responsavel::buscarSugestoesMed($termo, $limite);

        $this->json([
            'sucesso'   => true,
            'success'   => true,
            'termo'     => $termo,
            'sugestoes' => $sugestoes,
            'total'     => count($sugestoes)
        ]);
    }

    /**
     * Espelho HTML para visualização / impressão rápida em folha A4 e salvar em PDF
     */
    public function contestacoesImprimir(): void
    {
        $busca = trim((string)$this->input('busca', ''));
        $status = trim((string)$this->input('status', 'todos'));
        $filtros = [];
        if (!empty($busca)) {
            $filtros['busca'] = $busca;
        }
        if (!empty($status) && $status !== 'todos') {
            $filtros['status'] = $status;
        }

        $dados = Responsavel::listarNegativadosMed($filtros, 1, 1000);
        $totalDevedor = Responsavel::somarSaldoDevedorMed();
        $usuario = Auth::user();

        echo \App\Services\PdfService::renderView('relatorios/med_negativados_pdf', [
            'dadosMed' => [
                'familias'       => $dados['itens'],
                'total_devedor'  => $totalDevedor,
                'total_familias' => $dados['total'],
                'operador'       => $usuario['nome'] ?? 'Administração'
            ]
        ]);
        if (!defined('CANTINA_TEST_MODE')) {
            exit;
        }
    }

    /**
     * Emissão do Relatório de Famílias Negativadas MED para Impressão e Print to PDF Nativo
     */
    public function contestacoesPdf(): void
    {
        $this->contestacoesImprimir();
    }
}

