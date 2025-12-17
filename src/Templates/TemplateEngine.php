<?php

declare(strict_types=1);

namespace Toporia\Docura\Templates;

use Toporia\Docura\Contracts\TemplateInterface;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * Simple template engine for document generation.
 *
 * Supports variable substitution, loops, conditionals, and partials.
 */
final class TemplateEngine implements TemplateInterface
{
    private string $templatePath;
    private string $content = '';
    private array $data = [];
    private array $config;
    private ?string $cachedPath = null;

    public function __construct(string $templatePath, array $config = [])
    {
        $this->templatePath = $templatePath;
        $this->config = $config;
    }

    /**
     * Create a new template instance.
     *
     * @param string $template Template name or path
     * @param array $config Configuration
     * @return static
     */
    public static function make(string $template, array $config = []): static
    {
        $basePath = $config['template_path'] ?? 'resources/docura/templates';
        $path = str_contains($template, '/') || str_contains($template, '\\')
            ? $template
            : $basePath . '/' . $template . '.html';

        return new static($path, $config);
    }

    /**
     * Create from string content.
     *
     * @param string $content Template content
     * @param array $config Configuration
     * @return static
     */
    public static function fromString(string $content, array $config = []): static
    {
        $instance = new static('', $config);
        $instance->content = $content;
        return $instance;
    }

