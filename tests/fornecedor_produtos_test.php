<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes Automatizados: Vínculo Cadastral Fornecedores x Produtos e Entrada de Estoque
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
    if (strncmp($prefix, $class, $len) !== 0) return;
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

use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\Categoria;
use App\Models\Estoque;

class FornecedorProdutosTest
{
    private \PDO $pdo;
    private int $total = 0;
    private int $aprovados = 0;
    private array $fornecedoresCriados = [];
    private array $produtosCriados = [];

    public function __construct()
    {
        $this->pdo = \Database::getInstance();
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
        echo " TESTES — VÍNCULO CADASTRAL FORNECEDORES x PRODUTOS (MIGRATION 040)\n";
        echo "======================================================================\n\n";

        try {
            $this->testarEstruturaBanco();
            $this->testarVinculoViaFornecedor();
            $this->testarVinculoViaProduto();
            $this->testarMapaEntradaEAutoVinculacao();
            $this->testarRenderizacaoViews();
            $this->testarRotasHttpReais();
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
        return Categoria::criar(['nome' => 'Categoria Teste FP ' . time(), 'ordem_exibicao' => 99, 'ativo' => 1], $this->obterUsuarioAdminId());
    }

    private function testarEstruturaBanco(): void
    {
        echo "1. Validando tabela fornecedor_produtos e chaves estrangeiras...\n";

        $tab = $this->pdo->query("SHOW TABLES LIKE 'fornecedor_produtos'")->fetchAll();
        $this->assert("Tabela 'fornecedor_produtos' existe no MySQL", !empty($tab));

        $cols = $this->pdo->query("SHOW COLUMNS FROM `fornecedor_produtos`")->fetchAll(\PDO::FETCH_COLUMN);
        $this->assert("Colunas fornecedor_id, produto_id e created_at existem", in_array('fornecedor_id', $cols, true) && in_array('produto_id', $cols, true) && in_array('created_at', $cols, true));

        $fks = $this->pdo->query("
            SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'fornecedor_produtos'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $tabelasRef = array_column($fks, 'REFERENCED_TABLE_NAME');
        $this->assert("Chaves estrangeiras apontam para 'fornecedores' e 'produtos'", in_array('fornecedores', $tabelasRef, true) && in_array('produtos', $tabelasRef, true));
    }

    private function testarVinculoViaFornecedor(): void
    {
        echo "\n2. Validando vínculo N:N pelo model Fornecedor...\n";

        $uid = $this->obterUsuarioAdminId();
        $catId = $this->obterCategoriaValidaId();
        $sufixo = (string)time() . rand(100, 999);

        $p1 = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'TSTFP1-' . $sufixo,
            'descricao'      => 'Produto Teste Vínculo 1 ' . $sufixo,
            'preco_venda'    => 5.00,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid);
        $p2 = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'TSTFP2-' . $sufixo,
            'descricao'      => 'Produto Teste Vínculo 2 ' . $sufixo,
            'preco_venda'    => 6.50,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid);

        $this->produtosCriados[] = $p1;
        $this->produtosCriados[] = $p2;

        $nomeForn = 'Distribuidora Teste Vínculo ' . $sufixo;
        $fornId = Fornecedor::salvar([
            'nome_fantasia' => $nomeForn,
            'razao_social'  => $nomeForn . ' Ltda',
            'ativo'         => 1,
            'produtos_ids'  => [$p1, $p2]
        ], $uid);
        $this->fornecedoresCriados[] = $fornId;

        $idsVinculados = Fornecedor::getProdutosIds($fornId);
        $this->assert("Fornecedor::salvar() com produtos_ids vinculou os 2 produtos", count($idsVinculados) === 2 && in_array($p1, $idsVinculados, true) && in_array($p2, $idsVinculados, true));

        $buscaForn = Fornecedor::buscarPorId($fornId);
        $this->assert("Fornecedor::buscarPorId() retorna produtos_ids", is_array($buscaForn['produtos_ids'] ?? null) && count($buscaForn['produtos_ids']) === 2);

        $lista = Fornecedor::listarTodos('1', $nomeForn);
        $this->assert("Fornecedor::listarTodos() retorna total_produtos=2 e produtos_ids", !empty($lista) && (int)$lista[0]['total_produtos'] === 2 && count($lista[0]['produtos_ids']) === 2);

        // Edição sem chave 'produtos_ids' deve preservar vínculos existentes
        Fornecedor::salvar([
            'id'            => $fornId,
            'nome_fantasia' => $nomeForn,
            'razao_social'  => $nomeForn . ' Ltda',
            'telefone'      => '(11) 98888-7777',
            'ativo'         => 1
        ], $uid);
        $idsPosEdicaoSemChave = Fornecedor::getProdutosIds($fornId);
        $this->assert("Edição de fornecedor sem chave produtos_ids preserva os 2 vínculos", count($idsPosEdicaoSemChave) === 2);

        // Edição com 'produtos_ids' => [] deve limpar vínculos
        Fornecedor::salvar([
            'id'            => $fornId,
            'nome_fantasia' => $nomeForn,
            'razao_social'  => $nomeForn . ' Ltda',
            'ativo'         => 1,
            'produtos_ids'  => []
        ], $uid);
        $idsPosLimpeza = Fornecedor::getProdutosIds($fornId);
        $this->assert("Edição de fornecedor com produtos_ids=[] limpa os vínculos", count($idsPosLimpeza) === 0);
    }

