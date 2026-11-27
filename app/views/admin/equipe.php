<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * View: Gestão de Usuários da Equipe da Cantina
 *
 * Conforme docs/FSD.md (Seção 8 e Tela 9.3), docs/DESIGN.md e Fase 29 (LOG-09)
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

$baseUrl   = $baseUrl ?? '';
$usuarios  = $usuarios ?? [];
$resumo    = $resumo ?? ['total' => 0, 'ativos' => 0, 'administradores' => 0, 'operadores' => 0];
$busca     = $busca ?? '';
$usuarioAtualId = (int)($user['id'] ?? (\App\Core\Auth::id() ?? 0));
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 text-microcopy">
                <li class="breadcrumb-item"><a href="<?php echo $baseUrl; ?>/admin">Administração</a></li>
                <li class="breadcrumb-item active" aria-current="page">Equipe &amp; Usuários</li>
            </ol>
        </nav>
        <h1 class="h5 font-weight-bold text-dark mb-0">Equipe &amp; Usuários da Cantina</h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-enterprise btn-secondary" onclick="abrirModalAlterarMinhaSenha()">
            Alterar Minha Senha
        </button>
        <button type="button" class="btn btn-enterprise btn-primary" onclick="abrirModalUsuarioNovo()">
            + Novo Usuário
        </button>
    </div>
</div>

<!-- Faixa de Métricas (Stat-Strip) -->
<div class="stat-strip mb-4">
    <div class="stat-item">
        <span class="stat-label">Total da Equipe</span>
        <span class="stat-value font-tabular text-dark"><?php echo (int)($resumo['total'] ?? 0); ?></span>
        <span class="text-microcopy text-secondary mt-1">Contas não excluídas</span>
    </div>
    <div class="stat-item">
        <span class="stat-label">Contas Ativas</span>
        <span class="stat-value font-tabular text-dark"><?php echo (int)($resumo['ativos'] ?? 0); ?></span>
        <span class="text-microcopy text-secondary mt-1">Com acesso liberado</span>
    </div>
    <div class="stat-item">
        <span class="stat-label">Administradores</span>
        <span class="stat-value font-tabular text-dark"><?php echo (int)($resumo['administradores'] ?? 0); ?></span>
        <span class="text-microcopy text-secondary mt-1">Gestão completa</span>
    </div>
    <div class="stat-item">
        <span class="stat-label">Operadores</span>
        <span class="stat-value font-tabular text-dark"><?php echo (int)($resumo['operadores'] ?? 0); ?></span>
        <span class="text-microcopy text-secondary mt-1">Balcão, Caixa e PDV</span>
    </div>
</div>

<!-- Barra de Busca -->
<div class="card-enterprise mb-4">
    <div class="card-enterprise-body p-3">
        <form action="<?php echo $baseUrl; ?>/admin/equipe" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-9">
                <input type="text" name="busca" class="form-control form-control-sm" aria-label="Buscar usuário por nome, login ou e-mail" value="<?php echo htmlspecialchars($busca, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-enterprise btn-primary btn-sm flex-fill">Filtrar</button>
                <?php if ($busca !== ''): ?>
                    <a href="<?php echo $baseUrl; ?>/admin/equipe" class="btn btn-enterprise btn-secondary btn-sm">Limpar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Tabela Data-Grid da Equipe -->
