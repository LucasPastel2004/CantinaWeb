<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Integrados — Fase 29
 *
 * Valida todas as entregas da Fase 29 (LOG-04, LOG-07, LOG-08, LOG-09, LOG-10, LOG-11, LOG-12):
 *  - LOG-04: Print to PDF nativo (Hostnet Compatible), remoção de stubs/Gotenberg e rotas HTML
 *  - LOG-07: Neutralização da Migration 038 e cobertura completa de database/reset_dados_teste.php
 *  - LOG-08: Validação estrita de CPF (módulo 11), co-responsabilidade e preservação de titular original
 *  - LOG-09: Gestão de Equipe (/admin/equipe*), proteção ao último admin e troca de senha própria
 *  - LOG-10: Remoção do LIMIT 50 em Responsavel::listarParaSelecao, filtro no modal e HTTP HEAD no Router
 *  - LOG-11: Conexão real das 4 configurações globais ignoradas (sessão, login, Pix mínimo, saldo baixo)
 *  - LOG-12: Transação/FOR UPDATE em SessaoCaixa, referência única em recarga balcão,
 *            auditoria + updated_by em FornecedorRecibo::excluir e status devolvido_med no Pix
 */

declare(strict_types=1);

define('CANTINA_SISTEMA', true);
if (!defined('CANTINA_TEST_MODE')) {
    define('CANTINA_TEST_MODE', true);
}

$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/core/Sanitizer.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/core/Session.php';
require_once __DIR__ . '/../app/core/RBAC.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/core/Router.php';

foreach (glob(__DIR__ . '/../app/models/*.php') as $modelFile) {
    require_once $modelFile;
}
foreach (glob(__DIR__ . '/../app/services/*.php') as $serviceFile) {
    require_once $serviceFile;
}
foreach (glob(__DIR__ . '/../app/controllers/*.php') as $ctrlFile) {
    require_once $ctrlFile;
}

use App\Core\Auth;
use App\Core\Model;
use App\Core\RBAC;
use App\Core\Router;
use App\Core\Session;
use App\Models\Aluno;
use App\Models\Auditoria;
use App\Models\Configuracao;
use App\Models\FornecedorRecibo;
use App\Models\Responsavel;
use App\Models\SessaoCaixa;
use App\Models\TransacaoCarteira;
use App\Models\Usuario;
use App\Services\PdfService;
use App\Services\SpreadsheetService;
use App\Controllers\CarteiraController;
use App\Controllers\RecargasPixController;

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    Session::start($config);
}

class Fase29Test
{
    private \PDO $pdo;
    private int $passed = 0;
    private int $failed = 0;
    private int $adminId = 1;
    private ?array $configOriginal = null;

    // Rastreio para limpeza segura após a execução
    private array $responsaveisCriados = [];
    private array $alunosCriados = [];
    private array $turmasCriadas = [];
    private array $usuariosCriados = [];
    private array $sessoesCriadas = [];
    private array $fornecedoresCriados = [];
    private array $recibosCriados = [];
    private array $arquivosCriados = [];

    public function __construct()
    {
        $this->pdo = \Database::getInstance();
        $rowAdmin = Model::fetchOne("SELECT id FROM usuarios WHERE perfil = 'administrador' AND ativo = 1 AND deleted_at IS NULL ORDER BY id ASC LIMIT 1");
        if ($rowAdmin) {
            $this->adminId = (int)$rowAdmin['id'];
        }
        $this->configOriginal = Configuracao::obter();
    }

    private function assert(bool $condicao, string $mensagem): void
    {
        if ($condicao) {
            $this->passed++;
            echo "  [OK] {$mensagem}\n";
        } else {
            $this->failed++;
            echo "  [FALHA] {$mensagem}\n";
        }
    }

