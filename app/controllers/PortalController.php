<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador do Portal da Família (Ambiente dos Responsáveis)
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Controllers;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Responsavel;
use App\Models\Aluno;
use App\Models\RestricaoAlimentar;
use App\Models\Produto;
use App\Models\Pedido;
use App\Models\CalendarioEscolar;
use App\Models\TransacaoCarteira;

class PortalController extends Controller
{
    /**
     * Painel inicial do Portal da Família
     */
    public function index(): void
    {
        $usuario = Auth::user();
        $respModel = new Responsavel();
        $dependentes = $respModel->getDependentes((int)$usuario['id']);

        // Atualiza saldo mais recente direto do banco
        $respDb = $respModel->find((int)$usuario['id']);
        $saldoAtual = (float)($respDb['saldo_atual'] ?? $usuario['saldo'] ?? 0.00);
        Session::set('_auth_saldo', $saldoAtual);

        // Agrega restrições de cada dependente com fallback defensivo
        try {
            foreach ($dependentes as &$dep) {
                $dep['restricoes'] = RestricaoAlimentar::listarPorAluno((int)$dep['id']);
                $dep['total_restricoes'] = count($dep['restricoes']);
            }
            unset($dep);
        } catch (\Throwable $e) {
            error_log('[PORTAL_RESTRICOES_ERROR] ' . $e->getMessage());
        }

        // Busca pedidos recentes do responsável com isolamento contra exceções
        $ultimosPedidos = [];
        $totalAgendadosAtivos = 0;
        try {
            $pedidosRecentes = Pedido::listarPorResponsavel((int)$usuario['id']);
            $ultimosPedidos = array_slice($pedidosRecentes, 0, 5);

            // Conta agendamentos ativos futuros
            foreach ($pedidosRecentes as $ped) {
                if (in_array($ped['status'] ?? '', ['agendado', 'editado'], true)) {
                    $totalAgendadosAtivos++;
                }
            }
        } catch (\Throwable $e) {
            error_log('[PORTAL_PEDIDOS_ERROR] ' . $e->getMessage());
        }

        // Data atual por extenso em português
        $diasSemana = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
        $mesesAno = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        $diaSemanaStr = $diasSemana[(int)date('w')];
        $diaStr = date('d');
        $mesStr = $mesesAno[(int)date('n')];
        $anoStr = date('Y');
        $dataExtenso = "{$diaSemanaStr}, {$diaStr} de {$mesStr} de {$anoStr}";

        $this->render('portal/index', [
            'pageTitle'            => 'Portal da Família — Início',
            'activeMenu'           => 'inicio',
            'usuario'              => $usuario,
            'user'                 => $usuario,
            'responsavelNome'      => $respDb['nome'] ?? $usuario['nome'] ?? 'Responsável',
            'saldoAtual'           => $saldoAtual,
            'dependentes'          => $dependentes,
            'ultimosPedidos'       => $ultimosPedidos,
            'totalAgendadosAtivos' => $totalAgendadosAtivos,
            'dataExtenso'          => $dataExtenso,
            'bloqueadoMed'         => (bool)($respDb['bloqueado_med'] ?? false)
        ], 'portal');
    }

    /**
     * Tela de gestão de restrições alimentares / alergias dos dependentes (FSD Área 1 & Módulo 2.5)
     */
    public function alergias(): void
    {
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $respModel = new Responsavel();
        $respDb = $respModel->find($respId);
        $saldoAtual = (float)($respDb['saldo_atual'] ?? $usuario['saldo'] ?? 0.00);
        Session::set('_auth_saldo', $saldoAtual);

        $dependentes = Aluno::listarPorResponsavel($respId, false);

        if (empty($dependentes)) {
            Session::setFlash('info', 'Nenhum dependente vinculado à sua conta familiar no momento.');
            $this->redirect('/portal');
            return;
        }

        // Seleciona o aluno informado na URL ou o primeiro dependente
        $alunoIdSolicitado = (int)$this->input('aluno', (int)$this->input('aluno_id', 0));
        $alunoSelecionado  = null;

        if ($alunoIdSolicitado > 0) {
            if (!$this->alunoPertence($respId, $alunoIdSolicitado)) {
                Auth::logSecurityEvent('acesso_negado_idor', $usuario['username'] ?? $usuario['cpf'] ?? null, [
                    'motivo'         => 'Tentativa de visualização de restrições de dependente de outra família (IDOR)',
                    'responsavel_id' => $respId,
                    'aluno_id_alvo'  => $alunoIdSolicitado,
                    'rota'           => '/portal/alergias',
                    'ip'             => Auth::getClientIp()
                ]);
                Session::setFlash('danger', 'Você não tem permissão para visualizar ou gerenciar as restrições alimentares deste aluno.');
                $this->redirect('/portal/alergias');
                return;
            }

            foreach ($dependentes as $dep) {
                if ((int)$dep['id'] === $alunoIdSolicitado) {
                    $alunoSelecionado = $dep;
                    break;
                }
            }
        }

        if (!$alunoSelecionado) {
            $alunoSelecionado = $dependentes[0];
        }

        $catalogoAlergenos = RestricaoAlimentar::listarTodas();
        $alergenosDoAluno  = Aluno::obterIdsAlergenos((int)$alunoSelecionado['id']);

        $this->render('portal/alergias', [
            'pageTitle'         => 'Restrições Alimentares — Portal da Família',
            'pageHeading'       => 'Gestão Ativa de Restrições Alimentares',
            'activeMenu'        => 'alergias',
            'usuario'           => $usuario,
            'user'              => $usuario,
            'responsavelNome'   => $respDb['nome'] ?? $usuario['nome'] ?? 'Responsável',
            'saldoAtual'        => $saldoAtual,
            'dependentes'       => $dependentes,
            'alunoSelecionado'  => $alunoSelecionado,
            'catalogoAlergenos' => $catalogoAlergenos,
            'alergenosDoAluno'  => $alergenosDoAluno
        ], 'portal');
    }

