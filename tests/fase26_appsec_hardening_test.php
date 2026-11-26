<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados — Fase 26: Blindagem de Segurança AppSec
 *
 * Cobre integralmente SEC-01, SEC-02, SEC-03, SEC-04, SEC-06, SEC-07,
 * SEC-08, SEC-09, SEC-10 e SEC-12.
 *
 * Execução:
 *   docker compose exec -T app php tests/fase26_appsec_hardening_test.php
 */

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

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

$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Model;
use App\Core\RBAC;
use App\Core\Session;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Models\Categoria;
use App\Models\OtpVerificacao;
use App\Models\Responsavel;
use App\Services\EmailService;

Session::start($config);

$total = 0;
$passed = 0;
$failed = 0;

function checkAssert(bool $cond, string $msg): void
{
    global $total, $passed, $failed;
    $total++;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$msg}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$msg}\n";
    }
}

$pdo = Model::getPdo();
$csrf = Session::generateCsrfToken();

// Preparar massa isolada para testes da Fase 26
$sufixo = (string)random_int(100000, 999999);
$cpfComEmail    = '971' . $sufixo . '11';
$cpfSemEmail    = '972' . $sufixo . '22';
$cpfAtivo       = '973' . $sufixo . '33';
$cpfInexistente = '979' . $sufixo . '99';
$emailPre    = "precad{$sufixo}@gmail.com";
$emailAtac   = "atacante{$sufixo}@evil.test";
$emailPai    = "paireal{$sufixo}@gmail.com";
$emailAtivo  = "ativo{$sufixo}@gmail.com";
$matAluno    = 'MATF26' . $sufixo;

$turmaId = (int)$pdo->query("SELECT id FROM turmas WHERE deleted_at IS NULL LIMIT 1")->fetchColumn();
if ($turmaId <= 0) {
    $pdo->exec("INSERT INTO turmas (serie, nome_turma, turno, ordem_impressao) VALUES ('1º Ano', 'F26', 'matutino', 99)");
    $turmaId = (int)$pdo->lastInsertId();
}

$pdo->prepare("INSERT INTO responsaveis (cpf, nome, email, whatsapp, senha_hash, saldo_atual, termos_aceitos_em, bloqueado_med) VALUES (?, ?, ?, ?, '', 0.00, NULL, 0)")
    ->execute([$cpfComEmail, 'Responsável SecPre Sigiloso', $emailPre, '62999990001']);
$idComEmail = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO responsaveis (cpf, nome, email, whatsapp, senha_hash, saldo_atual, termos_aceitos_em, bloqueado_med) VALUES (?, ?, ?, ?, '', 0.00, NULL, 0)")
    ->execute([$cpfSemEmail, 'Responsável SemEmail Sigiloso', "{$cpfSemEmail}@colegiomonteirolobato.com.br", '62999990002']);
$idSemEmail = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO alunos (responsavel_id, turma_id, matricula, nome, turno, ativo) VALUES (?, ?, ?, ?, 'matutino', 1)")
    ->execute([$idSemEmail, $turmaId, $matAluno, 'GABRIEL TESTE APPSEC']);
$alunoId = (int)$pdo->lastInsertId();

$hashAtivo = password_hash('SenhaForte@26', PASSWORD_BCRYPT);
$pdo->prepare("INSERT INTO responsaveis (cpf, nome, email, whatsapp, senha_hash, saldo_atual, termos_aceitos_em, bloqueado_med) VALUES (?, ?, ?, ?, ?, 10.00, NOW(), 0)")
    ->execute([$cpfAtivo, 'Responsável Ativo Sigiloso', $emailAtivo, '62999990003', $hashAtivo]);
$idAtivo = (int)$pdo->lastInsertId();

