<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Serviço de Geração de Documentos e Relatórios em PDF
 * 
 * Arquitetura de Views HTML + CSS com folhas de estilo estritas @media print
 * projetadas para emissão nativa via função "Print to PDF" do navegador (window.print())
 * e relatórios A4 / cupons térmicos de 80mm de alta fidelidade sem microsserviços externos.
 * 
 * Conforme docs/FSD.md, docs/DESIGN.md e diretrizes de produção Hostnet em AGENTS.md
 */

namespace App\Services;

use App\Models\SessaoCaixa;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

class PdfService
{
    /**
     * Largura da página A4 em pontos (72 dpi)
     */
    public const PAGE_WIDTH = 595.28;

    /**
     * Altura da página A4 em pontos (72 dpi)
     */
    public const PAGE_HEIGHT = 841.89;

    /**
     * Largura da bobina térmica de 80mm em pontos (72 dpi): 80 / 25.4 * 72 = 226.77 pt
     */
    public const PAGE_WIDTH_THERMAL = 226.77;

    private static ?string $cachedLogoDataUri = null;
    private static ?string $cachedLogoDataUriOriginal = null;

    /**
     * Retorna o caminho absoluto do arquivo do logotipo oficial da instituição
     */
    public static function getLogoPath(): string
    {
        $caminho = dirname(__DIR__, 2) . '/assets/img/logo-colegio.jpg';
        if (file_exists($caminho)) {
            return $caminho;
        }

        $candidatos = [
            'assets/img/logo-colegio.jpg',
            __DIR__ . '/../../assets/img/logo-colegio.jpg',
            '/var/www/html/assets/img/logo-colegio.jpg'
        ];
        foreach ($candidatos as $c) {
            if (file_exists($c)) {
                return realpath($c) ?: $c;
            }
        }
        return '';
    }

    /**
     * Retorna o caminho do logotipo otimizado para bobinas térmicas (72x72px)
     */
    public static function getLogoThermalPath(): string
    {
        $candidatos = [
            dirname(__DIR__, 2) . '/assets/img/logo-colegio-thermal.jpg',
            'assets/img/logo-colegio-thermal.jpg',
            __DIR__ . '/../../assets/img/logo-colegio-thermal.jpg',
            '/var/www/html/assets/img/logo-colegio-thermal.jpg'
        ];
        foreach ($candidatos as $c) {
            if (file_exists($c)) {
                return realpath($c) ?: $c;
            }
        }
        return self::getLogoPath();
    }

    /**
     * Retorna a representação em base64 Data-URI do logotipo oficial para inclusão em HTML
     */
    public static function getLogoDataUri(bool $usarMiniatura = true): string
    {
        if ($usarMiniatura) {
            if (self::$cachedLogoDataUri !== null) {
                return self::$cachedLogoDataUri;
            }
            $path = self::getLogoThermalPath();
            if (!empty($path) && file_exists($path)) {
                $data = file_get_contents($path);
                if ($data !== false) {
                    self::$cachedLogoDataUri = 'data:image/jpeg;base64,' . base64_encode($data);
                    return self::$cachedLogoDataUri;
                }
            }
        }

        if (self::$cachedLogoDataUriOriginal !== null) {
            return self::$cachedLogoDataUriOriginal;
        }

        $path = self::getLogoPath();
        if (!empty($path) && file_exists($path)) {
            $data = file_get_contents($path);
            if ($data !== false) {
                self::$cachedLogoDataUriOriginal = 'data:image/jpeg;base64,' . base64_encode($data);
                return self::$cachedLogoDataUriOriginal;
            }
        }

        return '';
    }

