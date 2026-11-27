<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes: Fluxo 100% Manual de Recarga Pix (Nubank Direto — Taxa 0%)
 *
 * Cobre migração 043, modo manual em PixService, configuração de conta Pix,
 * geração de cobrança no Portal, aviso "Já fiz o Pix" com upload de comprovante
 * privado, rejeição de upload inválido, proteção IDOR, aprovação manual atômica,
 * idempotência dupla, ajuste de valor, rejeição com motivo obrigatório,
 * PDV balcão manual, fila/renderização em RecargasPixController e RBAC.
 *
 * Execução via Docker:
 * docker compose exec app php tests/pix_manual_approval_test.php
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
use App\Controllers\CarteiraController;
use App\Controllers\PdvController;
use App\Controllers\RecargasPixController;
use App\Core\Auth;
use App\Core\Model;
use App\Core\RBAC;
use App\Models\CobrancaPix;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Models\Responsavel;
use App\Models\SessaoCaixa;
use App\Models\TransacaoCarteira;
use App\Models\Usuario;
use App\Models\VendaBalcao;
use App\Services\PixService;

class PixManualApprovalTest
{
    private int $total = 0;
    private int $passed = 0;
    private int $failed = 0;

    private array $responsaveisLimpeza = [];
    private array $txidsLimpeza = [];
    private array $comprovantesLimpeza = [];
    private array $vendasLimpeza = [];
    private array $produtosLimpeza = [];
    private array $tempFilesLimpeza = [];
    private ?array $configOriginal = null;
    private ?int $sessaoCaixaCriadaId = null;
    private ?int $operadorId = null;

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
        echo " TESTES DO FLUXO PIX 100% MANUAL (NUBANK DIRETO / APROVAÇÃO FINANCEIRA)\n";
        echo "======================================================================\n\n";

        try {
            $this->configOriginal = Configuracao::obter();
            $op = Usuario::fetchOne("SELECT * FROM usuarios WHERE ativo = 1 AND perfil = 'administrador' ORDER BY id ASC LIMIT 1")
                ?? Usuario::fetchOne("SELECT * FROM usuarios WHERE ativo = 1 ORDER BY id ASC LIMIT 1");
            $this->operadorId = (int)($op['id'] ?? 1);

            $this->testarEstruturaBancoEMigracao043();
            $this->testarModoManualEConfiguracaoPix();
            $this->testarFluxoPortalUploadValidacaoEIdor();
            $this->testarFilaFinanceiraEAprovacaoManualIdempotente();
            $this->testarAjusteValorEFluxosPendenteExpirado();
            $this->testarRejeicaoManualERegrasDeBloqueio();
            $this->testarPdvBalcaoModoManual();
            $this->testarRenderizacaoControllersERbac();
        } finally {
            $this->limparAmbiente();
        }

        echo "\n----------------------------------------------------------------------\n";
        echo " RESULTADO FINAL: {$this->passed}/{$this->total} asserções aprovadas.\n";
        echo "----------------------------------------------------------------------\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function testarEstruturaBancoEMigracao043(): void
    {
        echo "1. Validando Migração 043 em cobrancas_pix e configuracoes_globais:\n";

        $pdo = Model::getPdo();
        $colsCobranca = $pdo->query("SHOW COLUMNS FROM cobrancas_pix")->fetchAll(\PDO::FETCH_ASSOC);
        $nomesCob = array_column($colsCobranca, 'Field');

        foreach (['comprovante_path', 'comprovante_nome_original', 'comprovante_mime', 'observacao_pagador', 'informado_pago_em', 'aprovado_por', 'analisado_em', 'motivo_rejeicao'] as $col) {
            $this->assert(in_array($col, $nomesCob, true), "Coluna cobrancas_pix.{$col} existe");
        }

        $statusCol = null;
        foreach ($colsCobranca as $c) {
            if ($c['Field'] === 'status') {
                $statusCol = $c;
                break;
            }
        }
        $this->assert($statusCol !== null && str_contains((string)$statusCol['Type'], 'aguardando_aprovacao'), "ENUM status de cobrancas_pix contém 'aguardando_aprovacao'");

        $colsCfg = array_column($pdo->query("SHOW COLUMNS FROM configuracoes_globais")->fetchAll(\PDO::FETCH_ASSOC), 'Field');
        foreach (['pix_chave', 'pix_titular', 'pix_cidade', 'pix_banco', 'pix_instrucoes'] as $col) {
            $this->assert(in_array($col, $colsCfg, true), "Coluna configuracoes_globais.{$col} existe");
        }
        echo "\n";
    }

