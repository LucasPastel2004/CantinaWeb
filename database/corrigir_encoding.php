<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Utilitário Oficial de Reparo e Normalização de Encoding UTF-8 (CLI-Only)
 *
 * Execução exclusiva via CLI (SEC-04):
 *   php database/corrigir_encoding.php --confirmar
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

global $argv;
$confirmado = in_array('--confirmar', $argv ?? [], true);

if (!$confirmado) {
    echo "Para executar a correção de encoding, use: php database/corrigir_encoding.php --confirmar\n";
    exit(0);
}

$relatorio = [];
$totalAfetados = 0;

// 1. Correções pontuais seguras apenas para registros com mojibake real
$stmt1 = $pdo->prepare("UPDATE `restricoes_alimentares` SET `nome` = 'Glúten', `descricao` = 'Presente em derivados de trigo, centeio, cevada e aveia contaminada.' WHERE `nome` LIKE 'Gl%ten' AND `nome` != 'Glúten'");
$stmt1->execute();
$afetados1 = $stmt1->rowCount();
$relatorio[] = "restricoes_alimentares: {$afetados1} linhas corrigidas (Glúten)";
$totalAfetados += $afetados1;

$stmt2 = $pdo->prepare("UPDATE `categorias` SET `nome` = 'Lanches & Sanduíches' WHERE `nome` LIKE '%Sandu%ches%' AND `nome` != 'Lanches & Sanduíches'");
$stmt2->execute();
$afetados2 = $stmt2->rowCount();
$relatorio[] = "categorias: {$afetados2} linhas corrigidas (Lanches & Sanduíches)";
$totalAfetados += $afetados2;

// 2. Mapeamento Geral de Mojibake (bytes hexadecimais exatos sem chaves duplicadas)
$substituicoes = [
    '├║' => 'ú', '├¡' => 'í', '├ú' => 'ã', '├®' => 'é', '├ó' => 'â',
    '├¬' => 'ê', '├º' => 'ç', '├│' => 'ó', '├┤' => 'ô', '├á' => 'à',
    '├í' => 'á', '┬║' => 'º', '┬¬' => 'ª', '├ü' => 'Á', '├Ç' => 'À',
    '├â' => 'Ã', '├é' => 'Â', '├ë' => 'É', '├è' => 'Ê', '├ì' => 'Í',
    '├ô' => 'Ó', '├ö' => 'Ô', '├ò' => 'Õ', '├Ü' => 'Ú', '├ç' => 'Ç',
    '├Á' => 'õ',
    'Ãº' => 'ú', 'Ã­' => 'í', 'Ã£' => 'ã', 'Ã©' => 'é', 'Ã¢' => 'â',
    'Ãª' => 'ê', 'Ã§' => 'ç', 'Ã³' => 'ó', 'Ã´' => 'ô', "Ã\xA0" => 'à',
    'Ã¡' => 'á', 'Âº' => 'º', 'Âª' => 'ª',
    "\xC3\x83\xC2\x81" => 'Á',
    'Ã€' => 'À',
    'Ãƒ' => 'Ã', 'Ã‚' => 'Â', 'Ã‰' => 'É', 'ÃŠ' => 'Ê',
    "\xC3\x83\xC2\x8D" => 'Í',
    'Ã“' => 'Ó', 'Ã”' => 'Ô', 'Ã•' => 'Õ', 'Ãš' => 'Ú', 'Ã‡' => 'Ç',
    'Ãµ' => 'õ'
];

$alvos = [
    'restricoes_alimentares' => ['nome', 'descricao'],
    'categorias'             => ['nome'],
    'produtos'               => ['descricao'],
    'turmas'                 => ['serie', 'nome_turma'],
    'alunos'                 => ['nome'],
    'responsaveis'           => ['nome'],
    'colaboradores'          => ['nome', 'cargo'],
    'tickets'                => ['tag_alergenos', 'motivo_estorno'],
    'configuracoes_globais'  => ['razao_social', 'nome_fantasia']
];

foreach ($alvos as $tabela => $colunas) {
    $existe = $pdo->query("SHOW TABLES LIKE '{$tabela}'")->fetchColumn();
    if (!$existe) {
        continue;
    }

    $tabelaAfetados = 0;
    foreach ($colunas as $col) {
        foreach ($substituicoes as $de => $para) {
            $stmt = $pdo->prepare("UPDATE `{$tabela}` SET `{$col}` = REPLACE(`{$col}`, ?, ?) WHERE `{$col}` LIKE ?");
            $stmt->execute([$de, $para, "%{$de}%"]);
            $tabelaAfetados += $stmt->rowCount();
        }
    }
    if ($tabelaAfetados > 0) {
        $relatorio[] = "{$tabela}: {$tabelaAfetados} campos normalizados";
        $totalAfetados += $tabelaAfetados;
    }
}

echo "======================================================\n";
echo "  Cantina Web — Resultado da Correção de Encoding     \n";
echo "======================================================\n";
foreach ($relatorio as $linha) {
    echo " * {$linha}\n";
}
echo "------------------------------------------------------\n";
echo "Sucesso: Total de {$totalAfetados} atualizações aplicadas.\n";