    /**
     * Salva as restrições alimentares associadas ao dependente
     */
    public function alergiasSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/portal/alergias');
            return;
        }

        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];
        $alunoId = (int)$this->input('aluno_id', 0);

        // Validação estrita de titularidade familiar do dependente (LGPD escolar — suporta co-responsáveis)
        $aluno = Aluno::buscarPorId($alunoId);
        if (!$aluno || !$this->alunoPertence($respId, $alunoId)) {
            Auth::logSecurityEvent('tentativa_idor_mutacao', $usuario['username'] ?? $usuario['cpf'] ?? null, [
                'motivo'         => 'Tentativa de alteração de restrições alimentares de dependente de outra família (IDOR)',
                'responsavel_id' => $respId,
                'aluno_id_alvo'  => $alunoId,
                'rota'           => '/portal/alergias/salvar',
                'ip'             => Auth::getClientIp()
            ]);
            Session::setFlash('danger', 'Você não tem permissão para alterar as restrições alimentares deste aluno.');
            $this->redirect('/portal/alergias');
            return;
        }

        $alergenos = (array)($this->input('alergenos', []) ?: []);
        $alergenosIds = array_map('intval', $alergenos);

        RestricaoAlimentar::sincronizarAluno($alunoId, $alergenosIds);

        Session::setFlash('success', "Restrições alimentares de [{$aluno['nome']}] foram atualizadas com sucesso.");
        $this->redirect('/portal/alergias?aluno=' . $alunoId);
    }

    /**
     * Tela de Agendamento Semanal de Lanches (FSD Tela 2.3 & Fluxo 3)
     */
    public function agendamento(): void
    {
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $resumoCarteira = TransacaoCarteira::obterResumoCarteira($respId);
        Session::set('_auth_saldo', $resumoCarteira['saldo_disponivel']);

        // Se a conta estiver bloqueada por MED, impede novos agendamentos
        if (!empty($resumoCarteira['bloqueado_med'])) {
            Session::setFlash('danger', 'Sua conta familiar está temporariamente suspensa devido a uma pendência financeira ou estorno Pix (MED). Novos agendamentos estão bloqueados; procure a administração da cantina para regularização.');
            $this->redirect('/portal/carteira');
            return;
        }

        $dependentes = Aluno::listarPorResponsavel($respId, false);
        if (empty($dependentes)) {
            Session::setFlash('info', 'Cadastre ou aguarde a importação de seus dependentes para agendar lanches.');
            $this->redirect('/portal');
            return;
        }

        // 1. Aluno selecionado
        $alunoIdSolicitado = (int)$this->input('aluno', (int)$this->input('aluno_id', 0));
        $alunoSelecionado = null;
        if ($alunoIdSolicitado > 0) {
            if (!$this->alunoPertence($respId, $alunoIdSolicitado)) {
                Auth::logSecurityEvent('acesso_negado_idor', $usuario['username'] ?? $usuario['cpf'] ?? null, [
                    'motivo'         => 'Tentativa de agendamento de lanche para dependente de outra família (IDOR)',
                    'responsavel_id' => $respId,
                    'aluno_id_alvo'  => $alunoIdSolicitado,
                    'rota'           => '/portal/agendamento',
                    'ip'             => Auth::getClientIp()
                ]);
                Session::setFlash('danger', 'Você não tem permissão para agendar lanches para este aluno.');
                $this->redirect('/portal/agendamento');
                return;
            }

            foreach ($dependentes as $dep) {
                if ((int)$dep['id'] === $alunoIdSolicitado) {
                    $alunoSelecionado = $dep;
                    break;
                }
            }
        }
        if (!$alunoSelecionado) {
            $alunoSelecionado = $dependentes[0];
        }

        $alunoId = (int)$alunoSelecionado['id'];
        $turnoAluno = $alunoSelecionado['turno'] ?? 'matutino';
        $alergenosAlunoIds = Aluno::obterIdsAlergenos($alunoId);

        // 2. Semanas letivas (semana atual e opcionalmente semana seguinte se liberada)
        $semanaRef = $this->input('semana', 'atual') === 'seguinte' ? 'seguinte' : 'atual';
        $semanaSeguinteLiberada = CalendarioEscolar::isSemanaSeguinteLiberada();

        if ($semanaRef === 'seguinte' && !$semanaSeguinteLiberada) {
            Session::setFlash('info', 'O cardápio da próxima semana só é liberado na sexta-feira às 18:00.');
            $semanaRef = 'atual';
        }

        $diasSemana = CalendarioEscolar::obterDiasSemanaLetiva($semanaRef);

        // Agrega status de corte de cada dia para o turno do aluno
        foreach ($diasSemana as &$dia) {
            $dia['status_corte'] = Pedido::obterStatusCorte($dia['data'], $turnoAluno);
        }
        unset($dia);

        // 3. Data selecionada
        $dataSolicitada = $this->input('data', '');
        $diaSelecionado = null;

        // Se informada uma data específica na URL (ex: clique manual no card), respeita a escolha
        if (!empty($dataSolicitada)) {
            foreach ($diasSemana as $dia) {
                if ($dia['data'] === $dataSolicitada) {
                    $diaSelecionado = $dia;
                    break;
                }
            }
        }

        // Se não selecionou dia (ao abrir a tela) ou dia inválido:
        // 1. Tenta selecionar prioritariamente o dia atual (hoje), caso pertença à semana exibida
        if (!$diaSelecionado) {
            foreach ($diasSemana as $dia) {
                if (!empty($dia['is_hoje'])) {
                    $diaSelecionado = $dia;
                    break;
                }
            }
        }

        // 2. Se hoje não faz parte da semana exibida (ex: acessos no fim de semana ou na próxima semana),
        // busca o primeiro dia letivo com horário de corte ainda aberto
        if (!$diaSelecionado) {
            foreach ($diasSemana as $dia) {
                if ($dia['is_letivo'] && !empty($dia['status_corte']['pode_alterar'])) {
                    $diaSelecionado = $dia;
                    break;
                }
            }
        }

        // 3. Fallback: caso nenhum esteja aberto, seleciona o primeiro dia da semana
        if (!$diaSelecionado) {
            $diaSelecionado = $diasSemana[0];
        }

        $dataConsumo = $diaSelecionado['data'];
        $statusCorteDia = $diaSelecionado['status_corte'];

        // 4. Produtos do catálogo disponíveis para o turno do aluno
        $produtos = Produto::listarParaCardapio($turnoAluno);

        // Marca para cada produto se ele tem conflito de alérgeno com o aluno
        foreach ($produtos as &$prod) {
            $conflitos = [];
            foreach ($prod['alergenos'] as $alerg) {
                if (in_array((int)$alerg['id'], $alergenosAlunoIds, true)) {
                    $conflitos[] = $alerg['nome'];
                }
            }
            $prod['tem_conflito_alergia'] = !empty($conflitos);
            $prod['conflitos_nomes'] = $conflitos;
        }
        unset($prod);

        // Agrupa produtos por categoria e extrai lista ordenada de categorias para o filtro superior (Estilo PDV)
        $produtosPorCategoria = [];
        $categoriasCardapio = [];
        foreach ($produtos as $prod) {
            $catId = (int)$prod['categoria_id'];
            $catNome = $prod['categoria_nome'] ?? 'Outros';
            $produtosPorCategoria[$catNome][] = $prod;

            if (!isset($categoriasCardapio[$catId])) {
                $categoriasCardapio[$catId] = [
                    'id'   => $catId,
                    'nome' => $catNome,
                    'ordem'=> $prod['ordem_exibicao'] ?? 999
                ];
            }
        }
        uasort($categoriasCardapio, fn($a, $b) => ($a['ordem'] <=> $b['ordem']) ?: strnatcasecmp($a['nome'], $b['nome']));

        // 5. Verifica se o aluno já possui pedido agendado nesta data
        $pedidoExistente = null;
        $sqlPedExist = "SELECT id, codigo_pedido, valor_total, status 
                        FROM pedidos 
                        WHERE aluno_id = :aluno_id AND data_consumo = :data AND status IN ('agendado', 'editado')
                        LIMIT 1";
        $pedidoExistente = Pedido::fetchOne($sqlPedExist, [
            'aluno_id' => $alunoId,
            'data'     => $dataConsumo
        ]);

        $this->render('portal/agendamento', [
            'pageTitle'              => 'Agendamento Semanal de Lanches — Portal da Família',
            'activeMenu'             => 'agendamento',
            'usuario'                => $usuario,
            'user'                   => $usuario,
            'responsavelNome'        => $usuario['nome'] ?? 'Responsável',
            'saldoAtual'             => $resumoCarteira['saldo_atual'],
            'saldoDisponivel'        => $resumoCarteira['saldo_disponivel'],
            'saldoReservado'         => $resumoCarteira['saldo_reservado'],
            'dependentes'            => $dependentes,
            'alunoSelecionado'       => $alunoSelecionado,
            'diasSemana'             => $diasSemana,
            'diaSelecionado'         => $diaSelecionado,
            'semanaRef'              => $semanaRef,
            'semanaSeguinteLiberada' => $semanaSeguinteLiberada,
            'statusCorte'            => $statusCorteDia,
            'produtosPorCategoria'   => $produtosPorCategoria,
            'produtos'               => $produtos,
            'categorias'             => array_values($categoriasCardapio),
            'pedidoExistente'        => $pedidoExistente,
        ], 'portal');
    }

    /**
     * Processa a criação e finalização atômica do pedido de lanche
     */
    public function agendamentoSalvar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Por favor, tente novamente.');
            $this->redirect('/portal/agendamento');
            return;
        }

        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $resumoCarteira = TransacaoCarteira::obterResumoCarteira($respId);
        if (!empty($resumoCarteira['bloqueado_med'])) {
            Session::setFlash('danger', 'Sua conta familiar está temporariamente suspensa devido a uma pendência financeira ou estorno Pix (MED). Novos agendamentos estão bloqueados; procure a administração da cantina para regularização.');
            $this->redirect('/portal/carteira');
            return;
        }

        $alunoId     = (int)$this->input('aluno_id', 0);
        $dataConsumo = trim((string)$this->input('data_consumo', ''));
        $itensPost   = (array)($this->input('itens', []) ?: []);

        if ($alunoId <= 0 || !$this->alunoPertence($respId, $alunoId)) {
            Auth::logSecurityEvent('tentativa_idor_mutacao', $usuario['username'] ?? $usuario['cpf'] ?? null, [
                'motivo'         => 'Tentativa de agendamento de lanche para aluno de outra família (IDOR)',
                'responsavel_id' => $respId,
                'aluno_id_alvo'  => $alunoId,
                'rota'           => '/portal/agendamento/salvar',
                'ip'             => Auth::getClientIp()
            ]);
            Session::setFlash('danger', 'Você não tem permissão para agendar lanches para este aluno.');
            $this->redirect('/portal/agendamento');
            return;
        }

        // Formata itens [produto_id => quantidade] para [['produto_id' => ..., 'quantidade' => ...]]
        $itensFormatados = [];
        foreach ($itensPost as $prodId => $qtd) {
            $prodId = (int)$prodId;
            $qtd = (int)$qtd;
            if ($prodId > 0 && $qtd > 0) {
                $itensFormatados[] = [
                    'produto_id' => $prodId,
                    'quantidade' => $qtd
                ];
            }
        }

        if (empty($itensFormatados)) {
            Session::setFlash('warning', 'Selecione pelo menos um item de lanche para agendar.');
            $this->redirect('/portal/agendamento?aluno=' . $alunoId . '&data=' . urlencode($dataConsumo));
            return;
        }

        try {
            $resultado = Pedido::criarPedido($respId, $alunoId, $dataConsumo, $itensFormatados);

            $dataFormatada = date('d/m/Y', strtotime($dataConsumo));
            Session::setFlash(
                'success', 
                "Pedido #{$resultado['codigo_pedido']} agendado com sucesso para {$resultado['aluno_nome']} no dia {$dataFormatada}!"
            );
            $this->redirect('/portal/pedidos');
        } catch (\DomainException $e) {
            Session::setFlash('danger', $e->getMessage());
            $this->redirect('/portal/agendamento?aluno=' . $alunoId . '&data=' . urlencode($dataConsumo));
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Ocorreu uma falha ao processar o agendamento. Tente novamente.');
            $this->redirect('/portal/agendamento?aluno=' . $alunoId . '&data=' . urlencode($dataConsumo));
        }
    }

    /**
     * Tela de Meus Pedidos com histórico, status de corte e botões de ação (FSD Tela 2.4 & Fluxo 4)
     */
    public function pedidos(): void
    {
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $resumoCarteira = TransacaoCarteira::obterResumoCarteira($respId);
        Session::set('_auth_saldo', $resumoCarteira['saldo_disponivel']);

        $dependentes = Aluno::listarPorResponsavel($respId, false);

        // Filtros
        $alunoFiltro = (int)$this->input('aluno', 0);
        if ($alunoFiltro > 0 && !$this->alunoPertence($respId, $alunoFiltro)) {
            Auth::logSecurityEvent('acesso_negado_idor', $usuario['username'] ?? $usuario['cpf'] ?? null, [
                'motivo'         => 'Tentativa de visualização de pedidos de dependente de outra família (IDOR)',
                'responsavel_id' => $respId,
                'aluno_id_alvo'  => $alunoFiltro,
                'rota'           => '/portal/pedidos',
                'ip'             => Auth::getClientIp()
            ]);
            Session::setFlash('danger', 'Você não tem permissão para visualizar pedidos deste aluno.');
            $this->redirect('/portal/pedidos');
            return;
        }

        $dataInicio  = $this->input('data_inicio', '');
        $dataFim     = $this->input('data_fim', '');

        // Carga sob demanda: inicia vazia por padrão, exibe todos ou filtrados ao clicar em Filtrar
        $filtrar        = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));
        $jaFiltrado     = $filtrar || ($alunoFiltro > 0) || !empty($dataInicio) || !empty($dataFim) || isset($_GET['pagina']);
        $paginaAtual    = max(1, (int)$this->input('pagina', 1));
        $itensPorPagina = 20;

        if ($jaFiltrado) {
            $totalPedidos = Pedido::contarPorResponsavel(
                $respId, 
                $alunoFiltro > 0 ? $alunoFiltro : null, 
                !empty($dataInicio) ? $dataInicio : null, 
                !empty($dataFim) ? $dataFim : null
            );
            $totalPaginas = max(1, (int)ceil($totalPedidos / $itensPorPagina));
            if ($paginaAtual > $totalPaginas) {
                $paginaAtual = $totalPaginas;
            }
            $offset = ($paginaAtual - 1) * $itensPorPagina;
            $pedidos = Pedido::listarPorResponsavel(
                $respId, 
                $alunoFiltro > 0 ? $alunoFiltro : null, 
                !empty($dataInicio) ? $dataInicio : null, 
                !empty($dataFim) ? $dataFim : null,
                $itensPorPagina,
                $offset
            );
        } else {
            $totalPedidos = 0;
            $totalPaginas = 1;
            $pedidos = [];
        }

        $this->render('portal/meus_pedidos', [
            'pageTitle'       => 'Meus Pedidos — Portal da Família',
            'activeMenu'      => 'pedidos',
            'usuario'         => $usuario,
            'user'            => $usuario,
            'responsavelNome' => $usuario['nome'] ?? 'Responsável',
            'saldoAtual'      => $resumoCarteira['saldo_atual'],
            'saldoDisponivel' => $resumoCarteira['saldo_disponivel'],
            'saldoReservado'  => $resumoCarteira['saldo_reservado'],
            'dependentes'     => $dependentes,
            'alunoFiltro'     => $alunoFiltro,
            'dataInicio'      => $dataInicio,
            'dataFim'         => $dataFim,
            'pedidos'         => $pedidos,
            'jaFiltrado'      => $jaFiltrado,
            'paginaAtual'     => $paginaAtual,
            'totalPaginas'    => $totalPaginas,
            'totalPedidos'    => $totalPedidos,
            'itensPorPagina'  => $itensPorPagina,
        ], 'portal');
    }

    /**
     * Processa o cancelamento de um pedido com estorno de 100% para a carteira familiar
     */
    public function pedidoCancelar(): void
    {
        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect('/portal/pedidos');
            return;
        }

        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];
        $pedidoId = (int)$this->input('pedido_id', 0);

        try {
            $resultado = Pedido::cancelarPedido($pedidoId, $respId);
            Session::setFlash(
                'success', 
                "Pedido #{$resultado['codigo_pedido']} cancelado com sucesso! Valor de R$ " . number_format($resultado['valor_estorno'], 2, ',', '.') . " estornado para sua carteira."
            );
        } catch (\DomainException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Não foi possível cancelar o pedido. Tente novamente.');
        }

        $this->redirect('/portal/pedidos');
    }

    /**
     * Tela de Edição de Pedido antes do corte operacional
     */
    public function pedidoEditar(mixed $params): void
    {
        $id = is_array($params) ? (int)($params['id'] ?? 0) : (int)$params;
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $resumoCarteira = TransacaoCarteira::obterResumoCarteira($respId);
        Session::set('_auth_saldo', $resumoCarteira['saldo_disponivel']);

        $pedido = Pedido::buscarDetalhado($id, $respId);

        if (!$pedido) {
            Session::setFlash('danger', 'Pedido não localizado ou não pertence à sua conta.');
            $this->redirect('/portal/pedidos');
            return;
        }

        if (!in_array($pedido['status'], [Pedido::STATUS_AGENDADO, Pedido::STATUS_EDITADO], true)) {
            Session::setFlash('warning', 'Este pedido não pode ser editado pois já foi finalizado, cancelado ou estornado.');
            $this->redirect('/portal/pedidos');
            return;
        }

        if (!$pedido['status_corte']['pode_alterar']) {
            Session::setFlash('danger', "Edição bloqueada: O horário de corte ({$pedido['status_corte']['hora_corte']}) já foi encerrado.");
            $this->redirect('/portal/pedidos');
            return;
        }

        $turnoAluno = $pedido['turno_consumo'];
        $alunoId    = (int)$pedido['aluno_id'];
        $alergenosAlunoIds = Aluno::obterIdsAlergenos($alunoId);

        // Mapeia quantidades atuais do pedido
        $itensAtuais = [];
        foreach ($pedido['itens'] as $it) {
            $itensAtuais[(int)$it['produto_id']] = (int)$it['quantidade'];
        }

        $produtos = Produto::listarParaCardapio($turnoAluno);
        foreach ($produtos as &$prod) {
            $prodId = (int)$prod['id'];
            $qtdAtualNoPedido = (int)($itensAtuais[$prodId] ?? 0);

            $conflitos = [];
            foreach ($prod['alergenos'] as $alerg) {
                if (in_array((int)$alerg['id'], $alergenosAlunoIds, true)) {
                    $conflitos[] = $alerg['nome'];
                }
            }
            $prod['tem_conflito_alergia'] = !empty($conflitos);
            $prod['conflitos_nomes'] = $conflitos;

            // Cálculo preciso de estoque disponível e limite máximo para este pedido na edição
            if ($prod['tipo'] === 'industrializado_continuo') {
                $estoqueLivre = (int)$prod['estoque_atual'] - (int)$prod['estoque_reservado'];
                // Para este pedido, as unidades que ele já reservou somam-se ao estoque livre disponível para ele
                $estoqueMaxEdicao = max(0, $estoqueLivre) + $qtdAtualNoPedido;

                $prod['estoque_max_edicao'] = $estoqueMaxEdicao;
                $prod['estoque_disponivel_edicao'] = $estoqueMaxEdicao;
                $prod['esgotado'] = ($estoqueMaxEdicao <= 0);
            } else {
                $prod['estoque_max_edicao'] = 10;
                $prod['estoque_disponivel_edicao'] = 10;
                $prod['esgotado'] = false;
            }
        }
        unset($prod);

        // Agrupa por categoria
        $produtosPorCategoria = [];
        foreach ($produtos as $prod) {
            $cat = $prod['categoria_nome'] ?? 'Outros';
            $produtosPorCategoria[$cat][] = $prod;
        }

        $this->render('portal/pedido_editar', [
            'pageTitle'            => "Editar Pedido #{$pedido['codigo_pedido']} — Portal da Família",
            'activeMenu'           => 'pedidos',
            'usuario'              => $usuario,
            'user'                 => $usuario,
            'responsavelNome'      => $usuario['nome'] ?? 'Responsável',
            'saldoAtual'           => $resumoCarteira['saldo_atual'],
            'saldoDisponivel'      => $resumoCarteira['saldo_disponivel'],
            'saldoReservado'       => $resumoCarteira['saldo_reservado'],
            'pedido'               => $pedido,
            'itensAtuais'          => $itensAtuais,
            'produtosPorCategoria' => $produtosPorCategoria,
            'produtos'             => $produtos
        ], 'portal');
    }

    /**
     * Processa a gravação da edição do pedido com compensação de saldo
     */
    public function pedidoEditarSalvar(mixed $params): void
    {
        $id = is_array($params) ? (int)($params['id'] ?? 0) : (int)$params;

        if (!Session::validateCsrfToken((string)$this->input('csrf_token'))) {
            Session::setFlash('danger', 'Validação de segurança expirou. Tente novamente.');
            $this->redirect("/portal/pedidos/editar/{$id}");
            return;
        }

        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $itensPost = (array)($this->input('itens', []) ?: []);
        $itensFormatados = [];
        foreach ($itensPost as $prodId => $qtd) {
            $prodId = (int)$prodId;
            $qtd = (int)$qtd;
            if ($prodId > 0 && $qtd > 0) {
                $itensFormatados[] = [
                    'produto_id' => $prodId,
                    'quantidade' => $qtd
                ];
            }
        }

        if (empty($itensFormatados)) {
            Session::setFlash('warning', 'O pedido deve conter pelo menos um produto selecionado.');
            $this->redirect("/portal/pedidos/editar/{$id}");
            return;
        }

        try {
            $resultado = Pedido::editarPedido($id, $respId, $itensFormatados);

            $msg = "Pedido #{$resultado['codigo_pedido']} atualizado com sucesso!";
            if ($resultado['diferenca'] > 0) {
                $msg .= " Valor adicional de R$ " . number_format($resultado['diferenca'], 2, ',', '.') . " debitado da carteira.";
            } elseif ($resultado['diferenca'] < 0) {
                $msg .= " Estorno de R$ " . number_format(abs($resultado['diferenca']), 2, ',', '.') . " creditado em sua carteira.";
            }

            Session::setFlash('success', $msg);
            $this->redirect('/portal/pedidos');
        } catch (\DomainException $e) {
            Session::setFlash('danger', $e->getMessage());
            $this->redirect("/portal/pedidos/editar/{$id}");
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Falha ao editar o pedido. Tente novamente.');
            $this->redirect("/portal/pedidos/editar/{$id}");
        }
    }

    /**
     * Tela de perfil e dados cadastrais do responsável familiar
     */
    public function perfil(): void
    {
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];
        $respModel = new Responsavel();
        $respDb = $respModel->find($respId);
        $dependentes = $respModel->getDependentes($respId);

        $saldoAtual = (float)($respDb['saldo_atual'] ?? $usuario['saldo'] ?? 0.00);
        Session::set('_auth_saldo', $saldoAtual);
        $csrfToken = Session::generateCsrfToken();

        $this->render('portal/perfil', [
            'pageTitle'       => 'Meus Dados — Portal da Família',
            'activeMenu'      => 'inicio',
            'responsavel'     => $respDb,
            'responsavelNome' => $respDb['nome'] ?? $usuario['nome'] ?? 'Responsável',
            'saldoAtual'      => $saldoAtual,
            'dependentes'     => $dependentes,
            'membrosFamilia'  => $respModel->getMembrosFamilia($respId),
            'csrfToken'       => $csrfToken
        ], 'portal');
    }

    /**
     * Processa a atualização de dados cadastrais (nome, telefone/whatsapp, email) do responsável
     */
    public function atualizarPerfil(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação de segurança expirada. Tente novamente.');
            $this->redirect('/portal/perfil');
            return;
        }

        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];
        $respModel = new Responsavel();
        $respDb = $respModel->find($respId);

        if (!$respDb) {
            Session::setFlash('danger', 'Cadastro de responsável não localizado.');
            $this->redirect('/portal/perfil');
            return;
        }

        $nome     = trim($dados['nome'] ?? '');
        $whatsapp = trim($dados['whatsapp'] ?? '');
        $email    = trim($dados['email'] ?? '');

        // Validação de nome obrigatório (mínimo 3 caracteres)
        if (empty($nome) || mb_strlen($nome) < 3) {
            Session::setFlash('warning', 'O nome completo deve conter no mínimo 3 caracteres.');
            $this->redirect('/portal/perfil#editar');
            return;
        }

        // Validação de e-mail (caso informado)
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('warning', 'O endereço de e-mail informado é inválido.');
            $this->redirect('/portal/perfil#editar');
            return;
        }

        // Atualiza os dados no banco de dados (o CPF nunca é alterado)
        $respModel->atualizarDadosCadastrais($respId, [
            'nome'     => $nome,
            'whatsapp' => $whatsapp,
            'email'    => $email
        ]);

        // Atualiza os dados de sessão do responsável autenticado
        if (isset($_SESSION['_auth_user'])) {
            $_SESSION['_auth_user']['nome']     = $nome;
            $_SESSION['_auth_user']['whatsapp'] = $whatsapp;
            $_SESSION['_auth_user']['email']    = $email;
        }
        if (Session::has('_auth_nome')) {
            Session::set('_auth_nome', $nome);
        }
        if (Session::has('_auth_whatsapp')) {
            Session::set('_auth_whatsapp', $whatsapp);
        }
        if (Session::has('_auth_email')) {
            Session::set('_auth_email', $email);
        }

        // Registro de auditoria técnica de segurança
        Auth::logSecurityEvent('dados_cadastrais_atualizados', $respDb['cpf'], [
            'responsavel_id' => $respId,
            'nome_antigo'    => $respDb['nome'],
            'nome_novo'      => $nome,
            'whats_antigo'   => $respDb['whatsapp'],
            'whats_novo'     => $whatsapp,
            'email_antigo'   => $respDb['email'],
            'email_novo'     => $email,
            'ip'             => Auth::getClientIp()
        ]);

        Session::setFlash('success', 'Dados cadastrais atualizados com sucesso!');
        $this->redirect('/portal/perfil');
    }

    /**
     * Processa a alteração de senha do responsável autenticado no portal
     */
    public function alterarSenha(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação de segurança expirada. Tente novamente.');
            $this->redirect('/portal/perfil');
            return;
        }

        $senhaAtual     = $dados['senha_atual'] ?? '';
        $novaSenha      = $dados['nova_senha'] ?? '';
        $confirmarSenha = $dados['confirmar_senha'] ?? '';

        if (empty($senhaAtual) || empty($novaSenha) || empty($confirmarSenha)) {
            Session::setFlash('warning', 'Todos os campos de senha são de preenchimento obrigatório.');
            $this->redirect('/portal/perfil');
            return;
        }

        if (strlen($novaSenha) < 6) {
            Session::setFlash('warning', 'A nova senha deve possuir no mínimo 6 caracteres.');
            $this->redirect('/portal/perfil');
            return;
        }

        if ($novaSenha !== $confirmarSenha) {
            Session::setFlash('warning', 'A confirmação não coincide com a nova senha informada.');
            $this->redirect('/portal/perfil');
            return;
        }

        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];
        $respModel = new Responsavel();
        $respDb = $respModel->find($respId);

        if (!$respDb || !password_verify($senhaAtual, $respDb['senha_hash'])) {
            Session::setFlash('danger', 'A senha atual informada está incorreta.');
            $this->redirect('/portal/perfil');
            return;
        }

        if (password_verify($novaSenha, $respDb['senha_hash'])) {
            Session::setFlash('warning', 'A nova senha não pode ser idêntica à senha atual.');
            $this->redirect('/portal/perfil');
            return;
        }

        // Atualiza a senha no banco de dados com Bcrypt
        $respModel->updatePassword($respId, $novaSenha);

        // Registro de auditoria técnica de segurança
        Auth::logSecurityEvent('senha_alterada_portal', $respDb['cpf'], [
            'responsavel_id' => $respId,
            'ip'             => Auth::getClientIp()
        ]);

        Session::setFlash('success', 'Sua senha de acesso foi alterada com sucesso!');
        $this->redirect('/portal/perfil');
    }

    /**
     * Tela dedicada de Extrato de Consumo e Recargas do Dependente no Portal da Família
     */
    public function extrato(): void
    {
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $respModel = new Responsavel();
        $respDb = $respModel->find($respId);
        $saldoAtual = (float)($respDb['saldo_atual'] ?? $usuario['saldo'] ?? 0.00);
        Session::set('_auth_saldo', $saldoAtual);

        $dependentes = Aluno::listarPorResponsavel($respId, false);
        if (empty($dependentes)) {
            Session::setFlash('info', 'Nenhum dependente vinculado à sua conta familiar no momento.');
            $this->redirect('/portal');
            return;
        }

        // Seleciona o aluno solicitado ou o primeiro dependente
        $alunoIdSolicitado = (int)$this->input('aluno_id', (int)$this->input('aluno', 0));
        $alunoSelecionado  = null;

        if ($alunoIdSolicitado > 0) {
            if (!$this->alunoPertence($respId, $alunoIdSolicitado)) {
                Auth::logSecurityEvent('acesso_negado_idor', (string)$respId, [
                    'rota'             => '/portal/extrato',
                    'aluno_id_tentado' => $alunoIdSolicitado
                ]);
                Session::setFlash('danger', 'Você não tem permissão para visualizar o extrato deste aluno.');
                $this->redirect('/portal/extrato');
                return;
            }

            foreach ($dependentes as $dep) {
                if ((int)$dep['id'] === $alunoIdSolicitado) {
                    $alunoSelecionado = $dep;
                    break;
                }
            }
        }

        if (!$alunoSelecionado) {
            $alunoSelecionado = $dependentes[0];
        }

        // Carga sob demanda: inicia vazia por padrão, exibe todos ou filtrados ao clicar em Filtrar
        $filtrar = (bool)($this->input('filtrar', false) || isset($_GET['filtrar']));
        $jaFiltrado = $filtrar;

        $filtroGeralParam = $this->input('filtro_geral', null);
        $dataInicioInput  = trim((string)$this->input('data_inicio', ''));
        $dataFimInput     = trim((string)$this->input('data_fim', ''));

        // Se filtro_geral for '1' OU (ao clicar em filtrar não foram alteradas as datas gerais iniciais)
        $filtroGeral = false;
        if ($filtroGeralParam === '1' || ($filtroGeralParam === null && $filtrar && empty($dataInicioInput) && empty($dataFimInput))) {
            $filtroGeral = true;
        }

        $dataInicio = $dataInicioInput;
        $dataFim    = $dataFimInput;

        if ($jaFiltrado) {
            $relCtrl = new RelatoriosController();
            if ($filtroGeral || (empty($dataInicio) && empty($dataFim))) {
                // Lista geral de tudo (histórico completo de lançamentos do aluno)
                $dataInicioBusca = '2020-01-01';
                $dataFimBusca    = date('Y-m-d');
            } else {
                // Lista correspondente aos filtros específicos
                $dataInicioBusca = !empty($dataInicio) ? $dataInicio : '2020-01-01';
                $dataFimBusca    = !empty($dataFim) ? $dataFim : date('Y-m-d');
            }

            $dadosExtrato = $relCtrl->obterDadosExtratoAluno(
                (int)$alunoSelecionado['id'],
                $dataInicioBusca,
                $dataFimBusca,
                false,
                false,
                1,
                1,
                50,
                false
            );
        } else {
            // Inicialmente vazia conforme padrão de Carga Sob Demanda do sistema
            $dadosExtrato = [
                'saldo_inicial' => $saldoAtual,
                'saldo_atual'   => $saldoAtual,
                'total_recargas'=> 0.0,
                'total_gasto'   => 0.0,
                'total_lanches' => 0,
                'linhas'        => []
            ];
        }

        $this->render('portal/extrato', [
            'pageTitle'        => 'Extrato do Aluno — Portal da Família',
            'activeMenu'       => 'extrato',
            'usuario'          => $usuario,
            'user'             => $usuario,
            'responsavelNome'  => $respDb['nome'] ?? $usuario['nome'] ?? 'Responsável',
            'saldoAtual'       => $saldoAtual,
            'dependentes'      => $dependentes,
            'alunoSelecionado' => $alunoSelecionado,
            'dataInicio'       => $dataInicio,
            'dataFim'          => $dataFim,
            'filtroGeral'      => $filtroGeral,
            'jaFiltrado'       => $jaFiltrado,
            'dadosExtrato'     => $dadosExtrato
        ], 'portal');
    }

    /**
     * Valida se determinado aluno pertence aos dependentes do responsável
     */
    private function alunoPertence(int $responsavelId, int $alunoId): bool
    {
        $dependentes = Aluno::listarPorResponsavel($responsavelId, false);
        foreach ($dependentes as $dep) {
            if ((int)$dep['id'] === $alunoId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Redireciona para o espelho de impressão nativo A4 (Print to PDF nativo do navegador)
     * Sem Docker / Gotenberg, compatível com a plataforma Hostnet.
     */
    public function extratoPdf(): void
    {
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $alunoId = (int)$this->input('aluno_id', (int)$this->input('aluno', 0));
        $dataInicio = trim((string)$this->input('data_inicio', ''));
        $dataFim    = trim((string)$this->input('data_fim', ''));
        $filtroGeral = trim((string)$this->input('filtro_geral', ''));

        if ($alunoId <= 0 || !$this->alunoPertence($respId, $alunoId)) {
            if ($alunoId > 0) {
                Auth::logSecurityEvent('acesso_negado_idor', (string)$respId, [
                    'rota'             => '/portal/extrato',
                    'aluno_id_tentado' => $alunoId
                ]);
            }
            Session::setFlash('danger', 'Você não tem permissão para visualizar o extrato deste aluno.');
            $this->redirect('/portal/extrato');
            return;
        }

        $query = ['aluno_id' => $alunoId];
        if (!empty($dataInicio)) $query['data_inicio'] = $dataInicio;
        if (!empty($dataFim)) $query['data_fim'] = $dataFim;
        if (!empty($filtroGeral)) $query['filtro_geral'] = $filtroGeral;

        $this->redirect('/portal/extrato/imprimir?' . http_build_query($query));
    }

    /**
     * Espelho HTML de Impressão Direta do Extrato do Aluno no Portal da Família (Print to PDF Nativo)
     */
    public function extratoImprimir(): void
    {
        $usuario = Auth::user();
        $respId  = (int)$usuario['id'];

        $alunoId = (int)$this->input('aluno_id', (int)$this->input('aluno', 0));
        $filtroGeral = ($this->input('filtro_geral', '0') === '1');
        $dataInicioInput = trim((string)$this->input('data_inicio', ''));
        $dataFimInput    = trim((string)$this->input('data_fim', ''));

        if ($filtroGeral || (empty($dataInicioInput) && empty($dataFimInput))) {
            $dataInicio = '2020-01-01';
            $dataFim    = date('Y-m-d');
        } else {
            $dataInicio = !empty($dataInicioInput) ? $dataInicioInput : '2020-01-01';
            $dataFim    = !empty($dataFimInput) ? $dataFimInput : date('Y-m-d');
        }

        if ($alunoId <= 0 || !$this->alunoPertence($respId, $alunoId)) {
            if ($alunoId > 0) {
                Auth::logSecurityEvent('acesso_negado_idor', (string)$respId, [
                    'rota'             => '/portal/extrato',
                    'aluno_id_tentado' => $alunoId
                ]);
            }
            Session::setFlash('danger', 'Você não tem permissão para visualizar o extrato deste aluno.');
            $this->redirect('/portal/extrato');
            return;
        }

        $relCtrl = new RelatoriosController();
        $dadosExtrato = $relCtrl->obterDadosExtratoAluno($alunoId, $dataInicio, $dataFim, false, false, 1, 1, 50, false);
        if (!$dadosExtrato) {
            Session::setFlash('danger', 'Lançamentos não localizados para o aluno selecionado.');
            $this->redirect('/portal/extrato');
            return;
        }

        $dadosExtrato['operador'] = 'Portal da Família (Autoatendimento)';
        echo \App\Services\PdfService::gerarEspelhoExtratoConsumoAlunoHtml($dadosExtrato);
        if (!defined('CANTINA_TEST_MODE')) {
            exit;
        }
    }
}

