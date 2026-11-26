<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados — Fase 25:
 * Remoção Completa do Mercado Pago / Webhooks Bancários e Consolidação do Pix Manual
 *
 * Execução via Docker:
 * docker compose exec -T app php tests/fase25_pix_manual_consolidacao_test.php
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

use App\Core\Model;
use App\Models\CobrancaPix;
use App\Models\Produto;
use App\Models\Responsavel;
use App\Models\SessaoCaixa;
use App\Models\TransacaoCarteira;
use App\Models\Usuario;
use App\Models\VendaBalcao;
use App\Services\PixService;

class Fase25PixManualConsolidacaoTest
{
    private int $total = 0;
    private int $passed = 0;
    private int $failed = 0;

    private array $responsaveisLimpeza = [];
    private array $txidsLimpeza = [];
    private array $vendasLimpeza = [];
    private array $produtosLimpeza = [];
    private ?int $sessaoCaixaCriadaId = null;
    private int $operadorId = 1;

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

    public function run(): void
    {
        echo "\n======================================================================\n";
        echo " TESTES FASE 25 — CONSOLIDAÇÃO DO PIX MANUAL E REMOÇÃO DE WEBHOOKS\n";
        echo "======================================================================\n\n";

        try {
            $op = Usuario::fetchOne("SELECT id FROM usuarios WHERE ativo = 1 AND perfil = 'administrador' ORDER BY id ASC LIMIT 1")
                ?? Usuario::fetchOne("SELECT id FROM usuarios WHERE ativo = 1 ORDER BY id ASC LIMIT 1");
            $this->operadorId = (int)($op['id'] ?? 1);

            $this->testarArquivosERotasObsoletasRemovidos();
            $this->testarVarreduraZeroReferenciasLegadas();
            $this->testarConfiguracaoEMetodosPixService();
            $this->testarFluxoCompletoPortalFilaEAprovacaoManual();
            $this->testarFluxoPixBalcaoPdvManual();
        } finally {
            $this->limparAmbiente();
        }

        echo "\n----------------------------------------------------------------------\n";
        echo " RESULTADO FASE 25: {$this->passed}/{$this->total} asserções aprovadas.\n";
        echo "----------------------------------------------------------------------\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function testarArquivosERotasObsoletasRemovidos(): void
    {
        echo "1. Validando remoção física de arquivos, rotas e métodos obsoletos:\n";

        $base = dirname(__DIR__);
        $this->assert(!file_exists($base . '/app/services/Mercado' . 'PagoService.php'), 'Serviço legado de gateway externo removido');
        $this->assert(!file_exists($base . '/app/controllers/Webhook' . 'Controller.php'), 'Controlador legado de recepção externa removido');
        $this->assert(!file_exists($base . '/tests/mercado' . 'pago_pix_integration_test.php'), 'Suíte legada de integração de gateway removida');

        $indexSrc = file_get_contents($base . '/index.php') ?: '';
        $this->assert(!str_contains($indexSrc, '/webhook' . '/pix'), 'Nenhuma rota pública de callback Pix registrada em index.php');
        $this->assert(!str_contains($indexSrc, 'Webhook' . 'Controller'), 'Nenhuma referência ao controlador legado em index.php');

        foreach (['validarWebhook', 'parseWebhookPayload', 'isPayloadDevolucao', 'parseWebhookDevolucaoPayload'] as $metodo) {
            $this->assert(!method_exists(PixService::class, $metodo), "PixService::{$metodo}() removido");
        }
        echo "\n";
    }

    private function testarVarreduraZeroReferenciasLegadas(): void
    {
        echo "2. Varredura global em app/, index.php, config/ e tests/ (0 ocorrências legadas):\n";

        $base = dirname(__DIR__);
        $termosProibidos = [
            'Mercado' . 'Pago',
            'mercado' . '_pago',
            'Webhook' . 'Controller',
            '/webhook' . '/pix',
            'webhook' . '_secret',
        ];

        $alvos = [$base . '/index.php'];
        foreach (['app', 'config', 'tests'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base . '/' . $dir));
            foreach ($it as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $alvos[] = $file->getPathname();
                }
            }
        }

