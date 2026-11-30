<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Model: Dre (Demonstração do Resultado do Exercício)
 * 
 * Motor contábil e analítico para apuração de Receitas (Online e Balcão), Deduções (Estornos),
 * Custo das Mercadorias Vendidas (CMV), Lucro Bruto, Despesas Operacionais por Categoria
 * e Resultado Líquido do Exercício com comparativo mês a mês.
 * 
 * Fase 24 — Módulo Financeiro de Despesas, DRE Gerencial Completo e Painel de Gráficos Interativos
 * Conforme docs/alterações sistema guideline/Estrutura de uma DRE.pdf e Planilha_DRE_Modelo_Aethos_Sistemas.pdf
 */

namespace App\Models;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

use App\Core\Model;

class Dre extends Model
{
    /**
     * Nomes oficiais dos meses em português.
     */
    public const MESES_PT = [
        1 => 'Janeiro',
        2 => 'Fevereiro',
        3 => 'Março',
        4 => 'Abril',
        5 => 'Maio',
        6 => 'Junho',
        7 => 'Julho',
        8 => 'Agosto',
        9 => 'Setembro',
        10 => 'Outubro',
        11 => 'Novembro',
        12 => 'Dezembro',
    ];

    public const MESES_ABREV = [
        1 => 'Jan',
        2 => 'Fev',
        3 => 'Mar',
        4 => 'Abr',
        5 => 'Mai',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Ago',
        9 => 'Set',
        10 => 'Out',
        11 => 'Nov',
        12 => 'Dez',
    ];

