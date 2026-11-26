<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes: Adaptação do Módulo MED ao Fluxo 100% Manual de Recargas Pix
 *
 * Valida:
 * - Análise estática de views (contestacoes.php, recargas_pix.php, devedores.php, med_historico_pdf.php, portal)
 * - Integração /financeiro/recargas-pix -> /admin/contestacoes?estornar_cobranca=<id>
 * - Preservação do limite > 50 responsáveis na lista de seleção para pré-preenchimento
 * - Correção do bug protocolo vs rtr_id em AdminController::contestacaoManualSalvar()
 * - Estorno integral marcando cobrancas_pix.status = 'devolvido_med' sem apagar aprovado_por
 * - Estorno parcial mantendo cobrancas_pix.status = 'pago'
 * - Correção do bug motivo vs justificativa + forma_pagamento em AdminController::quitacaoMedSalvar()
 * - Retrocompatibilidade e novo parâmetro $motivo em EmailService::sendNotificacaoMed()
 *
 * Execução via Docker:
 * docker compose exec app php tests/contestacoes_estorno_manual_test.php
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

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

use App\Controllers\AdminController;
use App\Controllers\RecargasPixController;
use App\Core\Auth;
use App\Core\Session;
use App\Models\CobrancaPix;
use App\Models\Responsavel;
use App\Services\EmailService;

class ContestacoesEstornoManualTest
{
    private int $total = 0;
    private int $passed = 0;
    private int $failed = 0;
    private \PDO $pdo;

    private array $responsaveisLimpeza = [];
    private array $txidsLimpeza = [];

    public function __construct()
    {
        $this->pdo = \Database::getInstance();
    }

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

    public function run(): int
    {
        echo "=================================================================\n";
        echo " TESTES: ADAPTAÇÃO DO MÓDULO MED AO FLUXO 100% MANUAL DE PIX\n";
        echo "=================================================================\n\n";

        try {
            $this->testarAnaliseEstaticaViews();
            $this->testarFluxoIntegracaoManualMed();
            $this->testarEmailServiceRetrocompatibilidade();
        } catch (\Throwable $e) {
            $this->failed++;
            $this->total++;
            echo "\n[EXCEÇÃO CRÍTICA]: " . $e->getMessage() . "\n";
            echo $e->getTraceAsString() . "\n";
        } finally {
            $this->limparCenario();
        }

        echo "\n-----------------------------------------------------------------\n";
        echo " RESULTADO: {$this->passed} / {$this->total} asserções passaram";
        if ($this->failed > 0) {
            echo " ({$this->failed} falha(s))";
        }
        echo "\n-----------------------------------------------------------------\n";

        return $this->failed === 0 ? 0 : 1;
    }

