<?php
/**
 * Seeder Idempotente: Despesas Operacionais e Calibração de Custos para DRE Gerencial
 * 
 * Cantina Web — Colégio Monteiro Lobato
 * Fase 24 — Módulo Financeiro de Despesas, DRE Gerencial Completo e Painel de Gráficos Interativos
 */

define('CANTINA_SISTEMA', true);

if (php_sapi_name() !== 'cli') {
    $configSecFile = __DIR__ . '/../config/config.php';
    $configSec = file_exists($configSecFile) ? require $configSecFile : [];
    $tokenEnviado = (string)($_POST['token'] ?? $_GET['token'] ?? '');
    $tokenConfig = (string)($configSec['security']['migration_token'] ?? '');
    if (empty($tokenConfig) || empty($tokenEnviado) || !hash_equals($tokenConfig, $tokenEnviado)) {
        http_response_code(403);
        die('Acesso negado: token de segurança inválido ou ausente.');
    }
    if (($configSec['app']['sistema_inaugurado'] ?? false) === true) {
        http_response_code(403);
        die('Acesso bloqueado: o sistema já se encontra oficialmente inaugurado.');
    }
}
require_once __DIR__ . '/../config/database.php';
$pdo = Database::getInstance();

echo "========================================================\n";
echo "   Cantina Web — Seeder de Despesas Operacionais & DRE\n";
echo "========================================================\n\n";

// 1. Obtém o usuário administrador para autoria
$stmtAdmin = $pdo->query("SELECT id FROM usuarios WHERE perfil = 'administrador' AND deleted_at IS NULL LIMIT 1");
$adminId = $stmtAdmin->fetchColumn() ?: 1;

