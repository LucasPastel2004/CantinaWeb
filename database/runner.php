<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Executor Seguro e Idempotente de Migrações do Banco de Dados (CLI-Only)
 *
 * Modos de Execução (exclusivo via terminal/SSH — SEC-04):
 *   php database/runner.php                 # Aplica todas as migrações pendentes
 *   php database/runner.php --status        # Lista o status de cada migração
 *   php database/runner.php --rollback      # Reverte a última migração aplicada
 */

if (!defined('CANTINA_SISTEMA')) {
    define('CANTINA_SISTEMA', true);
}

if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
    }
    die("Acesso negado: o executor de migrações só pode ser executado via CLI/SSH.\n");
}

$configFile = dirname(__DIR__) . '/config/config.php';
if (!file_exists($configFile)) {
    fwrite(STDERR, "Erro: Arquivo de configuração [config/config.php] não encontrado.\n");
    exit(1);
}
$config = require $configFile;

try {
    /** @var \PDO $pdo */
    $pdo = require dirname(__DIR__) . '/config/database.php';
} catch (\Throwable $e) {
    $date = date('Y-m-d H:i:s');
    @file_put_contents(dirname(__DIR__) . '/storage/logs/error.log', "[{$date}] [CRITICAL] [RUNNER_DB] " . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
    fwrite(STDERR, "Erro fatal de conexão com o banco de dados. Consulte storage/logs/error.log.\n");
    exit(1);
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `migrations_controle` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `migration_arquivo` VARCHAR(191) NOT NULL UNIQUE,
        `executado_em` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

global $argv;
$action = 'run';
if (in_array('--status', $argv ?? [], true)) {
    $action = 'status';
} elseif (in_array('--rollback', $argv ?? [], true)) {
    $action = 'rollback';
}

$stmt = $pdo->query("SELECT `migration_arquivo`, `executado_em` FROM `migrations_controle` ORDER BY `id` ASC");
$executedMigrations = [];
while ($row = $stmt->fetch()) {
    $executedMigrations[$row['migration_arquivo']] = $row['executado_em'];
}

$migrationsDir = __DIR__ . '/migrations';
if (!is_dir($migrationsDir)) {
    @mkdir($migrationsDir, 0755, true);
}

$allFiles = scandir($migrationsDir);
$migrationFiles = [];
foreach ($allFiles as $file) {
    if (preg_match('/^\d{3}_.*\.php$/', $file)) {
        $migrationFiles[] = $file;
    }
}
sort($migrationFiles, SORT_STRING);

echo "======================================================\n";
echo "   Cantina Web — Executor de Migrações (Hostnet/Local)\n";
echo "   Ambiente: " . ($config['app']['env'] ?? 'development') . "\n";
echo "   Data/Hora: " . date('Y-m-d H:i:s') . "\n";
echo "======================================================\n\n";

if ($action === 'status') {
    echo "Status das Migrações:\n";
    echo str_repeat('-', 70) . "\n";
    printf("%-45s | %-12s | %s\n", "Arquivo de Migração", "Status", "Executado Em");
    echo str_repeat('-', 70) . "\n";

    foreach ($migrationFiles as $file) {
        if (isset($executedMigrations[$file])) {
            printf("%-45s | [APLICADA]   | %s\n", $file, $executedMigrations[$file]);
        } else {
            printf("%-45s | [PENDENTE]   | -\n", $file);
        }
    }
    echo str_repeat('-', 70) . "\n";
    exit(0);
}

if ($action === 'rollback') {
    if (empty($executedMigrations)) {
        echo "Nenhuma migração encontrada para reverter.\n";
        exit(0);
    }

    end($executedMigrations);
    $lastFile = key($executedMigrations);
    $filePath = $migrationsDir . '/' . $lastFile;

    echo "Revertendo migração: {$lastFile}...\n";

    if (!file_exists($filePath)) {
        fwrite(STDERR, "Erro: Arquivo [{$lastFile}] não encontrado no disco para rollback.\n");
        exit(1);
    }

    try {
        $migration = require $filePath;
        if (is_object($migration) && method_exists($migration, 'down')) {
            $migration->down($pdo);
        }

        $delStmt = $pdo->prepare("DELETE FROM `migrations_controle` WHERE `migration_arquivo` = ?");
        $delStmt->execute([$lastFile]);

        echo "=> Sucesso: Migração [{$lastFile}] revertida com êxito.\n";
    } catch (\Throwable $e) {
        $date = date('Y-m-d H:i:s');
        @file_put_contents(dirname(__DIR__) . '/storage/logs/error.log', "[{$date}] [CRITICAL] [RUNNER_ROLLBACK] [{$lastFile}] " . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
        fwrite(STDERR, "!! ERRO ao reverter [{$lastFile}]. Consulte storage/logs/error.log.\n");
        exit(1);
    }
    exit(0);
}

$pendingCount = 0;
foreach ($migrationFiles as $file) {
    if (!isset($executedMigrations[$file])) {
        $pendingCount++;
    }
}

if ($pendingCount === 0) {
    echo "Tudo atualizado! Nenhuma migração pendente encontrada.\n";
    echo "Total de migrações ativas: " . count($executedMigrations) . "\n";
    exit(0);
}

echo "Encontradas {$pendingCount} migração(ões) pendente(s) para aplicação.\n\n";

foreach ($migrationFiles as $file) {
    if (isset($executedMigrations[$file])) {
        continue;
    }

    $filePath = $migrationsDir . '/' . $file;
    echo ">> Aplicando: {$file}... ";

    try {
        $migration = require $filePath;

        if (is_object($migration) && method_exists($migration, 'up')) {
            $migration->up($pdo);
        } else {
            throw new \RuntimeException("O arquivo de migração não retornou um objeto válido com o método 'up(\$pdo)'.");
        }

        $insStmt = $pdo->prepare("INSERT INTO `migrations_controle` (`migration_arquivo`, `executado_em`) VALUES (?, NOW())");
        $insStmt->execute([$file]);

        echo "[OK]\n";
    } catch (\Throwable $e) {
        echo "[FALHA]\n";
        $date = date('Y-m-d H:i:s');
        @file_put_contents(dirname(__DIR__) . '/storage/logs/error.log', "[{$date}] [CRITICAL] [RUNNER_UP] [{$file}] " . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
        fwrite(STDERR, "\nERRO FATAL na migração [{$file}]. Detalhes gravados em storage/logs/error.log.\n");
        exit(1);
    }
}

echo "\n=> Todas as {$pendingCount} migrações pendentes foram aplicadas com sucesso!\n";