try {
    echo "======================================================================\n";
    echo "  FASE 26 — BLINDAGEM DE SEGURANÇA APPSEC (SEC-01 A SEC-12)\n";
    echo "======================================================================\n\n";

    // ------------------------------------------------------------------
    // SEC-01: Account Takeover no Primeiro Acesso e Enumeração de CPF
    // ------------------------------------------------------------------
    echo "--- [SEC-01] Primeiro Acesso, Login e Recuperação sem Enumeração ---\n";

    $resInex = Auth::attemptResponsavel($cpfInexistente, 'qualquer');
    $resPend = Auth::attemptResponsavel($cpfComEmail, 'qualquer');
    $resErr  = Auth::attemptResponsavel($cpfAtivo, 'SenhaErrada');
    checkAssert($resInex['message'] === $resPend['message'] && $resPend['message'] === $resErr['message'], "Auth::attemptResponsavel retorna mensagem neutra idêntica para CPF inexistente, pendente e senha incorreta");
    checkAssert(empty($resPend['primeiro_acesso']), "Auth::attemptResponsavel não vaza flag 'primeiro_acesso' para conta pendente");

    $authCtrl = new AuthController();

    // Enumeração em /primeiro-acesso/solicitar
    $_POST = ['csrf_token' => $csrf, 'cpf' => $cpfInexistente];
    ob_start();
    $authCtrl->primeiroAcessoSolicitar();
    ob_end_clean();
    $msgSolicInex = implode(' ', Session::getFlash('info'));

    $_POST = ['csrf_token' => $csrf, 'cpf' => $cpfAtivo];
    ob_start();
    $authCtrl->primeiroAcessoSolicitar();
    ob_end_clean();
    $msgSolicAtivo = implode(' ', Session::getFlash('info'));
    checkAssert($msgSolicInex !== '' && $msgSolicInex === $msgSolicAtivo, "primeiroAcessoSolicitar retorna exatamente a mesma mensagem neutra para CPF inexistente e conta já ativada");

    // Caso A: Responsável com e-mail pré-cadastrado válido
    $_POST = ['csrf_token' => $csrf, 'cpf' => $cpfComEmail];
    ob_start();
    $authCtrl->primeiroAcessoSolicitar();
    ob_end_clean();
    checkAssert(!Session::has('_pa_nome'), "Sessão pré-autenticação não armazena nome completo da vítima");

    ob_start();
    $authCtrl->primeiroAcessoEmail();
    $htmlPre = ob_get_clean();
    checkAssert(!str_contains($htmlPre, 'Responsável SecPre') && !str_contains($htmlPre, 'Sigiloso'), "primeiroAcessoEmail não exibe o nome completo nem o primeiro nome do responsável");
    checkAssert(str_contains($htmlPre, EmailService::maskEmail($emailPre)) && !str_contains($htmlPre, 'name="email"'), "Com e-mail pré-cadastrado, exibe apenas e-mail mascarado sem input editável de e-mail");

    // Tentativa de injetar e-mail malicioso no POST deve ser ignorada
    $_POST = ['csrf_token' => $csrf, 'email' => $emailAtac];
    ob_start();
    $authCtrl->primeiroAcessoEnviarCodigo();
    ob_end_clean();
    $dbPre = (new Responsavel())->find($idComEmail);
    checkAssert(($dbPre['email'] ?? '') === $emailPre, "E-mail pré-cadastrado no banco permanece intacto após tentativa de sobrescrita");
    checkAssert(Session::get('_pa_email') === $emailPre, "OTP enviado exclusivamente para o e-mail pré-cadastrado oficial");
    checkAssert(EmailService::getLastCode($emailAtac) === null && EmailService::getLastCode($emailPre) !== null, "Nenhum código enviado ao e-mail do atacante");

    // Caso B: Responsável sem e-mail pré-cadastrado -> exige matrícula + primeiro nome do aluno
    $pdo->prepare("DELETE FROM otp_verificacoes WHERE cpf IN (?, ?)")->execute([$cpfComEmail, $cpfSemEmail]);
    $_POST = ['csrf_token' => $csrf, 'cpf' => $cpfSemEmail];
    ob_start();
    $authCtrl->primeiroAcessoSolicitar();
    ob_end_clean();

    // Matrícula / nome incorretos
    $_POST = [
        'csrf_token'          => $csrf,
        'matricula_aluno'     => $matAluno,
        'primeiro_nome_aluno' => 'ERRADO',
        'email'               => $emailPai
    ];
    ob_start();
    $authCtrl->primeiroAcessoEnviarCodigo();
    ob_end_clean();
    checkAssert(!Session::has('_pa_otp_id'), "Bloqueia envio de OTP quando primeiro nome do aluno não confere");

    // Matrícula e primeiro nome corretos (mesmo em minúsculas/com acento)
    $_POST = [
        'csrf_token'          => $csrf,
        'matricula_aluno'     => $matAluno,
        'primeiro_nome_aluno' => 'gabriel',
        'email'               => $emailPai
    ];
    ob_start();
    $authCtrl->primeiroAcessoEnviarCodigo();
    ob_end_clean();
    $otpIdSemEmail = (int)Session::get('_pa_otp_id', 0);
    $dbAntesOtp = (new Responsavel())->find($idSemEmail);
    checkAssert($otpIdSemEmail > 0, "Emite OTP quando matrícula e primeiro nome do dependente conferem");
    checkAssert(str_contains((string)$dbAntesOtp['email'], '@colegiomonteirolobato.com.br'), "Não persiste o novo e-mail em responsaveis antes de validar o código OTP");

    $codigoPai = EmailService::getLastCode($emailPai);
    $_POST = ['csrf_token' => $csrf, 'codigo' => $codigoPai];
    ob_start();
    $authCtrl->primeiroAcessoValidarCodigo();
    ob_end_clean();
    checkAssert(Session::get('_pa_verificado') === true, "Valida código OTP do responsável sem e-mail pré-cadastrado");

    $_POST = [
        'csrf_token'        => $csrf,
        'senha'             => 'FamiliaNova@26',
        'senha_confirmacao' => 'FamiliaNova@26',
        'aceite_termos'     => '1'
    ];
    ob_start();
    $authCtrl->primeiroAcessoConcluir();
    ob_end_clean();
    $dbPosOtp = (new Responsavel())->find($idSemEmail);
    checkAssert(($dbPosOtp['email'] ?? '') === $emailPai, "Persiste e-mail pessoal no banco somente após validação do OTP e conclusão");
    Auth::logout();

    // Enumeração em /recuperar-senha/solicitar
    $_POST = ['csrf_token' => $csrf, 'cpf' => $cpfInexistente];
    ob_start();
    $authCtrl->recuperarSenhaSolicitar();
    ob_end_clean();
    $recInex = implode(' ', Session::getFlash('info'));

    $_POST = ['csrf_token' => $csrf, 'cpf' => $cpfComEmail];
    ob_start();
    $authCtrl->recuperarSenhaSolicitar();
    ob_end_clean();
    $recPend = implode(' ', Session::getFlash('info'));
    checkAssert($recInex !== '' && $recInex === $recPend, "recuperarSenhaSolicitar retorna mensagem neutra idêntica para CPF inexistente e conta pendente");

    // ------------------------------------------------------------------
    // SEC-02: OTP persistente com hash SHA-256, hash_equals e cooldown no DB
    // ------------------------------------------------------------------
    echo "\n--- [SEC-02] OTP Persistente (SHA-256, Cooldown e Bloqueio no Banco) ---\n";

    $pdo->prepare("DELETE FROM otp_verificacoes WHERE cpf = ?")->execute([$cpfAtivo]);
    $otpTesteId = OtpVerificacao::emitir(OtpVerificacao::FLUXO_RECUPERAR_SENHA, $idAtivo, $cpfAtivo, $emailAtivo, '654321', '10.10.10.26');
    $otpRow = Model::fetchOne("SELECT * FROM otp_verificacoes WHERE id = :id", ['id' => $otpTesteId]);
    checkAssert($otpRow !== null && strlen((string)$otpRow['codigo_hash']) === 64 && $otpRow['codigo_hash'] !== '654321', "OTP persistido exclusivamente como hash SHA-256 de 64 caracteres");

    $cooldown = OtpVerificacao::verificarCooldownEnvio(OtpVerificacao::FLUXO_RECUPERAR_SENHA, $cpfAtivo, '10.10.10.26');
    checkAssert($cooldown > 0 && $cooldown <= 60, "Cooldown de 60s mantido no banco mesmo sem sessão HTTP");

    for ($i = 1; $i <= 5; $i++) {
        $tent = OtpVerificacao::validar(OtpVerificacao::FLUXO_RECUPERAR_SENHA, $idAtivo, $cpfAtivo, '000000', '10.10.10.26', $otpTesteId);
    }
    $otpBlqRow = Model::fetchOne("SELECT tentativas, bloqueado FROM otp_verificacoes WHERE id = :id", ['id' => $otpTesteId]);
    checkAssert((int)$otpBlqRow['tentativas'] === 5 && (int)$otpBlqRow['bloqueado'] === 1, "5 tentativas inválidas bloqueiam o OTP no banco de dados");

    $tentCorretoPosBlq = OtpVerificacao::validar(OtpVerificacao::FLUXO_RECUPERAR_SENHA, $idAtivo, $cpfAtivo, '654321', '10.10.10.26', $otpTesteId);
    checkAssert($tentCorretoPosBlq['ok'] === false && $tentCorretoPosBlq['status'] === 'bloqueado', "Código correto é rejeitado após bloqueio do OTP no banco");

    // ------------------------------------------------------------------
    // SEC-03: TLS estrito no SMTP e máscara de OTP no log
    // ------------------------------------------------------------------
    echo "\n--- [SEC-03] TLS Estrito no SMTP e Log sem OTP em Texto Puro ---\n";

    $sslProd = EmailService::construirOpcoesSslSmtp('smtp.cantinawebmonteirolobato.com.br', 'production');
    checkAssert(($sslProd['verify_peer'] ?? false) === true && ($sslProd['verify_peer_name'] ?? false) === true && ($sslProd['allow_self_signed'] ?? true) === false, "Em produção, SMTP exige verify_peer, verify_peer_name e proíbe self-signed");

    $emailLogPath = __DIR__ . '/../storage/logs/email.log';
    $tamAntes = file_exists($emailLogPath) ? filesize($emailLogPath) : 0;
    $otpSecretoLog = '847291';
    (new EmailService())->sendFirstAccessCode("logtest{$sufixo}@gmail.com", $otpSecretoLog, 'Teste Log');
    $conteudoNovo = file_exists($emailLogPath) ? (string)file_get_contents($emailLogPath, false, null, $tamAntes) : '';
    checkAssert(!str_contains($conteudoNovo, $otpSecretoLog) && str_contains($conteudoNovo, '****** (oculto)'), "Log de contingência de e-mail nunca grava OTP em texto puro");

    // ------------------------------------------------------------------
    // SEC-04: Blindagem de database/ e Scripts Destrutivos CLI-Only
    // ------------------------------------------------------------------
    echo "\n--- [SEC-04] Blindagem HTTP de database/ e Scripts CLI-Only ---\n";

    $htaccessDb = (string)file_get_contents(__DIR__ . '/../database/.htaccess');
    checkAssert(str_contains($htaccessDb, 'Require all denied') && !str_contains($htaccessDb, '<FilesMatch') && !str_contains($htaccessDb, 'Require all granted'), "database/.htaccess bloqueia 100% do diretório sem exceções HTTP");

    $deployExclude = (string)file_get_contents(__DIR__ . '/../deploy-exclude.txt');
    checkAssert(str_contains($deployExclude, 'database/reset_dados_teste.php') && str_contains($deployExclude, 'database/corrigir_encoding.php'), "deploy-exclude.txt exclui reset_dados_teste.php e corrigir_encoding.php");

    $runnerCode = (string)file_get_contents(__DIR__ . '/../database/runner.php');
    $resetCode  = (string)file_get_contents(__DIR__ . '/../database/reset_dados_teste.php');
    $encCode    = (string)file_get_contents(__DIR__ . '/../database/corrigir_encoding.php');
    checkAssert(str_contains($runnerCode, "PHP_SAPI !== 'cli'") && !str_contains($runnerCode, '$_GET'), "database/runner.php é estritamente CLI-only");
    checkAssert(str_contains($resetCode, "PHP_SAPI !== 'cli'") && !str_contains($resetCode, 'confirm('), "database/reset_dados_teste.php é CLI-only e sem confirm()");
    checkAssert(str_contains($encCode, "PHP_SAPI !== 'cli'") && !str_contains($encCode, 'WHERE `id` = 3') && !str_contains($encCode, "'Ã '"), "database/corrigir_encoding.php é CLI-only, sem query destrutiva em categoria e sem chave duplicada");

    // ------------------------------------------------------------------
    // SEC-06: Open Redirect no fallback de CSRF
    // ------------------------------------------------------------------
    echo "\n--- [SEC-06] Proteção contra Open Redirect no CSRF ---\n";

    $ctrlProbe = new class extends Controller {
        public function dest(?string $u): string { return $this->sanitizarDestinoInterno($u, '/login'); }
        public function erroSeguro(\Throwable $e, bool $dbg): string { return $this->mensagemErroSeguro($e, 'Falha controlada.', 'TESTE', $dbg); }
        public function servir(array $c): void { $this->servirArquivoComprovantePrivado($c); }
    };
    $_SERVER['HTTP_HOST'] = 'cantina.local';
    checkAssert($ctrlProbe->dest('\\\\evil.com') === '/login', "Bloqueia barra invertida dupla (\\\\evil.com)");
    checkAssert($ctrlProbe->dest('/\\evil.com') === '/login', "Bloqueia /\\evil.com");
    checkAssert($ctrlProbe->dest('//evil.com/path') === '/login', "Bloqueia //evil.com");
    checkAssert($ctrlProbe->dest('https://evil.com/login') === '/login', "Bloqueia host externo HTTPS");
    checkAssert($ctrlProbe->dest('https://cantina.local/portal/carteira?ok=1') === '/portal/carteira?ok=1', "Permite mesma origem convertida para caminho interno");

    $ctrlFile = (string)file_get_contents(__DIR__ . '/../app/core/Controller.php');
    checkAssert(!str_contains($ctrlFile, "header('Location: ' . \$referer)"), "Controller::validateCsrf não emite header Location direto com HTTP_REFERER");

    // ------------------------------------------------------------------
    // SEC-07: CSP Sandbox e Attachment em PDF Privado
    // ------------------------------------------------------------------
    echo "\n--- [SEC-07] Isolamento CSP Sandbox em Comprovantes Privados ---\n";

    checkAssert(str_contains($ctrlFile, "Content-Security-Policy: default-src 'none'; sandbox"), "servirArquivoComprovantePrivado define Content-Security-Policy sandbox");
    checkAssert(str_contains($ctrlFile, "(\$isPdf ? 'attachment' : 'inline')"), "servirArquivoComprovantePrivado força Content-Disposition: attachment para PDFs");

    // ------------------------------------------------------------------
    // SEC-08: Segregação RBAC Financeira (Arrecadação/Entradas e Livro Caixa)
    // ------------------------------------------------------------------
    echo "\n--- [SEC-08] Segregação RBAC Financeira (Somente Administrador) ---\n";

    $indexCode = (string)file_get_contents(__DIR__ . '/../index.php');
    $rotasAdminOnly = [
        '/relatorios/arrecadacao',
        '/financeiro/entradas',
        '/financeiro/livro-caixa',
        '/relatorios/livro-caixa',
    ];
    foreach ($rotasAdminOnly as $rotaFin) {
        $pattern = "#'" . preg_quote($rotaFin, '#') . "'[^;]+requireRole\(\\\\App\\\\Core\\\\RBAC::ROLE_ADMINISTRADOR\)#s";
        checkAssert(preg_match($pattern, $indexCode) === 1, "Rota {$rotaFin} restrita exclusivamente a ROLE_ADMINISTRADOR");
    }

    $baseUrl = '';
    $user = ['nome' => 'Operador Teste', 'usuario' => 'op', 'perfil' => 'operador', 'role' => 'operador'];
    $activeMenu = 'caixa';
    ob_start();
    require __DIR__ . '/../app/views/layouts/sidebar.php';
    $sidebarOperador = ob_get_clean();
    checkAssert(!str_contains($sidebarOperador, '/relatorios/arrecadacao') && !str_contains($sidebarOperador, '/financeiro/livro-caixa'), "Sidebar oculta Entradas e Livro Caixa Diário para perfil Operador");
    checkAssert(str_contains($sidebarOperador, 'name="csrf_token"'), "Sidebar renderiza campo CSRF no formulário de logout");

    // ------------------------------------------------------------------
    // SEC-09: /api/status com X-Deploy-Token, X-Powered-By e Catch Seguro
    // ------------------------------------------------------------------
    echo "\n--- [SEC-09] /api/status Protegido, X-Powered-By e Catch Seguro ---\n";

    checkAssert(str_contains($indexCode, "header_remove('X-Powered-By')"), "index.php remove cabeçalho X-Powered-By");

    $homeCtrl = new HomeController();
    unset($_SERVER['HTTP_X_DEPLOY_TOKEN']);
    ob_start();
    $homeCtrl->status();
    $apiAnon = json_decode((string)ob_get_clean(), true);
    checkAssert(isset($apiAnon['status']) && !isset($apiAnon['php_version']) && !isset($apiAnon['mvc_core']) && !isset($apiAnon['opcache_reset']), "GET /api/status anônimo oculta php_version, mvc_core e opcache_reset");

    $_SERVER['HTTP_X_DEPLOY_TOKEN'] = (string)($config['security']['deploy_token'] ?? $config['security']['migration_token'] ?? '');
    ob_start();
    $homeCtrl->status();
    $apiAuth = json_decode((string)ob_get_clean(), true);
    unset($_SERVER['HTTP_X_DEPLOY_TOKEN']);
    checkAssert(isset($apiAuth['opcache_reset']) && !isset($apiAuth['php_version']), "GET /api/status com X-Deploy-Token válido autoriza opcache_reset sem expor php_version");

    $msgPdoProd = $ctrlProbe->erroSeguro(new \PDOException('SQLSTATE[42S02]: table cantina.segredo'), false);
    $msgDomProd = $ctrlProbe->erroSeguro(new \DomainException('Saldo insuficiente na carteira.'), false);
    checkAssert($msgPdoProd === 'Falha controlada.' && !str_contains($msgPdoProd, 'SQLSTATE'), "mensagemErroSeguro suprime detalhes SQL quando debug=false");
    checkAssert($msgDomProd === 'Saldo insuficiente na carteira.', "mensagemErroSeguro preserva mensagens controladas de DomainException");

    // ------------------------------------------------------------------
    // SEC-10: Logout estrito POST + CSRF
    // ------------------------------------------------------------------
    echo "\n--- [SEC-10] Logout Estrito via POST com CSRF ---\n";

    checkAssert(!str_contains($indexCode, "->get('/logout'"), "index.php não expõe rota GET /logout");

    Auth::loginUsuario(['id' => 1, 'usuario' => 'admin', 'nome' => 'Admin', 'perfil' => 'administrador']);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['csrf_token' => 'token_invalido'];
    ob_start();
    $authCtrl->logout();
    ob_end_clean();
    checkAssert(Auth::check() === true, "POST /logout com CSRF inválido não encerra a sessão");

    $_POST = ['csrf_token' => Session::getCsrfToken()];
    ob_start();
    $authCtrl->logout();
    ob_end_clean();
    checkAssert(Auth::check() === false, "POST /logout com CSRF válido encerra a sessão com segurança");

    $portalLayout = (string)file_get_contents(__DIR__ . '/../app/views/layouts/portal.php');
    checkAssert(str_contains($portalLayout, 'Session::csrfField()'), "Layout portal.php injeta Session::csrfField() diretamente no form de logout");

    // ------------------------------------------------------------------
    // SEC-12: Whitelist em Model::all() e Escape HTML nas 4 saídas
    // ------------------------------------------------------------------
    echo "\n--- [SEC-12] Whitelist em Model::all() e Escape HTML nas Views ---\n";

    $catModel = new Categoria();
    $lancaExcecao = false;
    try {
        $catModel->all('id; DROP TABLE categorias');
    } catch (\InvalidArgumentException $ie) {
        $lancaExcecao = true;
    }
    checkAssert($lancaExcecao, "Model::all() rejeita cláusula ORDER BY maliciosa");
    $okOrder = $catModel->all('id DESC', 5);
    checkAssert(is_array($okOrder), "Model::all('id DESC', 5) executa normalmente dentro da whitelist");

    $colabView = (string)file_get_contents(__DIR__ . '/../app/views/admin/colaboradores.php');
    $agendView = (string)file_get_contents(__DIR__ . '/../app/views/portal/agendamento.php');
    $confView  = (string)file_get_contents(__DIR__ . '/../app/views/admin/configuracoes.php');
    checkAssert(str_contains($colabView, "htmlspecialchars(mb_strtoupper(mb_substr"), "colaboradores.php escapa inicial do nome");
    checkAssert(str_contains($agendView, "htmlspecialchars(mb_substr((string)(\$alunoSelecionado['nome']") && str_contains($agendView, "htmlspecialchars((string)(\$pedidoExistente['codigo_pedido']"), "agendamento.php escapa inicial do aluno e codigo_pedido");
    checkAssert(str_contains($confView, "htmlspecialchars((string)(\$configuracoes['logo_path']"), "configuracoes.php escapa logo_path");

} finally {
    // Teardown completo da massa temporária
    Auth::logout();
    $pdo->prepare("DELETE FROM logs_seguranca WHERE cpf_ou_usuario IN (?, ?, ?, ?)")->execute([$cpfComEmail, $cpfSemEmail, $cpfAtivo, $cpfInexistente]);
    $pdo->prepare("DELETE FROM otp_verificacoes WHERE responsavel_id IN (?, ?, ?)")->execute([$idComEmail, $idSemEmail, $idAtivo]);
    $pdo->prepare("DELETE FROM alunos WHERE id = ?")->execute([$alunoId]);
    $pdo->prepare("DELETE FROM responsaveis WHERE id IN (?, ?, ?)")->execute([$idComEmail, $idSemEmail, $idAtivo]);
}

echo "\n======================================================================\n";
echo "  RESUMO FASE 26: {$passed}/{$total} asserções aprovadas | Falhas: {$failed}\n";
echo "======================================================================\n";

exit($failed === 0 ? 0 : 1);
