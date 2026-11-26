<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Modelo de Dados: Verificações OTP Persistentes no Banco (SEC-02)
 *
 * Armazena apenas o hash SHA-256 do código OTP, controlando cooldown de envio,
 * limite de emissões por janela, contagem de tentativas falhas e bloqueio
 * independente da sessão HTTP.
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Auth;
use App\Core\Model;

class OtpVerificacao extends Model
{
    protected string $table = 'otp_verificacoes';
    protected string $primaryKey = 'id';
    protected bool $timestamps = true;
    protected bool $softDelete = false;

    public const FLUXO_PRIMEIRO_ACESSO = 'primeiro_acesso';
    public const FLUXO_RECUPERAR_SENHA = 'recuperar_senha';

    public const COOLDOWN_SEGUNDOS = 60;
    public const MAX_TENTATIVAS_PADRAO = 5;
    public const TTL_SEGUNDOS_PADRAO = 900;
    public const MAX_ENVIOS_JANELA = 5;
    public const JANELA_ENVIOS_MINUTOS = 15;

    /**
     * Gera o hash SHA-256 canônico do código OTP
     */
    public static function gerarHash(string $codigo): string
    {
        return hash('sha256', trim($codigo));
    }

    /**
     * Verifica quantos segundos faltam para liberar um novo envio de OTP (0 = liberado)
     */
    public static function verificarCooldownEnvio(string $fluxo, string $cpf, string $ip, int $cooldownSegundos = self::COOLDOWN_SEGUNDOS): int
    {
        $sql = "SELECT enviado_em
                FROM otp_verificacoes
                WHERE fluxo = :fluxo
                  AND (cpf = :cpf OR ip_origem = :ip)
                ORDER BY id DESC
                LIMIT 1";

        $row = self::fetchOne($sql, [
            'fluxo' => $fluxo,
            'cpf'   => $cpf,
            'ip'    => $ip,
        ]);

        if (!$row || empty($row['enviado_em'])) {
            return 0;
        }

        $enviadoTs = strtotime((string)$row['enviado_em']);
        if ($enviadoTs === false) {
            return 0;
        }

        $decorrido = time() - $enviadoTs;
        if ($decorrido >= 0 && $decorrido < $cooldownSegundos) {
            return $cooldownSegundos - $decorrido;
        }

        return 0;
    }

    /**
     * Verifica se o CPF ou IP excedeu o limite máximo de emissões na janela recente
     */
    public static function excedeuLimiteEnvios(
        string $fluxo,
        string $cpf,
        string $ip,
        int $maxEnvios = self::MAX_ENVIOS_JANELA,
        int $janelaMinutos = self::JANELA_ENVIOS_MINUTOS
    ): bool {
        $limiteData = date('Y-m-d H:i:s', time() - ($janelaMinutos * 60));

        $sql = "SELECT COUNT(*) AS total
                FROM otp_verificacoes
                WHERE fluxo = :fluxo
                  AND (cpf = :cpf OR ip_origem = :ip)
                  AND enviado_em >= :limite_data";

        $total = (int)self::fetchColumn($sql, [
            'fluxo'       => $fluxo,
            'cpf'         => $cpf,
            'ip'          => $ip,
            'limite_data' => $limiteData,
        ]);

        return $total >= $maxEnvios;
    }

    /**
     * Invalida códigos anteriores pendentes e emite um novo registro OTP com hash SHA-256
     */
    public static function emitir(
        string $fluxo,
        int $responsavelId,
        string $cpf,
        string $emailDestino,
        string $codigoPlain,
        string $ip,
        int $ttlSegundos = self::TTL_SEGUNDOS_PADRAO,
        int $maxTentativas = self::MAX_TENTATIVAS_PADRAO
    ): int {
        $now = date('Y-m-d H:i:s');
        $expiraEm = date('Y-m-d H:i:s', time() + $ttlSegundos);

        self::execute(
            "UPDATE otp_verificacoes
             SET consumido = 1, updated_at = :now
             WHERE fluxo = :fluxo
               AND responsavel_id = :resp_id
               AND consumido = 0",
            [
                'now'     => $now,
                'fluxo'   => $fluxo,
                'resp_id' => $responsavelId,
            ]
        );

        self::execute(
            "INSERT INTO otp_verificacoes (
                fluxo, responsavel_id, cpf, email_destino, codigo_hash,
                tentativas, max_tentativas, bloqueado, consumido,
                ip_origem, enviado_em, expira_em, created_at, updated_at
            ) VALUES (
                :fluxo, :resp_id, :cpf, :email_destino, :codigo_hash,
                0, :max_tentativas, 0, 0,
                :ip_origem, :enviado_em, :expira_em, :created_at, :updated_at
            )",
            [
                'fluxo'          => $fluxo,
                'resp_id'        => $responsavelId,
                'cpf'            => $cpf,
                'email_destino'  => substr(trim($emailDestino), 0, 120),
                'codigo_hash'    => self::gerarHash($codigoPlain),
                'max_tentativas' => max(1, $maxTentativas),
                'ip_origem'      => substr($ip, 0, 45),
                'enviado_em'     => $now,
                'expira_em'      => $expiraEm,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]
        );

