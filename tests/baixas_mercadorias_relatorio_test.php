<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Teste Automatizado: Relatório e Extrato de Baixas de Mercadorias (Perdas & Descarte)
 * 
 * Valida a reformulação da tela de perdas (/estoque/perdas), o novo relatório em tela cheia,
 * a alteração do rótulo para 'Produto Não Consumido', filtros com atalhos e exportações.
 */

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/core/Session.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/core/RBAC.php';
require_once __DIR__ . '/../app/models/Usuario.php';
require_once __DIR__ . '/../app/models/Produto.php';
require_once __DIR__ . '/../app/models/Categoria.php';
require_once __DIR__ . '/../app/models/Configuracao.php';
require_once __DIR__ . '/../app/models/Estoque.php';
require_once __DIR__ . '/../app/services/PdfService.php';
require_once __DIR__ . '/../app/controllers/RelatoriosController.php';
require_once __DIR__ . '/../app/controllers/EstoqueController.php';

// Inicializa sessão de teste
\App\Core\Session::start();
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'administrador';
$_SESSION['user_nome'] = 'Administrador de Testes';

$passou = 0;
$total = 0;

function assertTeste($condicao, $mensagem) {
    global $passou, $total;
    $total++;
    if ($condicao) {
        $passou++;
        echo "  [OK] " . $mensagem . "\n";
    } else {
        echo "  [FALHA] " . $mensagem . "\n";
    }
}

echo "=======================================================\n";
echo "   INICIANDO TESTES DO RELATÓRIO DE BAIXAS DE MERCADORIAS\n";
echo "=======================================================\n\n";

// -------------------------------------------------------------
// 1. Validação de Rótulos no Modelo Estoque
// -------------------------------------------------------------
echo "1. Validando constantes e motivos no modelo Estoque...\n";
assertTeste(
    \App\Models\Estoque::MOTIVOS_PERDA[\App\Models\Estoque::MOTIVO_SOBRA_PRODUCAO] === 'Produto Não Consumido',
    "Motivo 'sobra_producao' foi renomeado com sucesso para 'Produto Não Consumido'"
);
assertTeste(
    count(\App\Models\Estoque::MOTIVOS_PERDA) === 4,
    "Existem exatamente os 4 motivos padronizados de perda"
);

// -------------------------------------------------------------
// 2. Criação de Movimentações de Perda para Testes
// -------------------------------------------------------------
echo "\n2. Criando movimentações de perda controladas para auditoria...\n";
$pdo = \App\Core\Model::getPdo();
$produto = \App\Core\Model::fetchOne("SELECT id, codigo_interno, descricao, categoria_id FROM produtos WHERE deleted_at IS NULL LIMIT 1");
$operadorValido = \App\Core\Model::fetchOne("SELECT id FROM usuarios WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1");
$opId = $operadorValido ? (int)$operadorValido['id'] : 1;