    private function testarAnaliseEstaticaViews(): void
    {
        echo "[1] Análise Estática das Views e Sidebar...\n";

        $contestacoesHtml = (string)file_get_contents(__DIR__ . '/../app/views/admin/contestacoes.php');
        $this->assert(!str_contains($contestacoesHtml, 'BACEN'), 'contestacoes.php removeu termos de BACEN');
        $this->assert(!str_contains($contestacoesHtml, 'Ofício Bancário'), 'contestacoes.php removeu termo "Ofício Bancário"');
        $this->assert(str_contains($contestacoesHtml, 'name="tipo_ocorrencia"'), 'contestacoes.php contém select tipo_ocorrencia');
        $this->assert(str_contains($contestacoesHtml, 'name="cobranca_id"'), 'contestacoes.php contém hidden cobranca_id');
        $this->assert(str_contains($contestacoesHtml, 'name="forma_pagamento"'), 'contestacoes.php contém select forma_pagamento na quitação');
        $this->assert(str_contains($contestacoesHtml, 'abrirModalContestacaoManual'), 'contestacoes.php contém abrirModalContestacaoManual');
        $this->assert(!preg_match('/(?<!\w)(confirm|alert)\s*\(/i', $contestacoesHtml), 'contestacoes.php não usa confirm() ou alert() nativos');
        $this->assert(!preg_match('/\bplaceholder\s*=/i', $contestacoesHtml), 'contestacoes.php preserva ausência de placeholders');

        $recargasHtml = (string)file_get_contents(__DIR__ . '/../app/views/financeiro/recargas_pix.php');
        $this->assert(str_contains($recargasHtml, 'estornar_cobranca='), 'recargas_pix.php contém atalho estornar_cobranca=');
        $this->assert(str_contains($recargasHtml, "'devolvido_med'"), 'recargas_pix.php contém aba Estornadas (devolvido_med)');
        $this->assert(!preg_match('/(?<!\w)(confirm|alert)\s*\(/i', $recargasHtml), 'recargas_pix.php não usa confirm() ou alert() nativos');

        $devedoresHtml = (string)file_get_contents(__DIR__ . '/../app/views/relatorios/devedores.php');
        $this->assert(!str_contains($devedoresHtml, 'BACEN'), 'devedores.php removeu menções a BACEN');

        $medHistPdf = (string)file_get_contents(__DIR__ . '/../app/views/relatorios/med_historico_pdf.php');
        $this->assert(!str_contains($medHistPdf, 'BACEN'), 'med_historico_pdf.php removeu menção a BACEN');
        $this->assert(str_contains($medHistPdf, 'Histórico de Eventos MED'), 'med_historico_pdf.php preserva marcador Histórico de Eventos MED');

        $portalIndexHtml = (string)file_get_contents(__DIR__ . '/../app/views/portal/index.php');
        $portalCarteiraHtml = (string)file_get_contents(__DIR__ . '/../app/views/portal/carteira.php');
        $this->assert(str_contains($portalIndexHtml, 'pendência financeira ou estorno Pix'), 'portal/index.php usa mensagem suavizada para famílias');
        $this->assert(str_contains($portalCarteiraHtml, 'pendência financeira ou estorno Pix'), 'portal/carteira.php usa mensagem suavizada para famílias');

        $sidebarHtml = (string)file_get_contents(__DIR__ . '/../app/views/layouts/sidebar.php');
        $this->assert(str_contains($sidebarHtml, 'Contestações & Estornos'), 'sidebar.php atualizou item para Contestações & Estornos');
        echo "\n";
    }

    private function testarFluxoIntegracaoManualMed(): void
    {
        echo "[2] Integração End-to-End: Recarga Aprovada -> Estorno -> Quitação...\n";

        $adminId = (int)$this->pdo->query("SELECT id FROM usuarios WHERE perfil = 'administrador' AND deleted_at IS NULL LIMIT 1")->fetchColumn();
        if ($adminId <= 0) {
            $adminId = 1;
        }
        Auth::loginUsuario([
            'id'     => $adminId,
            'nome'   => 'Gestor Teste MED',
            'usuario'=> 'gestor.teste.med',
            'email'  => 'gestor.teste.med@escola.local',
            'perfil' => 'administrador',
            'role'   => 'administrador',
        ]);

        // Cria responsável de teste com nome que começa com ZZZ para testar fallback além dos 50 primeiros (LIMIT 50)
        $cpfTeste = '94' . str_pad((string)random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT);
        $resp = Responsavel::localizarOuCriarPorCpf([
            'cpf'   => $cpfTeste,
            'nome'  => 'ZZZ Responsável Teste Estorno Manual ' . random_int(100, 999),
            'email' => 'estorno.manual.' . uniqid() . '@teste.local',
        ]);
        $respId = (int)$resp['id'];
        $this->responsaveisLimpeza[] = $respId;

        $this->pdo->prepare("UPDATE responsaveis SET saldo_atual = 10.00, bloqueado_med = 0 WHERE id = :id")
            ->execute(['id' => $respId]);

        $txid1 = 'PIXEST1' . strtoupper(substr(md5(uniqid('', true)), 0, 14));
        $txid2 = 'PIXEST2' . strtoupper(substr(md5(uniqid('', true)), 0, 14));
        $this->txidsLimpeza[] = $txid1;
        $this->txidsLimpeza[] = $txid2;

        // Cobrança 1: R$ 40,00 já aprovada pelo gestor
        $stmtCob = $this->pdo->prepare(
            "INSERT INTO cobrancas_pix
             (txid, origem, responsavel_id, valor, status, provedor, copia_e_cola, pago_em, aprovado_por, analisado_em, expira_em, created_at, updated_at)
             VALUES
             (:txid, 'portal_recarga', :resp_id, :valor, 'pago', 'manual', '000201', NOW(), :aprovador, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), NOW(), NOW())"
        );
        $stmtCob->execute([
            'txid'      => $txid1,
            'resp_id'   => $respId,
            'valor'     => 40.00,
            'aprovador' => $adminId,
        ]);
        $cobranca1Id = (int)$this->pdo->lastInsertId();

