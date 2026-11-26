<?php
/**
 * Migration 044 — Criação da tabela otp_verificacoes
 *
 * Persiste códigos OTP com hash SHA-256, cooldown de envio, contagem de falhas
 * e bloqueio por tentativas no banco de dados (SEC-02).
 *
 * Cantina Web — Colégio Monteiro Lobato
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `otp_verificacoes` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `fluxo` ENUM('primeiro_acesso', 'recuperar_senha') NOT NULL,
            `responsavel_id` INT UNSIGNED NOT NULL,
            `cpf` VARCHAR(11) NOT NULL,
            `email_destino` VARCHAR(120) NOT NULL,
            `codigo_hash` CHAR(64) NOT NULL,
            `tentativas` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `max_tentativas` TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `bloqueado` TINYINT(1) NOT NULL DEFAULT 0,
            `consumido` TINYINT(1) NOT NULL DEFAULT 0,
            `ip_origem` VARCHAR(45) NOT NULL,
            `enviado_em` DATETIME NOT NULL,
            `expira_em` DATETIME NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT `fk_otp_responsavel` FOREIGN KEY (`responsavel_id`) REFERENCES `responsaveis` (`id`) ON DELETE CASCADE,
            INDEX `idx_otp_fluxo_cpf` (`fluxo`, `cpf`, `created_at`),
            INDEX `idx_otp_fluxo_ip` (`fluxo`, `ip_origem`, `enviado_em`),
            INDEX `idx_otp_responsavel` (`responsavel_id`, `fluxo`, `consumido`, `bloqueado`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(\PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `otp_verificacoes`;");
    }
};