    /**
     * @inheritDoc
     */
    public function with(array $data): static
    {
        $this->data = array_merge($this->data, $data);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function set(string $key, mixed $value): static
    {
        $this->data[$key] = $value;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function render(array $data = []): string
    {
        $renderData = array_merge($this->data, $data);

        // Check cache first
        if ($this->isCacheEnabled() && $this->hasCachedVersion($renderData)) {
            return $this->getCachedContent($renderData);
        }

        $content = $this->loadContent();
        $rendered = $this->process($content, $renderData);

        // Cache if enabled
        if ($this->isCacheEnabled()) {
            $this->cacheContent($rendered, $renderData);
        }

        return $rendered;
    }

    /**
     * @inheritDoc
     */
    public function getPath(): string
    {
        return $this->templatePath;
    }

    /**
     * @inheritDoc
     */
    public function getFormat(): string
    {
        return pathinfo($this->templatePath, PATHINFO_EXTENSION) ?: 'html';
    }

    /**
     * @inheritDoc
     */
    public function exists(): bool
    {
        if (!empty($this->content)) {
            return true;
        }

        return file_exists($this->templatePath);
    }

    /**
     * @inheritDoc
     */
    public function getCachedPath(): ?string
    {
        return $this->cachedPath;
    }

    /**
     * Load template content.
     *
     * @return string
     */
    private function loadContent(): string
    {
        if (!empty($this->content)) {
            return $this->content;
        }

        if (!file_exists($this->templatePath)) {
            throw DocuraException::templateNotFound($this->templatePath);
        }

        return file_get_contents($this->templatePath);
    }

    /**
     * Process template content with data.
     *
     * @param string $content Template content
     * @param array $data Template data
     * @return string Rendered content
     */
    private function process(string $content, array $data): string
    {
        // Process includes/partials first
        $content = $this->processIncludes($content, $data);

        // Process conditionals
        $content = $this->processConditionals($content, $data);

        // Process loops
        $content = $this->processLoops($content, $data);

        // Process variables
        $content = $this->processVariables($content, $data);

        return $content;
    }

    /**
     * Process variable substitution.
     *
     * {{ variable }}
     * {{ object.property }}
     * {{ array.0 }}
     *
     * @param string $content Content
     * @param array $data Data
     * @return string
     */
    private function processVariables(string $content, array $data): string
    {
        // Handle {{ variable }} and {{ variable|filter }}
        return preg_replace_callback(
            '/\{\{\s*(.+?)\s*\}\}/',
            function ($matches) use ($data) {
                $expression = trim($matches[1]);

                // Handle filters: {{ value|filter }}
                if (str_contains($expression, '|')) {
                    [$variable, $filter] = explode('|', $expression, 2);
                    $value = $this->getValue(trim($variable), $data);
                    return $this->applyFilter($value, trim($filter));
                }

                return $this->getValue($expression, $data);
            },
            $content
        );
    }

    /**
     * Process loop constructs.
     *
     * @foreach items as item
     *   {{ item.name }}
     * @endforeach
     *
     * @param string $content Content
     * @param array $data Data
     * @return string
     */
    private function processLoops(string $content, array $data): string
    {
        // Handle @foreach items as item
        $pattern = '/@foreach\s+(\S+)\s+as\s+(\S+)(?:\s*=>\s*(\S+))?\s*\n?(.*?)@endforeach/s';

        return preg_replace_callback(
            $pattern,
            function ($matches) use ($data) {
                $arrayKey = $matches[1];
                $valueVar = $matches[2];
                $keyVar = $matches[3] ?? null;
                $loopContent = $matches[4];

                $items = $this->getValue($arrayKey, $data);
                if (!is_iterable($items)) {
                    return '';
                }

                $result = '';
                $index = 0;
                $total = is_countable($items) ? count($items) : iterator_count($items);

                foreach ($items as $key => $item) {
                    $loopData = array_merge($data, [
                        $valueVar => $item,
                        'loop' => [
                            'index' => $index,
                            'iteration' => $index + 1,
                            'first' => $index === 0,
                            'last' => $index === $total - 1,
                            'count' => $total,
                        ],
                    ]);

                    if ($keyVar !== null) {
                        $loopData[$keyVar] = $key;
                    }

                    $result .= $this->process($loopContent, $loopData);
                    $index++;
                }

                return $result;
            },
            $content
        );
    }

    /**
     * Process conditional constructs.
     *
     * @if condition
     *   content
     * @elseif condition
     *   content
     * @else
     *   content
     * @endif
     *
     * @param string $content Content
     * @param array $data Data
     * @return string
     */
    private function processConditionals(string $content, array $data): string
    {
        // Handle @if ... @elseif ... @else ... @endif
        $pattern = '/@if\s+(.+?)\s*\n?(.*?)(?:@elseif\s+(.+?)\s*\n?(.*?))?(?:@else\s*\n?(.*?))?@endif/s';

        return preg_replace_callback(
            $pattern,
            function ($matches) use ($data) {
                $condition = $matches[1];
                $ifContent = $matches[2] ?? '';
                $elseifCondition = $matches[3] ?? null;
                $elseifContent = $matches[4] ?? '';
                $elseContent = $matches[5] ?? '';

                if ($this->evaluateCondition($condition, $data)) {
                    return $this->process($ifContent, $data);
                }

                if ($elseifCondition !== null && $this->evaluateCondition($elseifCondition, $data)) {
                    return $this->process($elseifContent, $data);
                }

                return $this->process($elseContent, $data);
            },
            $content
        );
    }

    /**
     * Process includes/partials.
     *
     * @include('partial-name')
     *
     * @param string $content Content
     * @param array $data Data
     * @return string
     */
    private function processIncludes(string $content, array $data): string
    {
        return preg_replace_callback(
            '/@include\s*\(\s*[\'"](.+?)[\'"]\s*(?:,\s*(\[.*?\]))?\s*\)/',
            function ($matches) use ($data) {
                $templateName = $matches[1];
                $extraData = [];

                if (isset($matches[2])) {
                    // Parse inline array
                    $extraData = $this->parseInlineArray($matches[2], $data);
                }

                $partialConfig = $this->config;
                $partial = static::make($templateName, $partialConfig);

                return $partial->render(array_merge($data, $extraData));
            },
            $content
        );
    }

    /**
     * Get value from data using dot notation.
     *
     * @param string $key Key (supports dot notation)
     * @param array $data Data
     * @return mixed
     */
    private function getValue(string $key, array $data): mixed
    {
        // Handle simple variables
        if (array_key_exists($key, $data)) {
            return $this->formatValue($data[$key]);
        }

        // Handle dot notation
        $keys = explode('.', $key);
        $value = $data;

        foreach ($keys as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } elseif (is_object($value) && property_exists($value, $segment)) {
                $value = $value->$segment;
            } elseif (is_object($value) && method_exists($value, $segment)) {
                $value = $value->$segment();
            } else {
                return '';
            }
        }

        return $this->formatValue($value);
    }

    /**
     * Format value for output.
     *
     * @param mixed $value Value
     * @return string
     */
    private function formatValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }

