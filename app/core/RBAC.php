<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controle de Acesso Baseado em Papéis (RBAC - Role-Based Access Control)
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Core;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

class RBAC
{
    /**
     * Perfis oficiais definidos no FSD
     */
    public const ROLE_RESPONSAVEL   = 'responsavel';
    public const ROLE_OPERADOR      = 'operador';
    public const ROLE_ADMINISTRADOR = 'administrador';
    public const ROLE_COLABORADOR   = 'colaborador'; // Perfil passivo (sem login web)

    /**
     * Middleware: Exige que a requisição seja feita por um usuário autenticado
     */
    public static function requireAuth(array $params = []): bool
    {
        if (Auth::guest()) {
            Session::setFlash('warning', 'Acesso restrito. Faça login para continuar.');

            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
            $base = str_replace('\\', '/', $scriptDir);
            $baseUrl = ($base === '/' || $base === '.') ? '' : rtrim($base, '/');

            // Salva URL solicitada para redirecionamento após o login
            if (!empty($_SERVER['REQUEST_URI'])) {
                Session::set('_intended_url', $_SERVER['REQUEST_URI']);
            }

            header('Location: ' . $baseUrl . '/login');
            exit;
        }

        return true;
    }

    /**
     * Middleware: Exige que o usuário logado possua um determinado papel (role)
     */
    public static function requireRole(array|string $roles): \Closure
    {
        return function (array $params = []) use ($roles): bool {
            if (!self::requireAuth($params)) {
                return false;
            }

            $allowed = is_array($roles) ? $roles : [$roles];
            $currentRole = Auth::role();

            if (!in_array($currentRole, $allowed, true)) {
                // Registra infração no log de segurança
                Auth::logSecurityEvent('acesso_negado', Auth::username(), [
                    'rota'             => $_SERVER['REQUEST_URI'] ?? '',
                    'metodo'           => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                    'papel_atual'      => $currentRole,
                    'papeis_exigidos'  => $allowed
                ]);

                // Trata resposta JSON para chamadas de API
                $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                    || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

                if ($isAjax) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'error'   => 'Acesso proibido',
                        'message' => 'Você não tem permissão para executar esta ação.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Redirecionamento amigável com alerta visual corporativo
                Session::setFlash('danger', 'Acesso negado: seu perfil não possui autorização para acessar este recurso.');

                $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
                $base = str_replace('\\', '/', $scriptDir);
                $baseUrl = ($base === '/' || $base === '.') ? '' : rtrim($base, '/');

                $destino = Auth::isResponsavel() ? '/portal' : '/admin';
                header('Location: ' . $baseUrl . $destino);
                exit;
            }

            return true;
        };
    }
}
