<?php
/**
 * Migration 041 — Ampliação da coluna descricao de fornecedor_recibos para TEXT
 *
 * Cantina Web — Colégio Monteiro Lobato
 * Permite registrar múltiplos produtos vinculados selecionados na emissão de recibo
 * sem truncamento por limite de 200 caracteres.
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        $sql = "ALTER TABLE `fornecedor_recibos`
                MODIFY COLUMN `descricao` TEXT NOT NULL COMMENT 'Descrição dos produtos/fornecimento referenciados no pagamento'";
        $pdo->exec($sql);
    }

    public function down(\PDO $pdo): void
    {
        $pdo->exec("UPDATE `fornecedor_recibos` SET `descricao` = LEFT(`descricao`, 200) WHERE CHAR_LENGTH(`descricao`) > 200");
        $sql = "ALTER TABLE `fornecedor_recibos`
                MODIFY COLUMN `descricao` VARCHAR(200) NOT NULL COMMENT 'Descrição do fornecimento/serviço, ex: Pagamento Salgado, Pagamento Cupcake'";
        $pdo->exec($sql);
    }
};
