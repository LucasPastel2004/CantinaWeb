<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador de Autenticação, Primeiro Acesso e Recuperação de Credenciais
 *
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Controllers;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Controller;
use App\Core\Session;
use App\Core\Auth;
use App\Models\OtpVerificacao;
use App\Models\Responsavel;
use App\Services\EmailService;

if (!class_exists(OtpVerificacao::class)) {
    require_once __DIR__ . '/../models/OtpVerificacao.php';
}

class AuthController extends Controller
{
    /**
     * Indica se a aplicação está rodando em modo de desenvolvimento local explícito
     */
    private function isAmbienteDev(): bool
    {
        $configFile = __DIR__ . '/../../config/config.php';
        $config = file_exists($configFile) ? require $configFile : [];
        return strtolower((string)($config['app']['env'] ?? 'production')) === 'development';
    }

    /**
     * Limpa todas as chaves temporárias do fluxo de Primeiro Acesso na sessão
     */
    private function limparSessaoPrimeiroAcesso(): void
    {
        Session::remove('_pa_responsavel_id');
        Session::remove('_pa_cpf');
        Session::remove('_pa_nome');
        Session::remove('_pa_email');
        Session::remove('_pa_email_digitado');
        Session::remove('_pa_email_pendente');
        Session::remove('_pa_tem_email_precadastrado');
        Session::remove('_pa_otp_id');
        Session::remove('_pa_codigo');
        Session::remove('_pa_mock_code');
        Session::remove('_pa_expira_em');
        Session::remove('_pa_tentativas');
        Session::remove('_pa_ultimo_envio');
        Session::remove('_pa_verificado');
        Session::remove('_pa_codigo_bloqueado');
    }

    /**
     * Limpa todas as chaves temporárias do fluxo de Recuperação de Senha na sessão
     */
    private function limparSessaoRecuperacaoSenha(): void
    {
        Session::remove('_rec_responsavel_id');
        Session::remove('_rec_cpf');
        Session::remove('_rec_email');
        Session::remove('_rec_otp_id');
        Session::remove('_rec_codigo');
        Session::remove('_rec_mock_code');
        Session::remove('_rec_expira_em');
        Session::remove('_rec_tentativas');
        Session::remove('_rec_ultimo_envio');
    }

    /**
     * Exibe a tela de login unificada (Família e Equipe)
     */
    public function login(): void
    {
        if (Auth::check()) {
            $destino = Auth::isResponsavel() ? '/portal' : '/admin';
            $this->redirect($destino);
            return;
        }

        $tab = $this->input('tab', 'familia');
        if (!in_array($tab, ['familia', 'equipe'], true)) {
            $tab = 'familia';
        }

        $this->render('auth/login', [
            'pageTitle' => 'Acesso ao Sistema',
            'tab'       => $tab
        ], 'auth');
    }

