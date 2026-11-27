<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Controlador Base da Aplicação MVC
 * 
 * Conforme docs/FSD.md e docs/DESIGN.md
 */

namespace App\Core;

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');

require_once __DIR__ . '/Sanitizer.php';

abstract class Controller
{
    /**
     * Versão unificada dos assets (Cache Busting)
     */
    public const ASSET_VERSION = '7.7.0';

    /**
     * Erros acumulados de validação
     */
    protected array $validationErrors = [];

    /**
     * Renderiza um template de visualização (View) com dados encapsulados
     *
     * @param string $view Nome do arquivo relativo a app/views/ (ex: 'home/index')
     * @param array $data Variáveis disponibilizadas para a View
     * @param string|null $layout Nome do layout mestre em app/views/layouts/ (opcional)
     */
    protected function render(string $view, array $data = [], ?string $layout = null): void
    {
        $viewPath = __DIR__ . '/../views/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View [{$view}] não encontrada em [{$viewPath}].");
        }

        // Helpers e variáveis automáticas para todas as views
        $data['baseUrl'] = $this->getBaseUrl();
        $data['csrf_token'] = Session::getCsrfToken();
        $data['csrf_field'] = Session::csrfField();
        $data['assetVersion'] = self::ASSET_VERSION;
        if (!isset($data['user']) && Auth::check()) {
            $data['user'] = Auth::user();
        }

        // Indicadores operacionais globais (Turno e Status do Caixa) — consulta banco apenas fora de layouts externos
        $layoutClean = $layout !== null ? preg_replace('#^layouts[\\/]#', '', $layout) : null;
        if ((!isset($data['statusCaixa']) || !isset($data['turnoAtivo'])) && !in_array($layoutClean, ['portal', 'auth'], true)) {
            try {
                if (class_exists(\App\Models\SessaoCaixa::class)) {
                    $sessaoAbertaGlobal = \App\Models\SessaoCaixa::obterQualquerSessaoAberta();
                    if (!isset($data['statusCaixa'])) {
                        $data['statusCaixa'] = $sessaoAbertaGlobal ? 'Aberto' : 'Fechado';
                    }
                    if (!isset($data['turnoAtivo'])) {
                        $turnoNome = $sessaoAbertaGlobal ? $sessaoAbertaGlobal['turno'] : \App\Models\SessaoCaixa::inferirTurnoAtual();
                        $data['turnoAtivo'] = ucfirst($turnoNome);
                    }
                }
            } catch (\Throwable $e) {
                $data['statusCaixa'] = $data['statusCaixa'] ?? 'Fechado';
                $data['turnoAtivo'] = $data['turnoAtivo'] ?? 'Matutino';
            }
        }

        // Sanitização universal preventiva contra mojibake em todas as views
        $data = Sanitizer::repararUtf8($data);

        // Se houver um layout definido e o arquivo existir, renderiza a view dentro do layout
        if ($layout !== null) {
            $layoutPath = __DIR__ . '/../views/layouts/' . $layoutClean . '.php';

            if (!file_exists($layoutPath)) {
                $altPath = __DIR__ . '/../views/' . $layout . '.php';
                if (file_exists($altPath)) {
                    $layoutPath = $altPath;
                }
            }

            if (file_exists($layoutPath)) {
                // Isola a renderização da view em uma closure para evitar vazamento de variáveis internas para o layout
                $renderViewIsolated = function(string $__viewPath, array $__viewData): string {
                    extract($__viewData, EXTR_SKIP);
                    ob_start();
                    require $__viewPath;
                    return ob_get_clean();
                };

                $content = $renderViewIsolated($viewPath, $data);

                // No escopo do layout, extrai estritamente os dados originais e o conteúdo compilado
                extract($data, EXTR_SKIP);
                require $layoutPath;
                return;
            }
        }