        // Cobrança 2: R$ 100,00 já aprovada pelo gestor (para testar estorno parcial)
        $stmtCob->execute([
            'txid'      => $txid2,
            'resp_id'   => $respId,
            'valor'     => 100.00,
            'aprovador' => $adminId,
        ]);
        $cobranca2Id = (int)$this->pdo->lastInsertId();

        $this->assert($cobranca1Id > 0 && $cobranca2Id > 0, 'Cobranças Pix aprovadas criadas no banco de dados');

        // 2.1 Renderiza RecargasPixController com status 'pago' e verifica o botão Estornar / Contestar
        $recargasCtrl = new RecargasPixController();
        $_GET = ['status' => 'pago', 'busca' => $txid1];
        $_POST = [];
        ob_start();
        $recargasCtrl->index();
        $htmlRecargas = (string)ob_get_clean();
        $this->assert(
            str_contains($htmlRecargas, '/admin/contestacoes?estornar_cobranca=' . $cobranca1Id),
            'RecargasPixController::index() exibe botão Estornar / Contestar apontando para cobranca 1'
        );

        // 2.2 Acessa /admin/contestacoes?estornar_cobranca=$cobranca1Id e confere pré-preenchimento
        $adminCtrl = new AdminController();
        $_GET = ['estornar_cobranca' => (string)$cobranca1Id];
        $_POST = [];
        ob_start();
        $adminCtrl->contestacoes();
        $htmlContestacoes = (string)ob_get_clean();

        $this->assert(str_contains($htmlContestacoes, $txid1), 'Tela de contestações pré-carrega o TXID da recarga selecionada');
        $this->assert(str_contains($htmlContestacoes, '"cobranca_id":' . $cobranca1Id), 'JSON de pré-preenchimento inclui cobranca_id');
        $this->assert(str_contains($htmlContestacoes, '"valor":"40.00"'), 'JSON de pré-preenchimento inclui valor 40.00');
        $this->assert(
            str_contains($htmlContestacoes, 'value="' . $respId . '"'),
            'Select #responsavel_id contém o responsável mesmo estando além do LIMIT 50 alfabético'
        );

        // 2.3 Executa POST /admin/contestacoes/manual para estorno INTEGRAL da cobrança 1 (com protocolo e tipo_ocorrencia)
        $csrf = Session::generateCsrfToken();
        $_GET = [];
        $_POST = [
            'csrf_token'      => $csrf,
            'cobranca_id'     => (string)$cobranca1Id,
            'responsavel_id'  => (string)$respId,
            'tipo_ocorrencia' => 'comprovante_invalido',
            'valor'           => '40,00',
            'protocolo'       => $txid1,
            'motivo'          => 'Pix agendado cancelado no Nubank',
            'notificar_email' => '1',
        ];
        ob_start();
        $adminCtrl->contestacaoManualSalvar();
        ob_end_clean();