    /**
     * Calcula o DRE consolidado de uma competência mensal específica (YYYY-MM).
     * Opera por padrão no Modelo Contábil Unificado (Duplo Estágio com Ponte de Conciliação de Carteira:
     * Apuração de Vendas/Consumo + Conciliação de Recargas/Custódia + Resultado Financeiro em Conta sem duplicidade).
     * Mantém suporte retrocompatível aos parâmetros 'competencia' e 'caixa'.
     */
    public function calcularCompetencia(string $competencia, string $regime = 'unificado'): array
    {
        $pdo = self::getConnection();

        // 1. Data inicial e final do mês
        $partes = explode('-', $competencia);
        $ano = (int)($partes[0] ?? date('Y'));
        $mes = (int)($partes[1] ?? date('m'));
        $dataInicio = sprintf('%04d-%02d-01', $ano, $mes);
        $dataFim    = date('Y-m-t', strtotime($dataInicio));

        // 2. Receita Efetiva Líquida de Vendas Online (Pedidos) — 100% via Saldo da Carteira
        $sqlOnline = "SELECT 
                        COALESCE(SUM(p.valor_total), 0.00) as total,
                        COUNT(p.id) as qtd_pedidos
                      FROM `pedidos` p
                      WHERE p.data_consumo BETWEEN :dt_inicio AND :dt_fim
                        AND p.status NOT IN ('cancelado', 'estornado')";
        $stmtOnline = $pdo->prepare($sqlOnline);
        $stmtOnline->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $resOnline = $stmtOnline->fetch(\PDO::FETCH_ASSOC);
        $vendasOnlineLiquida = (float)($resOnline['total'] ?? 0.00);

        // 3. Receita Efetiva Líquida de Vendas Presenciais (Balcão)
        $sqlBalcao = "SELECT 
                        COALESCE(SUM(vb.valor_total), 0.00) as total,
                        COUNT(vb.id) as qtd_vendas
                      FROM `vendas_balcao` vb
                      WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                        AND (vb.status != 'estornada' OR vb.status IS NULL)
                        AND vb.estornado_em IS NULL";
        $stmtBalcao = $pdo->prepare($sqlBalcao);
        $stmtBalcao->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $resBalcao = $stmtBalcao->fetch(\PDO::FETCH_ASSOC);
        $vendasBalcaoLiquida = (float)($resBalcao['total'] ?? 0.00);

        // Vendas Balcão em Saldo (Consumo de Carteira no PDV)
        $sqlBalcaoSaldo = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                           FROM `vendas_balcao` vb
                           WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                             AND vb.forma_pagamento = 'saldo'
                             AND (vb.status != 'estornada' OR vb.status IS NULL)
                             AND vb.estornado_em IS NULL";
        $stmtBS = $pdo->prepare($sqlBalcaoSaldo);
        $stmtBS->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $consumoSaldoBalcao = (float)$stmtBS->fetchColumn();
        $consumoSaldoOnline = $vendasOnlineLiquida;
        $consumoSaldoTotal  = round($consumoSaldoOnline + $consumoSaldoBalcao, 2);

        // Vendas Diretas no Balcão (Dinheiro e Pix — Entrada Direta sem passar por Recarga)
        $sqlBalcaoDinheiro = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                              FROM `vendas_balcao` vb
                              WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                                AND vb.forma_pagamento = 'dinheiro'
                                AND (vb.status != 'estornada' OR vb.status IS NULL)
                                AND vb.estornado_em IS NULL";
        $stmtBD = $pdo->prepare($sqlBalcaoDinheiro);
        $stmtBD->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $vendasBalcaoDinheiro = (float)$stmtBD->fetchColumn();

        $sqlBalcaoPix = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                         FROM `vendas_balcao` vb
                         WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                           AND vb.forma_pagamento IN ('pix', 'pix_balcao')
                           AND (vb.status != 'estornada' OR vb.status IS NULL)
                           AND vb.estornado_em IS NULL";
        $stmtBP = $pdo->prepare($sqlBalcaoPix);
        $stmtBP->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $vendasBalcaoPix = (float)$stmtBP->fetchColumn();

        $vendasDiretasBalcao = round($vendasBalcaoDinheiro + $vendasBalcaoPix, 2);

        // Recargas da Carteira no Mês (Cash-In Real Depositado na Conta/Caixa)
        $sqlRecargasPix = "SELECT COALESCE(SUM(tc.valor), 0.00)
                           FROM `transacoes_carteira` tc
                           WHERE tc.tipo_transacao = 'recarga_pix'
                             AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtRP = $pdo->prepare($sqlRecargasPix);
        $stmtRP->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $recargasPix = (float)$stmtRP->fetchColumn();

        // Segregação de Recargas Pix: Online (Portal da Família) vs Presencial (Balcão/PDV)
        $sqlRecargasPixPdv = "SELECT COALESCE(SUM(tc.valor), 0.00)
                              FROM `transacoes_carteira` tc
                              WHERE tc.tipo_transacao = 'recarga_pix'
                                AND (tc.operador_id IS NOT NULL OR tc.descricao LIKE '%Balcão%' OR tc.descricao LIKE '%PDV%')
                                AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtRPPdv = $pdo->prepare($sqlRecargasPixPdv);
        $stmtRPPdv->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $recargasPixPdv = (float)$stmtRPPdv->fetchColumn();
        $recargasPixOnline = max(0.00, round($recargasPix - $recargasPixPdv, 2));

        $sqlRecargasDinheiro = "SELECT COALESCE(SUM(tc.valor), 0.00)
                                FROM `transacoes_carteira` tc
                                WHERE tc.tipo_transacao = 'recarga_dinheiro'
                                  AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtRD = $pdo->prepare($sqlRecargasDinheiro);
        $stmtRD->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $recargasDinheiro = (float)$stmtRD->fetchColumn();

        $recargasBalcao = round($recargasPixPdv + $recargasDinheiro, 2);
        $totalRecargas  = round($recargasPix + $recargasDinheiro, 2);

        // 4. Deduções e Abatimentos (Estornos de Vendas + Contestações MED)
        // 4.1 Estornos de Balcão
        $sqlEstornoBalcao = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                             FROM `vendas_balcao` vb
                             WHERE (vb.status = 'estornada' OR vb.estornado_em IS NOT NULL)
                               AND DATE(COALESCE(vb.estornado_em, vb.created_at)) BETWEEN :dt_inicio AND :dt_fim";
        $stmtEstornoB = $pdo->prepare($sqlEstornoBalcao);
        $stmtEstornoB->execute([
            ':dt_inicio' => $dataInicio,
            ':dt_fim'    => $dataFim,
        ]);
        $estornosBalcao = (float)$stmtEstornoB->fetchColumn();

        // 4.2 Estornos de Pedidos Online
        $sqlEstornoOnline = "SELECT COALESCE(SUM(p.valor_total), 0.00)
                             FROM `pedidos` p
                             WHERE p.data_consumo BETWEEN :dt_inicio AND :dt_fim
                               AND (p.status = 'estornado' OR p.estornado_em IS NOT NULL)";
        $stmtEstornoO = $pdo->prepare($sqlEstornoOnline);
        $stmtEstornoO->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $estornosOnline = (float)$stmtEstornoO->fetchColumn();

        // 4.3 Contestações / Estornos Pix MED
        $sqlEstornoMed = "SELECT COALESCE(SUM(tc.valor), 0.00)
                          FROM `transacoes_carteira` tc
                          WHERE tc.tipo_transacao IN ('debito_contestacao_med', 'estorno_med')
                            AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtEstornoMed = $pdo->prepare($sqlEstornoMed);
        $stmtEstornoMed->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $estornosMed = (float)$stmtEstornoMed->fetchColumn();

        // Receita Bruta de Vendas compõe vendas efetivas + estornos para que as deduções sejam abatidas uma única vez
        $vendasOnlineBruta  = round($vendasOnlineLiquida + $estornosOnline, 2);
        $vendasBalcaoBruta  = round($vendasBalcaoLiquida + $estornosBalcao, 2);
        $receitaVendasBruta = round($vendasOnlineBruta + $vendasBalcaoBruta, 2);
        $deducoesVendas     = round($estornosBalcao + $estornosOnline, 2);
        $receitaVendasLiq   = round($receitaVendasBruta - $deducoesVendas, 2);

        // Arrecadação Real na Conta (Cash-In Bruto e Líquido após Contestações MED)
        $arrecadacaoBruta   = round($totalRecargas + $vendasDiretasBalcao, 2);
        $arrecadacaoLiquida = round($arrecadacaoBruta - $estornosMed, 2);

        if ($regime === 'caixa') {
            $receitaOnline  = $recargasPix;
            $receitaBalcao  = round($recargasDinheiro + $vendasDiretasBalcao, 2);
            $receitaBruta   = $arrecadacaoBruta;
            $totalDeducoes  = $estornosMed;
            $receitaLiquida = $arrecadacaoLiquida;
        } else {
            // No DRE Unificado (e Competência): A linha de topo do Bloco 1 é a Receita Bruta de Vendas (incluindo estornos abatidos uma única vez abaixo)
            $receitaOnline  = $vendasOnlineBruta;
            $receitaBalcao  = $vendasBalcaoBruta;
            $receitaBruta   = $receitaVendasBruta;
            $totalDeducoes  = $deducoesVendas;
            $receitaLiquida = $receitaVendasLiq;
        }

        // 6. Pagamento de Fornecedores (Recibos Emitidos em fornecedor_recibos) — Substitui o CMV teórico (Zero Duplicidade)
        $despesasFornecedores = $this->calcularRecibosFornecedoresPeriodo($dataInicio, $dataFim);
        $cmv = $despesasFornecedores;

        // 7. Lucro Bruto Operacional (Receita Líquida - Pagamento de Fornecedores)
        $lucroBruto = round($receitaLiquida - $cmv, 2);
        $margemBrutaPercent = $receitaLiquida > 0 ? ($lucroBruto / $receitaLiquida) * 100 : 0.0;

        // 8. Despesas Operacionais por Categoria (Bloco separado de Pagamento de Fornecedores)
        $sqlDespesas = "SELECT 
                            d.categoria,
                            COALESCE(SUM(d.valor), 0.00) as total
                        FROM `despesas_operacionais` d
                        WHERE d.competencia_mes_ano = :comp
                          AND d.status != 'cancelado'
                          AND d.deleted_at IS NULL
                          AND d.fornecedor_recibo_id IS NULL
                        GROUP BY d.categoria";
        $stmtDesp = $pdo->prepare($sqlDespesas);
        $stmtDesp->execute([':comp' => $competencia]);
        $despPorCat = $stmtDesp->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [];

        // Evita dupla contagem: quando existem recibos em fornecedor_recibos no mês, eles já representam o bloco de fornecedores no CMV
        $despesasPagFornecedores = $despesasFornecedores > 0.00
            ? 0.00
            : (float)($despPorCat[DespesaOperacional::CATEGORIA_PAGAMENTO_FORNECEDORES] ?? 0.00);
        $despesasRepasseEscola   = (float)($despPorCat[DespesaOperacional::CATEGORIA_REPASSE_ESCOLA] ?? 0.00);
        $despesasEmbalagens      = (float)($despPorCat[DespesaOperacional::CATEGORIA_EMBALAGENS] ?? 0.00);
        $despesasCompraMercado   = (float)($despPorCat[DespesaOperacional::CATEGORIA_COMPRA_MERCADO] ?? 0.00);
        $despesasBebidas         = (float)($despPorCat[DespesaOperacional::CATEGORIA_BEBIDAS] ?? 0.00);

        $subtotalDespesasBloco = round(
            $despesasPagFornecedores + $despesasRepasseEscola + $despesasEmbalagens +
            $despesasCompraMercado + $despesasBebidas,
            2
        );

        // Total do bloco de despesas operacionais (sem duplicar fornecedores, que já foi abatido no Lucro Bruto)
        $totalDespesasOperacionais = $subtotalDespesasBloco;

        // 9. Resultado Líquido Operacional (Vendas & Consumo)
        $resultadoLiquido = round($lucroBruto - $totalDespesasOperacionais, 2);
        $margemLiquidaPercent = $receitaLiquida > 0 ? ($resultadoLiquido / $receitaLiquida) * 100 : 0.0;

        // 10. Ponte de Conciliação da Carteira Pré-Paga e Resultado Financeiro em Conta (Caixa Real)
        // Variação Líquida de Saldo em Conta = (+) Recargas Recebidas - (-) Consumo de Saldo em Vendas
        $diferencaRecargaConsumo = round($totalRecargas - $consumoSaldoTotal, 2);

        // Resultado Financeiro Líquido em Conta = Arrecadação Líquida (após MED) - CMV (Fornecedores) - Despesas Operacionais
        // Equivalente matematicamente a: Lucro Operacional de Vendas + Variação Líquida de Carteira - Contestações MED
        $resultadoCaixa = round($arrecadacaoLiquida - $cmv - $totalDespesasOperacionais, 2);
        $margemCaixaPercent = $arrecadacaoLiquida > 0 ? ($resultadoCaixa / $arrecadacaoLiquida) * 100 : 0.0;

        return [
            'competencia'              => $competencia,
            'regime'                   => $regime,
            'ano'                      => $ano,
            'mes'                      => $mes,
            'mes_nome'                 => self::MESES_PT[$mes] ?? "Mês {$mes}",
            'mes_abrev'                => self::MESES_ABREV[$mes] ?? "M{$mes}",
            'data_inicio'              => $dataInicio,
            'data_fim'                 => $dataFim,
            
            // (+) RECEITA BRUTA (Vendas & Consumo no modo Unificado/Competência)
            'receita_online'           => $receitaOnline,
            'receita_balcao'           => $receitaBalcao,
            'receita_bruta'            => $receitaBruta,
            'receita_vendas_bruta'     => $receitaVendasBruta,
            'receita_vendas_liquida'   => $receitaVendasLiq,

            // Conciliação de Carteira Pré-Paga (Recargas na Conta vs Gasto do Saldo em Vendas)
            'recargas_pix_online'      => $recargasPixOnline,
            'recargas_pix_pdv'         => $recargasPixPdv,
            'recargas_pix'             => $recargasPix,
            'recargas_dinheiro'        => $recargasDinheiro,
            'recargas_balcao'          => $recargasBalcao,
            'total_recargas'           => $totalRecargas,
            'vendas_dinheiro'          => $vendasBalcaoDinheiro,
            'vendas_pix'               => $vendasBalcaoPix,
            'vendas_diretas_balcao'    => $vendasDiretasBalcao,
            'consumo_saldo_online'     => $consumoSaldoOnline,
            'consumo_saldo_balcao'     => $consumoSaldoBalcao,
            'consumo_saldo_total'      => $consumoSaldoTotal,
            'diferenca_recarga_consumo'=> $diferencaRecargaConsumo,
            'arrecadacao_bruta'        => $arrecadacaoBruta,
            'arrecadacao_liquida'      => $arrecadacaoLiquida,
            
            // (-) DEDUÇÕES
            'estornos_balcao'          => $estornosBalcao,
            'estornos_online'          => $estornosOnline,
            'estornos_med'             => $estornosMed,
            'total_deducoes'           => $totalDeducoes,
            
            // (=) RECEITA LÍQUIDA
            'receita_liquida'          => $receitaLiquida,
            
            // (-) CMV
            'cmv'                      => $cmv,
            'cmv_percent'              => $receitaLiquida > 0 ? ($cmv / $receitaLiquida) * 100 : 0.0,
            
            // (=) LUCRO BRUTO
            'lucro_bruto'              => $lucroBruto,
            'margem_bruta_percent'     => $margemBrutaPercent,
            
            // (-) DESPESAS OPERACIONAIS & PAGAMENTO DE FORNECEDORES (RECIBOS)
            'despesas_fornecedores'           => $despesasFornecedores,
            'despesas_operacionais_puras'     => $subtotalDespesasBloco,
            'despesas_pagamento_fornecedores' => $despesasPagFornecedores,
            'despesas_repasse_escola'         => $despesasRepasseEscola,
            'despesas_embalagens'             => $despesasEmbalagens,
            'despesas_compra_mercado'         => $despesasCompraMercado,
            'despesas_bebidas'                => $despesasBebidas,
            'total_despesas'                  => $totalDespesasOperacionais,
            'despesas_percent'         => $receitaLiquida > 0 ? ($totalDespesasOperacionais / $receitaLiquida) * 100 : 0.0,
            
            // (=) RESULTADO LÍQUIDO OPERACIONAL (VENDAS) & RESULTADO FINANCEIRO EM CONTA (CAIXA REAL)
            'resultado_liquido'        => $resultadoLiquido,
            'margem_liquida_percent'   => $margemLiquidaPercent,
            'lucro_positivo'           => $resultadoLiquido >= 0,
            'resultado_caixa'          => $resultadoCaixa,
            'margem_caixa_percent'     => $margemCaixaPercent,
            'caixa_positivo'           => $resultadoCaixa >= 0,
        ];
    }