    private function testarVinculoViaProduto(): void
    {
        echo "\n3. Validando vínculo bidirecional pelo model Produto...\n";

        $uid = $this->obterUsuarioAdminId();
        $catId = $this->obterCategoriaValidaId();
        $sufixo = (string)time() . rand(100, 999);

        $f1 = Fornecedor::salvar([
            'nome_fantasia' => 'Fornecedor Alpha ' . $sufixo,
            'ativo'         => 1
        ], $uid);
        $f2 = Fornecedor::salvar([
            'nome_fantasia' => 'Fornecedor Beta ' . $sufixo,
            'ativo'         => 1
        ], $uid);
        $this->fornecedoresCriados[] = $f1;
        $this->fornecedoresCriados[] = $f2;

        $prodId = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'TSTPR-' . $sufixo,
            'descricao'      => 'Suco Bidirecional ' . $sufixo,
            'preco_venda'    => 7.00,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid, [$f1]);
        $this->produtosCriados[] = $prodId;

        $fornsProd = Produto::getFornecedoresIds($prodId);
        $this->assert("Produto::criar() vincula fornecedores via 4º parâmetro", $fornsProd === [$f1]);

        $prodBuscado = Produto::buscarPorId($prodId);
        $this->assert("Produto::buscarPorId() retorna fornecedores_ids", ($prodBuscado['fornecedores_ids'] ?? []) === [$f1]);