        $ocorrencias = [];
        foreach ($alvos as $arquivo) {
            $conteudo = file_get_contents($arquivo) ?: '';
            foreach ($termosProibidos as $termo) {
                if (stripos($conteudo, $termo) !== false) {
                    $rel = str_replace($base . DIRECTORY_SEPARATOR, '', $arquivo);
                    $ocorrencias[] = "{$rel} -> {$termo}";
                }
            }
        }

        $this->assert(empty($ocorrencias), 'Zero ocorrências dos termos legados em app/, index.php, config/ e tests/' . (empty($ocorrencias) ? '' : ' (' . implode(', ', $ocorrencias) . ')'));

        $cfgExample = require $base . '/config/config.example.php';
        $pixCfgEx = $cfgExample['integracoes']['pix'] ?? [];
        $this->assert(($pixCfgEx['provedor'] ?? '') === 'manual', "config.example.php define provedor = 'manual'");
        $this->assert(!array_key_exists('webhook' . '_secret', $pixCfgEx), 'config.example.php sem chave secreta de callback');
        $this->assert(!array_key_exists('access' . '_token', $pixCfgEx), 'config.example.php sem token de gateway');

        $cfgLocal = require $base . '/config/config.php';
        $pixCfgLocal = $cfgLocal['integracoes']['pix'] ?? [];
        $this->assert(($pixCfgLocal['provedor'] ?? '') === 'manual', "config.php define provedor = 'manual'");
        $this->assert(!array_key_exists('webhook' . '_secret', $pixCfgLocal), 'config.php sem chave secreta de callback');
        echo "\n";
    }

    private function testarConfiguracaoEMetodosPixService(): void
    {
        echo "3. Validando comportamento de PixService no modo 100% manual:\n";

        PixService::setConfigOverride(null);
        $this->assert(PixService::getProvedor() === 'manual', "Provedor ativo padrão é 'manual'");
        $this->assert(PixService::isModoManual() === true, 'PixService::isModoManual() retorna true');

        PixService::setConfigOverride([
            'app'         => ['env' => 'production'],
            'integracoes' => ['pix' => ['provedor' => 'mock']],
        ]);
        $this->assert(PixService::isModoManual() === true, 'Em produção, PixService::isModoManual() sempre impõe modo manual');
        PixService::setConfigOverride(null);
        echo "\n";
    }

    private function testarFluxoCompletoPortalFilaEAprovacaoManual(): void
    {
        echo "4. Validando ciclo completo Portal (QR Code) -> Fila -> Aprovação Manual:\n";

        $cpf = '777' . sprintf('%06d', random_int(100000, 999999)) . '25';
        $nomeFam = 'Família Teste Fase 25';
        $emailFam = 'fase25.' . uniqid() . '@colegio.local';
        $resp = Responsavel::localizarOuCriarPorCpf([
            'cpf'      => $cpf,
            'nome'     => $nomeFam,
            'email'    => $emailFam,
            'whatsapp' => '(62) 99999-2525',
        ]);
        $respId = (int)$resp['id'];
        $this->responsaveisLimpeza[] = $respId;

        // 1. Geração da cobrança Pix EMVCo estática no Portal
        $cobranca = PixService::gerarCobrancaPix($respId, 60.00, 'Recarga Teste Fase 25', [
            'nome'  => $nomeFam,
            'cpf'   => $cpf,
            'email' => $emailFam,
        ]);
        $txid = (string)$cobranca['txid'];
        $this->txidsLimpeza[] = $txid;

        $this->assert(($cobranca['sucesso'] ?? false) === true, 'Cobrança Pix gerada com sucesso no Portal');
        $this->assert(($cobranca['modo_manual'] ?? false) === true, 'Cobrança sinaliza modo_manual = true');
        $this->assert(str_starts_with((string)$cobranca['copia_e_cola'], '000201'), 'BR Code Copia e Cola inicia com 000201');
        $this->assert(str_contains((string)$cobranca['qr_code_svg'], '<svg'), 'QR Code SVG vetorial gerado');

        // 2. Responsável informa "Já fiz o Pix"
        $aviso = CobrancaPix::informarPagamentoManual($txid, $respId, null, 'Transferido via Nubank');
        $this->assert(($aviso['sucesso'] ?? false) === true, 'informarPagamentoManual() registrado com sucesso');
        $this->assert(($aviso['status'] ?? '') === CobrancaPix::STATUS_AGUARDANDO_APROVACAO, "Status alterado para 'aguardando_aprovacao'");

        // 3. Cobrança aparece na fila financeira
        $fila = CobrancaPix::listarParaAprovacao(['status' => 'aguardando_aprovacao', 'busca' => $txid], 1, 20);
        $this->assert((int)($fila['total'] ?? 0) >= 1, 'Solicitação localizada na fila de aprovação manual');

        $cobrancaDb = CobrancaPix::buscarPorTxid($txid);
        $cobrancaId = (int)($cobrancaDb['id'] ?? 0);
        $this->assert($cobrancaId > 0, 'Registro persistido em cobrancas_pix');

        // 4. Operador confere e aprova manualmente (com idempotência na 2ª chamada)
        $aprov1 = CobrancaPix::aprovarManual($cobrancaId, $this->operadorId, 60.00, 'Conferido no extrato');
        $this->assert(($aprov1['sucesso'] ?? false) === true && ($aprov1['ja_processado'] ?? true) === false, '1ª aprovação manual liquidou a cobrança');
        $this->assert(Responsavel::consultarSaldo($respId) === 60.00, 'Saldo creditado atomicamente em R$ 60,00');

        $aprov2 = CobrancaPix::aprovarManual($cobrancaId, $this->operadorId, 60.00, 'Repetição acidental');
        $this->assert(($aprov2['sucesso'] ?? false) === true && ($aprov2['ja_processado'] ?? false) === true, '2ª aprovação manual detecta idempotência (ja_processado = true)');
        $this->assert(Responsavel::consultarSaldo($respId) === 60.00, 'Saldo mantido em R$ 60,00 sem duplicação');

        $statusFinal = PixService::consultarStatus($txid);
        $this->assert(($statusFinal['status'] ?? '') === 'pago', "PixService::consultarStatus() retorna 'pago'");
        echo "\n";
    }

    private function testarFluxoPixBalcaoPdvManual(): void
    {
        echo "5. Validando Pix Balcão no PDV em modo manual:\n";

        $sessao = SessaoCaixa::obterQualquerSessaoAberta();
        if (!$sessao) {
            $sessaoId = SessaoCaixa::abrir($this->operadorId, 'matutino', 50.00);
            $this->sessaoCaixaCriadaId = $sessaoId;
        } else {
            $sessaoId = (int)$sessao['id'];
        }

        $pdo = Model::getPdo();
        $catId = (int)$pdo->query("SELECT id FROM categorias WHERE deleted_at IS NULL LIMIT 1")->fetchColumn();
        $prodId = Produto::criar([
            'codigo_interno' => 'F25PDV' . random_int(100, 999),
            'descricao'      => 'Produto Teste PDV Fase 25',
            'categoria_id'   => $catId ?: 1,
            'tipo_produto'   => 'industrializado_continuo',
            'turno'          => 'ambos',
            'preco_venda'    => 9.00,
            'estoque_atual'  => 10,
            'estoque_minimo' => 1,
            'status'         => 'ativo',
        ], [], $this->operadorId);
        $this->produtosLimpeza[] = $prodId;

        $cob = PixService::gerarCobranca(9.00, null, 'Venda Balcão Teste Fase 25', 900, $this->operadorId);
        $txid = (string)$cob['txid'];
        $this->txidsLimpeza[] = $txid;
        $this->assert(($cob['modo_manual'] ?? false) === true, 'PDV gera cobrança Pix com modo_manual = true');

        $venda = VendaBalcao::criarVenda([
            'tipo_venda'              => VendaBalcao::TIPO_AVULSO_ALUNO,
            'forma_pagamento'         => VendaBalcao::FORMA_PIX_BALCAO,
            'valor_dinheiro_recebido' => 0.0,
        ], [
            ['produto_id' => $prodId, 'quantidade' => 1],
        ], $this->operadorId, $sessaoId);
        $this->vendasLimpeza[] = (int)$venda['id'];

        $marcado = CobrancaPix::marcarPagoPdvManual($txid, (int)$venda['id'], $this->operadorId);
        $this->assert($marcado === true, 'CobrancaPix::marcarPagoPdvManual() vinculou e liquidou a cobrança do PDV');

        $cobDb = CobrancaPix::buscarPorTxid($txid);
        $this->assert(($cobDb['status'] ?? '') === CobrancaPix::STATUS_PAGO && (int)($cobDb['venda_balcao_id'] ?? 0) === (int)$venda['id'], 'Cobrança PDV persistida como paga e vinculada à venda');
        echo "\n";
    }

    private function limparAmbiente(): void
    {
        PixService::setConfigOverride(null);
        $pdo = Model::getPdo();

        foreach ($this->vendasLimpeza as $vid) {
            $pdo->prepare("DELETE FROM cobrancas_pix WHERE venda_balcao_id = :vid")->execute(['vid' => $vid]);
            $pdo->prepare("DELETE FROM itens_venda_balcao WHERE venda_balcao_id = :vid")->execute(['vid' => $vid]);
            $pdo->prepare("DELETE FROM vendas_balcao WHERE id = :vid")->execute(['vid' => $vid]);
        }

        foreach ($this->txidsLimpeza as $txid) {
            $pdo->prepare("DELETE FROM cobrancas_pix WHERE txid = :txid")->execute(['txid' => $txid]);
            $pdo->prepare("DELETE FROM transacoes_carteira WHERE referencia_id = :txid")->execute(['txid' => $txid]);
            $pdo->prepare("DELETE FROM logs_seguranca WHERE cpf_ou_usuario = :txid")->execute(['txid' => $txid]);
            $cacheFile = __DIR__ . '/../storage/cache/pix/pix_' . preg_replace('/[^A-Za-z0-9_-]/', '', $txid) . '.json';
            if (file_exists($cacheFile)) {
                @unlink($cacheFile);
            }
        }

        foreach ($this->produtosLimpeza as $pid) {
            $pdo->prepare("DELETE FROM estoque_movimentacoes WHERE produto_id = :pid")->execute(['pid' => $pid]);
            $pdo->prepare("DELETE FROM produtos WHERE id = :pid")->execute(['pid' => $pid]);
        }

        foreach ($this->responsaveisLimpeza as $rid) {
            $pdo->prepare("DELETE FROM cobrancas_pix WHERE responsavel_id = :rid")->execute(['rid' => $rid]);
            $pdo->prepare("DELETE FROM transacoes_carteira WHERE responsavel_id = :rid")->execute(['rid' => $rid]);
            $pdo->prepare("DELETE FROM responsaveis WHERE id = :rid")->execute(['rid' => $rid]);
        }

        if ($this->sessaoCaixaCriadaId !== null) {
            $pdo->prepare("DELETE FROM sessoes_caixa WHERE id = :sid")->execute(['sid' => $this->sessaoCaixaCriadaId]);
        }
    }
}

$test = new Fase25PixManualConsolidacaoTest();
$test->run();