    /**
     * Calcula o DRE consolidado para um intervalo arbitrário de datas (data_inicio a data_fim).
     * Opera por padrão no Modelo Contábil Unificado (Apuração de Vendas/Consumo + Conciliação de Recargas/Custódia + Resultado em Conta).
     * Mantém suporte retrocompatível aos parâmetros 'competencia' e 'caixa'.
     */
    public function calcularPeriodo(string $dataInicio, string $dataFim, string $regime = 'unificado'): array
    {
        $pdo = self::getConnection();

        // 1. Receita Efetiva Líquida de Vendas Online (Pedidos) — 100% via Saldo da Carteira
        $sqlOnline = "SELECT 
                        COALESCE(SUM(p.valor_total), 0.00) as total,
                        COUNT(p.id) as qtd_pedidos
                      FROM `pedidos` p
                      WHERE p.data_consumo BETWEEN :dt_inicio AND :dt_fim
                        AND p.status NOT IN ('cancelado', 'estornado')";
        $stmtOnline = $pdo->prepare($sqlOnline);
        $stmtOnline->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $resOnline = $stmtOnline->fetch(\PDO::FETCH_ASSOC);
        $vendasOnlineLiquida = (float)($resOnline['total'] ?? 0.00);

        // 2. Receita Efetiva Líquida de Vendas Presenciais (Balcão)
        $sqlBalcao = "SELECT 
                        COALESCE(SUM(vb.valor_total), 0.00) as total,
                        COUNT(vb.id) as qtd_vendas
                      FROM `vendas_balcao` vb
                      WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                        AND (vb.status != 'estornada' OR vb.status IS NULL)
                        AND vb.estornado_em IS NULL";
        $stmtBalcao = $pdo->prepare($sqlBalcao);
        $stmtBalcao->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $resBalcao = $stmtBalcao->fetch(\PDO::FETCH_ASSOC);
        $vendasBalcaoLiquida = (float)($resBalcao['total'] ?? 0.00);

        // Vendas Balcão em Saldo (Consumo de Carteira no PDV)
        $sqlBalcaoSaldo = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                           FROM `vendas_balcao` vb
                           WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                             AND vb.forma_pagamento = 'saldo'
                             AND (vb.status != 'estornada' OR vb.status IS NULL)
                             AND vb.estornado_em IS NULL";
        $stmtBS = $pdo->prepare($sqlBalcaoSaldo);
        $stmtBS->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $consumoSaldoBalcao = (float)$stmtBS->fetchColumn();
        $consumoSaldoOnline = $vendasOnlineLiquida;
        $consumoSaldoTotal  = round($consumoSaldoOnline + $consumoSaldoBalcao, 2);

        // Vendas Diretas no Balcão (Dinheiro e Pix — Entrada Direta sem passar por Recarga)
        $sqlBalcaoDinheiro = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                              FROM `vendas_balcao` vb
                              WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                                AND vb.forma_pagamento = 'dinheiro'
                                AND (vb.status != 'estornada' OR vb.status IS NULL)
                                AND vb.estornado_em IS NULL";
        $stmtBD = $pdo->prepare($sqlBalcaoDinheiro);
        $stmtBD->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $vendasBalcaoDinheiro = (float)$stmtBD->fetchColumn();

        $sqlBalcaoPix = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                         FROM `vendas_balcao` vb
                         WHERE DATE(vb.created_at) BETWEEN :dt_inicio AND :dt_fim
                           AND vb.forma_pagamento IN ('pix', 'pix_balcao')
                           AND (vb.status != 'estornada' OR vb.status IS NULL)
                           AND vb.estornado_em IS NULL";
        $stmtBP = $pdo->prepare($sqlBalcaoPix);
        $stmtBP->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $vendasBalcaoPix = (float)$stmtBP->fetchColumn();

        $vendasDiretasBalcao = round($vendasBalcaoDinheiro + $vendasBalcaoPix, 2);

        // Recargas da Carteira no Período (Cash-In Real Depositado na Conta/Caixa)
        $sqlRecargasPix = "SELECT COALESCE(SUM(tc.valor), 0.00)
                           FROM `transacoes_carteira` tc
                           WHERE tc.tipo_transacao = 'recarga_pix'
                             AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtRP = $pdo->prepare($sqlRecargasPix);
        $stmtRP->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $recargasPix = (float)$stmtRP->fetchColumn();

        // Segregação de Recargas Pix: Online (Portal da Família) vs Presencial (Balcão/PDV)
        $sqlRecargasPixPdv = "SELECT COALESCE(SUM(tc.valor), 0.00)
                              FROM `transacoes_carteira` tc
                              WHERE tc.tipo_transacao = 'recarga_pix'
                                AND (tc.operador_id IS NOT NULL OR tc.descricao LIKE '%Balcão%' OR tc.descricao LIKE '%PDV%')
                                AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtRPPdv = $pdo->prepare($sqlRecargasPixPdv);
        $stmtRPPdv->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $recargasPixPdv = (float)$stmtRPPdv->fetchColumn();
        $recargasPixOnline = max(0.00, round($recargasPix - $recargasPixPdv, 2));

        $sqlRecargasDinheiro = "SELECT COALESCE(SUM(tc.valor), 0.00)
                                FROM `transacoes_carteira` tc
                                WHERE tc.tipo_transacao = 'recarga_dinheiro'
                                  AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtRD = $pdo->prepare($sqlRecargasDinheiro);
        $stmtRD->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $recargasDinheiro = (float)$stmtRD->fetchColumn();

        $recargasBalcao = round($recargasPixPdv + $recargasDinheiro, 2);
        $totalRecargas  = round($recargasPix + $recargasDinheiro, 2);

        // 3. Deduções e Abatimentos (Estornos de Vendas + Contestações MED)
        $sqlEstornoBalcao = "SELECT COALESCE(SUM(vb.valor_total), 0.00)
                             FROM `vendas_balcao` vb
                             WHERE (vb.status = 'estornada' OR vb.estornado_em IS NOT NULL)
                               AND DATE(COALESCE(vb.estornado_em, vb.created_at)) BETWEEN :dt_inicio AND :dt_fim";
        $stmtEstornoB = $pdo->prepare($sqlEstornoBalcao);
        $stmtEstornoB->execute([
            ':dt_inicio' => $dataInicio,
            ':dt_fim'    => $dataFim,
        ]);
        $estornosBalcao = (float)$stmtEstornoB->fetchColumn();

        $sqlEstornoOnline = "SELECT COALESCE(SUM(p.valor_total), 0.00)
                             FROM `pedidos` p
                             WHERE p.data_consumo BETWEEN :dt_inicio AND :dt_fim
                               AND (p.status = 'estornado' OR p.estornado_em IS NOT NULL)";
        $stmtEstornoO = $pdo->prepare($sqlEstornoOnline);
        $stmtEstornoO->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $estornosOnline = (float)$stmtEstornoO->fetchColumn();

        $sqlEstornoMed = "SELECT COALESCE(SUM(tc.valor), 0.00)
                          FROM `transacoes_carteira` tc
                          WHERE tc.tipo_transacao IN ('debito_contestacao_med', 'estorno_med')
                            AND DATE(tc.created_at) BETWEEN :dt_inicio AND :dt_fim";
        $stmtEstornoMed = $pdo->prepare($sqlEstornoMed);
        $stmtEstornoMed->execute([':dt_inicio' => $dataInicio, ':dt_fim' => $dataFim]);
        $estornosMed = (float)$stmtEstornoMed->fetchColumn();

        // Receita Bruta de Vendas compõe vendas efetivas + estornos para que sejam abatidos uma única vez
        $vendasOnlineBruta  = round($vendasOnlineLiquida + $estornosOnline, 2);
        $vendasBalcaoBruta  = round($vendasBalcaoLiquida + $estornosBalcao, 2);
        $receitaVendasBruta = round($vendasOnlineBruta + $vendasBalcaoBruta, 2);
        $deducoesVendas     = round($estornosBalcao + $estornosOnline, 2);
        $receitaVendasLiq   = round($receitaVendasBruta - $deducoesVendas, 2);

        // Arrecadação Real na Conta (Cash-In Bruto e Líquido após Contestações MED)
        $arrecadacaoBruta   = round($totalRecargas + $vendasDiretasBalcao, 2);
        $arrecadacaoLiquida = round($arrecadacaoBruta - $estornosMed, 2);

        if ($regime === 'caixa') {
            $receitaOnline  = $recargasPix;
            $receitaBalcao  = round($recargasDinheiro + $vendasDiretasBalcao, 2);
            $receitaBruta   = $arrecadacaoBruta;
            $totalDeducoes  = $estornosMed;
            $receitaLiquida = $arrecadacaoLiquida;
        } else {
            // No DRE Unificado (e Competência): Receita Bruta do Bloco 1 são as Vendas de Lanches (incluindo estornos abatidos uma única vez)
            $receitaOnline  = $vendasOnlineBruta;
            $receitaBalcao  = $vendasBalcaoBruta;
            $receitaBruta   = $receitaVendasBruta;
            $totalDeducoes  = $deducoesVendas;
            $receitaLiquida = $receitaVendasLiq;
        }

        // 4. Pagamento de Fornecedores (Recibos Emitidos em fornecedor_recibos) — Substitui o CMV teórico (Zero Duplicidade)
        $despesasFornecedores = $this->calcularRecibosFornecedoresPeriodo($dataInicio, $dataFim);
        $cmv = $despesasFornecedores;
        $lucroBruto = round($receitaLiquida - $cmv, 2);
        $margemBrutaPercent = $receitaLiquida > 0 ? ($lucroBruto / $receitaLiquida) * 100 : 0.0;

        // 5. Despesas Operacionais por Categoria no Período exato de datas (sem filtro OR por competência mensal)
        // Evita dupla contagem com fornecedor_recibos dentro da respectiva competência mensal
        $sqlDespesas = "SELECT 
                            d.categoria,
                            COALESCE(SUM(d.valor), 0.00) as total
                        FROM `despesas_operacionais` d
                        WHERE COALESCE(d.data_pagamento, d.data_vencimento) BETWEEN :dt_inicio AND :dt_fim
                          AND d.status != 'cancelado'
                          AND d.deleted_at IS NULL
                          AND d.fornecedor_recibo_id IS NULL
                          AND NOT (
                              d.categoria = 'pagamento_fornecedores'
                              AND EXISTS (
                                  SELECT 1
                                  FROM `fornecedor_recibos` fr
                                  WHERE fr.deleted_at IS NULL
                                    AND DATE_FORMAT(fr.data_pagamento, '%Y-%m') = DATE_FORMAT(COALESCE(d.data_pagamento, d.data_vencimento), '%Y-%m')
                              )
                          )
                        GROUP BY d.categoria";
        $stmtDesp = $pdo->prepare($sqlDespesas);
        $stmtDesp->execute([
            ':dt_inicio' => $dataInicio,
            ':dt_fim'    => $dataFim,
        ]);
        $despPorCat = $stmtDesp->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [];

        $despesasPagFornecedores = (float)($despPorCat[DespesaOperacional::CATEGORIA_PAGAMENTO_FORNECEDORES] ?? 0.00);
        $despesasRepasseEscola   = (float)($despPorCat[DespesaOperacional::CATEGORIA_REPASSE_ESCOLA] ?? 0.00);
        $despesasEmbalagens      = (float)($despPorCat[DespesaOperacional::CATEGORIA_EMBALAGENS] ?? 0.00);
        $despesasCompraMercado   = (float)($despPorCat[DespesaOperacional::CATEGORIA_COMPRA_MERCADO] ?? 0.00);
        $despesasBebidas         = (float)($despPorCat[DespesaOperacional::CATEGORIA_BEBIDAS] ?? 0.00);

        $subtotalDespesasBloco = round(
            $despesasPagFornecedores + $despesasRepasseEscola + $despesasEmbalagens +
            $despesasCompraMercado + $despesasBebidas,
            2
        );

        // Total do bloco de despesas operacionais (sem duplicar fornecedores, que já foi abatido no Lucro Bruto)
        $totalDespesasOperacionais = $subtotalDespesasBloco;

        $resultadoLiquido = round($lucroBruto - $totalDespesasOperacionais, 2);
        $margemLiquidaPercent = $receitaLiquida > 0 ? ($resultadoLiquido / $receitaLiquida) * 100 : 0.0;

        // 6. Ponte de Conciliação da Carteira Pré-Paga e Resultado Financeiro em Conta (Caixa Real)
        $diferencaRecargaConsumo = round($totalRecargas - $consumoSaldoTotal, 2);
        $resultadoCaixa = round($arrecadacaoLiquida - $cmv - $totalDespesasOperacionais, 2);
        $margemCaixaPercent = $arrecadacaoLiquida > 0 ? ($resultadoCaixa / $arrecadacaoLiquida) * 100 : 0.0;

        // Identifica os meses participantes do período
        $mesesParticipantes = [];
        $inicioDt = new \DateTime($dataInicio);
        $fimDt    = new \DateTime($dataFim);
        $cursorDt = new \DateTime($inicioDt->format('Y-m-01'));
        $limiteDt = new \DateTime($fimDt->format('Y-m-01'));

        while ($cursorDt <= $limiteDt) {
            $comp = $cursorDt->format('Y-m');
            $mesNum = (int)$cursorDt->format('n');
            $anoNum = (int)$cursorDt->format('Y');
            $mesesParticipantes[$comp] = [
                'competencia' => $comp,
                'ano'         => $anoNum,
                'mes'         => $mesNum,
                'mes_abrev'   => self::MESES_ABREV[$mesNum] ?? "M{$mesNum}",
                'mes_nome'    => self::MESES_PT[$mesNum] ?? "Mês {$mesNum}",
                'dados'       => $this->calcularCompetencia($comp, $regime),
            ];
            $cursorDt->modify('+1 month');
        }

        return [
            'regime'                   => $regime,
            'data_inicio'              => $dataInicio,
            'data_fim'                 => $dataFim,
            'data_inicio_formatada'    => date('d/m/Y', strtotime($dataInicio)),
            'data_fim_formatada'       => date('d/m/Y', strtotime($dataFim)),
            'meses_participantes'      => $mesesParticipantes,
            'qtd_meses'                => count($mesesParticipantes),

            // (+) RECEITA BRUTA
            'receita_online'           => $receitaOnline,
            'receita_balcao'           => $receitaBalcao,
            'receita_bruta'            => $receitaBruta,
            'receita_vendas_bruta'     => $receitaVendasBruta,
            'receita_vendas_liquida'   => $receitaVendasLiq,

            // Conciliação de Carteira Pré-Paga (Recargas na Conta vs Gasto do Saldo em Vendas)
            'recargas_pix_online'      => $recargasPixOnline,
            'recargas_pix_pdv'         => $recargasPixPdv,
            'recargas_pix'             => $recargasPix,
            'recargas_dinheiro'        => $recargasDinheiro,
            'recargas_balcao'          => $recargasBalcao,
            'total_recargas'           => $totalRecargas,
            'vendas_dinheiro'          => $vendasBalcaoDinheiro,
            'vendas_pix'               => $vendasBalcaoPix,
            'vendas_diretas_balcao'    => $vendasDiretasBalcao,
            'consumo_saldo_online'     => $consumoSaldoOnline,
            'consumo_saldo_balcao'     => $consumoSaldoBalcao,
            'consumo_saldo_total'      => $consumoSaldoTotal,
            'diferenca_recarga_consumo'=> $diferencaRecargaConsumo,
            'arrecadacao_bruta'        => $arrecadacaoBruta,
            'arrecadacao_liquida'      => $arrecadacaoLiquida,

            // (-) DEDUÇÕES
            'estornos_balcao'          => $estornosBalcao,
            'estornos_online'          => $estornosOnline,
            'estornos_med'             => $estornosMed,
            'total_deducoes'           => $totalDeducoes,

            // (=) RECEITA LÍQUIDA
            'receita_liquida'          => $receitaLiquida,

            // (-) CMV
            'cmv'                      => $cmv,
            'cmv_percent'              => $receitaLiquida > 0 ? ($cmv / $receitaLiquida) * 100 : 0.0,

            // (=) LUCRO BRUTO
            'lucro_bruto'              => $lucroBruto,
            'margem_bruta_percent'     => $margemBrutaPercent,

            // (-) DESPESAS OPERACIONAIS & PAGAMENTO DE FORNECEDORES (RECIBOS)
            'despesas_fornecedores'           => $despesasFornecedores,
            'despesas_operacionais_puras'     => $subtotalDespesasBloco,
            'despesas_pagamento_fornecedores' => $despesasPagFornecedores,
            'despesas_repasse_escola'         => $despesasRepasseEscola,
            'despesas_embalagens'             => $despesasEmbalagens,
            'despesas_compra_mercado'         => $despesasCompraMercado,
            'despesas_bebidas'                => $despesasBebidas,
            'total_despesas'                  => $totalDespesasOperacionais,
            'despesas_percent'         => $receitaLiquida > 0 ? ($totalDespesasOperacionais / $receitaLiquida) * 100 : 0.0,

            // (=) RESULTADO LÍQUIDO OPERACIONAL (VENDAS) & RESULTADO FINANCEIRO EM CONTA (CAIXA REAL)
            'resultado_liquido'        => $resultadoLiquido,
            'margem_liquida_percent'   => $margemLiquidaPercent,
            'lucro_positivo'           => $resultadoLiquido >= 0,
            'resultado_caixa'          => $resultadoCaixa,
            'margem_caixa_percent'     => $margemCaixaPercent,
            'caixa_positivo'           => $resultadoCaixa >= 0,
        ];
    }

