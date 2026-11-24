<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Suíte de Testes: Categorias Reais de Despesas Operacionais
 *
 * Valida a migração 042 (ENUM MySQL), o modelo DespesaOperacional,
 * os selects do filtro e do modal em /financeiro/despesas (sem exemplos entre parênteses)
 * e a totalização e exibição das 5 categorias reais nos relatórios DRE e gráficos.
 */

declare(strict_types=1);

define('CANTINA_SISTEMA', true);
define('CANTINA_TEST_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(function (string $class): void {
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

use App\Core\RBAC;
use App\Core\Session;
use App\Controllers\DespesasController;
use App\Controllers\DreController;
use App\Models\DespesaOperacional;
use App\Models\Dre;

class DespesasCategoriasReaisTest
{
    private \PDO $pdo;
    private int $total = 0;
    private int $pass = 0;
    private ?int $adminId = null;

    private array $esperadas = [
        'pagamento_fornecedores' => 'Pagamento Fornecedores',
        'repasse_escola'         => 'Repasse Escola',
        'embalagens'             => 'Embalagens',
        'compra_mercado'         => 'Compra Mercado',
        'bebidas'                => 'Bebidas',
    ];

    private array $antigas = [
        'administrativa',
        'pessoal',
        'vendas',
        'financeira',
        'manutencao',
        'outras',
    ];

    public function __construct()
    {
        $this->pdo = Database::getInstance();
        $admin = $this->pdo->query("SELECT id FROM usuarios WHERE perfil = 'administrador' AND deleted_at IS NULL LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $this->adminId = $admin ? (int)$admin['id'] : null;
    }

    private function assert(bool $condicao, string $mensagem): void
    {
        $this->total++;
        if ($condicao) {
            $this->pass++;
            echo "  [OK] {$mensagem}\n";
        } else {
            echo "  [FAIL] {$mensagem}\n";
        }
    }

    public function executar(): void
    {
        echo "====================================================================\n";
        echo "   TESTES DAS CATEGORIAS REAIS DE DESPESAS OPERACIONAIS\n";
        echo "====================================================================\n\n";

        $this->testarSchemaBanco();
        $this->testarModeloCategorias();
        $this->testarCrudERejeicaoAntigas();
        $this->testarViewDespesasSelectsLimpos();
        $this->testarIntegracaoDreERelatorios();

        echo "\n--------------------------------------------------------------------\n";
        echo " RESULTADO FINAL: {$this->pass} / {$this->total} asserções aprovadas\n";
        echo "--------------------------------------------------------------------\n";

        if ($this->pass === $this->total) {
            echo "STATUS: [PASS] 100% DAS ASSERÇÕES APROVADAS!\n";
            exit(0);
        }

        echo "STATUS: [FAIL] Existem asserções com falha.\n";
        exit(1);
    }

    private function testarSchemaBanco(): void
    {
        echo "[1] Validando schema MySQL de despesas_operacionais.categoria...\n";

        $stmt = $this->pdo->query("SHOW COLUMNS FROM `despesas_operacionais` LIKE 'categoria'");
        $col = $stmt->fetch(\PDO::FETCH_ASSOC);

        $this->assert(is_array($col) && !empty($col), "Coluna 'categoria' localizada em despesas_operacionais.");
        $this->assert(
            ($col['Type'] ?? '') === "enum('pagamento_fornecedores','repasse_escola','embalagens','compra_mercado','bebidas')",
            "ENUM da coluna 'categoria' contém exatamente as 5 categorias reais na ordem oficial."
        );
        $this->assert(
            ($col['Default'] ?? '') === 'pagamento_fornecedores',
            "Valor padrão da coluna 'categoria' atualizado para 'pagamento_fornecedores'."
        );
    }

    private function testarModeloCategorias(): void
    {
        echo "\n[2] Validando DespesaOperacional::getCategorias() e getNomeCategoria()...\n";

        $categorias = DespesaOperacional::getCategorias();
        $this->assert($categorias === $this->esperadas, "getCategorias() retorna exatamente as 5 categorias reais na ordem esperada.");

        foreach ($this->esperadas as $chave => $rotulo) {
            $this->assert(
                !str_contains($rotulo, '(') && !str_contains($rotulo, ')'),
                "Rótulo '{$rotulo}' não contém exemplos entre parênteses."
            );
            $this->assert(
                DespesaOperacional::getNomeCategoria($chave) === $rotulo,
                "getNomeCategoria('{$chave}') retorna '{$rotulo}'."
            );
        }
    }

    private function testarCrudERejeicaoAntigas(): void
    {
        echo "\n[3] Validando persistência das 5 categorias e rejeição das 6 categorias antigas...\n";

        $model = new DespesaOperacional();
        $idsCriados = [];
        $stmtDelete = $this->pdo->prepare("DELETE FROM `despesas_operacionais` WHERE `id` = :id");

        try {
            foreach ($this->esperadas as $chave => $rotulo) {
                $id = $model->criar([
                    'categoria'           => $chave,
                    'descricao'           => "Teste categoria {$rotulo}",
                    'valor'               => 45.90,
                    'competencia_mes_ano' => '2027-02',
                    'data_vencimento'     => '2027-02-15',
                    'status'              => DespesaOperacional::STATUS_PENDENTE,
                ], $this->adminId);

                $idsCriados[] = $id;
                $registro = $model->buscarPorId($id);
                $this->assert($id > 0 && is_array($registro) && $registro['categoria'] === $chave, "Despesa criada e lida com categoria '{$chave}'.");
            }

            foreach ($this->antigas as $catAntiga) {
                $rejeitou = false;
                try {
                    $model->criar([
                        'categoria'           => $catAntiga,
                        'descricao'           => "Teste categoria antiga {$catAntiga}",
                        'valor'               => 20.00,
                        'competencia_mes_ano' => '2027-02',
                        'data_vencimento'     => '2027-02-15',
                    ], $this->adminId);
                } catch (\InvalidArgumentException $e) {
                    $rejeitou = true;
                }
                $this->assert($rejeitou, "Categoria antiga '{$catAntiga}' foi rejeitada com InvalidArgumentException.");
            }
        } finally {
            foreach ($idsCriados as $idExcluir) {
                $stmtDelete->execute([':id' => $idExcluir]);
            }
        }
    }

    private function testarViewDespesasSelectsLimpos(): void
    {
        echo "\n[4] Validando selects do filtro e do modal em /financeiro/despesas...\n";

        Session::start();
        Session::set('_auth_user_id', $this->adminId ?: 1);
        Session::set('_auth_role', RBAC::ROLE_ADMINISTRADOR);

        $_GET = [];
        $controller = new DespesasController();
        ob_start();
        $controller->index();
        $html = ob_get_clean();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        // Select do filtro
        $opcoesFiltro = [];
        foreach ($xpath->query("//form//select[@name='categoria']/option") as $opt) {
            $val = trim((string)$opt->getAttribute('value'));
            if ($val !== '') {
                $opcoesFiltro[$val] = trim(preg_replace('/\s+/', ' ', (string)$opt->textContent));
            }
        }
        $this->assert($opcoesFiltro === $this->esperadas, "Select de filtro de categoria contém exatamente as 5 categorias novas e nenhuma antiga.");

        // Select do modal de lançamento/edição
        $opcoesModal = [];
        foreach ($xpath->query("//select[@id='despesaCategoria']/option") as $opt) {
            $val = trim((string)$opt->getAttribute('value'));
            if ($val !== '') {
                $opcoesModal[$val] = trim(preg_replace('/\s+/', ' ', (string)$opt->textContent));
            }
        }
        $this->assert($opcoesModal === $this->esperadas, "Select do modal (#despesaCategoria) contém exatamente as 5 categorias novas apenas com o nome limpo.");

        foreach ($opcoesModal as $val => $texto) {
            $this->assert(
                !str_contains($texto, '(') && !str_contains($texto, ')'),
                "Opção '{$texto}' no modal não exibe exemplos entre parênteses."
            );
        }

        $exemplosProibidos = [
            'Energia, Água',
            'Salários, Encargos',
            'Marketing, Embalagens',
            'Tarifas Bancárias',
            'Consertos de Frezer',
            'Outras Despesas',
        ];
        foreach ($exemplosProibidos as $exemplo) {
            $this->assert(!str_contains($html, $exemplo), "HTML de /financeiro/despesas não contém texto antigo '{$exemplo}'.");
        }
    }

    private function testarIntegracaoDreERelatorios(): void
    {
        echo "\n[5] Validando integração das 5 categorias no DRE (Model, Texto A4, Gráfico A4 e CSV)...\n";

        $model = new DespesaOperacional();
        $idsCriados = [];
        $stmtDelete = $this->pdo->prepare("DELETE FROM `despesas_operacionais` WHERE `id` = :id");

        $valoresPorCategoria = [
            'pagamento_fornecedores' => 100.00,
            'repasse_escola'         => 200.00,
            'embalagens'             => 50.00,
            'compra_mercado'         => 150.00,
            'bebidas'                => 80.00,
        ];

        try {
            foreach ($valoresPorCategoria as $cat => $valor) {
                $idsCriados[] = $model->criar([
                    'categoria'           => $cat,
                    'descricao'           => "Despesa DRE {$cat} 2027-01",
                    'valor'               => $valor,
                    'competencia_mes_ano' => '2027-01',
                    'data_vencimento'     => '2027-01-15',
                    'data_pagamento'      => '2027-01-15',
                    'status'              => DespesaOperacional::STATUS_PAGO,
                    'forma_pagamento'     => 'Pix',
                ], $this->adminId);
            }

            $dre = new Dre();
            $comp = $dre->calcularCompetencia('2027-01');
            $periodo = $dre->calcularPeriodo('2027-01-01', '2027-01-31');
            $graficos = $dre->obterDadosGraficos(2027, '2027-01-01', '2027-01-31');

            $this->assert(abs((float)$comp['despesas_pagamento_fornecedores'] - 100.00) < 0.01, "DRE Competência apura despesas_pagamento_fornecedores = 100.00.");
            $this->assert(abs((float)$comp['despesas_repasse_escola'] - 200.00) < 0.01, "DRE Competência apura despesas_repasse_escola = 200.00.");
            $this->assert(abs((float)$comp['despesas_embalagens'] - 50.00) < 0.01, "DRE Competência apura despesas_embalagens = 50.00.");
            $this->assert(abs((float)$comp['despesas_compra_mercado'] - 150.00) < 0.01, "DRE Competência apura despesas_compra_mercado = 150.00.");
            $this->assert(abs((float)$comp['despesas_bebidas'] - 80.00) < 0.01, "DRE Competência apura despesas_bebidas = 80.00.");
            $this->assert(abs((float)$comp['total_despesas'] - 580.00) < 0.01, "DRE Competência totaliza total_despesas = 580.00.");

            $this->assert(abs((float)$periodo['total_despesas'] - 580.00) < 0.01, "DRE Período totaliza total_despesas = 580.00.");
            $this->assert(
                abs((float)($graficos['despesas_por_cat']['Pagamento Fornecedores'] ?? 0) - 100.00) < 0.01
                && abs((float)($graficos['despesas_por_cat']['Repasse Escola'] ?? 0) - 200.00) < 0.01
                && abs((float)($graficos['despesas_por_cat']['Embalagens'] ?? 0) - 50.00) < 0.01
                && abs((float)($graficos['despesas_por_cat']['Compra Mercado'] ?? 0) - 150.00) < 0.01
                && abs((float)($graficos['despesas_por_cat']['Bebidas'] ?? 0) - 80.00) < 0.01,
                "Dre::obterDadosGraficos retorna todas as 5 novas categorias com os valores corretos."
            );

            Session::start();
            Session::set('_auth_user_id', $this->adminId ?: 1);
            Session::set('_auth_role', RBAC::ROLE_ADMINISTRADOR);

            $dreCtrl = new DreController();
            $_GET = [
                'data_inicio' => '2027-01-01',
                'data_fim'    => '2027-01-31',
                'ano'         => '2027',
            ];

            ob_start();
            $dreCtrl->imprimir();
            $htmlTexto = ob_get_clean();

            ob_start();
            $dreCtrl->grafico();
            $htmlGrafico = ob_get_clean();

            foreach ($this->esperadas as $rotulo) {
                $this->assert(str_contains($htmlTexto, $rotulo), "Espelho DRE Texto A4 exibe categoria '{$rotulo}'.");
                $this->assert(str_contains($htmlGrafico, $rotulo), "Espelho DRE Gráfico A4 exibe categoria '{$rotulo}'.");
            }

            $rotulosAntigosDre = [
                'Despesas Administrativas',
                'Pessoal & Salários',
                'Manutenção & Equipamentos',
                'Vendas, Marketing & Embalagens',
                'Financeiras, Tarifas & Outras Despesas',
            ];
            foreach ($rotulosAntigosDre as $antigo) {
                $this->assert(!str_contains($htmlTexto, $antigo), "Espelho DRE Texto A4 removeu rótulo antigo '{$antigo}'.");
                $this->assert(!str_contains($htmlGrafico, $antigo), "Espelho DRE Gráfico A4 removeu rótulo antigo '{$antigo}'.");
            }
        } finally {
            foreach ($idsCriados as $idExcluir) {
                $stmtDelete->execute([':id' => $idExcluir]);
            }
        }
    }
}

$suite = new DespesasCategoriasReaisTest();
$suite->executar();