    /**
     * Processa a submissão de credenciais de login
     */
    public function loginPost(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'A validação de segurança CSRF falhou. Recarregue a página.');
            $this->redirect('/login');
            return;
        }

        $tipo = $dados['tipo_acesso'] ?? 'familia';

        // 1. Fluxo de login do Responsável Familiar (por CPF)
        if ($tipo === 'familia') {
            $cpf = $dados['cpf'] ?? '';
            $senha = $dados['senha'] ?? '';

            if (empty($cpf) || empty($senha)) {
                Session::setFlash('warning', 'Por favor, informe seu CPF e sua senha.');
                $this->redirect('/login?tab=familia');
                return;
            }

            $resultado = Auth::attemptResponsavel($cpf, $senha);

            if (!$resultado['success']) {
                Session::setFlash('danger', $resultado['message']);
                $this->redirect('/login?tab=familia');
                return;
            }

            Session::setFlash('success', 'Bem-vindo(a) ao Portal da Família!');
            $intendedUrl = Session::get('_intended_url');
            Session::remove('_intended_url');

            $this->redirect($this->sanitizarDestinoInterno($intendedUrl, '/portal'));
            return;
        }

        // 2. Fluxo de login da Equipe Interna da Cantina (por Usuário)
        if ($tipo === 'equipe') {
            $usuario = $dados['usuario'] ?? '';
            $senha = $dados['senha'] ?? '';

            if (empty($usuario) || empty($senha)) {
                Session::setFlash('warning', 'Por favor, informe seu usuário e sua senha.');
                $this->redirect('/login?tab=equipe');
                return;
            }

            $resultado = Auth::attemptUsuario($usuario, $senha);

            if (!$resultado['success']) {
                Session::setFlash('danger', $resultado['message']);
                $this->redirect('/login?tab=equipe');
                return;
            }

            Session::setFlash('success', 'Sessão iniciada com sucesso. Bom trabalho!');
            $intendedUrl = Session::get('_intended_url');
            Session::remove('_intended_url');

            $this->redirect($this->sanitizarDestinoInterno($intendedUrl, '/admin'));
            return;
        }

        $this->redirect('/login');
    }

    /**
     * Encerra a sessão autenticada com segurança (Logout estrito via POST + CSRF)
     */
    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/');
            return;
        }

        $token = (string)($this->input('csrf_token') ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!Session::validateCsrfToken($token)) {
            Session::setFlash('danger', 'Falha na validação de segurança CSRF. Tente novamente.');
            $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
            $this->redirect($this->sanitizarDestinoInterno($referer, '/login'));
            return;
        }

        Auth::logout();
        Session::setFlash('info', 'Você saiu da sua conta com segurança.');
        $this->redirect('/login');
    }

    /**
     * Primeiro Acesso - Etapa 1: Inserção do CPF
     */
    public function primeiroAcesso(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::isResponsavel() ? '/portal' : '/admin');
            return;
        }

        $cpfPreenchido = $this->input('cpf', '');

        $this->render('auth/primeiro_acesso_cpf', [
            'pageTitle'     => 'Primeiro Acesso — Portal da Família',
            'cpfPreenchido' => htmlspecialchars($cpfPreenchido, ENT_QUOTES, 'UTF-8')
        ], 'auth');
    }

    /**
     * Primeiro Acesso - Processa o CPF sem enumeração e sem vazar dados pessoais
     */
    public function primeiroAcessoSolicitar(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação CSRF expirada. Recarregue a página.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $cpf = $dados['cpf'] ?? '';
        $cleanCpf = Responsavel::cleanCpf($cpf);

        if (strlen($cleanCpf) !== 11) {
            Session::setFlash('warning', 'Por favor, informe um CPF válido com 11 dígitos.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $respModel = new Responsavel();
        $resp = $respModel->findByCpf($cleanCpf);

        $mensagemNeutra = 'Não foi possível iniciar o primeiro acesso com o CPF informado. Se sua conta já foi ativada, faça login ou utilize "Esqueci minha senha". Em caso de dúvida, procure a secretaria.';

        if (!$resp) {
            Auth::logSecurityEvent('primeiro_acesso_cpf_nao_localizado', $cleanCpf, [
                'ip' => Auth::getClientIp()
            ]);
            Session::setFlash('info', $mensagemNeutra);
            $this->redirect('/primeiro-acesso');
            return;
        }

        if (!Responsavel::isPendentePrimeiroAcesso($resp)) {
            Auth::logSecurityEvent('primeiro_acesso_conta_ja_ativada', $cleanCpf, [
                'ip' => Auth::getClientIp()
            ]);
            Session::setFlash('info', $mensagemNeutra);
            $this->redirect('/primeiro-acesso');
            return;
        }

        $this->limparSessaoPrimeiroAcesso();

        $temEmailPreCadastrado = Responsavel::isEmailPreCadastradoValido($resp['email'] ?? '');
        Session::set('_pa_responsavel_id', (int)$resp['id']);
        Session::set('_pa_cpf', $cleanCpf);
        Session::set('_pa_tem_email_precadastrado', $temEmailPreCadastrado);

        $this->redirect('/primeiro-acesso/email');
    }

    /**
     * Primeiro Acesso - Etapa 2: Confirmação de identidade / e-mail sem vazar nome do titular
     */
    public function primeiroAcessoEmail(): void
    {
        if (!Session::has('_pa_responsavel_id')) {
            Session::setFlash('warning', 'Sessão de ativação expirada. Informe seu CPF novamente.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $respId = (int)Session::get('_pa_responsavel_id');
        $respModel = new Responsavel();
        $resp = $respModel->find($respId);

        if (!$resp || !Responsavel::isPendentePrimeiroAcesso($resp)) {
            $this->limparSessaoPrimeiroAcesso();
            Session::setFlash('warning', 'Sessão de ativação inválida ou expirada. Informe seu CPF novamente.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $temEmailPreCadastrado = Responsavel::isEmailPreCadastradoValido($resp['email'] ?? '');
        Session::set('_pa_tem_email_precadastrado', $temEmailPreCadastrado);

        if ($temEmailPreCadastrado) {
            $this->render('auth/primeiro_acesso_email', [
                'pageTitle'             => 'Confirmação de E-mail — Primeiro Acesso',
                'temEmailPreCadastrado' => true,
                'emailMascarado'        => EmailService::maskEmail((string)$resp['email']),
            ], 'auth');
            return;
        }

        $emailSugerido = (string)Session::get('_pa_email_digitado', '');
        if (!Responsavel::isEmailPreCadastradoValido($emailSugerido)) {
            $emailSugerido = '';
        }

        $dependentes = $respModel->getDependentes($respId);

        $this->render('auth/primeiro_acesso_email', [
            'pageTitle'             => 'Informe seu E-mail — Primeiro Acesso',
            'temEmailPreCadastrado' => false,
            'emailSugerido'         => $emailSugerido,
            'possuiDependentes'     => !empty($dependentes),
        ], 'auth');
    }

    /**
     * Primeiro Acesso - Valida identidade/e-mail e dispara código OTP persistente
     */
    public function primeiroAcessoEnviarCodigo(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação CSRF expirada. Tente novamente.');
            $this->redirect('/primeiro-acesso/email');
            return;
        }

        if (!Session::has('_pa_responsavel_id')) {
            Session::setFlash('warning', 'Sessão de ativação expirada. Informe seu CPF novamente.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $respId = (int)Session::get('_pa_responsavel_id');
        $respModel = new Responsavel();
        $resp = $respModel->find($respId);

        if (!$resp || !Responsavel::isPendentePrimeiroAcesso($resp)) {
            $this->limparSessaoPrimeiroAcesso();
            Session::setFlash('warning', 'Sessão de ativação inválida. Informe seu CPF novamente.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $cpf = (string)$resp['cpf'];
        $ip = Auth::getClientIp();

        // Cooldown e limite de envios persistidos no banco de dados (SEC-02)
        $espera = OtpVerificacao::verificarCooldownEnvio(OtpVerificacao::FLUXO_PRIMEIRO_ACESSO, $cpf, $ip);
        if ($espera > 0) {
            if (Session::has('_pa_otp_id')) {
                Session::setFlash('warning', "Já enviamos um código para seu e-mail. Você pode digitá-lo abaixo ou aguardar {$espera} segundo(s) para solicitar outro.");
                $this->redirect('/primeiro-acesso/codigo');
            } else {
                Session::setFlash('warning', "Por motivos de segurança, aguarde {$espera} segundo(s) antes de solicitar um novo código.");
                $this->redirect('/primeiro-acesso/email');
            }
            return;
        }

        if (OtpVerificacao::excedeuLimiteEnvios(OtpVerificacao::FLUXO_PRIMEIRO_ACESSO, $cpf, $ip)) {
            Auth::logSecurityEvent('rate_limit_otp_primeiro_acesso', $cpf, ['ip' => $ip]);
            Session::setFlash('danger', 'Limite temporário de solicitações de código atingido. Por segurança, aguarde 15 minutos.');
            $this->redirect('/primeiro-acesso/email');
            return;
        }

        $temEmailPreCadastrado = Responsavel::isEmailPreCadastradoValido($resp['email'] ?? '');

        if ($temEmailPreCadastrado) {
            // Nunca sobrescreve o e-mail pré-cadastrado pela escola nem aceita e-mail do POST
            $emailDestino = trim((string)$resp['email']);
            Session::remove('_pa_email_pendente');
            Session::remove('_pa_email_digitado');
        } else {
            if (OtpVerificacao::estaBloqueadoValidacaoIdentidade($cpf, $ip)) {
                Auth::logSecurityEvent('bloqueio_validacao_identidade_pa', $cpf, ['ip' => $ip]);
                Session::setFlash('danger', 'Muitas tentativas incorretas de confirmação. Aguarde 15 minutos ou procure a secretaria.');
                $this->redirect('/primeiro-acesso/email');
                return;
            }

            $matriculaAluno = trim((string)($dados['matricula_aluno'] ?? ''));
            $primeiroNomeAluno = trim((string)($dados['primeiro_nome_aluno'] ?? ''));
            $email = trim((string)($dados['email'] ?? ''));

            Session::set('_pa_email_digitado', $email);

            if ($matriculaAluno === '' || $primeiroNomeAluno === '') {
                Session::setFlash('warning', 'Informe a matrícula escolar e o primeiro nome do aluno vinculado.');
                $this->redirect('/primeiro-acesso/email');
                return;
            }

            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !Responsavel::isEmailPreCadastradoValido($email)) {
                Session::setFlash('warning', 'Por favor, informe um endereço de e-mail pessoal válido.');
                $this->redirect('/primeiro-acesso/email');
                return;
            }

            if (!$respModel->validarDadosDependentePrimeiroAcesso($respId, $matriculaAluno, $primeiroNomeAluno)) {
                Auth::logSecurityEvent('primeiro_acesso_validacao_falha', $cpf, [
                    'responsavel_id' => $respId,
                    'ip'             => $ip
                ]);
                Session::setFlash('danger', 'Não foi possível validar os dados informados. Confira a matrícula e o primeiro nome do aluno vinculado ou procure a secretaria.');
                $this->redirect('/primeiro-acesso/email');
                return;
            }

            // Só grava o e-mail no banco após o responsável provar acesso via OTP em primeiroAcessoConcluir()
            $emailDestino = $email;
            Session::set('_pa_email_pendente', $emailDestino);
        }

        $codigo = EmailService::generateCode();
        $otpId = OtpVerificacao::emitir(
            OtpVerificacao::FLUXO_PRIMEIRO_ACESSO,
            $respId,
            $cpf,
            $emailDestino,
            $codigo,
            $ip
        );

        $emailService = new EmailService();
        $enviado = $emailService->sendFirstAccessCode($emailDestino, $codigo, (string)($resp['nome'] ?? ''));

        if (!$enviado) {
            OtpVerificacao::invalidarPorId($otpId);
            Session::setFlash('danger', 'Não foi possível enviar o código por e-mail no momento. Por favor, verifique se o endereço está correto ou tente novamente em alguns instantes.');
            $this->redirect('/primeiro-acesso/email');
            return;
        }

        Session::set('_pa_otp_id', $otpId);
        Session::set('_pa_email', $emailDestino);
        Session::set('_pa_tem_email_precadastrado', $temEmailPreCadastrado);
        Session::set('_pa_codigo_bloqueado', false);
        Session::remove('_pa_codigo');
        if ($this->isAmbienteDev()) {
            Session::set('_pa_mock_code', $codigo);
        } else {
            Session::remove('_pa_mock_code');
        }

        $maskedEmail = EmailService::maskEmail($emailDestino);
        Session::setFlash('success', "Código de verificação enviado para o seu e-mail ({$maskedEmail})!");
        $this->redirect('/primeiro-acesso/codigo');
    }

    /**
     * Primeiro Acesso - Etapa 3: Digitação do código de 6 dígitos
     */
    public function primeiroAcessoCodigo(): void
    {
        if (!Session::has('_pa_responsavel_id')) {
            Session::setFlash('warning', 'Sessão de ativação expirada. Informe seu CPF novamente.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $codigoBloqueado = (bool)Session::get('_pa_codigo_bloqueado', false);
        $temOtpAtivo = Session::has('_pa_otp_id') || Session::has('_pa_codigo');
        if (!$temOtpAtivo && !$codigoBloqueado) {
            $this->redirect('/primeiro-acesso/email');
            return;
        }

        $email = (string)Session::get('_pa_email', '');
        $maskedEmail = EmailService::maskEmail($email);

        $mockCode = null;
        if ($this->isAmbienteDev() && !$codigoBloqueado) {
            $mockCode = Session::get('_pa_mock_code') ?? Session::get('_pa_codigo');
        }

        $podeAlterarEmail = !Session::get('_pa_tem_email_precadastrado', false);

        $this->render('auth/primeiro_acesso_codigo', [
            'pageTitle'        => 'Confirmação de Código — Cantina Web',
            'maskedEmail'      => $maskedEmail,
            'mockCode'         => $mockCode,
            'codigoBloqueado'  => $codigoBloqueado,
            'podeAlterarEmail' => $podeAlterarEmail
        ], 'auth');
    }

    /**
     * Primeiro Acesso - Valida o código digitado via hash_equals + banco
     */
    public function primeiroAcessoValidarCodigo(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação CSRF expirada. Tente novamente.');
            $this->redirect('/primeiro-acesso/codigo');
            return;
        }

        if (!Session::has('_pa_responsavel_id')) {
            Session::setFlash('warning', 'Sessão de ativação expirada. Informe seu CPF novamente.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $respId = (int)Session::get('_pa_responsavel_id');
        $cpf = (string)Session::get('_pa_cpf', '');
        $otpId = Session::has('_pa_otp_id') ? (int)Session::get('_pa_otp_id') : null;
        $codigoDigitado = trim((string)($dados['codigo'] ?? ''));
        $ip = Auth::getClientIp();

        if (Session::get('_pa_codigo_bloqueado', false) || !Session::has('_pa_otp_id')) {
            Session::setFlash('danger', 'Este código foi cancelado ou não está ativo. Clique no botão abaixo para receber um novo código.');
            $this->redirect('/primeiro-acesso/codigo');
            return;
        }

        $res = OtpVerificacao::validar(
            OtpVerificacao::FLUXO_PRIMEIRO_ACESSO,
            $respId,
            $cpf,
            $codigoDigitado,
            $ip,
            $otpId
        );

        if (!$res['ok']) {
            if ($res['status'] === 'bloqueado') {
                Session::remove('_pa_otp_id');
                Session::remove('_pa_mock_code');
                Session::remove('_pa_codigo');
                Session::set('_pa_codigo_bloqueado', true);
                Session::setFlash('danger', 'Limite de 5 tentativas excedido para este código. Por motivos de segurança, clique em "Solicitar Novo Código" abaixo.');
            } elseif ($res['status'] === 'expirado') {
                Session::setFlash('danger', 'O código de verificação expirou (validade: 15 minutos). Solicite um novo reenvio.');
            } else {
                $restantes = (int)$res['restantes'];
                Session::setFlash('danger', "Código incorreto. Você ainda tem {$restantes} tentativa(s) restante(s).");
            }
            $this->redirect('/primeiro-acesso/codigo');
            return;
        }

        Session::remove('_pa_codigo_bloqueado');
        Session::remove('_pa_mock_code');
        Session::remove('_pa_codigo');
        Session::set('_pa_verificado', true);
        $this->redirect('/primeiro-acesso/senha');
    }

    /**
     * Primeiro Acesso - Reenvia código por E-mail com cooldown/rate limit no banco
     */
    public function primeiroAcessoReenviar(): void
    {
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            if (!$this->validateCsrf()) {
                return;
            }
        }

        if (!Session::has('_pa_responsavel_id')) {
            $this->redirect('/primeiro-acesso');
            return;
        }

        $respId = (int)Session::get('_pa_responsavel_id');
        $resp = (new Responsavel())->find($respId);
        if (!$resp || !Responsavel::isPendentePrimeiroAcesso($resp)) {
            $this->limparSessaoPrimeiroAcesso();
            $this->redirect('/primeiro-acesso');
            return;
        }

        $cpf = (string)$resp['cpf'];
        $ip = Auth::getClientIp();

        $espera = OtpVerificacao::verificarCooldownEnvio(OtpVerificacao::FLUXO_PRIMEIRO_ACESSO, $cpf, $ip);
        if ($espera > 0) {
            Session::setFlash('warning', "Aguarde {$espera} segundo(s) antes de solicitar novo reenvio.");
            $this->redirect('/primeiro-acesso/codigo');
            return;
        }

        if (OtpVerificacao::excedeuLimiteEnvios(OtpVerificacao::FLUXO_PRIMEIRO_ACESSO, $cpf, $ip)) {
            Auth::logSecurityEvent('rate_limit_otp_primeiro_acesso_reenvio', $cpf, ['ip' => $ip]);
            Session::setFlash('danger', 'Limite temporário de solicitações atingido. Aguarde 15 minutos.');
            $this->redirect('/primeiro-acesso/codigo');
            return;
        }

        if (Responsavel::isEmailPreCadastradoValido($resp['email'] ?? '')) {
            $email = trim((string)$resp['email']);
        } else {
            $email = trim((string)(Session::get('_pa_email_pendente') ?: Session::get('_pa_email', '')));
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirect('/primeiro-acesso/email');
            return;
        }

        $novoCodigo = EmailService::generateCode();
        $otpId = OtpVerificacao::emitir(
            OtpVerificacao::FLUXO_PRIMEIRO_ACESSO,
            $respId,
            $cpf,
            $email,
            $novoCodigo,
            $ip
        );

        $enviado = (new EmailService())->sendFirstAccessCode($email, $novoCodigo, (string)($resp['nome'] ?? ''));

        if (!$enviado) {
            OtpVerificacao::invalidarPorId($otpId);
            Session::setFlash('danger', 'Não foi possível reenviar o código por e-mail no momento. Por favor, aguarde alguns instantes e tente novamente.');
            $this->redirect('/primeiro-acesso/codigo');
            return;
        }

        Session::remove('_pa_codigo_bloqueado');
        Session::set('_pa_otp_id', $otpId);
        Session::set('_pa_email', $email);
        if ($this->isAmbienteDev()) {
            Session::set('_pa_mock_code', $novoCodigo);
        } else {
            Session::remove('_pa_mock_code');
        }

        $masked = EmailService::maskEmail($email);
        Session::setFlash('success', "Novo código de segurança enviado para o seu e-mail ({$masked})!");
        $this->redirect('/primeiro-acesso/codigo');
    }

    /**
     * Primeiro Acesso - Etapa 4: Definição de senha e aceite dos termos
     */
    public function primeiroAcessoSenha(): void
    {
        if (!Session::get('_pa_verificado', false)) {
            Session::setFlash('warning', 'Por favor, valide o código de segurança primeiro.');
            $this->redirect('/primeiro-acesso');
            return;
        }

        $this->render('auth/primeiro_acesso_senha', [
            'pageTitle' => 'Cadastrar Senha e Aceitar Termos'
        ], 'auth');
    }

    /**
     * Primeiro Acesso - Conclusão do cadastro de senha, gravação pós-OTP de e-mail e termos
     */
    public function primeiroAcessoConcluir(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação CSRF expirada. Tente novamente.');
            $this->redirect('/primeiro-acesso/senha');
            return;
        }

        if (!Session::get('_pa_verificado', false) || !Session::has('_pa_responsavel_id')) {
            $this->redirect('/primeiro-acesso');
            return;
        }

        $senha = $dados['senha'] ?? '';
        $senhaConfirm = $dados['senha_confirmacao'] ?? '';
        $aceitouTermos = !empty($dados['aceite_termos']);

        if (strlen($senha) < 6) {
            Session::setFlash('warning', 'A senha deve ter no mínimo 6 caracteres.');
            $this->redirect('/primeiro-acesso/senha');
            return;
        }

        if ($senha !== $senhaConfirm) {
            Session::setFlash('warning', 'As senhas digitadas não coincidem.');
            $this->redirect('/primeiro-acesso/senha');
            return;
        }

        if (!$aceitouTermos) {
            Session::setFlash('warning', 'Você precisa ler e aceitar os Termos e Políticas da Cantina para prosseguir.');
            $this->redirect('/primeiro-acesso/senha');
            return;
        }

        $respId = (int)Session::get('_pa_responsavel_id');
        $cpfLog = (string)Session::get('_pa_cpf', '');
        $emailPendente = trim((string)Session::get('_pa_email_pendente', ''));
        $respModel = new Responsavel();
        $respAtual = $respModel->find($respId);

        if (!$respAtual) {
            $this->limparSessaoPrimeiroAcesso();
            $this->redirect('/primeiro-acesso');
            return;
        }

        if ($emailPendente !== '' && !Responsavel::isEmailPreCadastradoValido($respAtual['email'] ?? '')) {
            $respModel->updateEmail($respId, $emailPendente);
        }

        $respModel->updatePassword($respId, $senha);
        $respModel->aceitarTermos($respId);

        Auth::logSecurityEvent('primeiro_acesso_concluido', $cpfLog !== '' ? $cpfLog : (string)$respAtual['cpf'], [
            'responsavel_id' => $respId,
            'ip'             => Auth::getClientIp()
        ]);

        $respAtualizado = $respModel->find($respId);
        $this->limparSessaoPrimeiroAcesso();

        if ($respAtualizado) {
            Auth::loginResponsavel($respAtualizado);
        }

        Session::setFlash('success', 'Conta ativada com sucesso! Seja bem-vindo à Cantina Web.');
        $this->redirect('/portal');
    }

    /**
     * Recuperação de Senha - Formulário inicial
     */
    public function recuperarSenha(): void
    {
        $this->render('auth/recuperar_senha', [
            'pageTitle' => 'Recuperação de Senha — Cantina Web'
        ], 'auth');
    }

    /**
     * Recuperação de Senha - Solicita código via E-mail sem enumeração de CPF
     */
    public function recuperarSenhaSolicitar(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação de segurança expirada. Tente novamente.');
            $this->redirect('/recuperar-senha');
            return;
        }

        $cpf = $dados['cpf'] ?? '';
        $cleanCpf = Responsavel::cleanCpf($cpf);

        if (strlen($cleanCpf) !== 11) {
            Session::setFlash('warning', 'Por favor, informe um CPF válido com 11 dígitos.');
            $this->redirect('/recuperar-senha');
            return;
        }

        $mensagemNeutra = 'Se o CPF estiver cadastrado e ativo, um código de verificação será enviado para o e-mail associado.';
        $ip = Auth::getClientIp();

        $respModel = new Responsavel();
        $resp = $respModel->findByCpf($cleanCpf);

        if (!$resp) {
            Auth::logSecurityEvent('recuperar_senha_cpf_nao_localizado', $cleanCpf, ['ip' => $ip]);
            Session::setFlash('info', $mensagemNeutra);
            $this->redirect('/login?tab=familia');
            return;
        }

        if (Responsavel::isPendentePrimeiroAcesso($resp)) {
            Auth::logSecurityEvent('recuperar_senha_conta_pendente', $cleanCpf, [
                'motivo' => 'Tentativa de recuperação de senha para conta pendente de primeiro acesso',
                'ip'     => $ip
            ]);
            Session::setFlash('info', $mensagemNeutra);
            $this->redirect('/login?tab=familia');
            return;
        }

        $emailDestino = trim((string)($resp['email'] ?? ''));
        if (!Responsavel::isEmailPreCadastradoValido($emailDestino)) {
            Auth::logSecurityEvent('recuperar_senha_sem_email_valido', $cleanCpf, ['ip' => $ip]);
            Session::setFlash('info', $mensagemNeutra);
            $this->redirect('/login?tab=familia');
            return;
        }

        // Cooldown e limite de envios persistidos no banco de dados (SEC-02)
        $espera = OtpVerificacao::verificarCooldownEnvio(OtpVerificacao::FLUXO_RECUPERAR_SENHA, $cleanCpf, $ip);
        if ($espera > 0) {
            if (Session::has('_rec_otp_id')) {
                Session::setFlash('warning', "Já enviamos um código para seu e-mail. Você pode digitá-lo abaixo ou aguardar {$espera} segundo(s) para nova solicitação.");
                $this->redirect('/recuperar-senha/codigo');
            } else {
                Session::setFlash('warning', "Por motivos de segurança, aguarde {$espera} segundo(s) antes de solicitar um novo código de recuperação.");
                $this->redirect('/recuperar-senha');
            }
            return;
        }

        if (OtpVerificacao::excedeuLimiteEnvios(OtpVerificacao::FLUXO_RECUPERAR_SENHA, $cleanCpf, $ip)) {
            Auth::logSecurityEvent('rate_limit_otp_recuperar_senha', $cleanCpf, ['ip' => $ip]);
            Session::setFlash('danger', 'Limite temporário de solicitações atingido. Por segurança, aguarde 15 minutos.');
            $this->redirect('/recuperar-senha');
            return;
        }

        $codigo = EmailService::generateCode();
        $otpId = OtpVerificacao::emitir(
            OtpVerificacao::FLUXO_RECUPERAR_SENHA,
            (int)$resp['id'],
            $cleanCpf,
            $emailDestino,
            $codigo,
            $ip
        );

        $enviado = (new EmailService())->sendPasswordResetCode($emailDestino, $codigo, (string)$resp['nome']);

        if (!$enviado) {
            OtpVerificacao::invalidarPorId($otpId);
            Session::setFlash('danger', 'Não foi possível enviar o código de recuperação por e-mail no momento. Por favor, tente novamente em alguns instantes.');
            $this->redirect('/recuperar-senha');
            return;
        }

        Session::set('_rec_responsavel_id', (int)$resp['id']);
        Session::set('_rec_cpf', $cleanCpf);
        Session::set('_rec_email', $emailDestino);
        Session::set('_rec_otp_id', $otpId);
        Session::remove('_rec_codigo');
        if ($this->isAmbienteDev()) {
            Session::set('_rec_mock_code', $codigo);
        } else {
            Session::remove('_rec_mock_code');
        }

        $masked = EmailService::maskEmail($emailDestino);
        Session::setFlash('success', "Código de recuperação enviado para o e-mail cadastrado ({$masked}).");
        $this->redirect('/recuperar-senha/codigo');
    }

    /**
     * Recuperação de Senha - Digitação do código e nova senha
     */
    public function recuperarSenhaCodigo(): void
    {
        if (!Session::has('_rec_responsavel_id') || !Session::has('_rec_otp_id')) {
            Session::setFlash('warning', 'Sessão de recuperação expirada ou inexistente. Solicite um novo código.');
            $this->redirect('/recuperar-senha');
            return;
        }

        $respId = (int)Session::get('_rec_responsavel_id');
        $resp = (new Responsavel())->find($respId);
        if (!$resp || Responsavel::isPendentePrimeiroAcesso($resp)) {
            $this->limparSessaoRecuperacaoSenha();
            Session::setFlash('warning', 'Não foi possível continuar a recuperação para esta conta.');
            $this->redirect('/recuperar-senha');
            return;
        }

        $mockCode = $this->isAmbienteDev() ? Session::get('_rec_mock_code') : null;
        $maskedEmail = EmailService::maskEmail((string)Session::get('_rec_email', $resp['email'] ?? ''));

        $this->render('auth/recuperar_senha_codigo', [
            'pageTitle'   => 'Redefinir Senha — Cantina Web',
            'maskedEmail' => $maskedEmail,
            'mockCode'    => $mockCode
        ], 'auth');
    }

    /**
     * Recuperação de Senha - Valida OTP com hash_equals/banco e grava nova senha
     */
    public function recuperarSenhaRedefinir(): void
    {
        $dados = $this->all();

        if (!Session::validateCsrfToken($dados['csrf_token'] ?? '')) {
            Session::setFlash('danger', 'Validação CSRF expirada. Tente novamente.');
            $this->redirect('/recuperar-senha/codigo');
            return;
        }

        if (!Session::has('_rec_responsavel_id') || !Session::has('_rec_otp_id')) {
            Session::setFlash('warning', 'Sessão de recuperação expirada ou inválida. Solicite um novo código.');
            $this->redirect('/recuperar-senha');
            return;
        }

        $respId = (int)Session::get('_rec_responsavel_id');
        $respModel = new Responsavel();
        $resp = $respModel->find($respId);

        if (!$resp || Responsavel::isPendentePrimeiroAcesso($resp)) {
            $this->limparSessaoRecuperacaoSenha();
            Session::setFlash('warning', 'Não foi possível concluir a recuperação para esta conta.');
            $this->redirect('/recuperar-senha');
            return;
        }

        $codigo = trim((string)($dados['codigo'] ?? ''));
        $senha = (string)($dados['senha'] ?? '');
        $senhaConfirm = (string)($dados['senha_confirmacao'] ?? '');

        if (strlen($senha) < 6) {
            Session::setFlash('warning', 'A nova senha deve ter no mínimo 6 caracteres.');
            $this->redirect('/recuperar-senha/codigo');
            return;
        }

        if ($senha !== $senhaConfirm) {
            Session::setFlash('warning', 'As senhas digitadas não conferem.');
            $this->redirect('/recuperar-senha/codigo');
            return;
        }

        $cpf = (string)$resp['cpf'];
        $otpId = (int)Session::get('_rec_otp_id');
        $ip = Auth::getClientIp();

        $res = OtpVerificacao::validar(
            OtpVerificacao::FLUXO_RECUPERAR_SENHA,
            $respId,
            $cpf,
            $codigo,
            $ip,
            $otpId
        );

        if (!$res['ok']) {
            if ($res['status'] === 'bloqueado') {
                $this->limparSessaoRecuperacaoSenha();
                Session::setFlash('danger', 'Limite de 5 tentativas excedido. Por motivos de segurança, solicite um novo código de recuperação.');
                $this->redirect('/recuperar-senha');
            } elseif ($res['status'] === 'expirado') {
                $this->limparSessaoRecuperacaoSenha();
                Session::setFlash('danger', 'O código de segurança expirou (validade: 15 minutos). Solicite nova recuperação.');
                $this->redirect('/recuperar-senha');
            } else {
                $restantes = (int)$res['restantes'];
                Session::setFlash('danger', "Código de segurança incorreto. Você ainda tem {$restantes} tentativa(s) restante(s).");
                $this->redirect('/recuperar-senha/codigo');
            }
            return;
        }

        $respModel->updatePassword($respId, $senha);

        Auth::logSecurityEvent('senha_redefinida', $cpf, [
            'responsavel_id' => $respId,
            'ip'             => $ip
        ]);

        $this->limparSessaoRecuperacaoSenha();

        Session::setFlash('success', 'Senha redefinida com sucesso! Você já pode entrar com a nova senha.');
        $this->redirect('/login?tab=familia');
    }

    /**
     * Exibe o documento oficial dos Termos e Políticas da Cantina
     */
    public function termos(): void
    {
        $this->render('auth/termos', [
            'pageTitle' => 'Termos e Políticas da Cantina — Colégio Monteiro Lobato'
        ], 'auth');
    }
}