    /**
     * Calcula o DRE anual comparativo mês a mês (Janeiro a Dezembro + Total Consolidado do Ano).
     * Opera por padrão no Modelo Contábil Unificado.
     */
    public function calcularAnoComparativo(int $ano, string $regime = 'unificado'): array
    {
        $meses = [];
        $totais = [
            'receita_online'           => 0.00,
            'receita_balcao'           => 0.00,
            'receita_bruta'            => 0.00,
            'receita_vendas_bruta'     => 0.00,
            'receita_vendas_liquida'   => 0.00,
            'recargas_pix_online'      => 0.00,
            'recargas_pix_pdv'         => 0.00,
            'recargas_pix'             => 0.00,
            'recargas_dinheiro'        => 0.00,
            'recargas_balcao'          => 0.00,
            'total_recargas'           => 0.00,
            'vendas_dinheiro'          => 0.00,
            'vendas_pix'               => 0.00,
            'vendas_diretas_balcao'    => 0.00,
            'consumo_saldo_online'     => 0.00,
            'consumo_saldo_balcao'     => 0.00,
            'consumo_saldo_total'      => 0.00,
            'diferenca_recarga_consumo'=> 0.00,
            'arrecadacao_bruta'        => 0.00,
            'arrecadacao_liquida'      => 0.00,
            'estornos_balcao'          => 0.00,
            'estornos_online'          => 0.00,
            'estornos_med'             => 0.00,
            'total_deducoes'           => 0.00,
            'receita_liquida'          => 0.00,
            'cmv'                      => 0.00,
            'lucro_bruto'              => 0.00,
            'despesas_fornecedores'           => 0.00,
            'despesas_operacionais_puras'     => 0.00,
            'despesas_pagamento_fornecedores' => 0.00,
            'despesas_repasse_escola'         => 0.00,
            'despesas_embalagens'             => 0.00,
            'despesas_compra_mercado'         => 0.00,
            'despesas_bebidas'                => 0.00,
            'total_despesas'                  => 0.00,
            'resultado_liquido'        => 0.00,
            'resultado_caixa'          => 0.00,
        ];

        for ($m = 1; $m <= 12; $m++) {
            $competencia = sprintf('%04d-%02d', $ano, $m);
            $dadosMes = $this->calcularCompetencia($competencia, $regime);
            $meses[$m] = $dadosMes;

            // Acumula totais do ano
            foreach ($totais as $k => $v) {
                if (isset($dadosMes[$k])) {
                    $totais[$k] = round($totais[$k] + $dadosMes[$k], 2);
                }
            }
        }

        // Percentuais anuais consolidados
        $totais['margem_bruta_percent'] = $totais['receita_liquida'] > 0 
            ? ($totais['lucro_bruto'] / $totais['receita_liquida']) * 100 
            : 0.0;
        $totais['margem_liquida_percent'] = $totais['receita_liquida'] > 0 
            ? ($totais['resultado_liquido'] / $totais['receita_liquida']) * 100 
            : 0.0;
        $totais['margem_caixa_percent'] = $totais['arrecadacao_liquida'] > 0
            ? ($totais['resultado_caixa'] / $totais['arrecadacao_liquida']) * 100
            : 0.0;
        $totais['cmv_percent'] = $totais['receita_liquida'] > 0 
            ? ($totais['cmv'] / $totais['receita_liquida']) * 100 
            : 0.0;
        $totais['despesas_percent'] = $totais['receita_liquida'] > 0 
            ? ($totais['total_despesas'] / $totais['receita_liquida']) * 100 
            : 0.0;
        $totais['lucro_positivo'] = $totais['resultado_liquido'] >= 0;
        $totais['caixa_positivo'] = $totais['resultado_caixa'] >= 0;

        return [
            'ano'    => $ano,
            'regime' => $regime,
            'meses'  => $meses,
            'totais' => $totais,
        ];
    }

