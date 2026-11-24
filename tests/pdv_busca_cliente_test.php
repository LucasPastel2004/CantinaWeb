<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Teste de Regressão: Busca e Sugestão de Alunos e Colaboradores no PDV
 */

declare(strict_types=1);

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Controllers\PdvController;
use App\Models\Aluno;
use App\Models\Colaborador;

$totalTestes = 0;
$testesPassados = 0;

function asserir(bool $condicao, string $descricao): void
{
    global $totalTestes, $testesPassados;
    $totalTestes++;
    if ($condicao) {
        $testesPassados++;
        echo "  [PASS] {$descricao}\n";
    } else {
        echo "  [FAIL] {$descricao}\n";
    }
}

/**
 * Calcula a profundidade de chaves JavaScript no início de uma assinatura/declaração,
 * ignorando strings, comentários e expressões template ${...}.
 */
function obterProfundidadeJs(string $js, string $padrao): ?int
{
    if (!preg_match($padrao, $js, $match, PREG_OFFSET_CAPTURE)) {
        return null;
    }
    $alvoOffset = (int)$match[0][1];
    $len = $alvoOffset;

    $depth = 0;
    $inSingle = false;
    $inDouble = false;
    $inLineComment = false;
    $inBlockComment = false;
    $inRegex = false;
    $inRegexClass = false;
    $templateDepth = 0;
    $templateExprBraces = [];
    $prevNonSpace = '';

    for ($i = 0; $i < $len; $i++) {
        $ch = $js[$i];
        $next = ($i + 1 < $len) ? $js[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $prevNonSpace = "\n";
            }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }
        if ($inRegex) {
            if ($ch === '\\') {
                $i++;
            } elseif ($ch === '[') {
                $inRegexClass = true;
            } elseif ($ch === ']' && $inRegexClass) {
                $inRegexClass = false;
            } elseif ($ch === '/' && !$inRegexClass) {
                $inRegex = false;
                $prevNonSpace = ')';
            }
            continue;
        }
        if ($inSingle) {
            if ($ch === '\\') {
                $i++;
            } elseif ($ch === "'") {
                $inSingle = false;
                $prevNonSpace = "'";
            }
            continue;
        }
        if ($inDouble) {
            if ($ch === '\\') {
                $i++;
            } elseif ($ch === '"') {
                $inDouble = false;
                $prevNonSpace = '"';
            }
            continue;
        }

        if ($templateDepth > 0 && empty($templateExprBraces)) {
            if ($ch === '\\') {
                $i++;
            } elseif ($ch === '`') {
                $templateDepth--;
                $prevNonSpace = '`';
            } elseif ($ch === '$' && $next === '{') {
                $templateExprBraces[] = 1;
                $depth++;
                $prevNonSpace = '{';
                $i++;
            }
            continue;
        }

        if ($ch === '/' && $next === '/') {
            $inLineComment = true;
            $i++;
            continue;
        }
        if ($ch === '/' && $next === '*') {
            $inBlockComment = true;
            $i++;
            continue;
        }
        if ($ch === '/' && ($prevNonSpace === '' || str_contains('(,=:[!&|?{};+*-~^%<>\n', $prevNonSpace))) {
            $inRegex = true;
            $inRegexClass = false;
            continue;
        }
        if ($ch === "'") {
            $inSingle = true;
            continue;
        }
        if ($ch === '"') {
            $inDouble = true;
            continue;
        }
        if ($ch === '`') {
            $templateDepth++;
            continue;
        }

        if ($ch === '{') {
            $depth++;
            if (!empty($templateExprBraces)) {
                $templateExprBraces[count($templateExprBraces) - 1]++;
            }
        } elseif ($ch === '}') {
            $depth = max(0, $depth - 1);
            if (!empty($templateExprBraces)) {
                $idx = count($templateExprBraces) - 1;
                $templateExprBraces[$idx]--;
                if ($templateExprBraces[$idx] <= 0) {
                    array_pop($templateExprBraces);
                }
            }
        }

        if (!ctype_space($ch)) {
            $prevNonSpace = $ch;
        }
    }

    return $depth;
}