    private function testarModoManualEConfiguracaoPix(): void
    {
        echo "2. Validando Modo 100% Manual e Conta Pix Configurável:\n";

        PixService::setConfigOverride(null);
        $this->assert(PixService::getProvedor() === 'manual', "Provedor padrão configurado é 'manual'");
        $this->assert(PixService::isModoManual() === true, "PixService::isModoManual() retorna true");
        $this->assert(PixService::isModoSimulacaoPermitido() === false, "Simulação automática bloqueada no modo 'manual'");

        Configuracao::salvar([
            'pix_chave'      => 'financeiro.teste@monteirolobato.com.br',
            'pix_titular'    => 'Colegio Monteiro Lobato',
            'pix_cidade'     => 'Sao Paulo',
            'pix_banco'      => 'Nubank PJ',
            'pix_instrucoes' => 'Transfira para o Nubank PJ e anexe o comprovante.',
        ]);

        $dadosPix = PixService::obterDadosContaPix();
        $this->assert($dadosPix['chave_pix'] === 'financeiro.teste@monteirolobato.com.br', "Chave Pix lida das configurações globais");
        $this->assert($dadosPix['banco'] === 'Nubank PJ', "Banco receptor lido das configurações globais");

        $cobranca = PixService::gerarCobranca(12.34, null, 'Teste BR Code Config');
        $this->txidsLimpeza[] = $cobranca['txid'];
        $this->assert($cobranca['modo_manual'] === true, "Cobrança gerada indica modo_manual = true");
        $this->assert(str_contains($cobranca['copia_e_cola'], 'financeiro.teste@monteirolobato.com.br'), "BR Code embute a chave Pix configurada");

        // Restaura logo após teste para não interferir nos demais
        if ($this->configOriginal) {
            Configuracao::salvar([
                'pix_chave'      => $this->configOriginal['pix_chave'] ?? 'colegioml@hotmail.com',
                'pix_titular'    => $this->configOriginal['pix_titular'] ?? 'Colégio Monteiro Lobato',
                'pix_cidade'     => $this->configOriginal['pix_cidade'] ?? 'São Paulo',
                'pix_banco'      => $this->configOriginal['pix_banco'] ?? 'Nubank',
                'pix_instrucoes' => $this->configOriginal['pix_instrucoes'] ?? '',
            ]);
        }
        echo "\n";
    }