    /**
     * Renderiza uma view PHP/HTML do sistema isolando o escopo de variáveis
     * 
     * @param string $view Caminho relativo dentro de app/views/ (sem extensão .php)
     * @param array $dados Dados a serem extraídos na view
     * @return string Conteúdo HTML renderizado
     */
    public static function renderView(string $view, array $_viewVars = []): string
    {
        $viewPath = dirname(__DIR__) . '/views/' . str_replace(['.', '/'], DIRECTORY_SEPARATOR, $view) . '.php';
        if (!file_exists($viewPath)) {
            // Tenta alternativas defensivas
            $alt = dirname(__DIR__, 2) . '/app/views/' . str_replace(['.', '/'], DIRECTORY_SEPARATOR, $view) . '.php';
            if (file_exists($alt)) {
                $viewPath = $alt;
            } else {
                throw new \RuntimeException("View de relatório não encontrada: {$view}");
            }
        }

        if (!isset($_viewVars['baseUrl'])) {
            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
            $base = str_replace('\\', '/', $scriptDir);
            $_viewVars['baseUrl'] = ($base === '/' || $base === '.') ? '' : rtrim($base, '/');
        }

        // Blindagem defensiva: assegura disponibilidade de $dados na view
        if (!isset($_viewVars['dados'])) {
            if (isset($_viewVars['dadosExtrato']) && is_array($_viewVars['dadosExtrato'])) {
                $_viewVars['dados'] = $_viewVars['dadosExtrato'];
            } elseif (isset($_viewVars['dadosMed']) && is_array($_viewVars['dadosMed'])) {
                $_viewVars['dados'] = $_viewVars['dadosMed'];
            } elseif (isset($_viewVars['dadosVendas']) && is_array($_viewVars['dadosVendas'])) {
                $_viewVars['dados'] = $_viewVars['dadosVendas'];
            } elseif (isset($_viewVars['dadosCorte']) && is_array($_viewVars['dadosCorte'])) {
                $_viewVars['dados'] = $_viewVars['dadosCorte'];
            } elseif (isset($_viewVars['dadosFechamento']) && is_array($_viewVars['dadosFechamento'])) {
                $_viewVars['dados'] = $_viewVars['dadosFechamento'];
            } elseif (isset($_viewVars['dadosFolha']) && is_array($_viewVars['dadosFolha'])) {
                $_viewVars['dados'] = $_viewVars['dadosFolha'];
            } elseif (isset($_viewVars['dadosRecarga']) && is_array($_viewVars['dadosRecarga'])) {
                $_viewVars['dados'] = $_viewVars['dadosRecarga'];
            } else {
                $_viewVars['dados'] = $_viewVars;
            }
        }

        extract($_viewVars, EXTR_OVERWRITE);
        ob_start();
        include $viewPath;
        return (string)ob_get_clean();
    }

    /**
     * Injeta disparo automático da caixa de impressão do navegador (Print to PDF)
     */
    public static function injetarAutoPrint(string $html): string
    {
        if (
            str_contains($html, 'window.print()')
            && (
                str_contains($html, 'window.onload')
                || str_contains($html, "addEventListener('load'")
                || str_contains($html, 'addEventListener("load"')
            )
        ) {
            return $html;
        }
        $script = "<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 180); });</script>";
        if (str_contains($html, '</body>')) {
            return str_replace('</body>', $script . '</body>', $html);
        }
        return $html . $script;
    }

    /**
     * Remove acentos e caracteres não-ASCII
     */
    public static function removerAcentos(string $str): string
    {
        if (!class_exists(\App\Core\Sanitizer::class)) {
            $sanitizerFile = __DIR__ . '/../core/Sanitizer.php';
            if (file_exists($sanitizerFile)) {
                require_once $sanitizerFile;
            }
        }
        return \App\Core\Sanitizer::removerAcentos($str);
    }

    // =========================================================================
    // MÉTODOS PÚBLICOS DE DOCUMENTOS E RELATÓRIOS DO SISTEMA (PRINT TO PDF)
    // =========================================================================

    /**
     * 1. Relatório de Corte do Turno (A4)
     */
    public static function gerarHtmlRelatorioCorte(array $dadosCorte): string
    {
        return self::renderView('relatorios/corte_pdf', ['dadosCorte' => $dadosCorte]);
    }

