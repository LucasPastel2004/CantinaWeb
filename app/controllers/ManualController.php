<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador: Central de Ajuda e Manuais Integrados (Equipe da Cantina & Portal da Família)
 *
 * Fornece guias práticos, pesquisáveis e imprimíveis (Print to PDF A4)
 * diretamente dentro do painel operacional/administrativo e do Portal da Família.
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\RBAC;
use App\Models\Responsavel;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

class ManualController extends Controller
{
    /**
     * Exibe o Manual de Uso da Equipe da Cantina (Operador e Administrador)
     */
    public function equipe(): void
    {
        $usuario = Auth::user() ?? [];
        $role = Auth::role() ?? ($usuario['role'] ?? $usuario['perfil'] ?? RBAC::ROLE_OPERADOR);

        $this->render('manual/equipe', [
            'title'      => 'Manual de Uso da Cantina — Colégio Monteiro Lobato',
            'activeMenu' => 'manual',
            'isAdmin'    => ($role === RBAC::ROLE_ADMINISTRADOR),
            'usuario'    => $usuario,
        ], 'admin');
    }

    /**
     * Renderiza o espelho A4 timbrado do Manual da Equipe para Print to PDF
     */
    public function equipeImprimir(): void
    {
        $role = Auth::role() ?? RBAC::ROLE_OPERADOR;

        $this->render('manual/imprimir', [
            'tipo'               => 'equipe',
            'tituloDocumento'    => 'Manual de Uso — Equipe da Cantina (Operador e Administrador)',
            'subtituloDocumento' => 'Guia Prático do Dia a Dia e Gestão Administrativa',
            'isAdmin'            => ($role === RBAC::ROLE_ADMINISTRADOR),
            'modoImpressao'      => true,
        ], null);
    }

    /**
     * Exibe o Guia do Portal da Família dentro do layout autenticado do responsável
     */
    public function familiaPortal(): void
    {
        $usuario = Auth::user() ?? [];
        $responsavelId = (int)($usuario['id'] ?? 0);
        $saldoAtual = (float)($usuario['saldo'] ?? 0.00);
        $responsavelNome = (string)($usuario['nome'] ?? 'Responsável');

        if ($responsavelId > 0 && class_exists(Responsavel::class)) {
            $resp = Responsavel::buscarPorId($responsavelId);
            if ($resp) {
                $saldoAtual = Responsavel::obterSaldoFamiliar($resp);
                $responsavelNome = (string)($resp['nome'] ?? $responsavelNome);
            }
        }

        $this->render('manual/familia', [
            'pageTitle'       => 'Guia de Ajuda',
            'activeMenu'      => 'ajuda',
            'modoPublico'     => false,
            'usuario'         => $usuario,
            'saldoAtual'      => $saldoAtual,
            'responsavelNome' => $responsavelNome,
            'voltarUrl'       => $this->getBaseUrl() . '/portal',
            'voltarLabel'     => 'Voltar ao Início',
        ], 'portal');
    }

    /**
     * Exibe o Guia do Portal da Família em rota pública (ex.: antes do login ou via link de WhatsApp)
     * Se já estiver logado como responsável, redireciona internamente para o layout do portal.
     */
    public function familiaPublica(): void
    {
        if (Auth::check() && Auth::isResponsavel()) {
            $this->familiaPortal();
            return;
        }

        $isEquipeLogada = Auth::check() && (Auth::isOperador() || Auth::isAdministrador());
        $baseUrl = $this->getBaseUrl();

        $this->render('manual/familia', [
            'pageTitle'      => 'Guia do Portal da Família — Ajuda',
            'activeMenu'     => 'ajuda',
            'modoPublico'    => true,
            'isEquipeLogada' => $isEquipeLogada,
            'voltarUrl'      => $isEquipeLogada ? ($baseUrl . '/admin/manual') : ($baseUrl . '/login?tab=familia'),
            'voltarLabel'    => $isEquipeLogada ? 'Voltar ao Manual da Equipe' : 'Voltar para o Login',
        ], null);
    }

    /**
     * Renderiza o espelho A4 timbrado do Guia do Portal da Família para Print to PDF
     */
    public function familiaImprimir(): void
    {
        $this->render('manual/imprimir', [
            'tipo'               => 'familia',
            'tituloDocumento'    => 'Guia do Portal da Família — Pais e Responsáveis',
            'subtituloDocumento' => 'Passo a Passo Completo: Primeiro Acesso, Pix, Agendamento e Extrato',
            'modoImpressao'      => true,
        ], null);
    }
}