echo "======================================================================\n";
echo "  TESTE DE REGRESSÃO — BUSCA E SUGESTÃO DE CLIENTES NO PDV\n";
echo "======================================================================\n\n";

$pdvPath = __DIR__ . '/../app/views/operacional/pdv.php';
$pdvHtml = file_get_contents($pdvPath);

// 1. Verificação de escopo global do JavaScript no PDV
echo "[1] Verificação de escopo global das funções de busca em pdv.php...\n";
$posScript = strrpos($pdvHtml, '<script>');
$posEndScript = strrpos($pdvHtml, '</script>');
$jsBruto = ($posScript !== false && $posEndScript !== false && $posEndScript > $posScript)
    ? substr($pdvHtml, $posScript + 8, $posEndScript - ($posScript + 8))
    : '';
$jsLimpo = preg_replace('/<\?php.*?\?>/s', '0', $jsBruto);

asserir($jsLimpo !== '', 'Bloco <script> principal do PDV localizado');

$simbolosTopo = [
    'function escapeHtmlPdv'                 => '/\bfunction\s+escapeHtmlPdv\s*\(/',
    'let _ultimosColabsPdv'                  => '/\blet\s+_ultimosColabsPdv\s*=/',
    'let _ultimosAlunosPdv'                  => '/\blet\s+_ultimosAlunosPdv\s*=/',
    'function selecionarColaboradorPorIndice' => '/\bfunction\s+selecionarColaboradorPorIndice\s*\(/',
    'function selecionarAlunoPorIndice'      => '/\bfunction\s+selecionarAlunoPorIndice\s*\(/',
    'function tratarTeclaBuscaCliente'       => '/\bfunction\s+tratarTeclaBuscaCliente\s*\(/',
    'function buscarColaboradoresLive'       => '/\bfunction\s+buscarColaboradoresLive\s*\(/',
    'function buscarAlunosLive'              => '/\bfunction\s+buscarAlunosLive\s*\(/',
];

foreach ($simbolosTopo as $nome => $padrao) {
    $prof = obterProfundidadeJs($jsLimpo, $padrao);
    asserir($prof === 0, "Símbolo '{$nome}' declarado no escopo global (profundidade = " . ($prof ?? -1) . ")");
}

$posBuscaColab = strpos($jsLimpo, 'function buscarColaboradoresLive');
$posBuscaAluno = strpos($jsLimpo, 'function buscarAlunosLive');
$trechoColab = ($posBuscaColab !== false && $posBuscaAluno !== false && $posBuscaAluno > $posBuscaColab)
    ? substr($jsLimpo, $posBuscaColab, $posBuscaAluno - $posBuscaColab)
    : '';
asserir(
    $trechoColab !== '' && !str_contains($trechoColab, 'function escapeHtmlPdv') && !str_contains($trechoColab, 'selecionarAlunoPorIndice'),
    'buscarColaboradoresLive não encapsula escapeHtmlPdv nem selecionarAlunoPorIndice'
);

// 2. Verificação estrutural HTML e UX da barra de sugestões
echo "\n[2] Verificação de markup, posicionamento e resiliência da busca...\n";
asserir(
    (bool)preg_match('/id="boxClienteAluno"[^>]*position-relative/', $pdvHtml),
    '#boxClienteAluno possui position-relative para ancorar sugestões'
);
asserir(
    (bool)preg_match('/id="boxClienteColaborador"[^>]*position-relative/', $pdvHtml),
    '#boxClienteColaborador possui position-relative para ancorar sugestões'
);
asserir(
    (bool)preg_match('/id="listaSugestoesAluno"[^>]*top:\s*100%[^>]*overflow-y:\s*auto/', $pdvHtml),
    '#listaSugestoesAluno posicionado com top: 100% e overflow-y: auto'
);
asserir(
    (bool)preg_match('/id="listaSugestoesColab"[^>]*top:\s*100%[^>]*overflow-y:\s*auto/', $pdvHtml),
    '#listaSugestoesColab posicionado com top: 100% e overflow-y: auto'
);
asserir(
    (bool)preg_match('/id="buscaAlunoPdv"[^>]*tratarTeclaBuscaCliente\(event,\s*\'aluno\'\)/', $pdvHtml),
    '#buscaAlunoPdv trata teclas Enter e Escape via tratarTeclaBuscaCliente'
);
asserir(
    (bool)preg_match('/id="buscaColabPdv"[^>]*tratarTeclaBuscaCliente\(event,\s*\'colaborador\'\)/', $pdvHtml),
    '#buscaColabPdv trata teclas Enter e Escape via tratarTeclaBuscaCliente'
);
asserir(
    substr_count($jsLimpo, 'if (!res.ok)') >= 2 && substr_count($jsLimpo, '.catch(') >= 2,
    'Buscas live de aluno e colaborador validam status HTTP (!res.ok) e tratam falhas (.catch)'
);
asserir(
    str_contains($jsLimpo, 'aluno.restricoes_nomes || aluno.alergenos_resumo'),
    'selecionarAluno aceita tanto restricoes_nomes quanto alergenos_resumo'
);

