<?php
/**
 * Migration 040 — Criação da tabela associativa fornecedor_produtos
 *
 * Cantina Web — Colégio Monteiro Lobato
 * Vínculo cadastral muitos-para-muitos (N:N) entre Fornecedores Parceiros e Produtos
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `fornecedor_produtos` (
            `fornecedor_id` INT UNSIGNED NOT NULL,
            `produto_id` INT UNSIGNED NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`fornecedor_id`, `produto_id`),
            CONSTRAINT `fk_fp_fornecedor` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_fp_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE,
            INDEX `idx_fp_produto` (`produto_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);

        // Popula retroativamente vínculos já existentes no histórico de movimentações e NF-e
        try {
            $colCheck = $pdo->query("SHOW COLUMNS FROM `estoque_movimentacoes` LIKE 'fornecedor'")->fetchAll();
            if (!empty($colCheck)) {
                $sqlRetroMov = "INSERT IGNORE INTO `fornecedor_produtos` (`fornecedor_id`, `produto_id`)
                    SELECT DISTINCT f.id, p.id
                    FROM `estoque_movimentacoes` em
                    INNER JOIN `fornecedores` f
                        ON (
                            LOWER(TRIM(em.fornecedor)) = LOWER(TRIM(f.nome_fantasia))
                            OR (f.razao_social IS NOT NULL AND TRIM(f.razao_social) != '' AND LOWER(TRIM(em.fornecedor)) = LOWER(TRIM(f.razao_social)))
                        )
                       AND f.deleted_at IS NULL
                    INNER JOIN `produtos` p
                        ON p.id = em.produto_id
                       AND p.deleted_at IS NULL
                    WHERE em.fornecedor IS NOT NULL
                      AND TRIM(em.fornecedor) != ''";
                $pdo->exec($sqlRetroMov);
            }

            $tabXmlCheck = $pdo->query("SHOW TABLES LIKE 'itens_nota_fiscal_xml'")->fetchAll();
            $tabNfCheck = $pdo->query("SHOW TABLES LIKE 'notas_fiscais_xml'")->fetchAll();
            if (!empty($tabXmlCheck) && !empty($tabNfCheck)) {
                $sqlRetroXml = "INSERT IGNORE INTO `fornecedor_produtos` (`fornecedor_id`, `produto_id`)
                    SELECT DISTINCT f.id, p.id
                    FROM `itens_nota_fiscal_xml` inf
                    INNER JOIN `notas_fiscais_xml` nf ON nf.id = inf.nota_fiscal_id
                    INNER JOIN `fornecedores` f
                        ON (
                            LOWER(TRIM(nf.razao_social_emitente)) = LOWER(TRIM(f.nome_fantasia))
                            OR (f.razao_social IS NOT NULL AND TRIM(f.razao_social) != '' AND LOWER(TRIM(nf.razao_social_emitente)) = LOWER(TRIM(f.razao_social)))
                        )
                       AND f.deleted_at IS NULL
                    INNER JOIN `produtos` p
                        ON p.id = inf.produto_id
                       AND p.deleted_at IS NULL
                    WHERE inf.produto_id IS NOT NULL
                      AND nf.razao_social_emitente IS NOT NULL
                      AND TRIM(nf.razao_social_emitente) != ''";
                $pdo->exec($sqlRetroXml);
            }
        } catch (\Throwable $e) {
            // Não interrompe a criação da tabela caso não haja dados prévios compatíveis
        }
    }

    public function down(\PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `fornecedor_produtos`;");
    }
};
