<?php
/**
 * Migration 042 — Atualização das categorias reais de despesas operacionais da cantina
 *
 * Substitui as categorias contábeis genéricas pelas 5 categorias reais:
 * pagamento_fornecedores, repasse_escola, embalagens, compra_mercado e bebidas.
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        // 1. Converte temporariamente para VARCHAR para permitir o remapeamento seguro dos registros legados
        $pdo->exec("
            ALTER TABLE `despesas_operacionais`
            MODIFY COLUMN `categoria` VARCHAR(50) NOT NULL DEFAULT 'pagamento_fornecedores';
        ");

        // 2. Remapeia registros legados fora das 5 novas categorias preservando integralmente a descrição
        $pdo->exec("
            UPDATE `despesas_operacionais`
            SET `categoria` = CASE
                WHEN `categoria` = 'vendas'
                    OR LOWER(COALESCE(`descricao`, '')) LIKE '%embalag%'
                    OR LOWER(COALESCE(`descricao`, '')) LIKE '%guardanap%'
                    OR LOWER(COALESCE(`descricao`, '')) LIKE '%descart%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%embalag%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%guardanap%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%descart%'
                    THEN 'embalagens'
                WHEN LOWER(COALESCE(`descricao`, '')) LIKE '%bebid%'
                    OR LOWER(COALESCE(`descricao`, '')) LIKE '%suco%'
                    OR LOWER(COALESCE(`descricao`, '')) LIKE '%refrigerant%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%bebid%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%suco%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%refrigerant%'
                    THEN 'bebidas'
                WHEN LOWER(COALESCE(`descricao`, '')) LIKE '%mercado%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%mercado%'
                    THEN 'compra_mercado'
                WHEN LOWER(COALESCE(`descricao`, '')) LIKE '%repasse%'
                    OR LOWER(COALESCE(`descricao`, '')) LIKE '%escola%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%repasse%'
                    OR LOWER(COALESCE(`subcategoria`, '')) LIKE '%escola%'
                    THEN 'repasse_escola'
                ELSE 'pagamento_fornecedores'
            END
            WHERE `categoria` NOT IN ('pagamento_fornecedores', 'repasse_escola', 'embalagens', 'compra_mercado', 'bebidas');
        ");

        // 3. Restringe a coluna ao ENUM definitivo das 5 categorias reais da cantina
        $pdo->exec("
            ALTER TABLE `despesas_operacionais`
            MODIFY COLUMN `categoria` ENUM('pagamento_fornecedores', 'repasse_escola', 'embalagens', 'compra_mercado', 'bebidas')
            NOT NULL DEFAULT 'pagamento_fornecedores';
        ");
    }

    public function down(\PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE `despesas_operacionais`
            MODIFY COLUMN `categoria` VARCHAR(50) NOT NULL DEFAULT 'administrativa';
        ");

        $pdo->exec("
            UPDATE `despesas_operacionais`
            SET `categoria` = CASE
                WHEN `categoria` = 'embalagens' THEN 'vendas'
                WHEN `categoria` NOT IN ('administrativa', 'pessoal', 'vendas', 'financeira', 'manutencao', 'outras') THEN 'outras'
                ELSE `categoria`
            END;
        ");

        $pdo->exec("
            ALTER TABLE `despesas_operacionais`
            MODIFY COLUMN `categoria` ENUM('administrativa', 'pessoal', 'vendas', 'financeira', 'manutencao', 'outras')
            NOT NULL DEFAULT 'administrativa';
        ");
    }
};
