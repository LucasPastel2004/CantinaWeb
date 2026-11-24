<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados: Emissão de Recibo a Fornecedores com
 * Produtos Vinculados (Múltipla Escolha), Abertura em Nova Aba e Botão Fechar.
 */

namespace Tests;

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
    $parts = explode('\\', $relativeClass);
    $className = array_pop($parts);
    $subDir = strtolower(implode('/', $parts));
    $file = $baseDir . ($subDir !== '' ? $subDir . '/' : '') . $className . '.php';
    if (file_exists($file)) {
        require_once $file;
        return;
    }
    $fallback = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($fallback)) {
        require_once $fallback;
    }
});

use App\Models\Categoria;
use App\Models\Fornecedor;
use App\Models\FornecedorRecibo;
use App\Models\Produto;

class ReciboFornecedorProdutosEAbaTest
{
    private \PDO $pdo;
    private int $total = 0;
    private int $aprovados = 0;
    private string $sufixo = '';
    private array $recibosCriados = [];
    private array $fornecedoresCriados = [];
    private array $produtosCriados = [];

    public function __construct()
    {
        $this->pdo = \Database::getInstance();
        $this->sufixo = (string)time() . rand(100, 999);
    }

    private function assert(string $descricao, bool $condicao): void
    {
        $this->total++;
        if ($condicao) {
            $this->aprovados++;
            echo "  [PASS] {$descricao}\n";
        } else {
            echo "  [FAIL] {$descricao}\n";
        }
    }

    public function run(): void
    {
        echo "\n======================================================================\n";
        echo " TESTES — RECIBO COM PRODUTOS VINCULADOS, NOVA ABA E BOTÃO FECHAR\n";
        echo "======================================================================\n\n";

        try {
            $this->testarSchemaBanco();
            $this->testarModelosEFormatacao();
            $this->testarViewEJavaScript();
            $this->testarFluxoHttpCompleto();
        } finally {
            $this->teardown();
        }

        echo "\n----------------------------------------------------------------------\n";
        echo " RESULTADO: {$this->aprovados}/{$this->total} testes aprovados.\n";
        echo "----------------------------------------------------------------------\n\n";

        if ($this->aprovados !== $this->total) {
            exit(1);
        }
    }