        // Renderização direta da view
        extract($data, EXTR_SKIP);
        require $viewPath;
    }

    /**
     * Retorna uma resposta estruturada em formato JSON
     *
     * @param mixed $data Conteúdo a ser serializado
     * @param int $statusCode Código de status HTTP
     */
    protected function json(mixed $data, int $statusCode = 200): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
        }

        $data = Sanitizer::repararUtf8($data);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            exit;
        }
    }

    /**
     * Redireciona a requisição para outra rota respeitando subdiretórios
     *
     * @param string $path Caminho de destino (ex: '/login' ou 'login')
     * @param int $statusCode Código HTTP de redirecionamento (302 padrão)
     */
    protected function redirect(string $path, int $statusCode = 302): void
    {
        $path = str_replace(["\r", "\n"], '', trim($path));
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $hostAtual = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
            $hostDestino = strtolower((string)parse_url($path, PHP_URL_HOST));
            $target = ($hostAtual !== '' && $hostDestino === $hostAtual) ? $path : ($this->getBaseUrl() . '/');
        } else {
            $target = $this->getBaseUrl() . '/' . ltrim($path, '/');
        }

        if (!headers_sent()) {
            header("Location: {$target}", true, $statusCode);
            if (defined('CANTINA_TEST_MODE') && CANTINA_TEST_MODE) {
                echo "<script>window.location.href=" . json_encode($target, JSON_UNESCAPED_SLASHES) . ";</script>";
            }
        } else {
            echo "<script>window.location.href=" . json_encode($target, JSON_UNESCAPED_SLASHES) . ";</script>";
        }
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            exit;
        }
    }

    /**
     * Valida o token de proteção contra CSRF.
     * Caso o token seja inválido ou ausente, encerra a requisição retornando JSON 403 (se Ajax)
     * ou redireciona com mensagem flash de segurança (se requisição web regular).
     *
     * @param string|null $token Token a validar (se null, busca em $_POST['csrf_token'] ou header X-CSRF-TOKEN)
     * @param string|null $redirectPath Rota alternativa para redirecionamento em falha
     * @return bool Retorna true se o token for válido
     */
    protected function validateCsrf(?string $token = null, ?string $redirectPath = null): bool
    {
        $token = $token ?? (string)($this->input('csrf_token') ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        if (!Session::validateCsrfToken($token)) {
            if ($this->isAjax()) {
                $this->json([
                    'sucesso'  => false,
                    'mensagem' => 'Sessão expirada ou token de segurança inválido. Recarregue a página.'
                ], 403);
                if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
                    exit;
                }
                return false;
            }

            Session::setFlash('danger', 'Sessão expirada ou token de segurança CSRF inválido. Por favor, tente novamente.');

            if ($redirectPath !== null) {
                $this->redirect($this->sanitizarDestinoInterno($redirectPath, '/login'));
            } else {
                $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
                $this->redirect($this->sanitizarDestinoInterno($referer, '/login'));
            }
            if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
                exit;
            }
            return false;
        }

        return true;
    }

    /**
     * Obtém um parâmetro de entrada (POST ou GET) de forma segura
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? ($_GET[$key] ?? $default);
        if (is_string($value)) {
            return trim($value);
        }
        return $value;
    }

    /**
     * Retorna todos os dados recebidos na requisição mesclando GET e POST
     */
    protected function all(): array
    {
        $data = array_merge($_GET, $_POST);
        array_walk_recursive($data, function (&$item) {
            if (is_string($item)) {
                $item = trim($item);
            }
        });
        return $data;
    }

    /**
     * Valida um array de dados contra regras especificadas
     * 
     * Regras suportadas:
     * - required
     * - csrf
     * - numeric
     * - integer
     * - email
     * - min:X
     * - max:X
     * - in:a,b,c
     *
     * @param array $data Dados a serem validados
     * @param array $rules Regras associadas a cada campo
     * @return bool Verdadeiro se passou em todas as validações
     */
    protected function validate(array $data, array $rules): bool
    {
        $this->validationErrors = [];

        foreach ($rules as $field => $fieldRules) {
            $ruleList = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $value = $data[$field] ?? null;

            foreach ($ruleList as $rule) {
                $ruleParam = null;
                if (str_contains($rule, ':')) {
                    [$rule, $ruleParam] = explode(':', $rule, 2);
                }

                switch ($rule) {
                    case 'required':
                        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                            $this->addValidationError($field, "O campo {$field} é obrigatório.");
                        }
                        break;

                    case 'csrf':
                        if (!Session::validateCsrfToken((string)$value)) {
                            $this->addValidationError($field, "A validação de segurança CSRF falhou. Recarregue a página.");
                        }
                        break;

                    case 'numeric':
                        if ($value !== null && $value !== '' && !is_numeric($value)) {
                            $this->addValidationError($field, "O campo {$field} deve ser numérico.");
                        }
                        break;

                    case 'integer':
                        if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                            $this->addValidationError($field, "O campo {$field} deve ser um número inteiro.");
                        }
                        break;

                    case 'email':
                        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $this->addValidationError($field, "O campo {$field} deve conter um e-mail válido.");
                        }
                        break;

                    case 'min':
                        $min = (int)$ruleParam;
                        $isNumRule = in_array('numeric', $ruleList, true) || in_array('integer', $ruleList, true);
                        if ($isNumRule && is_numeric($value) && (float)$value < $min) {
                            $this->addValidationError($field, "O campo {$field} deve ser maior ou igual a {$min}.");
                        } elseif (!$isNumRule && is_string($value) && mb_strlen($value) < $min) {
                            $this->addValidationError($field, "O campo {$field} deve ter no mínimo {$min} caracteres.");
                        }
                        break;

                    case 'max':
                        $max = (int)$ruleParam;
                        $isNumRule = in_array('numeric', $ruleList, true) || in_array('integer', $ruleList, true);
                        if ($isNumRule && is_numeric($value) && (float)$value > $max) {
                            $this->addValidationError($field, "O campo {$field} deve ser menor ou igual a {$max}.");
                        } elseif (!$isNumRule && is_string($value) && mb_strlen($value) > $max) {
                            $this->addValidationError($field, "O campo {$field} deve ter no máximo {$max} caracteres.");
                        }
                        break;

                    case 'in':
                        $allowed = explode(',', (string)$ruleParam);
                        if ($value !== null && !in_array($value, $allowed)) {
                            $this->addValidationError($field, "O valor selecionado para {$field} é inválido.");
                        }
                        break;
                }
            }
        }

        return empty($this->validationErrors);
    }

    /**
     * Adiciona um erro à lista de validação
     */
    protected function addValidationError(string $field, string $message): void
    {
        $this->validationErrors[$field][] = $message;
    }

    /**
     * Obtém os erros de validação
     */
    public function getValidationErrors(): array
    {
        return $this->validationErrors;
    }

    /**
     * Verifica se houve falhas de validação
     */
    public function hasValidationErrors(): bool
    {
        return !empty($this->validationErrors);
    }

    /**
     * Retorna a URL base normalizada da aplicação
     */
    protected function getBaseUrl(): string
    {
        if (defined('BASE_URL')) {
            return BASE_URL;
        }
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $base = str_replace('\\', '/', $scriptDir);
        return ($base === '/' || $base === '.') ? '' : rtrim($base, '/');
    }

    /**
     * Verifica se a requisição atual espera resposta assíncrona (AJAX / JSON)
     */
    protected function isAjax(): bool
    {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
            || (isset($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json'));
    }

    /**
     * Converte valores monetários em formato brasileiro ("1.250,50" ou "R$ 10,00") ou decimal ("1250.50") para float seguro
     */
    protected function parseMoney(mixed $valor): float
    {
        if (is_int($valor) || is_float($valor)) {
            return round((float)$valor, 2);
        }
        $limpo = preg_replace('/[^\d,.-]/', '', (string)$valor);
        if ($limpo === '' || $limpo === null) {
            return 0.0;
        }
        if (str_contains($limpo, ',')) {
            $limpo = str_replace('.', '', $limpo);
            $limpo = str_replace(',', '.', $limpo);
        }
        return round((float)$limpo, 2);
    }

    /**
     * Valida se uma URL de redirecionamento é estritamente interna (proteção contra Open Redirect)
     */
    protected function sanitizarDestinoInterno(?string $url, string $fallback = '/'): string
    {
        $url = str_replace(["\r", "\n"], '', trim((string)$url));
        if ($url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return $fallback;
        }

        if (preg_match('#^https?://#i', $url)) {
            $parsed = parse_url($url);
            $hostDestino = strtolower((string)($parsed['host'] ?? ''));
            $hostAtual = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
            if ($hostDestino === '' || $hostAtual === '' || $hostDestino !== $hostAtual) {
                return $fallback;
            }

            $caminho = (string)($parsed['path'] ?? '/');
            $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
            $baseUrl = $this->getBaseUrl();
            if ($baseUrl !== '' && str_starts_with($caminho, $baseUrl . '/')) {
                $caminho = substr($caminho, strlen($baseUrl));
            } elseif ($baseUrl !== '' && $caminho === $baseUrl) {
                $caminho = '/';
            }
            $destino = $caminho . $query;
            if ($destino === '' || str_starts_with($destino, '//') || str_contains($destino, '\\')) {
                return $fallback;
            }
            return str_starts_with($destino, '/') ? $destino : '/' . $destino;
        }

        if (str_starts_with($url, '//') || preg_match('#^[a-z][a-z0-9+\-.]*:#i', $url)) {
            return $fallback;
        }

        return str_starts_with($url, '/') ? $url : '/' . $url;
    }

    /**
     * Valida e normaliza uma data no formato YYYY-MM-DD (rejeitando datas inexistentes como 2026-99-99)
     */
    protected function sanitizeDate(?string $date, string $fallback): string
    {
        $date = trim((string)$date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $fallback;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $date);
        return ($dt !== false && $dt->format('Y-m-d') === $date) ? $date : $fallback;
    }

    /**
     * Indica se o modo debug detalhado está ativo (exclusivo fora de produção)
     */
    protected function isDebugMode(): bool
    {
        $configFile = __DIR__ . '/../../config/config.php';
        $config = file_exists($configFile) ? require $configFile : [];
        $env = strtolower((string)($config['app']['env'] ?? 'production'));
        return !empty($config['app']['debug']) && $env !== 'production';
    }

    /**
     * Retorna mensagem segura ao cliente sem vazar detalhes técnicos quando debug=false
     */
    protected function mensagemErroSeguro(
        \Throwable $e,
        string $mensagemGenerica,
        string $contextoLog = 'APP_ERROR',
        ?bool $debugOverride = null
    ): string {
        if ($e instanceof \DomainException || $e instanceof \InvalidArgumentException) {
            return $e->getMessage();
        }

        $detalhe = sprintf(
            "[%s] [%s] %s in %s:%d",
            date('Y-m-d H:i:s'),
            $contextoLog,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            error_log($detalhe);
        }

        $logPath = __DIR__ . '/../../storage/logs/error.log';
        if (is_dir(dirname($logPath))) {
            @file_put_contents($logPath, $detalhe . PHP_EOL, FILE_APPEND | LOCK_EX);
        }

        $isDebug = $debugOverride ?? $this->isDebugMode();
        return $isDebug ? ($mensagemGenerica . ' (' . $e->getMessage() . ')') : $mensagemGenerica;
    }

    /**
     * Entrega um arquivo de comprovante armazenado na área privada com headers seguros e CSP sandbox
     */
    protected function servirArquivoComprovantePrivado(array $cobrancaDb): void
    {
        if (!class_exists(\App\Models\CobrancaPix::class)) {
            require_once __DIR__ . '/../models/CobrancaPix.php';
        }

        $arquivo = \App\Models\CobrancaPix::resolverArquivoComprovante($cobrancaDb);
        if (!$arquivo) {
            if (!headers_sent()) {
                http_response_code(404);
            }
            echo 'Arquivo de comprovante não encontrado.';
            return;
        }

        $nomeSeguro = str_replace(["\r", "\n", '"'], '', (string)($arquivo['nome_download'] ?? 'comprovante'));
        $isPdf = (strtolower((string)($arquivo['mime'] ?? '')) === 'application/pdf');

        if (!headers_sent()) {
            header('Content-Type: ' . $arquivo['mime']);
            header('Content-Length: ' . $arquivo['tamanho']);
            header('X-Content-Type-Options: nosniff');
            header("Content-Security-Policy: default-src 'none'; sandbox");
            header('Cache-Control: private, max-age=300');
            header('Content-Disposition: ' . ($isPdf ? 'attachment' : 'inline') . '; filename="' . $nomeSeguro . '"');
        }

        readfile($arquivo['caminho']);
        if (!defined('CANTINA_TEST_MODE') || !CANTINA_TEST_MODE) {
            exit;
        }
    }
}