// 2. Calibra o preco_custo dos produtos se estiver zerado (35% a 45% do preco_venda)
$pdo->exec("
    UPDATE `produtos` 
    SET `preco_custo` = ROUND(`preco_venda` * 0.42, 2) 
    WHERE `preco_custo` IS NULL OR `preco_custo` = 0.00;
");
echo "✓ Preços de custo dos produtos calibrados para apuração de CMV real.\n";

// 3. Verifica se já existem despesas cadastradas
$totalDespesas = (int)$pdo->query("SELECT COUNT(*) FROM `despesas_operacionais` WHERE `deleted_at` IS NULL")->fetchColumn();

if ($totalDespesas > 0) {
    echo "✓ Despesas operacionais já existentes no banco ({$totalDespesas} lançamentos). Nenhuma duplicata gerada.\n";
} else {
    // 4. Cria despesas operacionais representativas para 2026 (Janeiro a Outubro)
    $meses = [
        '2026-01', '2026-02', '2026-03', '2026-04', '2026-05',
        '2026-06', '2026-07', '2026-08', '2026-09', '2026-10'
    ];

    $templateDespesas = [
        // Pagamento Fornecedores
        [
            'categoria'    => 'pagamento_fornecedores',
            'subcategoria' => 'Salgados e Padaria',
            'descricao'    => 'Fornecimento semanal de salgados assados e pães de queijo',
            'valor'        => 980.00,
            'dia_venc'     => 15,
            'forma_pgto'   => 'Pix',
            'doc'          => 'REC-FORN-',
        ],
        [
            'categoria'    => 'pagamento_fornecedores',
            'subcategoria' => 'Folha / Equipe Fornecimento',
            'descricao'    => 'Folha de Pagamento e Apoio Operacional de Fornecimento',
            'valor'        => 1200.00,
            'dia_venc'     => 5,
            'forma_pgto'   => 'Transferência',
            'doc'          => 'FOLHA-PGTO-',
        ],

        // Repasse Escola
        [
            'categoria'    => 'repasse_escola',
            'subcategoria' => 'Repasse Mensal',
            'descricao'    => 'Repasse contratual mensal à escola (espaço e utilidades)',
            'valor'        => 1500.00,
            'dia_venc'     => 10,
            'forma_pgto'   => 'Transferência',
            'doc'          => 'REP-ESCOLA-',
        ],

        // Embalagens
        [
            'categoria'    => 'embalagens',
            'subcategoria' => 'Embalagens e Descartáveis',
            'descricao'    => 'Guardanapos, copos biodegradáveis e sacos térmicos',
            'valor'        => 210.00,
            'dia_venc'     => 12,
            'forma_pgto'   => 'Pix',
            'doc'          => 'NF-EMBALAGEM-',
        ],

        // Compra Mercado
        [
            'categoria'    => 'compra_mercado',
            'subcategoria' => 'Insumos de Mercado',
            'descricao'    => 'Compra de insumos frescos, frios e hortifrúti em mercado',
            'valor'        => 640.00,
            'dia_venc'     => 20,
            'forma_pgto'   => 'Pix',
            'doc'          => 'NF-MERCADO-',
        ],

        // Bebidas
        [
            'categoria'    => 'bebidas',
            'subcategoria' => 'Sucos e Águas',
            'descricao'    => 'Reposição de sucos naturais, achocolatados e águas minerais',
            'valor'        => 520.00,
            'dia_venc'     => 18,
            'forma_pgto'   => 'Boleto',
            'doc'          => 'NF-BEBIDAS-',
            'apenas_pares' => true,
        ],
    ];

    $sqlInsert = "INSERT INTO `despesas_operacionais` (
        `categoria`, `subcategoria`, `descricao`, `valor`, `competencia_mes_ano`,
        `data_vencimento`, `data_pagamento`, `status`, `forma_pagamento`,
        `documento_referencia`, `observacoes`, `created_by`
    ) VALUES (
        :categoria, :subcategoria, :descricao, :valor, :competencia,
        :data_vencimento, :data_pagamento, :status, :forma_pagamento,
        :documento_referencia, :observacoes, :created_by
    )";
    $stmt = $pdo->prepare($sqlInsert);

    $totalInseridas = 0;
    foreach ($meses as $comp) {
        $mesNum = (int)substr($comp, 5, 2);
        $anoNum = (int)substr($comp, 0, 4);

        foreach ($templateDespesas as $item) {
            if (!empty($item['apenas_pares']) && ($mesNum % 2 !== 0)) {
                continue; // pula meses ímpares para despesas bimestrais
            }

            $diaVenc = min((int)$item['dia_venc'], 28);
            $dtVenc = sprintf('%04d-%02d-%02d', $anoNum, $mesNum, $diaVenc);

            // Se for mês passado ou atual antes do dia de vencimento, define pago
            $hoje = date('Y-m-d');
            $status = ($dtVenc <= $hoje) ? 'pago' : 'pendente';
            $dtPgto = ($status === 'pago') ? $dtVenc : null;

            // Pequena variação para não ficar estático artificial
            $fator = 1.0 + (sin($mesNum + $diaVenc) * 0.05);
            $valorFinal = round($item['valor'] * $fator, 2);

            $stmt->execute([
                ':categoria'            => $item['categoria'],
                ':subcategoria'         => $item['subcategoria'],
                ':descricao'            => $item['descricao'],
                ':valor'                => $valorFinal,
                ':competencia'          => $comp,
                ':data_vencimento'      => $dtVenc,
                ':data_pagamento'       => $dtPgto,
                ':status'               => $status,
                ':forma_pagamento'      => $item['forma_pgto'],
                ':documento_referencia' => $item['doc'] . substr($comp, 0, 4) . $mesNum,
                ':observacoes'          => 'Lançamento automático de rotina operacional da cantina.',
                ':created_by'           => $adminId,
            ]);
            $totalInseridas++;
        }
    }

    echo "✓ {$totalInseridas} despesas operacionais inseridas com sucesso para o ano de 2026!\n";
}

echo "\n=> Seeder executado com sucesso absoluto.\n";