    /**
     * Apura o valor total de recibos de pagamento a fornecedores (tabela fornecedor_recibos)
     * emitidos e ativos no período especificado, mantendo essa despesa separada do bloco geral.
     */
    private function calcularRecibosFornecedoresPeriodo(string $dataInicio, string $dataFim): float
    {
        try {
            $pdo = self::getConnection();
            $sql = "SELECT COALESCE(SUM(r.valor), 0.00)
                    FROM `fornecedor_recibos` r
                    WHERE r.deleted_at IS NULL
                      AND r.data_pagamento BETWEEN :dt_inicio AND :dt_fim";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':dt_inicio' => $dataInicio,
                ':dt_fim'    => $dataFim,
            ]);
            return round((float)$stmt->fetchColumn(), 2);
        } catch (\Throwable $e) {
            return 0.00;
        }
    }

    /**
     * Retorna os dados analíticos formatados para os gráficos interativos da tela de DRE.
     * Suporta agregação por ano ou por período personalizado (data_inicio a data_fim) no modelo unificado.
     */
    public function obterDadosGraficos(int $ano, ?string $dataInicio = null, ?string $dataFim = null, string $regime = 'unificado'): array
    {
        $dreAno = $this->calcularAnoComparativo($ano, $regime);
        
        $labels = [];
        $receitas = [];
        $arrecadacoes = [];
        $despesas = [];
        $lucros = [];
        $resultadosCaixa = [];
        $recargas = [];
        $consumoSaldo = [];
        $vendasDiretas = [];
        $online = [];
        $balcao = [];

        foreach ($dreAno['meses'] as $m => $d) {
            $labels[]          = $d['mes_abrev'];
            $receitas[]        = round($d['receita_liquida'], 2);
            $arrecadacoes[]    = round($d['arrecadacao_liquida'] ?? 0.00, 2);
            $despesas[]        = round($d['total_despesas'] + $d['cmv'], 2); // Custo total (CMV + Despesas)
            $lucros[]          = round($d['resultado_liquido'], 2);
            $resultadosCaixa[] = round($d['resultado_caixa'] ?? 0.00, 2);
            $recargas[]        = round($d['total_recargas'] ?? 0.00, 2);
            $consumoSaldo[]    = round($d['consumo_saldo_total'] ?? 0.00, 2);
            $vendasDiretas[]   = round($d['vendas_diretas_balcao'] ?? 0.00, 2);
            $online[]          = round($d['receita_online'], 2);
            $balcao[]          = round($d['receita_balcao'], 2);
        }

        // Se datas foram fornecidas, apura os totais específicos do período selecionado
        if ($dataInicio && $dataFim) {
            $drePeriodo = $this->calcularPeriodo($dataInicio, $dataFim, $regime);
            $totais = $drePeriodo;
        } else {
            $totais = $dreAno['totais'];
        }

        // Totais por categoria de despesas no período selecionado
        $totaisDespesas = [
            'Recibos de Fornecedores' => $totais['despesas_fornecedores'] ?? 0.00,
            'Pagamento Fornecedores'  => $totais['despesas_pagamento_fornecedores'] ?? 0.00,
            'Repasse Escola'          => $totais['despesas_repasse_escola'] ?? 0.00,
            'Embalagens'              => $totais['despesas_embalagens'] ?? 0.00,
            'Compra Mercado'          => $totais['despesas_compra_mercado'] ?? 0.00,
            'Bebidas'                 => $totais['despesas_bebidas'] ?? 0.00,
        ];

        // Ranking dos 8 produtos mais rentáveis / vendidos no período
        $pdo = self::getConnection();
        if ($dataInicio && $dataFim) {
            $sqlRanking = "SELECT 
                            pr.id,
                            pr.codigo_interno,
                            pr.descricao,
                            pr.preco_venda,
                            COALESCE(NULLIF(pr.preco_custo, 0), pr.preco_venda * 0.45) as preco_custo,
                            SUM(t.qtd) as total_qtd,
                            SUM(t.subtotal) as total_receita
                           FROM (
                               SELECT ip.produto_id, ip.quantidade as qtd, ip.subtotal
                               FROM itens_pedido ip
                               INNER JOIN pedidos p ON ip.pedido_id = p.id
                               WHERE p.data_consumo BETWEEN :dt_inicio AND :dt_fim AND p.status NOT IN ('cancelado', 'estornado')
                               UNION ALL
                               SELECT ivb.produto_id, ivb.quantidade as qtd, ivb.subtotal
                               FROM itens_venda_balcao ivb
                               INNER JOIN vendas_balcao vb ON ivb.venda_balcao_id = vb.id
                               WHERE DATE(vb.created_at) BETWEEN :dt_inicio2 AND :dt_fim2 AND (vb.status != 'estornada' OR vb.status IS NULL)
                           ) t
                           INNER JOIN produtos pr ON t.produto_id = pr.id
                           GROUP BY pr.id, pr.codigo_interno, pr.descricao, pr.preco_venda, pr.preco_custo
                           ORDER BY total_receita DESC
                           LIMIT 8";
            $stmtR = $pdo->prepare($sqlRanking);
            $stmtR->execute([
                ':dt_inicio'  => $dataInicio,
                ':dt_fim'     => $dataFim,
                ':dt_inicio2' => $dataInicio,
                ':dt_fim2'    => $dataFim,
            ]);
        } else {
            $sqlRanking = "SELECT 
                            pr.id,
                            pr.codigo_interno,
                            pr.descricao,
                            pr.preco_venda,
                            COALESCE(NULLIF(pr.preco_custo, 0), pr.preco_venda * 0.45) as preco_custo,
                            SUM(t.qtd) as total_qtd,
                            SUM(t.subtotal) as total_receita
                           FROM (
                               SELECT ip.produto_id, ip.quantidade as qtd, ip.subtotal
                               FROM itens_pedido ip
                               INNER JOIN pedidos p ON ip.pedido_id = p.id
                               WHERE YEAR(p.data_consumo) = :ano AND p.status NOT IN ('cancelado', 'estornado')
                               UNION ALL
                               SELECT ivb.produto_id, ivb.quantidade as qtd, ivb.subtotal
                               FROM itens_venda_balcao ivb
                               INNER JOIN vendas_balcao vb ON ivb.venda_balcao_id = vb.id
                               WHERE YEAR(vb.created_at) = :ano2 AND (vb.status != 'estornada' OR vb.status IS NULL)
                           ) t
                           INNER JOIN produtos pr ON t.produto_id = pr.id
                           GROUP BY pr.id, pr.codigo_interno, pr.descricao, pr.preco_venda, pr.preco_custo
                           ORDER BY total_receita DESC
                           LIMIT 8";
            $stmtR = $pdo->prepare($sqlRanking);
            $stmtR->execute([':ano' => $ano, ':ano2' => $ano]);
        }
        $ranking = $stmtR->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $rankingFormatado = [];
        foreach ($ranking as $p) {
            $rec = (float)$p['total_receita'];
            $custo = (float)$p['preco_custo'] * (int)$p['total_qtd'];
            $lucro = $rec - $custo;
            $rankingFormatado[] = [
                'descricao'     => $p['descricao'],
                'quantidade'    => (int)$p['total_qtd'],
                'receita'       => round($rec, 2),
                'custo'         => round($custo, 2),
                'lucro_estimado'=> round($lucro, 2),
            ];
        }

        return [
            'ano'               => $ano,
            'labels'            => $labels,
            'receitas'          => $receitas,
            'arrecadacoes'      => $arrecadacoes,
            'despesas'          => $despesas,
            'lucros'            => $lucros,
            'resultados_caixa'  => $resultadosCaixa,
            'recargas'          => $recargas,
            'consumo_saldo'     => $consumoSaldo,
            'vendas_diretas'    => $vendasDiretas,
            'online'            => $online,
            'balcao'            => $balcao,
            'despesas_por_cat'  => $totaisDespesas,
            'produtos_rentaveis'=> $rankingFormatado,
            'totais'            => $totais,
        ];
    }
}