    private function testarFluxoPortalUploadValidacaoEIdor(): void
    {
        echo "3. Validando Portal da Família ('Já fiz o Pix', Upload Seguro e Proteção IDOR):\n";

        $resp1 = $this->criarResponsavelTeste('Responsavel Manual Um');
        $resp2 = $this->criarResponsavelTeste('Responsavel Invasor Dois');
        Auth::loginResponsavel($resp1);

        $cobranca = PixService::gerarCobrancaPix((int)$resp1['id'], 40.00, 'Recarga Manual Teste', [
            'nome'  => $resp1['nome'],
            'cpf'   => $resp1['cpf'],
            'email' => $resp1['email'],
        ]);
        $txid = $cobranca['txid'];
        $this->txidsLimpeza[] = $txid;

        $this->assert(($cobranca['modo_manual'] ?? false) === true, "Portal gera cobrança com modo_manual = true");
        $this->assert(!empty($cobranca['qr_code_svg']) && !empty($cobranca['copia_e_cola']), "Portal retorna QR Code e Copia e Cola");

        // 3.1 Tentativa IDOR por resp2 ao confirmar manualmente
        Auth::loginResponsavel($resp2);
        $_POST = ['txid' => $txid, 'observacao_pagador' => 'Tentativa indevida'];
        $_FILES = [];
        $ctrl = new CarteiraController();
        ob_start();
        $ctrl->confirmarPixManual();
        $idorResp = json_decode((string)ob_get_clean(), true);
        $this->assert(($idorResp['sucesso'] ?? true) === false && str_contains(strtolower((string)($idorResp['erro'] ?? '')), 'negado'), "Proteção IDOR bloqueia confirmação manual por outra família");

        // 3.2 Tentativa de upload de arquivo inválido disfarçado de .jpg
        Auth::loginResponsavel($resp1);
        $fakeFile = tempnam(sys_get_temp_dir(), 'fake');
        file_put_contents($fakeFile, "<?php echo 'hack'; ?>");
        $this->tempFilesLimpeza[] = $fakeFile;

        $_POST = ['txid' => $txid];
        $_FILES = [
            'comprovante' => [
                'name'     => 'exploit.jpg',
                'type'     => 'image/jpeg',
                'tmp_name' => $fakeFile,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($fakeFile),
            ],
        ];
        ob_start();
        $ctrl->confirmarPixManual();
        $fakeUploadResp = json_decode((string)ob_get_clean(), true);
        $this->assert(($fakeUploadResp['sucesso'] ?? true) === false, "Rejeita arquivo PHP/texto disfarçado com extensão .jpg (MIME real checado via finfo)");

        // 3.3 Upload válido de comprovante PNG real
        $pngFile = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($pngFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->tempFilesLimpeza[] = $pngFile;

        $_POST = ['txid' => $txid, 'observacao_pagador' => 'Pix feito pela mãe no Nubank'];
        $_FILES = [
            'comprovante' => [
                'name'     => 'comprovante_nubank.png',
                'type'     => 'image/png',
                'tmp_name' => $pngFile,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($pngFile),
            ],
        ];
        ob_start();
        $ctrl->confirmarPixManual();
        $okResp = json_decode((string)ob_get_clean(), true);
        $_FILES = [];

        $this->assert(($okResp['sucesso'] ?? false) === true, "Confirmação manual 'Já fiz o Pix' aceita com comprovante PNG válido");
        $this->assert(($okResp['status'] ?? '') === 'aguardando_aprovacao', "Status atualizado para 'aguardando_aprovacao'");
        $this->assert(($okResp['tem_comprovante'] ?? false) === true, "Indica comprovante salvo");

        $cobDb = CobrancaPix::buscarPorTxid($txid);
        $this->assert($cobDb !== null && $cobDb['status'] === 'aguardando_aprovacao', "Banco de dados persiste status 'aguardando_aprovacao'");
        $this->assert(!empty($cobDb['informado_pago_em']), "Campo informado_pago_em preenchido");
        $this->assert(!empty($cobDb['comprovante_path']), "Campo comprovante_path salvo com nome ofuscado");
        $this->assert($cobDb['observacao_pagador'] === 'Pix feito pela mãe no Nubank', "Observação do pagador salva");

        if (!empty($cobDb['comprovante_path'])) {
            $this->comprovantesLimpeza[] = $cobDb['comprovante_path'];
            $privPath = __DIR__ . '/../storage/uploads/private/comprovantes_pix/' . basename($cobDb['comprovante_path']);
            $this->assert(is_file($privPath), "Arquivo do comprovante salvo em storage/uploads/private/comprovantes_pix/");
            $this->assert(is_file(__DIR__ . '/../storage/uploads/private/comprovantes_pix/.htaccess'), "Pasta de comprovantes protegida com .htaccess");
        }

        // Cobrança aguardando aprovação não aparece mais como QR aberto no F5 e não expira
        $this->assert(PixService::obterCobrancaPendenteResponsavel((int)$resp1['id']) === null, "Após 'Já fiz o Pix', painel principal libera para novas recargas no F5");
        Model::execute("UPDATE cobrancas_pix SET expira_em = DATE_SUB(NOW(), INTERVAL 2 HOUR) WHERE txid = :txid", ['txid' => $txid]);
        $statusAposTempo = PixService::consultarStatus($txid);
        $this->assert($statusAposTempo['status'] === 'aguardando_aprovacao', "Solicitação já informada não expira mesmo após o prazo do QR");

        // IDOR no download de comprovante pelo resp2
        Auth::loginResponsavel($resp2);
        ob_start();
        $ctrl->verComprovante(['txid' => $txid]);
        $saidaIdorComp = ob_get_clean();
        $this->assert(str_contains($saidaIdorComp, 'negado'), "Proteção IDOR bloqueia visualização de comprovante por outro responsável");

        // Dono visualiza comprovante
        Auth::loginResponsavel($resp1);
        ob_start();
        $ctrl->verComprovante(['txid' => $txid]);
        $bytesComp = ob_get_clean();
        $this->assert(str_starts_with($bytesComp, "\x89PNG"), "Responsável titular consegue baixar/visualizar seu comprovante");
        echo "\n";
    }

    private function testarFilaFinanceiraEAprovacaoManualIdempotente(): void
    {
        echo "4. Validando Fila Financeira, Busca sem Erro de Placeholder e Aprovação Atômica Idempotente:\n";

        $resp = $this->criarResponsavelTeste('Familia Aprovacao Pix');
        Auth::loginResponsavel($resp);
        $cob = PixService::gerarCobrancaPix((int)$resp['id'], 75.50, 'Recarga Para Aprovacao');
        $txid = $cob['txid'];
        $this->txidsLimpeza[] = $txid;

        CobrancaPix::informarPagamentoManual($txid, (int)$resp['id'], null, 'Pago via Nubank');

        // Consulta com busca (testa PDO sem repetição de placeholders)
        $lista = CobrancaPix::listarParaAprovacao([
            'status' => 'aguardando_aprovacao',
            'busca'  => $txid,
        ], 1, 20);
        $this->assert($lista['total'] === 1 && $lista['itens'][0]['txid'] === $txid, "Fila listarParaAprovacao localiza a solicitação com busca textual sem erros de PDO");
        $this->assert(CobrancaPix::contarAguardandoAprovacao() >= 1, "contarAguardandoAprovacao contabiliza solicitações na fila");

        $cobDb = CobrancaPix::buscarPorTxid($txid);
        $cobrancaId = (int)$cobDb['id'];

        $resAprov = CobrancaPix::aprovarManual($cobrancaId, $this->operadorId, 75.50, 'Conferido no app Nubank');
        $this->assert(($resAprov['sucesso'] ?? false) === true && ($resAprov['ja_processado'] ?? true) === false, "Primeira aprovação manual executada com sucesso");
        $this->assert(abs(Responsavel::consultarSaldo((int)$resp['id']) - 75.50) < 0.001, "Saldo da carteira creditado exatamente em R$ 75,50");

        // Idempotência na segunda aprovação
        $resDupla = CobrancaPix::aprovarManual($cobrancaId, $this->operadorId, 75.50, 'Segunda tentativa');
        $this->assert(($resDupla['sucesso'] ?? false) === true && ($resDupla['ja_processado'] ?? false) === true, "Segunda aprovação na mesma solicitação retorna ja_processado = true");
        $this->assert(abs(Responsavel::consultarSaldo((int)$resp['id']) - 75.50) < 0.001, "Idempotência estrita impede duplicação de crédito (saldo mantido em R$ 75,50)");

        $tx = TransacaoCarteira::buscarPorReferencia($txid);
        $this->assert($tx !== null && abs((float)$tx['valor'] - 75.50) < 0.001, "Livro-razão transacoes_carteira gravado com referência ao txid");

        $pdo = Model::getPdo();
        $auditStmt = $pdo->prepare("SELECT * FROM logs_auditoria WHERE acao = :acao AND tabela_afetada = 'cobrancas_pix' AND registro_id = :id LIMIT 1");
        $auditStmt->execute(['acao' => 'aprovacao_pix_manual', 'id' => $cobrancaId]);
        $auditRow = $auditStmt->fetch(\PDO::FETCH_ASSOC);
        $this->assert(!empty($auditRow), "Trilha de auditoria 'aprovacao_pix_manual' registrada em logs_auditoria");
        echo "\n";
    }

    private function testarAjusteValorEFluxosPendenteExpirado(): void
    {
        echo "5. Validando Ajuste de Valor Conferido e Aprovação de QR Pendente/Expirado:\n";

        $resp = $this->criarResponsavelTeste('Familia Ajuste Valor');
        // Caso 5.1: Pai gerou R$ 50,00 mas transferiu R$ 65,00 no Nubank
        $cob1 = PixService::gerarCobrancaPix((int)$resp['id'], 50.00, 'Recarga Ajuste');
        $this->txidsLimpeza[] = $cob1['txid'];
        CobrancaPix::informarPagamentoManual($cob1['txid'], (int)$resp['id']);
        $cob1Db = CobrancaPix::buscarPorTxid($cob1['txid']);

        $resAjuste = CobrancaPix::aprovarManual((int)$cob1Db['id'], $this->operadorId, 65.00, 'Pai transferiu R$ 65 no Nubank');
        $this->assert(($resAjuste['sucesso'] ?? false) === true && abs((float)$resAjuste['valor'] - 65.00) < 0.001, "Aprovação permite ajustar valor efetivamente recebido no banco (R$ 65,00)");
        $this->assert(abs(Responsavel::consultarSaldo((int)$resp['id']) - 65.00) < 0.001, "Carteira creditada com valor efetivo conferido (R$ 65,00)");

        // Caso 5.2: Pai pagou pelo QR mas esqueceu de clicar em "Já fiz o Pix" e o QR expirou
        $cob2 = PixService::gerarCobrancaPix((int)$resp['id'], 30.00, 'Recarga Esquecida');
        $this->txidsLimpeza[] = $cob2['txid'];
        Model::execute("UPDATE cobrancas_pix SET status = 'expirado' WHERE txid = :txid", ['txid' => $cob2['txid']]);
        $cob2Db = CobrancaPix::buscarPorTxid($cob2['txid']);

        $resExp = CobrancaPix::aprovarManual((int)$cob2Db['id'], $this->operadorId, null, 'Localizado direto no extrato');
        $this->assert(($resExp['sucesso'] ?? false) === true, "Operador consegue aprovar diretamente cobrança expirada localizada no extrato");
        $this->assert(abs(Responsavel::consultarSaldo((int)$resp['id']) - 95.00) < 0.001, "Saldo somou corretamente para R$ 95,00 (65 + 30)");
        echo "\n";
    }

    private function testarRejeicaoManualERegrasDeBloqueio(): void
    {
        echo "6. Validando Rejeição Manual, Motivo Obrigatório e Travas de Estado:\n";

        $resp = $this->criarResponsavelTeste('Familia Rejeicao Pix');
        $cob = PixService::gerarCobrancaPix((int)$resp['id'], 100.00, 'Recarga Rejeitada');
        $txid = $cob['txid'];
        $this->txidsLimpeza[] = $txid;
        CobrancaPix::informarPagamentoManual($txid, (int)$resp['id']);
        $cobDb = CobrancaPix::buscarPorTxid($txid);
        $cobId = (int)$cobDb['id'];

        $recusouCurto = false;
        try {
            CobrancaPix::rejeitarManual($cobId, $this->operadorId, 'abc');
        } catch (\InvalidArgumentException $e) {
            $recusouCurto = true;
        }
        $this->assert($recusouCurto, "Rejeição recusa motivo curto (< 5 caracteres)");

        $resRej = CobrancaPix::rejeitarManual($cobId, $this->operadorId, 'Transferência de R$ 100,00 não localizada no extrato do Nubank.');
        $this->assert(($resRej['sucesso'] ?? false) === true && ($resRej['status'] ?? '') === 'rejeitado', "Rejeição manual gravada com sucesso");
        $this->assert(abs(Responsavel::consultarSaldo((int)$resp['id']) - 0.00) < 0.001, "Rejeição não credita nenhum saldo na carteira");

        // Bloqueia aprovação após rejeição
        $bloqueouAprovRej = false;
        try {
            CobrancaPix::aprovarManual($cobId, $this->operadorId);
        } catch (\DomainException $e) {
            $bloqueouAprovRej = true;
        }
        $this->assert($bloqueouAprovRej, "Bloqueia aprovação de cobrança já rejeitada");

        // Bloqueia rejeição sobre cobrança já paga
        $cobPago = PixService::gerarCobrancaPix((int)$resp['id'], 20.00, 'Recarga Ja Paga');
        $this->txidsLimpeza[] = $cobPago['txid'];
        $cobPagoDb = CobrancaPix::buscarPorTxid($cobPago['txid']);
        CobrancaPix::aprovarManual((int)$cobPagoDb['id'], $this->operadorId);

        $bloqueouRejPago = false;
        try {
            CobrancaPix::rejeitarManual((int)$cobPagoDb['id'], $this->operadorId, 'Tentativa indevida de rejeitar');
        } catch (\DomainException $e) {
            $bloqueouRejPago = true;
        }
        $this->assert($bloqueouRejPago, "Bloqueia rejeição de recarga que já foi aprovada e creditada");
        echo "\n";
    }

    private function testarPdvBalcaoModoManual(): void
    {
        echo "7. Validando PDV Balcão em Modo 100% Manual:\n";

        $op = Usuario::fetchOne("SELECT * FROM usuarios WHERE ativo = 1 LIMIT 1");
        Auth::loginUsuario($op);

        $_POST = ['valor' => '8,50'];
        $pdvCtrl = new PdvController();
        ob_start();
        $pdvCtrl->pixGerar();
        $respJson = json_decode((string)ob_get_clean(), true);

        $this->assert(($respJson['sucesso'] ?? false) === true, "PdvController::pixGerar gera cobrança em modo manual");
        $this->assert(($respJson['modo_manual'] ?? false) === true, "PdvController::pixGerar retorna modo_manual = true");
        $this->assert(!empty($respJson['chave_pix']) && !empty($respJson['pix_banco']), "PdvController::pixGerar retorna chave_pix e pix_banco para exibir no balcão");

        $txidPdv = (string)$respJson['txid'];
        $this->txidsLimpeza[] = $txidPdv;

        // Abre ou usa sessão de caixa ativa para finalizar venda PDV real
        $sessao = SessaoCaixa::obterQualquerSessaoAberta();
        $sessaoId = $sessao ? (int)$sessao['id'] : 0;
        if ($sessaoId === 0) {
            $sessaoId = SessaoCaixa::abrir((int)$op['id'], 'matutino', 50.00, 'Sessão Teste Pix Manual');
            $this->sessaoCaixaCriadaId = $sessaoId;
        }

        $pdo = Model::getPdo();
        $catId = (int)$pdo->query("SELECT id FROM categorias WHERE ativo = 1 AND deleted_at IS NULL LIMIT 1")->fetchColumn();
        $prodId = Produto::criar([
            'categoria_id'  => $catId,
            'codigo_barras' => 'PXMAN-' . bin2hex(random_bytes(3)),
            'nome'          => 'Suco Teste Pix Manual',
            'preco_venda'   => 8.50,
            'tipo_produto'  => 'industrializado',
            'estoque_atual' => 5,
            'ativo'         => 1,
        ]);
        $this->produtosLimpeza[] = $prodId;

        $_POST = [
            'csrf_token'      => \App\Core\Session::generateCsrfToken(),
            'sessao_caixa_id' => $sessaoId,
            'forma_pagamento' => VendaBalcao::FORMA_PIX_BALCAO,
            'tipo_venda'      => VendaBalcao::TIPO_AVULSO_ALUNO,
            'pix_txid'        => $txidPdv,
            'itens'           => json_encode([['produto_id' => $prodId, 'quantidade' => 1, 'preco_unitario' => 8.50]]),
        ];
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        ob_start();
        $pdvCtrl->finalizarVenda();
        $vendaResp = json_decode((string)ob_get_clean(), true);
        unset($_SERVER['HTTP_X_REQUESTED_WITH']);

        $this->assert(($vendaResp['sucesso'] ?? false) === true, "Venda Pix Balcão finalizada manualmente no PDV sem exigir webhook");
        if (!empty($vendaResp['venda_id'])) {
            $this->vendasLimpeza[] = (int)$vendaResp['venda_id'];
        }

        $cobPdv = CobrancaPix::buscarPorTxid($txidPdv);
        $this->assert($cobPdv !== null && $cobPdv['status'] === 'pago', "Cobrança PDV balcão marcada como 'pago' ao finalizar venda manual");
        $this->assert(!empty($cobPdv['venda_balcao_id']) && (int)$cobPdv['venda_balcao_id'] === (int)($vendaResp['venda_id'] ?? 0), "Cobrança PDV vinculada à venda_balcao_id");
        echo "\n";
    }

    private function testarRenderizacaoControllersERbac(): void
    {
        echo "8. Validando Renderização das Views, Ações Web e Regras RBAC:\n";

        $op = Usuario::fetchOne("SELECT * FROM usuarios WHERE ativo = 1 AND perfil = 'administrador' ORDER BY id ASC LIMIT 1");
        Auth::loginUsuario($op);
        $this->assert(Auth::role() === RBAC::ROLE_ADMINISTRADOR, "Sessão autenticada como administrador para aprovação Pix");

        $opBalcao = Usuario::fetchOne("SELECT * FROM usuarios WHERE ativo = 1 AND perfil = 'operador' LIMIT 1");
        if ($opBalcao) {
            Auth::loginUsuario($opBalcao);
            $this->assert(Auth::role() === RBAC::ROLE_OPERADOR, "Sessão autenticada como operador para aprovação Pix");
        }

        Auth::loginUsuario($op);

        // Render RecargasPixController::index()
        $_GET = ['status' => 'todos'];
        $recCtrl = new RecargasPixController();
        ob_start();
        $recCtrl->index();
        $htmlPainel = (string)ob_get_clean();
        $this->assert(str_contains($htmlPainel, 'Aprovação de Recargas Pix (Manual)'), "Tela financeiro/recargas_pix renderiza cabeçalho esperado");
        $this->assert(str_contains($htmlPainel, 'modalAprovarPix') && str_contains($htmlPainel, 'modalRejeitarPix') && str_contains($htmlPainel, 'modalComprovantePix'), "Tela inclui os 3 modais corporativos (Aprovar, Rejeitar, Comprovante)");
        $this->assert(!preg_match('/(?<!\w)(confirm|alert)\s*\(/i', $htmlPainel), "View recargas_pix.php não utiliza confirm() ou alert() nativo");

        // Render AdminController::index() com pendência na fila
        $respPendente = $this->criarResponsavelTeste('Familia Banner Admin');
        $cobBanner = PixService::gerarCobrancaPix((int)$respPendente['id'], 15.00, 'Recarga Banner Admin');
        $this->txidsLimpeza[] = $cobBanner['txid'];
        CobrancaPix::informarPagamentoManual($cobBanner['txid'], (int)$respPendente['id']);

        $adminCtrl = new AdminController();
        ob_start();
        $adminCtrl->index();
        $htmlAdmin = (string)ob_get_clean();
        $this->assert(str_contains($htmlAdmin, '/financeiro/recargas-pix') && str_contains($htmlAdmin, 'Conferir Recargas Pix'), "Dashboard administrativo exibe aviso quando há recarga Pix aguardando conferência");

        // Render CarteiraController::index()
        Auth::loginResponsavel($respPendente);
        $_GET = [];
        $cartCtrl = new CarteiraController();
        ob_start();
        $cartCtrl->index();
        $htmlPortal = (string)ob_get_clean();
        $this->assert(str_contains($htmlPortal, 'Conferência Manual') && str_contains($htmlPortal, 'Já fiz o Pix'), "Portal da Família exibe fluxo manual 'Já fiz o Pix' e envio de comprovante");
        $this->assert(str_contains($htmlPortal, 'Minhas Solicitações de Recarga Pix'), "Portal da Família exibe histórico de acompanhamento das solicitações");
        $this->assert(Auth::role() === RBAC::ROLE_RESPONSAVEL && !in_array(Auth::role(), [RBAC::ROLE_OPERADOR, RBAC::ROLE_ADMINISTRADOR], true), "Perfil responsável não possui papel administrativo/operacional de aprovação Pix");

        // Rota registrada em index.php
        $indexSrc = (string)file_get_contents(__DIR__ . '/../index.php');
        $this->assert(str_contains($indexSrc, "'/portal/recarga/confirmar-manual'"), "Rota POST /portal/recarga/confirmar-manual registrada em index.php");
        $this->assert(str_contains($indexSrc, "'/financeiro/recargas-pix'"), "Rota GET /financeiro/recargas-pix registrada em index.php");
        $this->assert(str_contains($indexSrc, "'/financeiro/recargas-pix/aprovar'"), "Rota POST /financeiro/recargas-pix/aprovar registrada em index.php");
        $this->assert(str_contains($indexSrc, "'/financeiro/recargas-pix/rejeitar'"), "Rota POST /financeiro/recargas-pix/rejeitar registrada em index.php");
        echo "\n";
    }

    private function criarResponsavelTeste(string $nome): array
    {
        $cpf = '91' . sprintf('%07d', random_int(1000000, 9999999)) . '88';
        $resp = Responsavel::localizarOuCriarPorCpf([
            'cpf'      => $cpf,
            'nome'     => $nome,
            'whatsapp' => '(11) 99999-8888',
            'email'    => 'manual.' . strtolower(bin2hex(random_bytes(3))) . '@teste.local',
        ]);
        $completo = Responsavel::buscarPorId((int)$resp['id']) ?: $resp;
        $this->responsaveisLimpeza[] = (int)$completo['id'];
        return $completo;
    }

    private function limparAmbiente(): void
    {
        PixService::setConfigOverride(null);
        $pdo = Model::getPdo();

        try {
            if ($this->configOriginal) {
                Configuracao::salvar([
                    'pix_chave'      => $this->configOriginal['pix_chave'] ?? 'colegioml@hotmail.com',
                    'pix_titular'    => $this->configOriginal['pix_titular'] ?? 'Colégio Monteiro Lobato',
                    'pix_cidade'     => $this->configOriginal['pix_cidade'] ?? 'São Paulo',
                    'pix_banco'      => $this->configOriginal['pix_banco'] ?? 'Nubank',
                    'pix_instrucoes' => $this->configOriginal['pix_instrucoes'] ?? '',
                ]);
            }
        } catch (\Throwable $e) {
            // Ignora em teardown
        }

        foreach ($this->comprovantesLimpeza as $arq) {
            $base = __DIR__ . '/../storage/uploads/private/comprovantes_pix/' . basename($arq);
            if (is_file($base)) {
                @unlink($base);
            }
        }

        foreach ($this->tempFilesLimpeza as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        foreach ($this->txidsLimpeza as $txid) {
            try {
                $cob = CobrancaPix::buscarPorTxid($txid);
                if ($cob) {
                    $stmtAud = $pdo->prepare("DELETE FROM logs_auditoria WHERE tabela_afetada = 'cobrancas_pix' AND registro_id = :id");
                    $stmtAud->execute(['id' => (int)$cob['id']]);
                }
                $stmtDel = $pdo->prepare("DELETE FROM cobrancas_pix WHERE txid = :txid");
                $stmtDel->execute(['txid' => $txid]);

                $cacheFile = __DIR__ . '/../storage/cache/pix/pix_' . preg_replace('/[^A-Za-z0-9_-]/', '', $txid) . '.json';
                if (is_file($cacheFile)) {
                    @unlink($cacheFile);
                }
            } catch (\Throwable $e) {
                // Ignora
            }
        }

        foreach ($this->vendasLimpeza as $vid) {
            try {
                $pdo->prepare("DELETE FROM logs_auditoria WHERE tabela_afetada = 'vendas_balcao' AND registro_id = :vid")->execute(['vid' => $vid]);
                $pdo->prepare("DELETE FROM itens_venda_balcao WHERE venda_balcao_id = :vid")->execute(['vid' => $vid]);
                $pdo->prepare("DELETE FROM vendas_balcao WHERE id = :vid")->execute(['vid' => $vid]);
            } catch (\Throwable $e) {
                // Ignora
            }
        }

        foreach ($this->produtosLimpeza as $pid) {
            try {
                $pdo->prepare("UPDATE produtos SET deleted_at = NOW() WHERE id = :pid")->execute(['pid' => $pid]);
            } catch (\Throwable $e) {
                // Ignora
            }
        }

        foreach ($this->responsaveisLimpeza as $rid) {
            try {
                $pdo->prepare("DELETE FROM transacoes_carteira WHERE responsavel_id = :rid")->execute(['rid' => $rid]);
                $pdo->prepare("DELETE FROM responsaveis WHERE id = :rid")->execute(['rid' => $rid]);
                $ptrFile = __DIR__ . '/../storage/cache/pix/responsavel_' . (int)$rid . '.json';
                if (is_file($ptrFile)) {
                    @unlink($ptrFile);
                }
            } catch (\Throwable $e) {
                // Ignora
            }
        }

        if ($this->sessaoCaixaCriadaId !== null) {
            try {
                SessaoCaixa::fechar($this->sessaoCaixaCriadaId, 50.00, $this->operadorId ?? 1, 'Fechamento teste Pix Manual');
            } catch (\Throwable $e) {
                // Ignora
            }
        }

        Auth::logout();
    }
}

$teste = new PixManualApprovalTest();
$teste->run();
