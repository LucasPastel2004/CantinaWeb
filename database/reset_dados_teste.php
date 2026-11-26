<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Utilitário Seguro de Limpeza e Zeramento de Dados de Teste Pré-Lançamento (CLI-Only)
 *
 * Modos de Execução (exclusivo via terminal/SSH — SEC-04):
 *   php database/reset_dados_teste.php --modo=transacional --confirmar
 *   php database/reset_dados_teste.php --modo=total --confirmar
 */

if (!defined('CANTINA_SISTEMA')) {
    define('CANTINA_SISTEMA', true);
}

if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
    }
    die("Acesso negado: utilitário restrito exclusivamente à execução via CLI.\n");
}

$configFile = dirname(__DIR__) . '/config/config.php';
if (!file_exists($configFile)) {
    fwrite(STDERR, "Erro fatal: Arquivo de configuração [config/config.php] não encontrado.\n");
    exit(1);
}
$config = require $configFile;

// Trava de proteção caso o sistema já tenha sido marcado como inaugurado
if (($config['app']['sistema_inaugurado'] ?? false) === true) {
    fwrite(STDERR, "Acesso Bloqueado: o sistema já está oficialmente inaugurado (sistema_inaugurado = true).\n");
    exit(1);
}

try {
    /** @var \PDO $pdo */
    $pdo = require dirname(__DIR__) . '/config/database.php';
} catch (\Throwable $e) {
    fwrite(STDERR, "Erro de conexão com o banco de dados: " . $e->getMessage() . "\n");
    exit(1);
}

$modo = 'transacional';
$confirmado = false;

global $argv;
foreach ($argv ?? [] as $arg) {
    if ($arg === '--confirmar') {
        $confirmado = true;
    } elseif (str_starts_with($arg, '--modo=')) {
        $modo = substr($arg, 7);
    }
}

if (!in_array($modo, ['transacional', 'total'], true)) {
    $modo = 'transacional';
}

if (!$confirmado) {
    echo "====================================================================\n";
    echo "   ALERTA DE SEGURANÇA: LIMPEZA DE DADOS DE TESTE — CANTINA WEB    \n";
    echo "====================================================================\n";
    echo "Modo selecionado: [{$modo}]\n\n";
    echo "ATENÇÃO: Esta operação removerá os registros de movimentação de teste.\n";
    echo "Para executar de fato, forneça o argumento: --confirmar\n";
    echo "Exemplo: php database/reset_dados_teste.php --modo={$modo} --confirmar\n";
    echo "====================================================================\n";
    exit(0);
}

$relatorio = [];
$totalExcluidos = 0;

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    $tabelasTransacionais = [
        'itens_venda_balcao',
        'vendas_balcao',
        'itens_pedido',
        'tickets',
        'pedidos',
        'transacoes_carteira',
        'sessoes_caixa',
        'itens_nota_fiscal_xml',
        'notas_fiscais_xml',
        'estoque_movimentacoes',
        'despesas_operacionais',
        'logs_auditoria',
        'logs_erros',
        'logs_seguranca'
    ];

    foreach ($tabelasTransacionais as $tabela) {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$tabela}`")->fetchColumn();
        $pdo->exec("TRUNCATE TABLE `{$tabela}`;");
        $relatorio[$tabela] = $count;
        $totalExcluidos += $count;
    }

    $pdo->exec("UPDATE `responsaveis` SET `saldo_atual` = 0.00;");
    $pdo->exec("UPDATE `produtos` SET `estoque_atual` = 0, `estoque_reservado` = 0;");

    if ($modo === 'total') {
        $tabelasCadastrais = [
            'aluno_restricoes',
            'alunos',
            'responsaveis',
            'colaboradores'
        ];

        foreach ($tabelasCadastrais as $tabela) {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$tabela}`")->fetchColumn();
            $pdo->exec("TRUNCATE TABLE `{$tabela}`;");
            $relatorio[$tabela] = $count;
            $totalExcluidos += $count;
        }
    }
} catch (\Throwable $e) {
    fwrite(STDERR, "Falha crítica ao executar limpeza: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    } catch (\Throwable $t) {
        // Ignora caso a conexão já esteja fechada
    }
}

$dataHora = date('d/m/Y H:i:s');
echo "====================================================================\n";
echo "   LIMPEZA DE DADOS CONCLUÍDA COM SUCESSO! — CANTINA WEB           \n";
echo "   Data/Hora: {$dataHora} | Modo: " . strtoupper($modo) . "\n";
echo "====================================================================\n";
foreach ($relatorio as $tabela => $qtd) {
    echo sprintf(" - %-26s : %5d registros removidos\n", $tabela, $qtd);
}
echo "--------------------------------------------------------------------\n";
echo " Total de registros de teste eliminados: {$totalExcluidos}\n";
echo " Saldos das carteiras dos responsáveis redefinidos para: R$ 0,00\n";
echo " Estoque atual e reservado dos produtos redefinidos para: 0\n";
echo " Usuários da equipe, cardápio e parâmetros mantidos 100% preservados.\n";
echo "====================================================================\n";
