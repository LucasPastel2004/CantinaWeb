<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Primeiro Acesso - Etapa 2: Confirmação de Identidade e E-mail
 *
 * Conforme docs/DESIGN.md e docs/FSD.md
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl = $baseUrl ?? '';
$emailSugerido = $emailSugerido ?? '';
$temEmailPreCadastrado = !empty($temEmailPreCadastrado);
$emailMascarado = $emailMascarado ?? '';
$possuiDependentes = $possuiDependentes ?? true;
$matriculaSugerida = $matriculaSugerida ?? '';
$primeiroNomeAlunoSugerido = $primeiroNomeAlunoSugerido ?? '';
?>

<div class="auth-header-block text-center mb-3">
    <h2 class="h6 font-weight-bold text-dark mb-1">
        <?php echo $temEmailPreCadastrado ? 'Confirmação de E-mail' : 'Informe seu E-mail'; ?>
    </h2>
    <div class="text-microcopy text-secondary">
        <?php if ($temEmailPreCadastrado): ?>
            Enviaremos o código de ativação para o e-mail cadastrado pela escola.
        <?php else: ?>
            Confirme os dados do estudante vinculado e informe seu e-mail pessoal para receber o código de ativação.
        <?php endif; ?>
    </div>
</div>

<?php if ($temEmailPreCadastrado): ?>
    <form action="<?php echo $baseUrl; ?>/primeiro-acesso/enviar-codigo" method="POST" autocomplete="off" class="auth-form" id="form-primeiro-acesso-email">
        <?php echo $csrf_field ?? ''; ?>

        <div class="mb-3 p-3 bg-light border rounded text-center">
            <div class="text-microcopy text-secondary mb-1">E-mail cadastrado no colégio:</div>
            <div class="font-weight-bold text-dark font-tabular" style="font-size: 14px;">
                <?php echo htmlspecialchars((string)$emailMascarado, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>

        <button type="submit" class="btn btn-enterprise btn-primary w-100 py-2">
            Enviar Código para o E-mail Cadastrado
        </button>

        <div class="text-microcopy text-muted text-center mt-2">
            Não reconhece ou não tem mais acesso a este e-mail? Procure a secretaria da escola.
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
            <a href="<?php echo $baseUrl; ?>/primeiro-acesso" class="text-microcopy text-secondary text-decoration-none">
                &larr; Informar outro CPF
            </a>
            <a href="<?php echo $baseUrl; ?>/login?tab=familia" class="text-microcopy text-secondary text-decoration-none">
                Ir para o Login
            </a>
        </div>
    </form>
<?php elseif (!$possuiDependentes): ?>
    <div class="alert alert-warning py-3 px-3 mb-3 text-center border">
        <div class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Ativação Pendente de Conferência</div>
        <p class="text-microcopy text-secondary mb-0">
            Seu cadastro ainda não possui e-mail pessoal ou aluno vinculado para conferência. Procure a secretaria da escola para atualizar seu e-mail.
        </p>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
        <a href="<?php echo $baseUrl; ?>/primeiro-acesso" class="text-microcopy text-secondary text-decoration-none">
            &larr; Informar outro CPF
        </a>
        <a href="<?php echo $baseUrl; ?>/login?tab=familia" class="text-microcopy text-secondary text-decoration-none">
            Ir para o Login
        </a>
    </div>
<?php else: ?>
    <form action="<?php echo $baseUrl; ?>/primeiro-acesso/enviar-codigo" method="POST" autocomplete="off" class="auth-form" id="form-primeiro-acesso-email">
        <?php echo $csrf_field ?? ''; ?>

        <div class="mb-3">
            <label for="matricula_aluno" class="form-label-enterprise">Matrícula Escolar do Aluno</label>
            <input type="text"
                   class="form-control form-control-enterprise font-tabular"
                   id="matricula_aluno"
                   name="matricula_aluno"
                   value="<?php echo htmlspecialchars((string)$matriculaSugerida, ENT_QUOTES, 'UTF-8'); ?>"
                   maxlength="30"
                   required>
        </div>

        <div class="mb-3">
            <label for="primeiro_nome_aluno" class="form-label-enterprise">Primeiro Nome do Aluno</label>
            <input type="text"
                   class="form-control form-control-enterprise"
                   id="primeiro_nome_aluno"
                   name="primeiro_nome_aluno"
                   value="<?php echo htmlspecialchars((string)$primeiroNomeAlunoSugerido, ENT_QUOTES, 'UTF-8'); ?>"
                   maxlength="60"
                   required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label-enterprise">E-mail Pessoal</label>
            <input type="email"
                   class="form-control form-control-enterprise"
                   id="email"
                   name="email"
                   value="<?php echo htmlspecialchars((string)$emailSugerido, ENT_QUOTES, 'UTF-8'); ?>"
                   placeholder="ex: seu.email@gmail.com"
                   required>
            <div class="text-microcopy text-muted mt-1">
                Enviaremos um código numérico de 6 dígitos para confirmar este e-mail.
            </div>
        </div>

        <button type="submit" class="btn btn-enterprise btn-primary w-100 py-2">
            Enviar Código por E-mail
        </button>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
            <a href="<?php echo $baseUrl; ?>/primeiro-acesso" class="text-microcopy text-secondary text-decoration-none">
                &larr; Informar outro CPF
            </a>
            <a href="<?php echo $baseUrl; ?>/login?tab=familia" class="text-microcopy text-secondary text-decoration-none">
                Ir para o Login
            </a>
        </div>
    </form>
<?php endif; ?>