        return (int)self::lastInsertId();
    }

    /**
     * Invalida/consome um OTP específico (ex.: falha imediata no envio de e-mail)
     */
    public static function invalidarPorId(int $otpId): void
    {
        if ($otpId <= 0) {
            return;
        }
        self::execute(
            "UPDATE otp_verificacoes SET consumido = 1, updated_at = :now WHERE id = :id",
            ['now' => date('Y-m-d H:i:s'), 'id' => $otpId]
        );
    }

    /**
     * Busca o registro OTP ativo mais recente ou por ID específico
     */
    public static function buscarAtivo(string $fluxo, int $responsavelId, string $cpf, ?int $otpId = null): ?array
    {
        if ($otpId !== null && $otpId > 0) {
            return self::fetchOne(
                "SELECT *
                 FROM otp_verificacoes
                 WHERE id = :id
                   AND fluxo = :fluxo
                   AND responsavel_id = :resp_id
                   AND cpf = :cpf
                   AND consumido = 0
                 LIMIT 1",
                [
                    'id'      => $otpId,
                    'fluxo'   => $fluxo,
                    'resp_id' => $responsavelId,
                    'cpf'     => $cpf,
                ]
            );
        }

        return self::fetchOne(
            "SELECT *
             FROM otp_verificacoes
             WHERE fluxo = :fluxo
               AND responsavel_id = :resp_id
               AND cpf = :cpf
               AND consumido = 0
             ORDER BY id DESC
             LIMIT 1",
            [
                'fluxo'   => $fluxo,
                'resp_id' => $responsavelId,
                'cpf'     => $cpf,
            ]
        );
    }

    /**
     * Valida um código OTP em tempo constante (hash_equals) com persistência de tentativas e bloqueio no DB
     */
    public static function validar(
        string $fluxo,
        int $responsavelId,
        string $cpf,
        string $codigoDigitado,
        string $ip,
        ?int $otpId = null
    ): array {
        $row = self::buscarAtivo($fluxo, $responsavelId, $cpf, $otpId);

        if (!$row || (int)$row['bloqueado'] === 1) {
            return ['ok' => false, 'status' => 'bloqueado', 'restantes' => 0];
        }

        $expiraTs = strtotime((string)$row['expira_em']);
        if ($expiraTs === false || $expiraTs < time()) {
            return ['ok' => false, 'status' => 'expirado', 'restantes' => 0];
        }

        $tentativasAtuais = (int)$row['tentativas'];
        $maxTentativas = max(1, (int)$row['max_tentativas']);

        if ($tentativasAtuais >= $maxTentativas) {
            self::execute(
                "UPDATE otp_verificacoes SET bloqueado = 1, updated_at = :now WHERE id = :id",
                ['now' => date('Y-m-d H:i:s'), 'id' => (int)$row['id']]
            );
            return ['ok' => false, 'status' => 'bloqueado', 'restantes' => 0];
        }

        $hashDigitado = self::gerarHash($codigoDigitado);
        $hashEsperado = (string)$row['codigo_hash'];

        if (!hash_equals($hashEsperado, $hashDigitado)) {
            $novasTentativas = $tentativasAtuais + 1;
            $bloqueadoAgora = ($novasTentativas >= $maxTentativas) ? 1 : 0;

            self::execute(
                "UPDATE otp_verificacoes
                 SET tentativas = :tentativas, bloqueado = :bloqueado, updated_at = :now
                 WHERE id = :id",
                [
                    'tentativas' => $novasTentativas,
                    'bloqueado'  => $bloqueadoAgora,
                    'now'        => date('Y-m-d H:i:s'),
                    'id'         => (int)$row['id'],
                ]
            );

            if ($bloqueadoAgora === 1) {
                if (class_exists(Auth::class)) {
                    Auth::logSecurityEvent('brute_force_' . $fluxo, $cpf, [
                        'motivo' => 'Limite de tentativas incorretas de OTP excedido',
                        'otp_id' => (int)$row['id'],
                        'ip'     => $ip,
                    ]);
                }
                return ['ok' => false, 'status' => 'bloqueado', 'restantes' => 0];
            }

            return [
                'ok'        => false,
                'status'    => 'incorreto',
                'restantes' => max(0, $maxTentativas - $novasTentativas),
            ];
        }

        self::execute(
            "UPDATE otp_verificacoes SET consumido = 1, updated_at = :now WHERE id = :id",
            ['now' => date('Y-m-d H:i:s'), 'id' => (int)$row['id']]
        );

        return [
            'ok'            => true,
            'status'        => 'valido',
            'email_destino' => (string)$row['email_destino'],
            'id'            => (int)$row['id'],
        ];
    }

    /**
     * Verifica se o CPF ou IP excedeu falhas na validação de dados do aluno (matrícula + primeiro nome)
     */
    public static function estaBloqueadoValidacaoIdentidade(
        string $cpf,
        string $ip,
        int $maxFalhas = 5,
        int $janelaMinutos = 15
    ): bool {
        $limiteData = date('Y-m-d H:i:s', time() - ($janelaMinutos * 60));

        $sql = "SELECT COUNT(*) AS total
                FROM logs_seguranca
                WHERE evento = 'primeiro_acesso_validacao_falha'
                  AND (cpf_ou_usuario = :cpf OR ip_origem = :ip)
                  AND created_at >= :limite_data";

        $total = (int)self::fetchColumn($sql, [
            'cpf'         => $cpf,
            'ip'          => $ip,
            'limite_data' => $limiteData,
        ]);

        return $total >= $maxFalhas;
    }
}
