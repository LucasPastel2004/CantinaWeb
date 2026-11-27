<?php
/**
 * Migration 045 — Adiciona coluna updated_by à tabela fornecedor_recibos para auditoria de cancelamento/exclusão
 *
 * Cantina Web — Colégio Monteiro Lobato
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        $stmtCol = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'fornecedor_recibos'
              AND COLUMN_NAME = 'updated_by'
        ");
        $stmtCol->execute();
        if ((int)$stmtCol->fetchColumn() === 0) {
            $pdo->exec("
                ALTER TABLE `fornecedor_recibos`
                ADD COLUMN `updated_by` INT UNSIGNED NULL AFTER `created_by`,
                ADD CONSTRAINT `fk_fornecedor_recibos_updated_by`
                    FOREIGN KEY (`updated_by`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
            ");
        }
    }

    public function down(\PDO $pdo): void
    {
        $stmtFk = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'fornecedor_recibos'
              AND CONSTRAINT_NAME = 'fk_fornecedor_recibos_updated_by'
        ");
        $stmtFk->execute();
        if ((int)$stmtFk->fetchColumn() > 0) {
            $pdo->exec("ALTER TABLE `fornecedor_recibos` DROP FOREIGN KEY `fk_fornecedor_recibos_updated_by`");
        }

        $stmtCol = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'fornecedor_recibos'
              AND COLUMN_NAME = 'updated_by'
        ");
        $stmtCol->execute();
        if ((int)$stmtCol->fetchColumn() > 0) {
            $pdo->exec("ALTER TABLE `fornecedor_recibos` DROP COLUMN `updated_by`");
        }
    }
};