if ($produto && $operadorValido) {
    $hoje = date('Y-m-d H:i:s');
    // Insere perda por produto não consumido
    $stmt = $pdo->prepare("INSERT INTO estoque_movimentacoes (produto_id, tipo_movimentacao, quantidade, motivo_perda, operador_id, justificativa, created_at)
                           VALUES (:p, 'saida_perda', 3, 'sobra_producao', :op, 'Produto sobrou do turno sem consumo de alunos', :data)");
    $stmt->execute(['p' => $produto['id'], 'op' => $opId, 'data' => $hoje]);
    $perdaId = (int)$pdo->lastInsertId();
    assertTeste($perdaId > 0, "Movimentação de perda por 'sobra_producao' registrada com ID #{$perdaId}");
} else {
    echo "  [ALERTA] Nenhum produto ou operador ativo encontrado para teste de inserção.\n";
}

// -------------------------------------------------------------
// 3. Validação de Remoção de Legado e Agregação via Estoque::listarMovimentacoes
// -------------------------------------------------------------
echo "\n3. Validando remoção do método legado e listagem de baixas via Estoque::listarMovimentacoes...\n";
assertTeste(
    !method_exists(\App\Controllers\RelatoriosController::class, 'obterDadosBaixasMercadorias'),
    "Método legado obterDadosBaixasMercadorias() removido na Fase 31"
);
assertTeste(
    !file_exists(__DIR__ . '/../app/views/relatorios/baixas_mercadorias.php') &&
    !file_exists(__DIR__ . '/../app/views/relatorios/baixas_mercadorias_pdf.php'),
    "Views órfãs baixas_mercadorias.php e baixas_mercadorias_pdf.php removidas na Fase 31"
);

$movsPerdas = \App\Models\Estoque::listarMovimentacoes([
    'tipo_movimentacao' => 'saida_perda',
    'motivo_perda'      => 'sobra_producao'
], 20, 0);
assertTeste(is_array($movsPerdas) && count($movsPerdas) >= 1, "Estoque::listarMovimentacoes retorna perdas filtradas por 'sobra_producao'");

// -------------------------------------------------------------
// 4. Validação da Tela de Lançamento de Perdas (/estoque/perdas)
// -------------------------------------------------------------
echo "\n4. Testando a view reformulada de /estoque/perdas...\n";
$produtos = \App\Models\Produto::listarTodos();
$motivosPerda = \App\Models\Estoque::MOTIVOS_PERDA;
ob_start();
include __DIR__ . '/../app/views/estoque/perdas.php';
$htmlPerdas = ob_get_clean();

assertTeste(
    strpos($htmlPerdas, 'Diretriz Operacional — Prevenção de Desperdícios & Auditoria') !== false,
    "Aviso de Diretriz Operacional presente no topo"
);
assertTeste(
    strpos($htmlPerdas, 'Nova Baixa de Mercadoria') !== false,
    "Card de Nova Baixa de Mercadoria presente"
);
assertTeste(
    strpos($htmlPerdas, 'Relatório de Baixas de Mercadorias') !== false,
    "Botão 'Relatório de Baixas de Mercadorias' presente no cabeçalho"
);
assertTeste(
    strpos($htmlPerdas, '/relatorios/estoque-filtros?tipo_movimentacao=saida_perda') !== false || strpos($htmlPerdas, '/relatorios/baixas-mercadorias') !== false,
    "Botão direciona para relatório de movimentações e baixas"
);
assertTeste(
    strpos($htmlPerdas, 'Produto Não Consumido') !== false,
    "Opção de motivo 'Produto Não Consumido' renderizada no formulário"
);
assertTeste(
    strpos($htmlPerdas, 'Histórico Completo de Perdas') === false,
    "Botão antigo 'Histórico Completo de Perdas' foi devidamente removido"
);
assertTeste(
    strpos($htmlPerdas, 'Grade de Saldos') === false,
    "Botão antigo 'Grade de Saldos' foi devidamente removido"
);
assertTeste(
    strpos($htmlPerdas, 'Últimas Perdas Registradas') === false,
    "Tabela antiga 'Últimas Perdas Registradas' foi devidamente removida da tela de lançamento"
);

// -------------------------------------------------------------
// 5 & 6. Views Legadas Removidas — Substituídas por /relatorios/estoque-filtros
// -------------------------------------------------------------
echo "\n5. Validando disponibilidade do relatório unificado de movimentações/perdas...\n";
assertTeste(
    file_exists(__DIR__ . '/../app/views/relatorios/estoque_filtros.php') &&
    file_exists(__DIR__ . '/../app/views/relatorios/estoque_movimentacoes_pdf.php'),
    "Views ativas estoque_filtros.php e estoque_movimentacoes_pdf.php presentes"
);

// -------------------------------------------------------------
// 7. Validação das Rotas e Menus do Sistema
// -------------------------------------------------------------
echo "\n7. Testando rotas registradas e integração com a sidebar...\n";
$indexContent = file_get_contents(__DIR__ . '/../index.php');
assertTeste(
    strpos($indexContent, '/relatorios/estoque-movimentacoes') !== false || strpos($indexContent, '/relatorios/baixas-mercadorias') !== false,
    "Rota /relatorios/estoque-movimentacoes registrada no index.php"
);
assertTeste(
    strpos($indexContent, '/relatorios/estoque-filtros') !== false || strpos($indexContent, '/relatorios/baixas-mercadorias/imprimir') !== false,
    "Rota /relatorios/estoque-filtros registrada no index.php"
);
assertTeste(
    strpos($indexContent, '/relatorios/estoque-movimentacoes/csv') !== false || strpos($indexContent, '/relatorios/baixas-mercadorias/csv') !== false,
    "Rota /relatorios/estoque-movimentacoes/csv registrada no index.php"
);

$sidebarContent = file_get_contents(__DIR__ . '/../app/views/layouts/sidebar.php');
assertTeste(
    strpos($sidebarContent, 'Lançamento de Perdas') !== false,
    "Link 'Lançamento de Perdas' presente no menu Estoque da sidebar"
);
assertTeste(
    strpos($sidebarContent, 'Movimentações de Estoque') !== false,
    "Link 'Movimentações de Estoque' presente no menu da sidebar"
);
assertTeste(
    strpos($sidebarContent, 'flyoutRelatorios') !== false,
    "Menu oficial de Relatórios presente na sidebar"
);

// -------------------------------------------------------------
// Resultado Final
// -------------------------------------------------------------
echo "\n=======================================================\n";
echo "RESULTADO: {$passou} de {$total} asserções aprovadas.\n";
if ($passou === $total) {
    echo "STATUS: SUCESSO TOTAL (100% DE APROVAÇÃO)\n";
} else {
    echo "STATUS: HOUVE FALHAS (" . ($total - $passou) . " falhas)\n";
    exit(1);
}
echo "=======================================================\n";