    /**
     * Apply filter to value.
     *
     * @param mixed $value Value
     * @param string $filter Filter name
     * @return string
     */
    private function applyFilter(mixed $value, string $filter): string
    {
        return match ($filter) {
            'upper', 'uppercase' => strtoupper((string) $value),
            'lower', 'lowercase' => strtolower((string) $value),
            'ucfirst', 'capitalize' => ucfirst((string) $value),
            'ucwords', 'title' => ucwords((string) $value),
            'trim' => trim((string) $value),
            'escape', 'e' => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'),
            'raw' => (string) $value,
            'nl2br' => nl2br((string) $value),
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            'date' => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value,
            'datetime' => $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string) $value,
            'number' => is_numeric($value) ? number_format((float) $value, 2) : (string) $value,
            'currency' => is_numeric($value) ? '$' . number_format((float) $value, 2) : (string) $value,
            'length', 'count' => (string) (is_array($value) ? count($value) : strlen((string) $value)),
            'default' => empty($value) ? '' : (string) $value,
            default => (string) $value,
        };
    }

    /**
     * Evaluate condition.
     *
     * @param string $condition Condition string
     * @param array $data Data
     * @return bool
     */
    private function evaluateCondition(string $condition, array $data): bool
    {
        $condition = trim($condition);

        // Handle negation
        if (str_starts_with($condition, '!') || str_starts_with($condition, 'not ')) {
            $condition = ltrim($condition, '! ');
            $condition = preg_replace('/^not\s+/', '', $condition);
            return !$this->evaluateCondition($condition, $data);
        }

        // Handle comparison operators
        if (preg_match('/^(.+?)\s*(===|!==|==|!=|>=|<=|>|<)\s*(.+)$/', $condition, $matches)) {
            $left = $this->resolveValue(trim($matches[1]), $data);
            $operator = $matches[2];
            $right = $this->resolveValue(trim($matches[3]), $data);

            return match ($operator) {
                '===' => $left === $right,
                '!==' => $left !== $right,
                '==' => $left == $right,
                '!=' => $left != $right,
                '>=' => $left >= $right,
                '<=' => $left <= $right,
                '>' => $left > $right,
                '<' => $left < $right,
                default => false,
            };
        }

        // Simple truthiness check
        $value = $this->resolveValue($condition, $data);
        return !empty($value);
    }

    /**
     * Resolve a value (variable or literal).
     *
     * @param string $expression Expression
     * @param array $data Data
     * @return mixed
     */
    private function resolveValue(string $expression, array $data): mixed
    {
        // Handle string literals
        if (preg_match('/^[\'"](.*)[\'"]\s*$/', $expression, $matches)) {
            return $matches[1];
        }

        // Handle numeric literals
        if (is_numeric($expression)) {
            return str_contains($expression, '.') ? (float) $expression : (int) $expression;
        }

        // Handle boolean literals
        if (strtolower($expression) === 'true') {
            return true;
        }
        if (strtolower($expression) === 'false') {
            return false;
        }
        if (strtolower($expression) === 'null') {
            return null;
        }

        // Handle variable reference
        return $this->getValue($expression, $data);
    }

    /**
     * Parse inline array from template.
     *
     * @param string $arrayString Array string
     * @param array $data Current data
     * @return array
     */
    private function parseInlineArray(string $arrayString, array $data): array
    {
        // Simple key => value parsing
        $result = [];

        $pattern = '/[\'"](\w+)[\'"]\s*=>\s*([^,\]]+)/';
        preg_match_all($pattern, $arrayString, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $key = $match[1];
            $value = trim($match[2]);
            $result[$key] = $this->resolveValue($value, $data);
        }

        return $result;
    }

    /**
     * Check if caching is enabled.
     *
     * @return bool
     */
    private function isCacheEnabled(): bool
    {
        return $this->config['cache_enabled'] ?? false;
    }

    /**
     * Check if cached version exists.
     *
     * @param array $data Data
     * @return bool
     */
    private function hasCachedVersion(array $data): bool
    {
        $cachePath = $this->getCacheFilePath($data);
        return file_exists($cachePath);
    }

    /**
     * Get cached content.
     *
     * @param array $data Data
     * @return string
     */
    private function getCachedContent(array $data): string
    {
        $cachePath = $this->getCacheFilePath($data);
        $this->cachedPath = $cachePath;
        return file_get_contents($cachePath);
    }

    /**
     * Cache rendered content.
     *
     * @param string $content Rendered content
     * @param array $data Data
     * @return void
     */
    private function cacheContent(string $content, array $data): void
    {
        $cachePath = $this->getCacheFilePath($data);
        $cacheDir = dirname($cachePath);

        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        file_put_contents($cachePath, $content);
        $this->cachedPath = $cachePath;
    }

    /**
     * Get cache file path.
     *
     * @param array $data Data
     * @return string
     */
    private function getCacheFilePath(array $data): string
    {
        $cacheDir = $this->config['cache_path'] ?? 'storage/docura/cache/templates';
        $hash = md5($this->templatePath . serialize($data));
        return $cacheDir . '/' . $hash . '.html';
    }
}