        Produto::atualizar($prodId, [
            'categoria_id'   => $catId,
            'codigo_interno' => 'TSTPR-' . $sufixo,
            'descricao'      => 'Suco Bidirecional ' . $sufixo,
            'preco_venda'    => 7.50,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid, [$f1, $f2]);

        $fornsAtualizados = Produto::getFornecedoresIds($prodId);
        $this->assert("Produto::atualizar() sincroniza múltiplos fornecedores", count($fornsAtualizados) === 2 && in_array($f1, $fornsAtualizados, true) && in_array($f2, $fornsAtualizados, true));

        $listaProd = Produto::listarTodos(['busca' => 'TSTPR-' . $sufixo]);
        $this->assert("Produto::listarTodos() inclui fornecedores_ids e fornecedores_nomes", !empty($listaProd) && str_contains($listaProd[0]['fornecedores_nomes'] ?? '', 'Fornecedor Alpha') && str_contains($listaProd[0]['fornecedores_nomes'] ?? '', 'Fornecedor Beta'));

        // Chamada de atualizar sem 4º parâmetro (null) preserva vínculos
        Produto::atualizar($prodId, [
            'categoria_id'   => $catId,
            'codigo_interno' => 'TSTPR-' . $sufixo,
            'descricao'      => 'Suco Bidirecional Edit ' . $sufixo,
            'preco_venda'    => 8.00,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid);
        $fornsPreservados = Produto::getFornecedoresIds($prodId);
        $this->assert("Produto::atualizar() sem fornecedoresIds preserva vínculos", count($fornsPreservados) === 2);
    }

    private function testarMapaEntradaEAutoVinculacao(): void
    {
        echo "\n4. Validando mapa de Entrada de Estoque sem histórico prévio e auto-vinculação...\n";

        $uid = $this->obterUsuarioAdminId();
        $catId = $this->obterCategoriaValidaId();
        $sufixo = (string)time() . rand(100, 999);

        $pCadastral = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'TSTMAP1-' . $sufixo,
            'descricao'      => 'Salgado Cadastral ' . $sufixo,
            'preco_venda'    => 9.00,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid);
        $pEntrada = Produto::criar([
            'categoria_id'   => $catId,
            'codigo_interno' => 'TSTMAP2-' . $sufixo,
            'descricao'      => 'Salgado AutoVinc ' . $sufixo,
            'preco_venda'    => 9.50,
            'tipo'           => 'industrializado_continuo'
        ], [], $uid);
        $this->produtosCriados[] = $pCadastral;
        $this->produtosCriados[] = $pEntrada;

        $nomeForn = 'Distribuidora Fernandes Teste ' . $sufixo;
        $fornId = Fornecedor::salvar([
            'nome_fantasia' => $nomeForn,
            'razao_social'  => $nomeForn . ' Comercial',
            'ativo'         => 1,
            'produtos_ids'  => [$pCadastral]
        ], $uid);
        $this->fornecedoresCriados[] = $fornId;

        // Não há nenhuma movimentação em estoque_movimentacoes para este fornecedor ainda!
        $mapa = Estoque::obterMapaProdutosFornecedores();
        $norm = mb_strtolower(trim($nomeForn), 'UTF-8');
        $encontrouCadastral = false;
        foreach ($mapa as $item) {
            if (($item['fornecedor_norm'] ?? '') === $norm && (int)($item['produto_id'] ?? 0) === $pCadastral) {
                $encontrouCadastral = true;
                break;
            }
        }
        $this->assert("Estoque::obterMapaProdutosFornecedores() traz produto vinculado mesmo sem movimentações prévias", $encontrouCadastral);

        // Agora dá entrada no estoque de um segundo produto selecionando pelo nome fantasia do fornecedor
        Estoque::darEntradaLoteManual([
            ['produto_id' => $pEntrada, 'quantidade' => 5, 'preco_custo' => 4.00]
        ], $nomeForn, 'DOC-TESTE-' . $sufixo, 'Teste auto-vínculo', $uid);

        $produtosDoForn = Fornecedor::getProdutosIds($fornId);
        $this->assert("Estoque::darEntradaLoteManual() auto-vincula o produto ao fornecedor em fornecedor_produtos", in_array($pEntrada, $produtosDoForn, true) && in_array($pCadastral, $produtosDoForn, true));
    }

    private function testarRenderizacaoViews(): void
    {
        echo "\n5. Validando renderização das views atualizadas...\n";

        $baseUrl = '';
        $csrf_field = '<input type="hidden" name="csrf_token" value="test">';
        $csrf_token = 'test';

        // 5.1 View admin/fornecedores.php
        $fornecedores = [
            [
                'id'                  => 1,
                'nome_fantasia'       => 'Fornecedor Render Teste',
                'razao_social'        => 'Fornecedor Render Ltda',
                'cnpj_cpf'            => '12.345.678/0001-90',
                'telefone'            => '(11) 99999-0000',
                'email'               => 'forn@teste.com',
                'contato_responsavel' => 'Ana',
                'ativo'               => 1,
                'produtos_ids'        => [10],
                'produtos_ids_csv'    => '10',
                'produtos_nomes'      => 'Coxinha Assada',
                'total_produtos'      => 1
            ]
        ];
        $produtosCatalogo = [
            ['id' => 10, 'codigo_interno' => 'COX01', 'descricao' => 'Coxinha Assada', 'categoria_nome' => 'Salgados Assados']
        ];
        $jaFiltrado = true;
        $totalRegistros = 1;
        $totalAtivos = 1;
        $totalGeral = 1;
        $totalPaginas = 1;
        $paginaAtual = 1;
        $busca = '';
        $status = '';

        ob_start();
        include __DIR__ . '/../app/views/admin/fornecedores.php';
        $htmlForn = ob_get_clean();

        $this->assert("View admin/fornecedores.php exibe contagem '1 produto vinculado'", str_contains($htmlForn, '1 produto vinculado'));
        $this->assert("View admin/fornecedores.php possui seção 'Produtos Fornecidos' e checkbox de produtos", str_contains($htmlForn, 'Produtos Fornecidos') && str_contains($htmlForn, 'name="produtos[]"') && str_contains($htmlForn, 'name="sincronizar_produtos"'));

        // 5.2 View admin/produtos.php
        $produtos = [
            [
                'id'                        => 10,
                'codigo_interno'            => 'COX01',
                'descricao'                 => 'Coxinha Assada',
                'categoria_id'              => 1,
                'categoria_nome'            => 'Salgados Assados',
                'turno_disponibilidade'     => 'ambos',
                'preco_venda'               => 8.50,
                'tipo'                      => 'salgado_diario',
                'fracionado_salgado_grande' => 0,
                'estoque_atual'             => 10,
                'estoque_minimo'            => 5,
                'status_pausa'              => 'ativo',
                'foto_url'                  => null,
                'alergenos_nomes'           => '',
                'alergenos_ids'             => '',
                'fornecedores_ids'          => '1',
                'fornecedores_nomes'        => 'Fornecedor Render Teste'
            ]
        ];
        $categorias = [['id' => 1, 'nome' => 'Salgados Assados']];
        $alergenos = [];
        $filtros = [];

        ob_start();
        include __DIR__ . '/../app/views/admin/produtos.php';
        $htmlProd = ob_get_clean();

        $this->assert("View admin/produtos.php exibe fornecedores vinculados na listagem", str_contains($htmlProd, 'Fornecedor: Fornecedor Render Teste'));
        $this->assert("View admin/produtos.php possui seção 'Fornecedores Vinculados' e checkboxes no modal", str_contains($htmlProd, 'Fornecedores Vinculados') && str_contains($htmlProd, 'name="fornecedores[]"') && str_contains($htmlProd, 'name="sincronizar_fornecedores"'));

        // 5.3 View estoque/entrada.php
        $fornecedores = ['Fornecedor Render Teste'];
        $mapaFornecedores = [
            ['fornecedor_norm' => 'fornecedor render teste', 'fornecedor_nome' => 'Fornecedor Render Teste', 'produto_id' => 10]
        ];
        $produtoPreSel = null;

        ob_start();
        include __DIR__ . '/../app/views/estoque/entrada.php';
        $htmlEntrada = ob_get_clean();

        $this->assert("View estoque/entrada.php injeta mapaFornecedoresProdutos com vínculo cadastral", str_contains($htmlEntrada, 'mapaFornecedoresProdutos') && str_contains($htmlEntrada, 'fornecedor render teste'));
    }

