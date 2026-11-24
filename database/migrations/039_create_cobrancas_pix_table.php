<?php
/**
 * Migration 039 — Criação da tabela cobrancas_pix
 *
 * Persiste cobranças Pix dinâmicas (Portal da Família e PDV Balcão),
 * vinculando o txid interno ao identificador do gateway (ex: Mercado Pago)
 * para confirmação via Webhook e consulta ativa com idempotência estrita.
 *
 * Cantina Web — Colégio Monteiro Lobato
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `cobrancas_pix` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `txid` VARCHAR(64) NOT NULL,
            `provedor` VARCHAR(30) NOT NULL DEFAULT 'mock',
            `origem` ENUM('portal_recarga', 'pdv_balcao') NOT NULL DEFAULT 'portal_recarga',
            `gateway_payment_id` VARCHAR(100) NULL,
            `responsavel_id` INT UNSIGNED NULL,
            `autor_responsavel_id` INT UNSIGNED NULL,
            `operador_id` INT UNSIGNED NULL,
            `valor` DECIMAL(10,2) NOT NULL,
            `descricao` VARCHAR(255) NOT NULL DEFAULT 'Recarga Carteira Cantina',
            `copia_e_cola` TEXT NOT NULL,
            `status` ENUM('pendente', 'pago', 'expirado', 'cancelado', 'rejeitado', 'devolvido_med') NOT NULL DEFAULT 'pendente',
            `end_to_end_id` VARCHAR(100) NULL,
            `transacao_carteira_id` INT UNSIGNED NULL,
            `venda_balcao_id` INT UNSIGNED NULL,
            `expira_em` DATETIME NOT NULL,
            `pago_em` DATETIME NULL,
            `payload_resposta_json` MEDIUMTEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_cobrancas_pix_txid` (`txid`),
            INDEX `idx_cobrancas_pix_gateway_id` (`gateway_payment_id`),
            INDEX `idx_cobrancas_pix_resp_status` (`responsavel_id`, `status`, `expira_em`),
            INDEX `idx_cobrancas_pix_origem_status` (`origem`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(\PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `cobrancas_pix`;");
    }
};