    /**
     * 2. Tickets de Lanche de Alunos (Bobina 80mm e Folha A4)
     */
    public static function gerarEspelhoTicketsLoteHtml(array $tickets, array $parametros = []): string
    {
        $formato = strtolower($parametros['formato'] ?? '80mm');
        if ($formato === 'a4') {
            return self::gerarEspelhoTicketsLoteA4Html($tickets, $parametros);
        }
        return self::renderView('tickets/ticket_80mm', ['tickets' => $tickets, 'parametros' => $parametros]);
    }

    public static function gerarEspelhoTicketIndividualHtml(array $ticket, array $parametros = []): string
    {
        return self::renderView('tickets/ticket_80mm', ['tickets' => [$ticket], 'parametros' => $parametros]);
    }

    /**
     * 2.1 Grade de Tickets em Folha A4 (8 tickets por página para recorte com tesoura/guilhotina)
     */
    public static function gerarEspelhoTicketsLoteA4Html(array $tickets, array $parametros = []): string
    {
        return self::renderView('tickets/ticket_a4', ['tickets' => $tickets, 'parametros' => $parametros]);
    }

    /**
     * 3. Comprovante Térmico de Venda no Balcão (80mm)
     */
    public static function gerarEspelhoComprovanteVendaBalcaoHtml(array $venda, array $parametros = []): string
    {
        return self::renderView('tickets/cupom_pdv_80mm', ['venda' => $venda, 'parametros' => $parametros]);
    }

    /**
     * 4. Comprovante de Recarga em Dinheiro (80mm)
     */
    public static function gerarComprovanteRecargaDinheiroHtml(array $dados): string
    {
        return self::renderView('relatorios/recarga_dinheiro_pdf', ['dadosRecarga' => $dados]);
    }

    public static function gerarEspelhoComprovanteRecargaDinheiroHtml(array $dados): string
    {
        return self::gerarComprovanteRecargaDinheiroHtml($dados);
    }

    /**
     * 5. Espelho Oficial A4 de Fechamento de Caixa (4 Seções Escolares)
     */
    public static function gerarEspelhoFechamentoCaixaHtml(array $sessao, array $dadosFechamento = []): string
    {
        $dadosOficiais = $dadosFechamento;
        if (empty($dadosOficiais)) {
            if (class_exists('App\Models\SessaoCaixa') && method_exists('App\Models\SessaoCaixa', 'obterDadosFechamentoOficial')) {
                try {
                    $dadosOficiais = SessaoCaixa::obterDadosFechamentoOficial($sessao);
                } catch (\Throwable $e) {
                    $dadosOficiais = [];
                }
            }
        }
        if (empty($dadosOficiais)) {
            $dadosOficiais = ['sessao' => $sessao];
        }
        return self::renderView('relatorios/fechamento_caixa_pdf', ['dadosFechamento' => $dadosOficiais, 'sessao' => $sessao]);
    }

    public static function gerarHtmlRelatorioFechamentoCaixa(array $sessao, array $dadosFechamento = []): string
    {
        return self::gerarEspelhoFechamentoCaixaHtml($sessao, $dadosFechamento);
    }

    /**
     * 6. Desconto em Folha Individual (Legado HTML)
     */
    public static function gerarEspelhoDescontoFolhaIndividualHtml(array $dados): string
    {
        return self::renderView('relatorios/desconto_folha_individual_pdf', ['dados' => $dados]);
    }

    /**
     * 7. Extrato Analítico do Aluno (A4)
     */
    public static function gerarEspelhoExtratoConsumoAlunoHtml(array $dadosExtrato): string
    {
        return self::renderView('relatorios/extrato_aluno_pdf', ['dadosExtrato' => $dadosExtrato]);
    }

    /**
     * 8. Vendas por Alimento & Aluno (A4)
     */
    public static function gerarHtmlRelatorioVendasAlimento(array $dadosRelatorio): string
    {
        return self::renderView('relatorios/vendas_alimento_pdf', ['dadosVendas' => $dadosRelatorio]);
    }
}