    private function obterUsuarioAdminId(): int
    {
        $row = $this->pdo->query("SELECT id FROM usuarios WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        return (int)($row['id'] ?? 1);
    }

    private function obterCategoriaValidaId(): int
    {
        $cats = Categoria::listarTodas(false);
        if (!empty($cats)) {
            return (int)$cats[0]['id'];
        }
        return Categoria::criar(['nome' => 'Categoria Teste Recibo ' . time(), 'ordem_exibicao' => 99, 'ativo' => 1], $this->obterUsuarioAdminId());
    }

    private function testarSchemaBanco(): void
    {
        echo "1. Validando schema de fornecedor_recibos...\n";
        $col = $this->pdo->query("SHOW COLUMNS FROM `fornecedor_recibos` LIKE 'descricao'")->fetch(\PDO::FETCH_ASSOC);
        $tipo = strtolower((string)($col['Type'] ?? ''));
        $this->assert("Coluna fornecedor_recibos.descricao é do tipo TEXT", $tipo === 'text');
    }

    private function testarModelosEFormatacao(): void
    {
        echo "\n2. Validando FornecedorRecibo::formatarDescricaoProdutos() e Fornecedor::listarProdutosVinculados()...\n";

        $this->assert("Lista vazia retorna string vazia", FornecedorRecibo::formatarDescricaoProdutos([]) === '');
        $this->assert("1 produto formata com 'Fornecimento de X'", FornecedorRecibo::formatarDescricaoProdutos(['Coxinha Assada']) === 'Fornecimento de Coxinha Assada');
        $this->assert("2 produtos formata com 'Fornecimento de X e Y'", FornecedorRecibo::formatarDescricaoProdutos(['Coxinha Assada', 'Suco Natural']) === 'Fornecimento de Coxinha Assada e Suco Natural');
        $this->assert("3+ produtos formata com vírgulas, 'e' e deduplicação", FornecedorRecibo::formatarDescricaoProdutos(['Coxinha', 'Pastel', 'Suco', 'Coxinha']) === 'Fornecimento de Coxinha, Pastel e Suco');

        $uid = $this->obterUsuarioAdminId();
        $catId = $this->obterCategoriaValidaId();
        $sufixo = $this->sufixo;

        $p1 = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'RECP1-' . $sufixo,
            'descricao'      => 'Salgado Assado Integral Especial Linha Escolar Premium ' . $sufixo,
            'preco_venda'    => 7.50,
            'tipo'           => 'salgado_diario'
        ], [], $uid);
        $p2 = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'RECP2-' . $sufixo,
            'descricao'      => 'Bolo Caseiro Artesanal Sem Lactose Embalagem Individual ' . $sufixo,
            'preco_venda'    => 8.00,
            'tipo'           => 'salgado_diario'
        ], [], $uid);
        $p3 = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'RECP3-' . $sufixo,
            'descricao'      => 'Suco Natural Integral de Uva Sem Adicao de Acucar 300ml ' . $sufixo,
            'preco_venda'    => 6.50,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid);
        $pNaoVinculado = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'RECPNV-' . $sufixo,
            'descricao'      => 'Produto De Terceiro Nao Vinculado ' . $sufixo,
            'preco_venda'    => 5.00,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid);

        $this->produtosCriados = [$p1, $p2, $p3, $pNaoVinculado];

        $nomeForn = 'Fornecedor Produtos Recibo ' . $sufixo;
        $fornId = Fornecedor::salvar([
            'nome_fantasia' => $nomeForn,
            'razao_social'  => $nomeForn . ' Ltda',
            'ativo'         => 1,
            'produtos_ids'  => [$p1, $p2, $p3]
        ], $uid);
        $this->fornecedoresCriados[] = $fornId;

        $vinculados = Fornecedor::listarProdutosVinculados($fornId);
        $this->assert("Fornecedor::listarProdutosVinculados() retorna os 3 produtos com categoria", count($vinculados) === 3 && isset($vinculados[0]['codigo_interno'], $vinculados[0]['descricao'], $vinculados[0]['categoria_nome']));

        $lista = Fornecedor::listarTodos('1', $nomeForn);
        $this->assert("Fornecedor::listarTodos() inclui produtos_vinculados completos", !empty($lista) && count($lista[0]['produtos_vinculados'] ?? []) === 3);
    }

    private function testarViewEJavaScript(): void
    {
        echo "\n3. Validando estrutura das views de fornecedores e recibo A4...\n";

        $fornView = file_get_contents(__DIR__ . '/../app/views/admin/fornecedores.php');
        $pdfView = file_get_contents(__DIR__ . '/../app/views/admin/recibo_fornecedor_pdf.php');

        $atalhosAntigos = [
            'aplicarAtalhoRecibo',
            'Pagamento Salgado',
            'Pagamento Cupcake',
            'Fornecimento de Pães',
            'Bebidas & Sucos',
            'Doces & Sobremesas',
        ];
        $semAtalhos = true;
        foreach ($atalhosAntigos as $termo) {
            if (str_contains($fornView, $termo)) {
                $semAtalhos = false;
                break;
            }
        }
        $this->assert("Atalhos antigos e aplicarAtalhoRecibo() foram removidos de fornecedores.php", $semAtalhos);
        $this->assert("Modal possui seleção múltipla com mapaProdutosPorFornecedorRecibo e produtos_ids[]", str_contains($fornView, 'mapaProdutosPorFornecedorRecibo') && str_contains($fornView, 'renderizarProdutosReciboFornecedor') && str_contains($fornView, 'name="produtos_ids[]"'));
        $this->assert("Submissão AJAX abre nova aba sincronamente com window.open('about:blank', '_blank')", str_contains($fornView, "window.open('about:blank', '_blank')") && str_contains($fornView, 'X-Requested-With'));
        $this->assert("Views não contêm chamadas nativas alert()", !preg_match('/(?<!\.)\balert\s*\(/', $fornView) && !preg_match('/(?<!\.)\balert\s*\(/', $pdfView));
        $this->assert("Espelho recibo_fornecedor_pdf.php usa fecharJanela() em vez de onclick=\"window.close()\"", str_contains($pdfView, 'onclick="fecharJanela()"') && str_contains($pdfView, 'function fecharJanela()') && !str_contains($pdfView, 'onclick="window.close()"'));

        $baseUrl = '';
        $csrf_field = '<input type="hidden" name="csrf_token" value="test">';
        $csrf_token = 'test';
        $fornecedores = [];
        $todosFornecedoresAtivos = [
            [
                'id'                  => 999,
                'nome_fantasia'       => 'Fornecedor Render Direto',
                'cnpj_cpf'            => '12.345.678/0001-00',
                'produtos_vinculados' => [
                    ['id' => 10, 'codigo_interno' => 'COX01', 'descricao' => 'Coxinha Assada', 'categoria_nome' => 'Salgados']
                ]
            ]
        ];
        $produtosCatalogo = [];
        $jaFiltrado = false;
        $totalRegistros = 0;
        $totalAtivos = 1;
        $totalGeral = 1;
        $totalPaginas = 1;
        $paginaAtual = 1;
        $busca = '';
        $status = '';

        ob_start();
        include __DIR__ . '/../app/views/admin/fornecedores.php';
        $htmlInclude = ob_get_clean();
        $this->assert("Include direto da view fornecedores.php serializa mapaProdutosPorFornecedorRecibo", str_contains($htmlInclude, 'Coxinha Assada') && str_contains($htmlInclude, 'Fornecedor Render Direto'));
    }

    private function testarFluxoHttpCompleto(): void
    {
        echo "\n4. Validando fluxo HTTP real (AJAX JSON, validação de vínculos, TEXT > 200 e impressão)...\n";

        if (!function_exists('curl_init')) {
            $this->assert("Extensão cURL disponível", false);
            return;
        }

        $uid = $this->obterUsuarioAdminId();
        $sufixo = $this->sufixo;
        $fornComId = $this->fornecedoresCriados[0];
        $p1 = $this->produtosCriados[0];
        $p2 = $this->produtosCriados[1];
        $p3 = $this->produtosCriados[2];
        $pNaoVinculado = $this->produtosCriados[3];

        $fornSemId = Fornecedor::salvar([
            'nome_fantasia' => 'Fornecedor Sem Vinculo ' . $sufixo,
            'razao_social'  => 'Fornecedor Sem Vinculo Ltda',
            'ativo'         => 1,
            'produtos_ids'  => []
        ], $uid);
        $this->fornecedoresCriados[] = $fornSemId;

        $cookieFile = tempnam(sys_get_temp_dir(), 'rec_aba_cookie_');
        $req = function (string $url, string $method = 'GET', array $data = [], array $headers = []) use ($cookieFile): array {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
            if (!empty($headers)) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }
            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            }
            $resp = (string)curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $hdrSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            curl_close($ch);
            return ['code' => $code, 'headers' => substr($resp, 0, $hdrSize), 'body' => substr($resp, $hdrSize)];
        };

        $loginPage = $req('http://localhost/login');
        preg_match('/name="csrf_token" value="([^"]+)"/', $loginPage['body'], $m);
        $csrfLogin = $m[1] ?? '';

        $loginResp = $req('http://localhost/login', 'POST', [
            'csrf_token'  => $csrfLogin,
            'tipo_acesso' => 'equipe',
            'usuario'     => 'admin',
            'senha'       => 'Admin@123'
        ]);
        $this->assert("Login administrativo HTTP funcionou", $loginResp['code'] === 302 && str_contains($loginResp['headers'], 'admin'));

        $pageForn = $req('http://localhost/admin/fornecedores?filtrar=1');
        preg_match('/name="csrf_token" value="([^"]+)"/', $pageForn['body'], $mForn);
        $csrf = $mForn[1] ?? $csrfLogin;

        $this->assert(
            "HTTP GET /admin/fornecedores?filtrar=1 exibe lista de produtos vinculados sem atalhos antigos",
            $pageForn['code'] === 200
                && str_contains($pageForn['body'], 'mapaProdutosPorFornecedorRecibo')
                && str_contains($pageForn['body'], 'RECP1-' . $sufixo)
                && !str_contains($pageForn['body'], 'aplicarAtalhoRecibo')
                && !str_contains($pageForn['body'], 'Pagamento Salgado')
        );

        $ajaxHeaders = ['X-Requested-With: XMLHttpRequest', 'Accept: application/json'];

        // A: fornecedor com vínculos, nenhum produto marcado
        $respSemProduto = $req('http://localhost/admin/fornecedores/recibo/salvar', 'POST', [
            'csrf_token'            => $csrf,
            'origem_modal_produtos' => '1',
            'fornecedor_id'         => $fornComId,
            'data_pagamento'        => '2026-11-24',
            'valor'                 => '50,00',
            'forma_pagamento'       => 'pix',
            'imprimir_direto'       => '1'
        ], $ajaxHeaders);
        $jsonSemProduto = json_decode($respSemProduto['body'], true);
        $this->assert(
            "AJAX rejeita (HTTP 422) quando fornecedor tem vínculos e nenhum produto foi marcado",
            $respSemProduto['code'] === 422 && is_array($jsonSemProduto) && ($jsonSemProduto['sucesso'] ?? true) === false
        );

        // B: produto enviado não pertence ao fornecedor
        $respNaoVinculado = $req('http://localhost/admin/fornecedores/recibo/salvar', 'POST', [
            'csrf_token'            => $csrf,
            'origem_modal_produtos' => '1',
            'fornecedor_id'         => $fornComId,
            'data_pagamento'        => '2026-11-24',
            'valor'                 => '50,00',
            'forma_pagamento'       => 'pix',
            'produtos_ids'          => [$pNaoVinculado],
            'imprimir_direto'       => '1'
        ], $ajaxHeaders);
        $jsonNaoVinculado = json_decode($respNaoVinculado['body'], true);
        $this->assert(
            "AJAX rejeita (HTTP 422) quando produto enviado não está vinculado ao fornecedor",
            $respNaoVinculado['code'] === 422 && is_array($jsonNaoVinculado) && ($jsonNaoVinculado['sucesso'] ?? true) === false
        );

        // C: 1 produto selecionado
        $respUm = $req('http://localhost/admin/fornecedores/recibo/salvar', 'POST', [
            'csrf_token'            => $csrf,
            'origem_modal_produtos' => '1',
            'fornecedor_id'         => $fornComId,
            'data_pagamento'        => '2026-11-24',
            'valor'                 => '120,50',
            'forma_pagamento'       => 'pix',
            'produtos_ids'          => [$p1],
            'imprimir_direto'       => '1'
        ], $ajaxHeaders);
        $jsonUm = json_decode($respUm['body'], true);
        $idUm = (int)($jsonUm['recibo_id'] ?? 0);
        if ($idUm > 0) {
            $this->recibosCriados[] = $idUm;
        }
        $reciboUm = $idUm > 0 ? FornecedorRecibo::buscarPorId($idUm) : null;
        $this->assert(
            "AJAX emite recibo com 1 produto vinculado e retorna imprimir_url JSON",
            $respUm['code'] === 200
                && !empty($jsonUm['sucesso'])
                && ($jsonUm['imprimir_direto'] ?? false) === true
                && str_ends_with((string)($jsonUm['imprimir_url'] ?? ''), "/admin/fornecedores/recibo/{$idUm}/imprimir")
                && $reciboUm !== null
                && str_starts_with((string)$reciboUm['descricao'], 'Fornecimento de ')
                && str_contains((string)$reciboUm['descricao'], 'Salgado Assado Integral Especial')
        );

        // D: múltiplos produtos (> 200 chars) + tentativa de injetar produto não vinculado misturado
        $respMulti = $req('http://localhost/admin/fornecedores/recibo/salvar', 'POST', [
            'csrf_token'            => $csrf,
            'origem_modal_produtos' => '1',
            'fornecedor_id'         => $fornComId,
            'data_pagamento'        => '2026-11-24',
            'valor'                 => '345,00',
            'forma_pagamento'       => 'dinheiro',
            'produtos_ids'          => [$p1, $p2, $p3, $pNaoVinculado],
            'imprimir_direto'       => '1'
        ], $ajaxHeaders);
        $jsonMulti = json_decode($respMulti['body'], true);
        $idMulti = (int)($jsonMulti['recibo_id'] ?? 0);
        if ($idMulti > 0) {
            $this->recibosCriados[] = $idMulti;
        }
        $reciboMulti = $idMulti > 0 ? FornecedorRecibo::buscarPorId($idMulti) : null;
        $descMulti = (string)($reciboMulti['descricao'] ?? '');
        $this->assert(
            "AJAX emite recibo com múltiplos produtos (>200 chars sem truncar) e filtra item não vinculado",
            $respMulti['code'] === 200
                && !empty($jsonMulti['sucesso'])
                && mb_strlen($descMulti, 'UTF-8') > 200
                && str_contains($descMulti, 'Salgado Assado Integral Especial')
                && str_contains($descMulti, 'Bolo Caseiro Artesanal Sem Lactose')
                && str_contains($descMulti, 'Suco Natural Integral de Uva')
                && !str_contains($descMulti, 'Produto De Terceiro Nao Vinculado')
        );

        // E: fornecedor sem produtos vinculados usando descrição de contingência
        $respSemVinc = $req('http://localhost/admin/fornecedores/recibo/salvar', 'POST', [
            'csrf_token'            => $csrf,
            'origem_modal_produtos' => '1',
            'fornecedor_id'         => $fornSemId,
            'data_pagamento'        => '2026-11-24',
            'valor'                 => '80,00',
            'forma_pagamento'       => 'pix',
            'descricao'             => 'Pagamento de frete avulso teste ' . $sufixo,
            'imprimir_direto'       => '0'
        ], $ajaxHeaders);
        $jsonSemVinc = json_decode($respSemVinc['body'], true);
        $idSemVinc = (int)($jsonSemVinc['recibo_id'] ?? 0);
        if ($idSemVinc > 0) {
            $this->recibosCriados[] = $idSemVinc;
        }
        $reciboSemVinc = $idSemVinc > 0 ? FornecedorRecibo::buscarPorId($idSemVinc) : null;
        $this->assert(
            "AJAX emite recibo com descrição manual de contingência para fornecedor sem vínculos",
            $respSemVinc['code'] === 200
                && !empty($jsonSemVinc['sucesso'])
                && ($jsonSemVinc['imprimir_direto'] ?? true) === false
                && $reciboSemVinc !== null
                && $reciboSemVinc['descricao'] === 'Pagamento de frete avulso teste ' . $sufixo
        );

        // F: espelho de impressão A4 do recibo múltiplo
        $pagePrint = $req("http://localhost/admin/fornecedores/recibo/{$idMulti}/imprimir");
        $this->assert(
            "Espelho A4 do recibo exibe os produtos escolhidos e usa fecharJanela() no botão Fechar",
            $pagePrint['code'] === 200
                && str_contains($pagePrint['body'], 'Salgado Assado Integral Especial')
                && str_contains($pagePrint['body'], 'Suco Natural Integral de Uva')
                && str_contains($pagePrint['body'], 'onclick="fecharJanela()"')
                && str_contains($pagePrint['body'], 'function fecharJanela()')
                && !str_contains($pagePrint['body'], 'onclick="window.close()"')
        );

        @unlink($cookieFile);
    }

    private function teardown(): void
    {
        try {
            if (!empty($this->recibosCriados)) {
                $placeholders = implode(',', array_fill(0, count($this->recibosCriados), '?'));
                $this->pdo->prepare("DELETE FROM fornecedor_recibos WHERE id IN ({$placeholders})")->execute($this->recibosCriados);
            }
            if (!empty($this->produtosCriados)) {
                $placeholders = implode(',', array_fill(0, count($this->produtosCriados), '?'));
                $this->pdo->prepare("DELETE FROM logs_auditoria WHERE tabela_afetada = 'produtos' AND registro_id IN ({$placeholders})")->execute($this->produtosCriados);
                $this->pdo->prepare("DELETE FROM fornecedor_produtos WHERE produto_id IN ({$placeholders})")->execute($this->produtosCriados);
                $this->pdo->prepare("DELETE FROM produtos WHERE id IN ({$placeholders})")->execute($this->produtosCriados);
            }
            if (!empty($this->fornecedoresCriados)) {
                $placeholders = implode(',', array_fill(0, count($this->fornecedoresCriados), '?'));
                $this->pdo->prepare("DELETE FROM fornecedor_produtos WHERE fornecedor_id IN ({$placeholders})")->execute($this->fornecedoresCriados);
                $this->pdo->prepare("DELETE FROM fornecedores WHERE id IN ({$placeholders})")->execute($this->fornecedoresCriados);
            }
        } catch (\Throwable $e) {
            echo "  [WARN] Falha parcial no teardown: " . $e->getMessage() . "\n";
        }
    }
}

$test = new ReciboFornecedorProdutosEAbaTest();
$test->run();