// 3. Verificação funcional dos endpoints no PdvController
echo "\n[3] Verificação dos endpoints reais PdvController::buscarAluno e buscarColaborador...\n";
$pdo = \Database::getInstance();
$controller = new PdvController();

$alunoAtivo = $pdo->query("SELECT id, nome, matricula FROM alunos WHERE ativo = 1 AND deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
$termoAluno = 'haniel';
$buscaHaniel = Aluno::listarComTurma(['busca' => 'haniel', 'status' => 'ativo'], 8);
if (empty($buscaHaniel) && $alunoAtivo) {
    $termoAluno = mb_substr(trim((string)$alunoAtivo['nome']), 0, 4);
}

$getOriginal = $_GET;
$_GET = ['busca' => $termoAluno];
ob_start();
$controller->buscarAluno();
$jsonAluno = ob_get_clean();
$respAluno = json_decode((string)$jsonAluno, true);

asserir(is_array($respAluno) && ($respAluno['sucesso'] ?? false) === true, "PdvController::buscarAluno('{$termoAluno}') retorna sucesso = true");
if ($alunoAtivo) {
    asserir(!empty($respAluno['dados']), 'PdvController::buscarAluno retorna lista de alunos para termo existente');
    $primeiro = $respAluno['dados'][0] ?? [];
    asserir(
        isset($primeiro['id'], $primeiro['nome'], $primeiro['matricula'], $primeiro['nome_turma'], $primeiro['saldo_atual'], $primeiro['saldo_atual_formatado'])
        && array_key_exists('alergenos_resumo', $primeiro)
        && array_key_exists('restricoes_nomes', $primeiro),
        'Payload do aluno contém todas as chaves esperadas pela UI (incluindo alergenos_resumo e restricoes_nomes)'
    );
}

$_GET = ['busca' => ''];
ob_start();
$controller->buscarAluno();
$respVazio = json_decode((string)ob_get_clean(), true);
asserir(is_array($respVazio) && ($respVazio['sucesso'] ?? false) === true && $respVazio['dados'] === [], 'PdvController::buscarAluno com busca vazia retorna lista vazia com sucesso');

$colabAtivo = $pdo->query("SELECT id, nome FROM colaboradores WHERE ativo = 1 AND deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
$termoColab = $colabAtivo ? mb_substr(trim((string)$colabAtivo['nome']), 0, 4) : 'prof';
$_GET = ['busca' => $termoColab];
ob_start();
$controller->buscarColaborador();
$respColab = json_decode((string)ob_get_clean(), true);
$_GET = $getOriginal;

asserir(is_array($respColab) && ($respColab['sucesso'] ?? false) === true && is_array($respColab['dados'] ?? null), 'PdvController::buscarColaborador retorna resposta JSON válida');
if ($colabAtivo) {
    asserir(!empty($respColab['dados']), 'PdvController::buscarColaborador retorna registros para colaborador ativo');
}

echo "\n----------------------------------------------------------------------\n";
echo "RESULTADO: {$testesPassados}/{$totalTestes} testes aprovados.\n";
if ($testesPassados === $totalTestes) {
    echo "STATUS: 100% DE SUCESSO!\n";
} else {
    echo "STATUS: ALGUNS TESTES FALHARAM.\n";
    exit(1);
}
echo "----------------------------------------------------------------------\n";