    private function testarRotasHttpReais(): void
    {
        echo "\n6. Validando rotas HTTP reais (/admin/fornecedores, /admin/produtos, /estoque/entrada)...\n";

        if (!function_exists('curl_init')) {
            $this->assert("Extensão cURL disponível", false);
            return;
        }

        $cookieFile = tempnam(sys_get_temp_dir(), 'fp_web_cookie_');
        $req = function (string $url, string $method = 'GET', array $data = []) use ($cookieFile): array {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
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
        $csrf = $m[1] ?? '';

        $loginResp = $req('http://localhost/login', 'POST', [
            'csrf_token'  => $csrf,
            'tipo_acesso' => 'equipe',
            'usuario'     => 'admin',
            'senha'       => 'Admin@123'
        ]);
        $this->assert("Login administrativo HTTP funcionou", $loginResp['code'] === 302 && str_contains($loginResp['headers'], 'admin'));

        $rForn = $req('http://localhost/admin/fornecedores?filtrar=1');
        $this->assert("HTTP GET /admin/fornecedores?filtrar=1 retorna 200 com Produtos Fornecidos", $rForn['code'] === 200 && str_contains($rForn['body'], 'Produtos Fornecidos') && !str_contains($rForn['body'], 'SQLSTATE'));

        $rProd = $req('http://localhost/admin/produtos');
        $this->assert("HTTP GET /admin/produtos retorna 200 com Fornecedores Vinculados", $rProd['code'] === 200 && str_contains($rProd['body'], 'Fornecedores Vinculados') && !str_contains($rProd['body'], 'SQLSTATE'));

        $rEnt = $req('http://localhost/estoque/entrada');
        $this->assert("HTTP GET /estoque/entrada retorna 200 com mapaFornecedoresProdutos", $rEnt['code'] === 200 && str_contains($rEnt['body'], 'mapaFornecedoresProdutos') && !str_contains($rEnt['body'], 'SQLSTATE'));

        @unlink($cookieFile);
    }

    private function teardown(): void
    {
        try {
            if (!empty($this->produtosCriados)) {
                $placeholders = implode(',', array_fill(0, count($this->produtosCriados), '?'));
                $this->pdo->prepare("DELETE FROM estoque_movimentacoes WHERE produto_id IN ({$placeholders})")->execute($this->produtosCriados);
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

$test = new FornecedorProdutosTest();
$test->run();