        $respAposEstorno1 = Responsavel::buscarPorId($respId);
        $this->assert((float)$respAposEstorno1['saldo_atual'] === -30.00, 'Saldo da carteira caiu para -R$ 30,00 após estorno de R$ 40,00');
        $this->assert((int)$respAposEstorno1['bloqueado_med'] === 1, 'Conta bloqueada preventivamente (bloqueado_med = 1)');

        $stmtTrans1 = $this->pdo->prepare(
            "SELECT * FROM transacoes_carteira
             WHERE responsavel_id = :resp_id AND tipo_transacao = 'debito_contestacao_med'
             ORDER BY id DESC LIMIT 1"
        );
        $stmtTrans1->execute(['resp_id' => $respId]);
        $trans1 = $stmtTrans1->fetch(\PDO::FETCH_ASSOC) ?: [];
        $this->assert(($trans1['referencia_id'] ?? '') === $txid1, 'Bug corrigido: referencia_id gravou o protocolo enviado (' . $txid1 . ')');
        $this->assert(
            str_contains((string)($trans1['descricao'] ?? ''), 'Pix agendado/cancelado ou comprovante não confirmado no extrato')
            && str_contains((string)($trans1['descricao'] ?? ''), 'Pix agendado cancelado no Nubank'),
            'Descrição da transação combina o tipo de ocorrência selecionado com o detalhe digitado'
        );

        $cob1Atualizada = CobrancaPix::buscarPorId($cobranca1Id);
        $this->assert(($cob1Atualizada['status'] ?? '') === CobrancaPix::STATUS_DEVOLVIDO_MED, 'Cobrança 1 teve status atualizado para devolvido_med após estorno integral');
        $this->assert((int)($cob1Atualizada['aprovado_por'] ?? 0) === $adminId, 'Auditoria aprovado_por original foi preservada na cobrança estornada');
        $this->assert(!empty($cob1Atualizada['motivo_rejeicao']), 'motivo_rejeicao preenchido na cobrança estornada');

        $listaDevolvidas = CobrancaPix::listarParaAprovacao(['status' => 'devolvido_med', 'busca' => $txid1], 1, 20);
        $this->assert((int)($listaDevolvidas['contadores']['devolvido_med'] ?? 0) >= 1, 'Contador devolvido_med na fila >= 1');
        $this->assert(count($listaDevolvidas['itens'] ?? []) === 1, 'Filtro devolvido_med em listarParaAprovacao() localiza a cobrança estornada');

        // 2.4 Executa POST /admin/contestacoes/manual para estorno PARCIAL na cobrança 2 (R$ 90 de R$ 100)
        $protoParcial = 'PARC-' . $txid2;
        $_POST = [
            'csrf_token'      => Session::generateCsrfToken(),
            'cobranca_id'     => (string)$cobranca2Id,
            'responsavel_id'  => (string)$respId,
            'tipo_ocorrencia' => 'aprovacao_indevida',
            'valor'           => '90,00',
            'protocolo'       => $protoParcial,
            'motivo'          => 'Operador aprovou R$ 100 em vez de R$ 10',
            'notificar_email' => '1',
        ];
        ob_start();
        $adminCtrl->contestacaoManualSalvar();
        ob_end_clean();

        $respAposParcial = Responsavel::buscarPorId($respId);
        $this->assert((float)$respAposParcial['saldo_atual'] === -120.00, 'Saldo atualizado para -R$ 120,00 após estorno parcial de R$ 90,00');
        $cob2Atualizada = CobrancaPix::buscarPorId($cobranca2Id);
        $this->assert(($cob2Atualizada['status'] ?? '') === CobrancaPix::STATUS_PAGO, 'Cobrança 2 permanece como pago após estorno parcial');

        // 2.5 Executa POST /admin/contestacoes/quitar validando motivo + forma_pagamento + desbloqueio
        $_POST = [
            'csrf_token'             => Session::generateCsrfToken(),
            'responsavel_id'         => (string)$respId,
            'valor'                  => '130,00',
            'forma_pagamento'        => 'pix',
            'motivo'                 => 'Quitado via Pix Nubank conferido no extrato',
            'desbloquear_se_positivo'=> '1',
        ];
        ob_start();
        $adminCtrl->quitacaoMedSalvar();
        ob_end_clean();

