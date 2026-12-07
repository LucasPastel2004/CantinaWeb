<?php
/**
 * Teste Automatizado: Verificação da Inclusão do Logotipo Oficial
 * nos Documentos PDF e Espelhos HTML do Sistema
 */

define('CANTINA_SISTEMA', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/services/PdfService.php';

$totalTestes = 0;
$testesPassados = 0;

function assertTeste($condicao, $mensagem) {
    global $totalTestes, $testesPassados;
    $totalTestes++;
    if ($condicao) {
        $testesPassados++;
        echo "  [OK] $mensagem\n";
    } else {
        echo "  [FALHA] $mensagem\n";
    }
}

echo "=======================================================\n";
echo "INICIANDO TESTES DO LOGOTIPO NOS DOCUMENTOS E PDFS\n";
echo "=======================================================\n\n";

// 1. Helpers de Logotipo
echo "1. Métodos Auxiliares de Logotipo:\n";
$logoPath = \App\Services\PdfService::getLogoPath();
assertTeste(!empty($logoPath) && file_exists($logoPath), "PdfService::getLogoPath() localiza o arquivo do logotipo ($logoPath)");

$logoUri = \App\Services\PdfService::getLogoDataUri();
assertTeste(str_starts_with($logoUri, 'data:image/jpeg;base64,'), "PdfService::getLogoDataUri() retorna data URI JPEG válida");
assertTeste(strlen($logoUri) > 1000, "PdfService::getLogoDataUri() contém conteúdo base64 substancial (" . strlen($logoUri) . " bytes)");

// 2. Verificação de Remoção dos Geradores Binários e Garantia do Logotipo Data-URI
echo "\n2. Remoção dos Geradores Binários Legados e Logotipo Base64:\n";

assertTeste(!method_exists(\App\Services\PdfService::class, 'gerarRelatorioCortePdf'), "Gerador binário legado gerarRelatorioCortePdf removido na Fase 29");
assertTeste(!method_exists(\App\Services\PdfService::class, 'gerarEspelhoFechamentoCaixaPdf'), "Gerador binário legado gerarEspelhoFechamentoCaixaPdf removido na Fase 29");
assertTeste(!method_exists(\App\Services\PdfService::class, 'gerarComprovanteVendaBalcaoPdf'), "Gerador binário legado gerarComprovanteVendaBalcaoPdf removido na Fase 29");
assertTeste(!method_exists(\App\Services\PdfService::class, 'gerarTicketsLotePdf'), "Gerador binário legado gerarTicketsLotePdf removido na Fase 29");
assertTeste(!method_exists(\App\Services\PdfService::class, 'gerarTicketIndividualPdf'), "Gerador binário legado gerarTicketIndividualPdf removido na Fase 29");

$ticketMock = [
    'id' => 1,
    'codigo_ticket' => 'TCK-2026-001',
    'data_consumo' => date('Y-m-d'),
    'turno_consumo' => 'matutino',
    'aluno_nome' => 'Lucas Silva',
    'aluno_matricula' => 'MAT-202601',
    'turma_id' => 5,
    'nome_turma' => '7º Ano A',
    'serie' => '7º Fundamental II',
    'ordem_impressao' => 1,
    'produto_descricao' => 'Pão de Queijo Grande',
    'item_quantidade' => 1,
    'produto_preco_venda' => 9.0,
    'tag_alergenos' => 'CONTÉM GLÚTEN E DERIVADOS DE LEITE',
    'numero_via' => 1
];

// 3. Espelhos e Documentos HTML de Impressão
echo "\n3. Espelhos HTML de Impressão com Data URI do Logotipo:\n";

$corteHtml = \App\Services\PdfService::gerarHtmlRelatorioCorte([
    'data_consumo' => date('Y-m-d'),
    'turno_consumo' => 'matutino',
    'total_pecas' => 5,
    'status_corte' => ['rotulo' => 'Corte Fechado'],
    'itens' => []
]);
assertTeste(str_contains($corteHtml, 'data:image/png;base64,') || str_contains($corteHtml, 'data:image/jpeg;base64,'), "HTML Relatório de Corte inclui tag img com data URI");
assertTeste(str_contains($corteHtml, 'COLÉGIO MONTEIRO LOBATO') || str_contains($corteHtml, 'Colégio Monteiro Lobato'), "HTML Relatório de Corte contém título institucional");

$caixaHtml = \App\Services\PdfService::gerarEspelhoFechamentoCaixaHtml([
    'id' => 99,
    'turno' => 'matutino',
    'operador_nome' => 'Operador Teste',
    'status' => 'fechado'
]);
assertTeste(str_contains($caixaHtml, 'data:image/png;base64,') || str_contains($caixaHtml, 'data:image/jpeg;base64,'), "HTML Fechamento de Caixa inclui logotipo em data URI");
assertTeste(str_contains($caixaHtml, 'Colégio Monteiro Lobato'), "HTML Fechamento de Caixa contém denominação do colégio");

$vendaHtml = \App\Services\PdfService::gerarEspelhoComprovanteVendaBalcaoHtml([
    'id' => 1234,
    'created_at' => date('Y-m-d H:i:s'),
    'operador_nome' => 'Operador',
    'forma_pagamento' => 'dinheiro'
]);
assertTeste(str_contains($vendaHtml, 'data:image/jpeg;base64,'), "HTML Comprovante Balcão inclui logotipo em data URI");
assertTeste(str_contains($vendaHtml, 'COLÉGIO MONTEIRO LOBATO'), "HTML Comprovante Balcão contém título institucional");

$ticketsLoteHtml = \App\Services\PdfService::gerarEspelhoTicketsLoteHtml([$ticketMock]);
assertTeste(str_contains($ticketsLoteHtml, 'data:image/jpeg;base64,'), "HTML Tickets Lote inclui logotipo nos cartões de tickets");

$ticketIndHtml = \App\Services\PdfService::gerarEspelhoTicketIndividualHtml($ticketMock);
assertTeste(str_contains($ticketIndHtml, 'data:image/jpeg;base64,'), "HTML Ticket Individual inclui logotipo nos cartões");

echo "\n=======================================================\n";
echo "RESULTADO: $testesPassados de $totalTestes testes passaram com sucesso.\n";
echo "=======================================================\n";

if ($testesPassados === $totalTestes) {
    exit(0);
} else {
    exit(1);
}
