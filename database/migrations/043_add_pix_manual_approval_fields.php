<?php
/**
 * Migration 043 — Suporte ao Fluxo 100% Manual de Recarga Pix com Comprovante e Aprovação
 *
 * 1. Evolui `cobrancas_pix`:
 *    - Inclui status `'aguardando_aprovacao'` no ENUM `status`;
 *    - Adiciona campos para comprovante privado, observação do pagador,
 *      timestamp de aviso manual, usuário aprovador/rejeitador e motivo da rejeição;
 *    - Cria índice `idx_cobrancas_pix_fila_manual` para a fila de conferência financeira.
 *
 * 2. Evolui `configuracoes_globais`:
 *    - Adiciona parâmetros da conta Pix receptora (chave, titular, cidade, banco e instruções)
 *      editáveis no painel administrativo sem editar código.
 *
 * Cantina Web — Colégio Monteiro Lobato
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

return new class {
    public function up(\PDO $pdo): void
    {
        $temColuna = static function (string $tabela, string $coluna) use ($pdo): bool {
            $stmt = $pdo->prepare(
                "SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND COLUMN_NAME = :col
                 LIMIT 1"
            );
            $stmt->execute(['tabela' => $tabela, 'col' => $coluna]);
            return (bool)$stmt->fetchColumn();
        };

        $temIndice = static function (string $tabela, string $indice) use ($pdo): bool {
            $stmt = $pdo->prepare(
                "SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND INDEX_NAME = :idx
                 LIMIT 1"
            );
            $stmt->execute(['tabela' => $tabela, 'idx' => $indice]);
            return (bool)$stmt->fetchColumn();
        };

        // 1. Alterações em cobrancas_pix
        $pdo->exec(
            "ALTER TABLE `cobrancas_pix`
             MODIFY COLUMN `status` ENUM(
                 'pendente',
                 'aguardando_aprovacao',
                 'pago',
                 'expirado',
                 'cancelado',
                 'rejeitado',
                 'devolvido_med'
             ) NOT NULL DEFAULT 'pendente'"
        );

        $novasColunasCobranca = [
            'comprovante_path'          => "ALTER TABLE `cobrancas_pix` ADD COLUMN `comprovante_path` VARCHAR(255) NULL AFTER `payload_resposta_json`",
            'comprovante_nome_original' => "ALTER TABLE `cobrancas_pix` ADD COLUMN `comprovante_nome_original` VARCHAR(255) NULL AFTER `comprovante_path`",
            'comprovante_mime'          => "ALTER TABLE `cobrancas_pix` ADD COLUMN `comprovante_mime` VARCHAR(100) NULL AFTER `comprovante_nome_original`",
            'observacao_pagador'        => "ALTER TABLE `cobrancas_pix` ADD COLUMN `observacao_pagador` VARCHAR(255) NULL AFTER `comprovante_mime`",
            'informado_pago_em'         => "ALTER TABLE `cobrancas_pix` ADD COLUMN `informado_pago_em` DATETIME NULL AFTER `observacao_pagador`",
            'aprovado_por'              => "ALTER TABLE `cobrancas_pix` ADD COLUMN `aprovado_por` INT UNSIGNED NULL AFTER `informado_pago_em`",
            'analisado_em'              => "ALTER TABLE `cobrancas_pix` ADD COLUMN `analisado_em` DATETIME NULL AFTER `aprovado_por`",
            'motivo_rejeicao'           => "ALTER TABLE `cobrancas_pix` ADD COLUMN `motivo_rejeicao` VARCHAR(255) NULL AFTER `analisado_em`",
        ];

        foreach ($novasColunasCobranca as $col => $sql) {
            if (!$temColuna('cobrancas_pix', $col)) {
                $pdo->exec($sql);
            }
        }

        if (!$temIndice('cobrancas_pix', 'idx_cobrancas_pix_fila_manual')) {
            $pdo->exec("ALTER TABLE `cobrancas_pix` ADD INDEX `idx_cobrancas_pix_fila_manual` (`origem`, `status`, `informado_pago_em`)");
        }

        // 2. Alterações em configuracoes_globais
        $instrucaoPadrao = 'Realize o Pix no aplicativo do seu banco usando o QR Code ou a chave abaixo. Em seguida, clique em "Já fiz o Pix" e anexe o comprovante para agilizar a liberação do saldo pela cantina.';
        $novasColunasConfig = [
            'pix_chave'      => "ALTER TABLE `configuracoes_globais` ADD COLUMN `pix_chave` VARCHAR(140) NULL DEFAULT 'colegioml@hotmail.com'",
            'pix_titular'    => "ALTER TABLE `configuracoes_globais` ADD COLUMN `pix_titular` VARCHAR(100) NULL DEFAULT 'Colégio Monteiro Lobato'",
            'pix_cidade'     => "ALTER TABLE `configuracoes_globais` ADD COLUMN `pix_cidade` VARCHAR(60) NULL DEFAULT 'São Paulo'",
            'pix_banco'      => "ALTER TABLE `configuracoes_globais` ADD COLUMN `pix_banco` VARCHAR(60) NULL DEFAULT 'Nubank'",
            'pix_instrucoes' => "ALTER TABLE `configuracoes_globais` ADD COLUMN `pix_instrucoes` VARCHAR(255) NULL DEFAULT " . $pdo->quote($instrucaoPadrao),
        ];

        foreach ($novasColunasConfig as $col => $sql) {
            if (!$temColuna('configuracoes_globais', $col)) {
                $pdo->exec($sql);
            }
        }
    }

    public function down(\PDO $pdo): void
    {
        $temColuna = static function (string $tabela, string $coluna) use ($pdo): bool {
            $stmt = $pdo->prepare(
                "SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND COLUMN_NAME = :col
                 LIMIT 1"
            );
            $stmt->execute(['tabela' => $tabela, 'col' => $coluna]);
            return (bool)$stmt->fetchColumn();
        };

        $temIndice = static function (string $tabela, string $indice) use ($pdo): bool {
            $stmt = $pdo->prepare(
                "SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND INDEX_NAME = :idx
                 LIMIT 1"
            );
            $stmt->execute(['tabela' => $tabela, 'idx' => $indice]);
            return (bool)$stmt->fetchColumn();
        };

        if ($temIndice('cobrancas_pix', 'idx_cobrancas_pix_fila_manual')) {
            $pdo->exec("ALTER TABLE `cobrancas_pix` DROP INDEX `idx_cobrancas_pix_fila_manual`");
        }

        $pdo->exec("UPDATE `cobrancas_pix` SET `status` = 'pendente' WHERE `status` = 'aguardando_aprovacao'");
        $pdo->exec(
            "ALTER TABLE `cobrancas_pix`
             MODIFY COLUMN `status` ENUM(
                 'pendente',
                 'pago',
                 'expirado',
                 'cancelado',
                 'rejeitado',
                 'devolvido_med'
             ) NOT NULL DEFAULT 'pendente'"
        );

        $dropCobranca = [
            'motivo_rejeicao'           => "ALTER TABLE `cobrancas_pix` DROP COLUMN `motivo_rejeicao`",
            'analisado_em'              => "ALTER TABLE `cobrancas_pix` DROP COLUMN `analisado_em`",
            'aprovado_por'              => "ALTER TABLE `cobrancas_pix` DROP COLUMN `aprovado_por`",
            'informado_pago_em'         => "ALTER TABLE `cobrancas_pix` DROP COLUMN `informado_pago_em`",
            'observacao_pagador'        => "ALTER TABLE `cobrancas_pix` DROP COLUMN `observacao_pagador`",
            'comprovante_mime'          => "ALTER TABLE `cobrancas_pix` DROP COLUMN `comprovante_mime`",
            'comprovante_nome_original' => "ALTER TABLE `cobrancas_pix` DROP COLUMN `comprovante_nome_original`",
            'comprovante_path'          => "ALTER TABLE `cobrancas_pix` DROP COLUMN `comprovante_path`",
        ];
        foreach ($dropCobranca as $col => $sql) {
            if ($temColuna('cobrancas_pix', $col)) {
                $pdo->exec($sql);
            }
        }

        $dropConfig = [
            'pix_instrucoes' => "ALTER TABLE `configuracoes_globais` DROP COLUMN `pix_instrucoes`",
            'pix_banco'      => "ALTER TABLE `configuracoes_globais` DROP COLUMN `pix_banco`",
            'pix_cidade'     => "ALTER TABLE `configuracoes_globais` DROP COLUMN `pix_cidade`",
            'pix_titular'    => "ALTER TABLE `configuracoes_globais` DROP COLUMN `pix_titular`",
            'pix_chave'      => "ALTER TABLE `configuracoes_globais` DROP COLUMN `pix_chave`",
        ];
        foreach ($dropConfig as $col => $sql) {
            if ($temColuna('configuracoes_globais', $col)) {
                $pdo->exec($sql);
            }
        }
    }
};