        $respAposQuit = Responsavel::buscarPorId($respId);
        $this->assert((float)$respAposQuit['saldo_atual'] === 10.00, 'Saldo regularizado para R$ 10,00 após quitação');
        $this->assert((int)$respAposQuit['bloqueado_med'] === 0, 'Conta desbloqueada automaticamente após quitação integral');

        $stmtTransQuit = $this->pdo->prepare(
            "SELECT * FROM transacoes_carteira
             WHERE responsavel_id = :resp_id AND tipo_transacao = 'ajuste_manual'
             ORDER BY id DESC LIMIT 1"
        );
        $stmtTransQuit->execute(['resp_id' => $respId]);
        $transQuit = $stmtTransQuit->fetch(\PDO::FETCH_ASSOC) ?: [];
        $this->assert(
            str_contains((string)($transQuit['descricao'] ?? ''), '(PIX)')
            && str_contains((string)($transQuit['descricao'] ?? ''), 'Quitado via Pix Nubank conferido no extrato'),
            'Bug corrigido: quitação gravou forma de pagamento PIX e observação do campo motivo na descrição'
        );
        echo "\n";
    }

    private function testarEmailServiceRetrocompatibilidade(): void
    {
        echo "[3] Testes de Retrocompatibilidade de EmailService::sendNotificacaoMed...\n";

        $emailService = new EmailService();
        $ok4 = $emailService->sendNotificacaoMed('familia.teste@escola.local', 40.00, -30.00, 'Maria Silva');
        $ok5 = $emailService->sendNotificacaoMed('familia.teste@escola.local', 40.00, -30.00, 'Maria Silva', 'Pix agendado cancelado no Nubank');

        $this->assert($ok4 === true, 'EmailService::sendNotificacaoMed funciona com 4 argumentos (retrocompatível)');
        $this->assert($ok5 === true, 'EmailService::sendNotificacaoMed funciona com 5 argumentos (com motivo)');
        echo "\n";
    }

    private function limparCenario(): void
    {
        foreach ($this->responsaveisLimpeza as $respId) {
            $respId = (int)$respId;
            if ($respId <= 0) {
                continue;
            }
            try {
                $stmtTransIds = $this->pdo->prepare("SELECT id FROM transacoes_carteira WHERE responsavel_id = :id");
                $stmtTransIds->execute(['id' => $respId]);
                $transIds = $stmtTransIds->fetchAll(\PDO::FETCH_COLUMN);
                if (!empty($transIds)) {
                    $placeholders = implode(',', array_fill(0, count($transIds), '?'));
                    $this->pdo->prepare("DELETE FROM logs_auditoria WHERE tabela_afetada = 'transacoes_carteira' AND registro_id IN ({$placeholders})")->execute($transIds);
                }

                $this->pdo->prepare("DELETE FROM logs_auditoria WHERE tabela_afetada = 'responsaveis' AND registro_id = :id")->execute(['id' => $respId]);
                $this->pdo->prepare("DELETE FROM cobrancas_pix WHERE responsavel_id = :id")->execute(['id' => $respId]);
                $this->pdo->prepare("DELETE FROM transacoes_carteira WHERE responsavel_id = :id")->execute(['id' => $respId]);
                $this->pdo->prepare("DELETE FROM responsaveis WHERE id = :id")->execute(['id' => $respId]);
            } catch (\Throwable $e) {
                // Melhor esforço de limpeza
            }
        }

        foreach ($this->txidsLimpeza as $txid) {
            $cachePath = __DIR__ . '/../storage/cache/pix_' . preg_replace('/[^A-Za-z0-9_\-]/', '', $txid) . '.json';
            if (is_file($cachePath)) {
                @unlink($cachePath);
            }
        }
    }
}

exit((new ContestacoesEstornoManualTest())->run());