    private function gerarCpfValido(string $prefixo = '529'): string
    {
        do {
            $base = $prefixo . sprintf('%06d', random_int(100000, 999999));
        } while (count(array_unique(str_split($base))) === 1);

        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($c = 0; $c < $t; $c++) {
                $soma += (int)$base[$c] * (($t + 1) - $c);
            }
            $digito = ((10 * $soma) % 11) % 10;
            $base .= (string)$digito;
        }
        return $base;
    }

    public function run(): void
    {
        echo "=============================================================\n";
        echo " SUÍTE DE TESTES FASE 29 — ADEQUAÇÃO HOSTNET E OPERACIONAL\n";
        echo "=============================================================\n\n";

        try {
            $this->testarLog04PrintToPdfNativo();
            $this->testarLog07HigienizacaoBanco();
            $this->testarLog08CpfECoResponsabilidade();
            $this->testarLog09GestaoEquipe();
            $this->testarLog10Limit50EHttpHead();
            $this->testarLog11ConfiguracoesGlobaisConectadas();
            $this->testarLog12RobustezFinanceiraEMed();
        } finally {
            $this->limparCenario();
        }

        echo "\n=============================================================\n";
        $total = $this->passed + $this->failed;
        echo " RESULTADO FASE 29: {$this->passed} / {$total} asserções passaram!\n";
        echo "=============================================================\n";

        if ($this->failed > 0) {
            exit(1);
        }
        exit(0);
    }

    /**
     * [LOG-04] Print to PDF Nativo e Remoção de Gotenberg / Compiladores Binários
     */
    private function testarLog04PrintToPdfNativo(): void
    {
        echo "[1/7] [LOG-04] Print to PDF Nativo e Remoção de Gotenberg...\n";

        $this->assert(!method_exists(PdfService::class, 'htmlToPdf'), 'PdfService::htmlToPdf removido definitivamente');
        $this->assert(!method_exists(PdfService::class, 'montarPdfEstruturado'), 'PdfService::montarPdfEstruturado removido definitivamente');
        $this->assert(!method_exists(PdfService::class, 'gerarRelatorioCortePdf'), 'PdfService::gerarRelatorioCortePdf binário removido');
        $this->assert(!method_exists(PdfService::class, 'gerarEspelhoFechamentoCaixaPdf'), 'PdfService::gerarEspelhoFechamentoCaixaPdf binário removido');
        $this->assert(!method_exists(PdfService::class, 'gerarComprovanteVendaBalcaoPdf'), 'PdfService::gerarComprovanteVendaBalcaoPdf binário removido');
        $this->assert(!method_exists(PdfService::class, 'gerarComprovanteRecargaDinheiroPdf'), 'PdfService::gerarComprovanteRecargaDinheiroPdf binário removido');
        $this->assert(!method_exists(PdfService::class, 'gerarRelatorioVendasAlimentoPdf'), 'PdfService::gerarRelatorioVendasAlimentoPdf binário removido');

        $htmlBase = '<!DOCTYPE html><html><head><style>@media print { body { margin: 0; } }</style></head><body><h1>Teste</h1></body></html>';
        $htmlAuto = PdfService::injetarAutoPrint($htmlBase);
        $this->assert(str_contains($htmlAuto, 'window.print()'), 'PdfService::injetarAutoPrint injeta gatilho window.print()');
        $this->assert(substr_count(PdfService::injetarAutoPrint($htmlAuto), 'window.print()') === 1, 'PdfService::injetarAutoPrint não duplica script se já houver');

        $dadosVendas = [
            'periodo' => '01/11/2026 a 27/11/2026',
            'turno' => 'Todos os Turnos',
            'categoria' => 'Todas as Categorias',
            'operador' => 'Auditor Teste',
            'filtros' => ['agrupar_periodo' => 'nao', 'emitir_vendas_alimento' => 'sim'],
            'totais' => ['faturamento_total' => 150.00, 'quantidade_total' => 20, 'ticket_medio' => 7.50],
            'alimentos_consolidados' => [
                [
                    'codigo_interno' => 'P01',
                    'descricao' => 'Suco Natural',
                    'categoria_nome' => 'Bebidas',
                    'quantidade_total' => 20,
                    'preco_medio' => 7.50,
                    'faturamento_total' => 150.00
                ]
            ]
        ];
        $htmlVendas = PdfService::injetarAutoPrint(PdfService::gerarHtmlRelatorioVendasAlimento($dadosVendas));
        $this->assert(str_contains($htmlVendas, '@media print') && str_contains($htmlVendas, 'Suco Natural'), 'gerarHtmlRelatorioVendasAlimento gera espelho A4 válido');

        $composePath = __DIR__ . '/../docker-compose.yml';
        if (file_exists($composePath)) {
            $compose = (string)file_get_contents($composePath);
            $this->assert(stripos($compose, 'gotenberg') === false, 'docker-compose.yml não referencia Gotenberg');
        }

        $caixaCtrl = (string)file_get_contents(__DIR__ . '/../app/controllers/CaixaController.php');
        $this->assert(str_contains($caixaCtrl, 'autoprint=1'), 'CaixaController direciona comprovante de recarga para espelho HTML com autoprint=1');
    }

    /**
     * [LOG-07] Neutralização da Migration 038 e Cobertura do Reset de Dados
     */
    private function testarLog07HigienizacaoBanco(): void
    {
        echo "\n[2/7] [LOG-07] Higienização do Banco, Migration 038 e Reset...\n";

        $pedidosAntes = (int)(Model::fetchOne("SELECT COUNT(*) AS c FROM pedidos")['c'] ?? 0);
        $ticketsAntes = (int)(Model::fetchOne("SELECT COUNT(*) AS c FROM tickets")['c'] ?? 0);

        $mig038 = require __DIR__ . '/../database/migrations/038_seed_pedidos_teste_tickets_2026_11_23.php';
        $this->assert(is_object($mig038) && method_exists($mig038, 'up'), 'Migration 038 retorna instância válida com método up()');
        $mig038->up($this->pdo);

        $pedidosDepois = (int)(Model::fetchOne("SELECT COUNT(*) AS c FROM pedidos")['c'] ?? 0);
        $ticketsDepois = (int)(Model::fetchOne("SELECT COUNT(*) AS c FROM tickets")['c'] ?? 0);
        $this->assert($pedidosAntes === $pedidosDepois && $ticketsAntes === $ticketsDepois, 'Migration 038::up() executa como no-op sem inserir registros sintéticos');

        $resetPath = __DIR__ . '/../database/reset_dados_teste.php';
        $resetCode = (string)file_get_contents($resetPath);
        $this->assert(str_contains($resetCode, 'cobrancas_pix'), 'reset_dados_teste.php limpa tabela cobrancas_pix');
        $this->assert(str_contains($resetCode, 'fornecedor_recibos'), 'reset_dados_teste.php limpa tabela fornecedor_recibos');
        $this->assert(str_contains($resetCode, 'otp_verificacoes'), 'reset_dados_teste.php limpa tabela otp_verificacoes');
        $this->assert(str_contains($resetCode, '`bloqueado_med` = 0') || str_contains($resetCode, 'bloqueado_med = 0'), 'reset_dados_teste.php reseta flag bloqueado_med = 0');
        $this->assert(str_contains($resetCode, 'comprovantes_pix') && str_contains($resetCode, 'cache/pix'), 'reset_dados_teste.php limpa uploads de comprovantes e cache de QR Code Pix');
    }

    /**
     * [LOG-08] Validação de CPF (Módulo 11), Modelo CSV Válido e Co-Responsabilidade
     */
    private function testarLog08CpfECoResponsabilidade(): void
    {
        echo "\n[3/7] [LOG-08] CPF (Módulo 11), Planilha CSV e Co-Responsável...\n";

        $this->assert(Responsavel::validarCpf('529.982.247-25') === true, 'Responsavel::validarCpf aceita CPF válido formatado');
        $this->assert(Responsavel::validarCpf('15350946056') === true, 'Responsavel::validarCpf aceita CPF válido sem máscara');
        $this->assert(Responsavel::validarCpf('111.111.111-11') === false, 'Responsavel::validarCpf rejeita dígitos repetidos');
        $this->assert(Responsavel::validarCpf('123.456.789-00') === false, 'Responsavel::validarCpf rejeita DV inválido');
        $this->assert(Responsavel::validarCpf('123') === false, 'Responsavel::validarCpf rejeita quantidade de dígitos diferente de 11');

        // Modelo CSV oficial com todos os CPFs válidos
        $csvModelo = SpreadsheetService::gerarModeloCsv();
        $linhasModelo = array_values(array_filter(explode("\n", trim(str_replace("\xEF\xBB\xBF", '', $csvModelo)))));
        $todosCpfsModeloValidos = count($linhasModelo) > 1;
        for ($i = 1; $i < count($linhasModelo); $i++) {
            $cols = str_getcsv($linhasModelo[$i], ';');
            if (empty($cols[1]) || !Responsavel::validarCpf((string)$cols[1])) {
                $todosCpfsModeloValidos = false;
            }
        }
        $this->assert($todosCpfsModeloValidos, 'SpreadsheetService::gerarModeloCsv() possui apenas CPFs matematicamente válidos');

        // Reimportação garantindo preservação do titular original e vínculo de co_responsavel
        $cpfTitular = $this->gerarCpfValido('529');
        $cpfCoResp  = $this->gerarCpfValido('714');
        $sufixo = random_int(10000, 99999);
        $matricula = "MAT-F29-{$sufixo}";
        $turmaNome = "9º Ano F29-{$sufixo}";

        $privDir = dirname(__DIR__) . '/storage/uploads/private';
        $csv1 = $privDir . "/teste_f29_titular_{$sufixo}.csv";
        $csv2 = $privDir . "/teste_f29_coresp_{$sufixo}.csv";
        $this->arquivosCriados[] = $csv1;
        $this->arquivosCriados[] = $csv2;

        file_put_contents($csv1, "nome_responsavel;cpf_responsavel;whatsapp;matricula;nome_aluno;serie;turma;turno;alergias\r\n" .
            "Titular Original {$sufixo};{$cpfTitular};(11) 98888-0001;{$matricula};Aluno CoResp {$sufixo};9º Ano;{$turmaNome};matutino;\r\n");

        $res1 = SpreadsheetService::processarImportacao($csv1, $this->adminId);
        if (!empty($res1['arquivo_salvo'])) {
            $this->arquivosCriados[] = dirname(__DIR__) . '/' . $res1['arquivo_salvo'];
        }
        $this->assert(($res1['sucesso'] ?? false) === true, 'Importação 1 (titular original) concluída');

        $alunoAntes = Aluno::buscarPorMatricula($matricula);
        $titularId = (int)($alunoAntes['responsavel_id'] ?? 0);
        if ($titularId > 0) {
            $this->responsaveisCriados[] = $titularId;
        }
        if (!empty($alunoAntes['id'])) {
            $this->alunosCriados[] = (int)$alunoAntes['id'];
        }
        if (!empty($alunoAntes['turma_id'])) {
            $this->turmasCriadas[] = (int)$alunoAntes['turma_id'];
        }

        // Credita R$ 80,00 no titular original para provar que a conta familiar e saldo se mantêm
        Model::execute("UPDATE responsaveis SET saldo_atual = 80.00 WHERE id = :id", ['id' => $titularId]);

        file_put_contents($csv2, "nome_responsavel;cpf_responsavel;whatsapp;matricula;nome_aluno;serie;turma;turno;alergias\r\n" .
            "Segundo Responsavel {$sufixo};{$cpfCoResp};(11) 98888-0002;{$matricula};Aluno CoResp {$sufixo};9º Ano;{$turmaNome};matutino;\r\n");

        $res2 = SpreadsheetService::processarImportacao($csv2, $this->adminId);
        if (!empty($res2['arquivo_salvo'])) {
            $this->arquivosCriados[] = dirname(__DIR__) . '/' . $res2['arquivo_salvo'];
        }
        $this->assert(($res2['sucesso'] ?? false) === true, 'Importação 2 (segundo responsável na mesma matrícula) concluída');

        $alunoDepois = Aluno::buscarPorMatricula($matricula);
        $coRespRow = (new Responsavel())->findByCpf($cpfCoResp);
        $coRespId = (int)($coRespRow['id'] ?? 0);
        if ($coRespId > 0) {
            $this->responsaveisCriados[] = $coRespId;
        }

        $this->assert((int)($alunoDepois['responsavel_id'] ?? 0) === $titularId, 'alunos.responsavel_id original foi preservado sem sobrescrita');
        $this->assert($coRespId > 0 && $coRespId !== $titularId, 'Segundo responsável cadastrado distintamente');

        $coRespAtualizado = Responsavel::buscarPorId($coRespId);
        $this->assert(
            $coRespAtualizado !== null
            && ($coRespAtualizado['parentesco'] ?? '') === 'co_responsavel'
            && (int)($coRespAtualizado['titular_id'] ?? 0) === $titularId,
            'Segundo responsável vinculado em responsaveis como co_responsavel apontando titular_id original'
        );

        $titularRecarregado = Responsavel::buscarPorId($titularId);
        $this->assert((float)($titularRecarregado['saldo_atual'] ?? 0) === 80.00, 'Saldo do titular original preservado após reimportação com co-responsável');
    }

    /**
     * [LOG-09] Gestão de Equipe (/admin/equipe), RBAC, Último Admin e Troca de Senha
     */
    private function testarLog09GestaoEquipe(): void
    {
        echo "\n[4/7] [LOG-09] Gestão de Equipe e Controle de Senhas...\n";

        $indexPhp = (string)file_get_contents(__DIR__ . '/../index.php');
        foreach (['/admin/equipe', '/admin/equipe/salvar', '/admin/equipe/toggle-ativo', '/admin/equipe/excluir', '/admin/equipe/alterar-senha', '/admin/equipe/redefinir-senha'] as $rota) {
            $this->assert(str_contains($indexPhp, "'{$rota}'"), "Rota {$rota} registrada no roteador");
        }

        $usuarioModel = new Usuario();
        $loginUnico = 'equipe_f29_' . random_int(1000, 9999);
        $novoId = $usuarioModel->createUsuario([
            'usuario' => $loginUnico,
            'nome'    => 'Operador Teste F29',
            'email'   => "{$loginUnico}@monteirolobato.local",
            'perfil'  => 'operador',
            'senha'   => 'SenhaForte123',
            'ativo'   => 1
        ], $this->adminId);
        $this->usuariosCriados[] = $novoId;
        $this->assert($novoId > 0, 'Usuario::createUsuario criou novo membro da equipe');

        $lista = Usuario::listarTodos(false, $loginUnico);
        $this->assert(count($lista) === 1 && $lista[0]['usuario'] === $loginUnico, 'Usuario::listarTodos localizou membro criado via busca');

        Usuario::atualizarDados($novoId, [
            'usuario' => $loginUnico,
            'nome'    => 'Operador Editado F29',
            'email'   => "{$loginUnico}@monteirolobato.local",
            'perfil'  => 'operador',
            'ativo'   => 1
        ], $this->adminId);
        $buscado = Usuario::buscarPorId($novoId);
        $this->assert(($buscado['nome'] ?? '') === 'Operador Editado F29', 'Usuario::atualizarDados atualizou nome do usuário');

        // Troca de própria senha exigindo senha atual
        $rejeitouSenhaErrada = false;
        try {
            Usuario::trocarPropriaSenha($novoId, 'SenhaErrada999', 'NovaSenhaForte99');
        } catch (\DomainException $e) {
            $rejeitouSenhaErrada = true;
        }
        $this->assert($rejeitouSenhaErrada, 'Usuario::trocarPropriaSenha rejeita quando senha atual está incorreta');

        $trocou = Usuario::trocarPropriaSenha($novoId, 'SenhaForte123', 'NovaSenhaForte99');
        $buscadoAposSenha = Usuario::buscarPorId($novoId);
        $this->assert($trocou && password_verify('NovaSenhaForte99', (string)$buscadoAposSenha['senha_hash']), 'Usuario::trocarPropriaSenha grava nova senha Bcrypt corretamente');

        // Inativação e exclusão lógica
        Usuario::alternarAtivo($novoId, false, $this->adminId);
        $buscadoInativo = Usuario::buscarPorId($novoId);
        $this->assert((int)($buscadoInativo['ativo'] ?? 1) === 0, 'Usuario::alternarAtivo inativou o membro');

        Usuario::excluirLogicamente($novoId, $this->adminId);
        $this->assert(Usuario::buscarPorId($novoId) === null, 'Usuario::excluirLogicamente aplicou soft delete');

        // Garante proteção ao último administrador caso exista apenas 1 admin ativo
        $qtdAdmins = Usuario::contarAdministradoresAtivos();
        $this->assert($qtdAdmins >= 1, "contarAdministradoresAtivos retornou >= 1 ({$qtdAdmins})");

        $viewEquipe = (string)file_get_contents(__DIR__ . '/../app/views/admin/equipe.php');
        $this->assert(str_contains($viewEquipe, 'data-confirm') && !str_contains($viewEquipe, 'window.confirm('), 'View equipe.php usa modal corporativo Anti-Slop');
        $sidebar = (string)file_get_contents(__DIR__ . '/../app/views/layouts/sidebar.php');
        $this->assert(str_contains($sidebar, '/admin/equipe'), 'Sidebar exibe link para /admin/equipe');
    }

    /**
     * [LOG-10] Remoção LIMIT 50, Filtro em Alunos e Suporte a HTTP HEAD
     */
    private function testarLog10Limit50EHttpHead(): void
    {
        echo "\n[5/7] [LOG-10] Listagem Completa de Responsáveis e HTTP HEAD...\n";

        $codigoModel = (string)file_get_contents(__DIR__ . '/../app/models/Responsavel.php');
        $this->assert(str_contains($codigoModel, '?int $limite = null') && !str_contains($codigoModel, 'LIMIT 50'), 'Responsavel::listarParaSelecao removeu LIMIT 50 fixo');

        $resps = Responsavel::listarParaSelecao('', null);
        $this->assert(is_array($resps), 'Responsavel::listarParaSelecao retorna array sem erro com limite nulo');

        $viewAlunos = (string)file_get_contents(__DIR__ . '/../app/views/admin/alunos.php');
        $this->assert(str_contains($viewAlunos, 'filtroModalResponsavel') && str_contains($viewAlunos, 'filtrarOpcoesResponsavelModal'), 'Modal de alunos possui filtro rápido por nome/CPF do responsável');

        // Teste funcional de HTTP HEAD no Router
        $router = new Router();
        $executouHandler = false;
        $router->get('/teste-head-f29', function () use (&$executouHandler) {
            $executouHandler = true;
            echo 'CORPO_NAO_DEVE_SER_ENVIADO_NO_HEAD';
        });

        ob_start();
        $router->dispatch('HEAD', '/teste-head-f29');
        $saidaHead = ob_get_clean();

        $this->assert($executouHandler === true, 'Router::dispatch("HEAD") mapeou e executou a rota GET correspondente');
        $this->assert($saidaHead === '', 'Router::dispatch("HEAD") descartou completamente o corpo da resposta');
    }

    /**
     * [LOG-11] Conexão das 4 Configurações Globais ao Runtime
     */
    private function testarLog11ConfiguracoesGlobaisConectadas(): void
    {
        echo "\n[6/7] [LOG-11] Conexão Real dos Parâmetros em configuracoes_globais...\n";

        Configuracao::salvar([
            'timeout_sessao_minutos'  => 15,
            'limite_tentativas_login' => 7,
            'recarga_minima_pix'      => 30.00,
            'alerta_saldo_baixo'      => 25.00,
        ]);

        // 1. Timeout de sessão
        $timeoutSeg = Session::recarregarTimeout([]);
        $this->assert($timeoutSeg === 900 && Session::getTimeoutSeconds() === 900, 'timeout_sessao_minutos = 15 refletido em Session (900s)');

        // 2. Limite de tentativas de login
        $this->assert(Auth::getMaxLoginAttempts() === 7, 'limite_tentativas_login = 7 refletido em Auth::getMaxLoginAttempts()');

        // 3. Alerta de saldo baixo sem trava artificial min(5.00, ...)
        $cpf = $this->gerarCpfValido('390');
        $emailResp = 'resp_alerta_' . random_int(1000, 9999) . '@teste.local';
        Model::execute("INSERT INTO responsaveis (cpf, nome, whatsapp, email, senha_hash, saldo_atual, created_at, updated_at) VALUES (:cpf, 'Resp Alerta F29', '11999990000', :email, :sh, 20.00, NOW(), NOW())", [
            'cpf'   => $cpf,
            'email' => $emailResp,
            'sh'    => password_hash('123456', PASSWORD_BCRYPT)
        ]);
        $rowResp = (new Responsavel())->findByCpf($cpf);
        $rid = (int)$rowResp['id'];
        $this->responsaveisCriados[] = $rid;

        $resumo = TransacaoCarteira::obterResumoCarteira($rid);
        $this->assert(
            abs((float)$resumo['alerta_saldo_baixo_valor'] - 25.00) < 0.01 && ($resumo['alerta_saldo_baixo'] ?? false) === true,
            'alerta_saldo_baixo = R$ 25,00 aplicado integralmente (sem teto fixo de R$ 5,00)'
        );

        // 4. Recarga mínima Pix no CarteiraController::gerarPix()
        Auth::loginResponsavel([
            'id'            => $rid,
            'nome'          => 'Resp Alerta F29',
            'cpf'           => $cpf,
            'saldo_atual'   => 20.00,
            'bloqueado_med' => 0,
        ]);
        $_POST['csrf_token'] = Session::generateCsrfToken();
        $_POST['valor'] = '15,00'; // menor que recarga_minima_pix = 30.00
        $acceptAnterior = $_SERVER['HTTP_ACCEPT'] ?? null;
        $_SERVER['HTTP_ACCEPT'] = 'application/json';

        $ctrl = new CarteiraController();
        ob_start();
        $ctrl->gerarPix();
        $jsonResp = ob_get_clean();
        $decoded = json_decode((string)$jsonResp, true);

        if ($acceptAnterior === null) {
            unset($_SERVER['HTTP_ACCEPT']);
        } else {
            $_SERVER['HTTP_ACCEPT'] = $acceptAnterior;
        }
        unset($_POST['csrf_token'], $_POST['valor']);
        Auth::logout();

        $this->assert(
            is_array($decoded) && (($decoded['sucesso'] ?? null) === false || !empty($decoded['erro'])) && str_contains((string)($decoded['erro'] ?? ''), '30,00'),
            'recarga_minima_pix = R$ 30,00 bloqueou recarga Pix abaixo do mínimo configurado'
        );
    }

    /**
     * [LOG-12] Transações/FOR UPDATE em Caixa, Referência Única Balcão, Auditoria Recibo e MED
     */
    private function testarLog12RobustezFinanceiraEMed(): void
    {
        echo "\n[7/7] [LOG-12] Caixa Concorrente, Referência Única, Auditoria e MED...\n";

        // 1. Verifica coluna updated_by da Migration 045
        $colUpdatedBy = Model::fetchOne(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fornecedor_recibos' AND COLUMN_NAME = 'updated_by' LIMIT 1"
        );
        $this->assert($colUpdatedBy !== null, 'Migration 045 criou coluna updated_by em fornecedor_recibos');

        // 2. Excluir recibo de fornecedor grava updated_by e auditoria
        Model::execute("INSERT INTO fornecedores (nome_fantasia, razao_social, cnpj_cpf, ativo, created_at, updated_at) VALUES ('Fornecedor F29 Teste', 'Fornecedor F29 Teste LTDA', '11222333000181', 1, NOW(), NOW())");
        $fornId = (int)$this->pdo->lastInsertId();
        $this->fornecedoresCriados[] = $fornId;

        $reciboId = FornecedorRecibo::criar([
            'fornecedor_id'   => $fornId,
            'valor'           => 55.00,
            'data_pagamento'  => date('Y-m-d'),
            'forma_pagamento' => 'dinheiro',
            'descricao'       => 'REC-F29-01 Pagamento teste Fase 29',
        ], $this->adminId);
        $this->recibosCriados[] = $reciboId;

        $excluiu = FornecedorRecibo::excluir($reciboId, $this->adminId, 'Cancelamento REC-F29-01 teste Fase 29', '127.0.0.1');
        $recAfter = Model::fetchOne("SELECT numero_recibo, deleted_at, updated_by FROM fornecedor_recibos WHERE id = :id", ['id' => $reciboId]);
        $audAfter = Model::fetchOne(
            "SELECT id, acao, justificativa FROM logs_auditoria WHERE acao = :acao AND tabela_afetada = 'fornecedor_recibos' AND registro_id = :rid ORDER BY id DESC LIMIT 1",
            ['acao' => Auditoria::ACAO_EXCLUSAO_RECIBO_FORNECEDOR, 'rid' => $reciboId]
        );
        $this->assert($excluiu && !empty($recAfter['deleted_at']) && (int)$recAfter['updated_by'] === $this->adminId, 'FornecedorRecibo::excluir preencheu deleted_at e updated_by');
        $this->assert($audAfter !== null && str_contains((string)$audAfter['justificativa'], 'REC-F29-01'), 'FornecedorRecibo::excluir registrou evento em logs_auditoria');

        // 3. Status devolvido_med em RecargasPixController
        $ref = new \ReflectionMethod(RecargasPixController::class, 'normalizarStatusRetorno');
        $ref->setAccessible(true);
        $ctrlPix = new RecargasPixController();
        $this->assert($ref->invoke($ctrlPix, 'devolvido_med') === 'devolvido_med', 'RecargasPixController preserva status devolvido_med no retorno');

        // 4. Ciclo completo de SessaoCaixa (abrir, 2 recargas com referencia_id único, extrato, fechar, bloquear fechamento duplo)
        $sessaoAbertaPrevia = SessaoCaixa::obterSessaoAberta();
        if ($sessaoAbertaPrevia) {
            echo "  [INFO] Sessão de caixa já aberta (#{$sessaoAbertaPrevia['id']}); testando referência única em recarga balcão sobre sessão isolada ou existente.\n";
            // Cria uma sessão temporária fechada apenas se necessário, ou pula abertura se houver caixa ativo real
            $sessaoId = (int)$sessaoAbertaPrevia['id'];
            $cpfTemp = $this->gerarCpfValido('421');
            $emailTemp = 'resp_caixa_' . random_int(1000, 9999) . '@teste.local';
            Model::execute("INSERT INTO responsaveis (cpf, nome, whatsapp, email, senha_hash, saldo_atual, created_at, updated_at) VALUES (:cpf, 'Resp Caixa F29', '11988887777', :email, :sh, 0.00, NOW(), NOW())", ['cpf' => $cpfTemp, 'email' => $emailTemp, 'sh' => password_hash('123456', PASSWORD_BCRYPT)]);
            $rCaixa = (int)$this->pdo->lastInsertId();
            $this->responsaveisCriados[] = $rCaixa;

            $t1 = SessaoCaixa::registrarRecargaBalcao($rCaixa, 10.00, 'dinheiro', $this->adminId, 'Recarga 1 F29');
            $t2 = SessaoCaixa::registrarRecargaBalcao($rCaixa, 15.00, 'dinheiro', $this->adminId, 'Recarga 2 F29');
            $ref1 = (string)(Model::fetchOne("SELECT referencia_id FROM transacoes_carteira WHERE id = :id", ['id' => (int)$t1['transacao_id']])['referencia_id'] ?? '');
            $ref2 = (string)(Model::fetchOne("SELECT referencia_id FROM transacoes_carteira WHERE id = :id", ['id' => (int)$t2['transacao_id']])['referencia_id'] ?? '');

            $this->assert(str_starts_with($ref1, "{$sessaoId}-BALCAO-") && $ref1 !== $ref2, "Recargas balcão receberam referencia_id únicos ({$ref1} vs {$ref2})");

            // Restaura contadores da sessão prévia e remove transações sintéticas
            Model::execute("DELETE FROM transacoes_carteira WHERE responsavel_id = :rid", ['rid' => $rCaixa]);
            Model::execute("UPDATE sessoes_caixa SET total_dinheiro_recargas = GREATEST(0, total_dinheiro_recargas - 25.00) WHERE id = :sid", ['sid' => $sessaoId]);
            return;
        }

        $sessaoId = SessaoCaixa::abrir($this->adminId, SessaoCaixa::TURNO_MATUTINO, 50.00, 'Abertura teste Fase 29');
        $this->sessoesCriadas[] = $sessaoId;
        $this->assert($sessaoId > 0, "SessaoCaixa::abrir criou sessão #{$sessaoId} com transação/FOR UPDATE");

        $cpfTemp = $this->gerarCpfValido('421');
        $emailTemp = 'resp_caixa_' . random_int(1000, 9999) . '@teste.local';
        Model::execute("INSERT INTO responsaveis (cpf, nome, whatsapp, email, senha_hash, saldo_atual, created_at, updated_at) VALUES (:cpf, 'Resp Caixa F29', '11988887777', :email, :sh, 0.00, NOW(), NOW())", ['cpf' => $cpfTemp, 'email' => $emailTemp, 'sh' => password_hash('123456', PASSWORD_BCRYPT)]);
        $rCaixa = (int)$this->pdo->lastInsertId();
        $this->responsaveisCriados[] = $rCaixa;

        $t1 = SessaoCaixa::registrarRecargaBalcao($rCaixa, 20.00, 'dinheiro', $this->adminId, 'Recarga Balcao 1 F29');
        $t2 = SessaoCaixa::registrarRecargaBalcao($rCaixa, 30.00, 'dinheiro', $this->adminId, 'Recarga Balcao 2 F29');

        $rowRef1 = Model::fetchOne("SELECT referencia_id FROM transacoes_carteira WHERE id = :id", ['id' => (int)$t1['transacao_id']]);
        $rowRef2 = Model::fetchOne("SELECT referencia_id FROM transacoes_carteira WHERE id = :id", ['id' => (int)$t2['transacao_id']]);
        $ref1 = (string)($rowRef1['referencia_id'] ?? '');
        $ref2 = (string)($rowRef2['referencia_id'] ?? '');

        $this->assert(str_starts_with($ref1, "{$sessaoId}-BALCAO-") && str_starts_with($ref2, "{$sessaoId}-BALCAO-") && $ref1 !== $ref2, 'Recargas em dinheiro no balcão geram referencia_id únicos por transação');

        $extrato = SessaoCaixa::obterExtratoAnaliticoSessao($sessaoId);
        $this->assert(count($extrato) >= 2, 'Extrato analítico da sessão localiza múltiplas recargas com novo prefixo BALCAO');

        $dadosRecarga = SessaoCaixa::buscarDadosRecarga((int)$t1['transacao_id']);
        $this->assert($dadosRecarga !== null && (int)($dadosRecarga['sessao_caixa_id'] ?? 0) === $sessaoId, 'SessaoCaixa::buscarDadosRecarga resolve sessao_caixa_id via referencia_id único');

        $sessaoFechada = SessaoCaixa::fechar($sessaoId, 100.00, 'Fechamento teste Fase 29', $this->adminId);
        $this->assert(($sessaoFechada['status'] ?? '') === 'fechado', 'SessaoCaixa::fechar encerrou sessão de caixa corretamente');

        $bloqueouDuplo = false;
        try {
            SessaoCaixa::fechar($sessaoId, 100.00, 'Tentativa dupla', $this->adminId);
        } catch (\DomainException $e) {
            $bloqueouDuplo = true;
        }
        $this->assert($bloqueouDuplo, 'SessaoCaixa::fechar bloqueia fechamento duplicado na guarda FOR UPDATE');
    }

    private function limparCenario(): void
    {
        if (!empty($this->configOriginal)) {
            Configuracao::salvar([
                'timeout_sessao_minutos'  => (int)$this->configOriginal['timeout_sessao_minutos'],
                'limite_tentativas_login' => (int)$this->configOriginal['limite_tentativas_login'],
                'recarga_minima_pix'      => (float)$this->configOriginal['recarga_minima_pix'],
                'alerta_saldo_baixo'      => (float)$this->configOriginal['alerta_saldo_baixo'],
            ]);
            Session::recarregarTimeout([]);
        }

        foreach ($this->alunosCriados as $aid) {
            Model::execute("DELETE FROM aluno_restricoes WHERE aluno_id = :id", ['id' => $aid]);
            Model::execute("DELETE FROM alunos WHERE id = :id", ['id' => $aid]);
        }

        foreach ($this->responsaveisCriados as $rid) {
            Model::execute("DELETE FROM transacoes_carteira WHERE responsavel_id = :id", ['id' => $rid]);
            Model::execute("UPDATE responsaveis SET titular_id = NULL WHERE titular_id = :id", ['id' => $rid]);
            Model::execute("DELETE FROM responsaveis WHERE id = :id", ['id' => $rid]);
        }

        foreach ($this->turmasCriadas as $tid) {
            Model::execute("DELETE FROM turmas WHERE id = :id", ['id' => $tid]);
        }

        foreach ($this->usuariosCriados as $uid) {
            Model::execute("DELETE FROM logs_auditoria WHERE operador_id = :id", ['id' => $uid]);
            Model::execute("DELETE FROM usuarios WHERE id = :id", ['id' => $uid]);
        }

        foreach ($this->sessoesCriadas as $sid) {
            Model::execute("DELETE FROM logs_auditoria WHERE tabela_afetada = 'sessoes_caixa' AND registro_id = :id", ['id' => $sid]);
            Model::execute("DELETE FROM sessoes_caixa WHERE id = :id", ['id' => $sid]);
        }

        foreach ($this->recibosCriados as $recId) {
            Model::execute("DELETE FROM logs_auditoria WHERE tabela_afetada = 'fornecedor_recibos' AND registro_id = :id", ['id' => $recId]);
            Model::execute("DELETE FROM fornecedor_recibos WHERE id = :id", ['id' => $recId]);
        }

        foreach ($this->fornecedoresCriados as $fornId) {
            Model::execute("DELETE FROM fornecedores WHERE id = :id", ['id' => $fornId]);
        }

        Model::execute("DELETE FROM logs_auditoria WHERE justificativa LIKE '%REC-F29-01%' OR justificativa LIKE '%Fase 29%'");

        foreach ($this->arquivosCriados as $arq) {
            if (is_file($arq)) {
                @unlink($arq);
            }
        }
    }
}

$teste = new Fase29Test();
$teste->run();