<div class="card-enterprise">
    <div class="card-enterprise-header d-flex justify-content-between align-items-center">
        <h2 class="h6 font-weight-bold text-dark mb-0">Integrantes Cadastrados</h2>
        <span class="text-microcopy text-muted font-tabular">Exibindo <?php echo count($usuarios); ?> usuário(s)</span>
    </div>
    <div class="card-enterprise-body p-0">
        <?php if (empty($usuarios)): ?>
            <div class="empty-state py-5 text-center">
                <p class="empty-state-text text-muted mb-0">Não há nada para mostrar aqui</p>
                <small class="text-microcopy text-secondary">Nenhum usuário encontrado com os filtros aplicados.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-enterprise table-data-grid mb-0">
                    <thead>
                        <tr>
                            <th>Usuário (Login)</th>
                            <th>Nome Completo</th>
                            <th>E-mail</th>
                            <th class="cell-center" style="width: 130px;">Perfil</th>
                            <th class="cell-center" style="width: 100px;">Status</th>
                            <th class="cell-right" style="width: 160px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <?php
                            $uid = (int)$u['id'];
                            $isAtivo = ((int)$u['ativo'] === 1);
                            $isSelf = ($uid === $usuarioAtualId);
                            $perfilLabel = (($u['perfil'] ?? '') === 'administrador') ? 'Administrador' : 'Operador';
                            $payloadJson = htmlspecialchars(json_encode([
                                'id'      => $uid,
                                'usuario' => (string)$u['usuario'],
                                'nome'    => (string)$u['nome'],
                                'email'   => (string)$u['email'],
                                'perfil'  => (string)$u['perfil'],
                                'ativo'   => (int)$u['ativo']
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr class="<?php echo !$isAtivo ? 'opacity-75 bg-light' : ''; ?>">
                                <td>
                                    <code class="code-tag"><?php echo htmlspecialchars((string)$u['usuario'], ENT_QUOTES, 'UTF-8'); ?></code>
                                    <?php if ($isSelf): ?>
                                        <span class="text-microcopy text-primary ms-1">(Você)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-weight-medium text-dark">
                                    <?php echo htmlspecialchars((string)$u['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td class="text-secondary">
                                    <?php echo htmlspecialchars((string)$u['email'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td class="cell-center">
                                    <code class="code-tag"><?php echo htmlspecialchars($perfilLabel, ENT_QUOTES, 'UTF-8'); ?></code>
                                </td>
                                <td class="cell-center">
                                    <?php if ($isAtivo): ?>
                                        <span class="status-indicator status-active"><span class="bullet">●</span> Ativo</span>
                                    <?php else: ?>
                                        <span class="status-indicator status-danger"><span class="bullet">●</span> Inativo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-right">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn-action" title="Editar usuário" onclick='abrirModalUsuarioEditar(<?php echo $payloadJson; ?>)'>
                                            <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/></svg>
                                        </button>

                                        <button type="button" class="btn-action" title="Redefinir senha" onclick="abrirModalRedefinirSenha(<?php echo $uid; ?>, '<?php echo htmlspecialchars((string)$u['nome'], ENT_QUOTES, 'UTF-8'); ?>')">
                                            <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M0 8a4 4 0 0 1 7.465-2H14a.5.5 0 0 1 .354.146l1.5 1.5a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0L13 9.207l-.646.647a.5.5 0 0 1-.708 0L11 9.207l-.646.647a.5.5 0 0 1-.708 0L9 9.207l-.646.647A.5.5 0 0 1 8 10h-.535A4 4 0 0 1 0 8m4-3a3 3 0 1 0 2.712 4.285A.5.5 0 0 1 7.163 9h.63l.853-.854a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.793-.793-1-1h-6.63a.5.5 0 0 1-.451-.285A3 3 0 0 0 4 5"/><path d="M4 8a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/></svg>
                                        </button>

                                        <?php if (!$isSelf): ?>
                                            <form action="<?php echo $baseUrl; ?>/admin/equipe/toggle-ativo" method="POST" class="d-inline m-0"
                                                  data-confirm="Deseja <?php echo $isAtivo ? 'inativar' : 'reativar'; ?> o acesso de <?php echo htmlspecialchars((string)$u['nome'], ENT_QUOTES, 'UTF-8'); ?>?"
                                                  data-confirm-title="<?php echo $isAtivo ? 'Inativar Usuário' : 'Reativar Usuário'; ?>"
                                                  data-confirm-type="<?php echo $isAtivo ? 'warning' : 'primary'; ?>">
                                                <?php echo \App\Core\Session::csrfField(); ?>
                                                <input type="hidden" name="id" value="<?php echo $uid; ?>">
                                                <button type="submit" class="btn-action" title="<?php echo $isAtivo ? 'Inativar acesso' : 'Reativar acesso'; ?>">
                                                    <?php if ($isAtivo): ?>
                                                        <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708"/></svg>
                                                    <?php else: ?>
                                                        <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="m10.97 4.97-.02.022-3.473 4.425-2.093-2.094a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05"/></svg>
                                                    <?php endif; ?>
                                                </button>
                                            </form>

                                            <form action="<?php echo $baseUrl; ?>/admin/equipe/excluir" method="POST" class="d-inline m-0"
                                                  data-confirm="Deseja excluir o usuário <?php echo htmlspecialchars((string)$u['nome'], ENT_QUOTES, 'UTF-8'); ?>? O histórico de auditoria e caixas operados por ele será preservado."
                                                  data-confirm-title="Excluir Usuário da Equipe"
                                                  data-confirm-type="danger"
                                                  data-confirm-btn="Sim, Excluir">
                                                <?php echo \App\Core\Session::csrfField(); ?>
                                                <input type="hidden" name="id" value="<?php echo $uid; ?>">
                                                <button type="submit" class="btn-action btn-action-delete" title="Excluir usuário">
                                                    <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/><path fill-rule="evenodd" d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1v1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4H4.118zM2.5 3V2h11v1h-11z"/></svg>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL: CADASTRAR / EDITAR USUÁRIO DA EQUIPE -->
<div class="modal fade" id="modalUsuarioEquipe" tabindex="-1" aria-labelledby="modalUsuarioEquipeLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm" style="border-radius: 6px;">
            <div class="modal-header border-bottom py-3 px-4">
                <h3 class="modal-title h6 font-weight-bold text-dark mb-0" id="modalUsuarioEquipeLabel">Novo Usuário da Equipe</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <form action="<?php echo $baseUrl; ?>/admin/equipe/salvar" method="POST">
                <?php echo \App\Core\Session::csrfField(); ?>
                <input type="hidden" name="id" id="equipeUserId" value="0">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="equipeUsuario" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Login de Acesso *</label>
                            <input type="text" name="usuario" id="equipeUsuario" required minlength="3" maxlength="50" class="form-control form-control-sm font-tabular">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="equipePerfil" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Perfil *</label>
                            <select name="perfil" id="equipePerfil" class="form-select form-select-sm" required>
                                <option value="operador">Operador (Balcão/Caixa)</option>
                                <option value="administrador">Administrador (Total)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="equipeNome" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Nome Completo *</label>
                            <input type="text" name="nome" id="equipeNome" required minlength="3" maxlength="100" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label for="equipeEmail" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">E-mail *</label>
                            <input type="email" name="email" id="equipeEmail" required maxlength="100" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-7">
                            <label for="equipeSenha" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary" id="equipeSenhaLabel">Senha Inicial (mín. 8 chars) *</label>
                            <input type="password" name="senha" id="equipeSenha" minlength="8" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="equipeAtivo" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Status *</label>
                            <select name="ativo" id="equipeAtivo" class="form-select form-select-sm">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-enterprise btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-enterprise btn-primary">Salvar Usuário</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: ALTERAR MINHA SENHA (VALIDANDO A SENHA ATUAL) -->
<div class="modal fade" id="modalAlterarMinhaSenha" tabindex="-1" aria-labelledby="modalAlterarMinhaSenhaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-sm" style="border-radius: 6px;">
            <div class="modal-header border-bottom py-3 px-4">
                <h3 class="modal-title h6 font-weight-bold text-dark mb-0" id="modalAlterarMinhaSenhaLabel">Alterar Minha Senha</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <form action="<?php echo $baseUrl; ?>/admin/equipe/alterar-senha" method="POST">
                <?php echo \App\Core\Session::csrfField(); ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="minhaSenhaAtual" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Senha Atual *</label>
                        <input type="password" name="senha_atual" id="minhaSenhaAtual" required class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label for="minhaNovaSenha" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Nova Senha (mín. 8 chars) *</label>
                        <input type="password" name="nova_senha" id="minhaNovaSenha" required minlength="8" class="form-control form-control-sm">
                    </div>
                    <div>
                        <label for="minhaConfirmarSenha" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Confirmar Nova Senha *</label>
                        <input type="password" name="confirmar_senha" id="minhaConfirmarSenha" required minlength="8" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-enterprise btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-enterprise btn-primary">Atualizar Senha</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: REDEFINIR SENHA DE INTEGRANTE DA EQUIPE -->
<div class="modal fade" id="modalRedefinirSenhaEquipe" tabindex="-1" aria-labelledby="modalRedefinirSenhaEquipeLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-sm" style="border-radius: 6px;">
            <div class="modal-header border-bottom py-3 px-4">
                <h3 class="modal-title h6 font-weight-bold text-dark mb-0" id="modalRedefinirSenhaEquipeLabel">Redefinir Senha</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <form action="<?php echo $baseUrl; ?>/admin/equipe/redefinir-senha" method="POST">
                <?php echo \App\Core\Session::csrfField(); ?>
                <input type="hidden" name="id" id="redefinirUserId" value="0">
                <div class="modal-body p-4">
                    <p class="text-microcopy text-secondary mb-3" id="redefinirUsuarioNome"></p>
                    <div class="mb-3">
                        <label for="redefinirNovaSenha" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Nova Senha (mín. 8 chars) *</label>
                        <input type="password" name="nova_senha" id="redefinirNovaSenha" required minlength="8" class="form-control form-control-sm">
                    </div>
                    <div>
                        <label for="redefinirConfirmarSenha" class="form-label text-microcopy text-uppercase font-weight-bold text-secondary">Confirmar Nova Senha *</label>
                        <input type="password" name="confirmar_senha" id="redefinirConfirmarSenha" required minlength="8" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-enterprise btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-enterprise btn-primary">Salvar Nova Senha</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModalUsuarioNovo() {
    document.getElementById('modalUsuarioEquipeLabel').innerText = 'Novo Usuário da Equipe';
    document.getElementById('equipeUserId').value = '0';
    document.getElementById('equipeUsuario').value = '';
    document.getElementById('equipeNome').value = '';
    document.getElementById('equipeEmail').value = '';
    document.getElementById('equipePerfil').value = 'operador';
    document.getElementById('equipeAtivo').value = '1';
    var campoSenha = document.getElementById('equipeSenha');
    campoSenha.value = '';
    campoSenha.required = true;
    document.getElementById('equipeSenhaLabel').innerText = 'Senha Inicial (mín. 8 chars) *';

    new bootstrap.Modal(document.getElementById('modalUsuarioEquipe')).show();
}

function abrirModalUsuarioEditar(user) {
    document.getElementById('modalUsuarioEquipeLabel').innerText = 'Editar Usuário — ' + user.nome;
    document.getElementById('equipeUserId').value = user.id;
    document.getElementById('equipeUsuario').value = user.usuario;
    document.getElementById('equipeNome').value = user.nome;
    document.getElementById('equipeEmail').value = user.email;
    document.getElementById('equipePerfil').value = user.perfil;
    document.getElementById('equipeAtivo').value = String(user.ativo);
    var campoSenha = document.getElementById('equipeSenha');
    campoSenha.value = '';
    campoSenha.required = false;
    document.getElementById('equipeSenhaLabel').innerText = 'Nova Senha (opcional, mín. 8 chars)';

    new bootstrap.Modal(document.getElementById('modalUsuarioEquipe')).show();
}

function abrirModalAlterarMinhaSenha() {
    document.getElementById('minhaSenhaAtual').value = '';
    document.getElementById('minhaNovaSenha').value = '';
    document.getElementById('minhaConfirmarSenha').value = '';
    new bootstrap.Modal(document.getElementById('modalAlterarMinhaSenha')).show();
}

function abrirModalRedefinirSenha(id, nome) {
    document.getElementById('redefinirUserId').value = String(id);
    document.getElementById('redefinirUsuarioNome').textContent = 'Integrante: ' + nome;
    document.getElementById('redefinirNovaSenha').value = '';
    document.getElementById('redefinirConfirmarSenha').value = '';
    new bootstrap.Modal(document.getElementById('modalRedefinirSenhaEquipe')).show();
}
</script>
