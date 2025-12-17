<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers\Html;

use Generator;
use Toporia\Docura\Contracts\DriverInterface;
use Toporia\Docura\Contracts\ReaderInterface;
use Toporia\Docura\Contracts\WriterInterface;
use Toporia\Docura\Drivers\AbstractDriver;

/**
 * Native HTML driver for import/export.
 */
final class HtmlDriver extends AbstractDriver implements DriverInterface, ReaderInterface, WriterInterface
{
    private array $config = [
        'table_class' => 'docura-table',
        'header_class' => 'docura-header',
        'row_class' => 'docura-row',
        'cell_class' => 'docura-cell',
        'title' => '',
        'include_styles' => true,
        'charset' => 'UTF-8',
    ];

    /** @var resource|null */
    private $handle = null;
    private ?string $currentPath = null;
    private array $headers = [];
    private bool $headerWritten = false;

    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'html';
    }

    /**
     * {@inheritdoc}
     */
    public function isAvailable(): bool
    {
        return true; // Always available (native PHP)
    }

    /**
     * {@inheritdoc}
     */
    public function getRequirements(): array
    {
        return [];
    }

    /**
     * {@inheritdoc}
     */
    public function getSupportedFormats(): array
    {
        return ['html', 'htm'];
    }

    // ========== Writer Interface ==========

    /**
     * {@inheritdoc}
     */
    public function create(): self
    {
        $this->headers = [];
        $this->headerWritten = false;
        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function openForWrite(string $path, array $options = []): self
    {
        $this->config = array_merge($this->config, $options);
        $this->currentPath = $path;

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->handle = fopen($path, 'w');
        if ($this->handle === false) {
            throw new \RuntimeException("Failed to open file for writing: {$path}");
        }

        // Write HTML header
        $this->writeHtmlHeader();

        return $this;
    }

    /**
     * Write the HTML document header.
     */
    private function writeHtmlHeader(): void
    {
        $charset = $this->config['charset'];
        $title = htmlspecialchars($this->config['title'] ?: 'Document', ENT_QUOTES, 'UTF-8');

        $html = "<!DOCTYPE html>\n<html>\n<head>\n";
        $html .= "<meta charset=\"{$charset}\">\n";
        $html .= "<title>{$title}</title>\n";

        if ($this->config['include_styles']) {
            $html .= $this->getDefaultStyles();
        }

        $html .= "</head>\n<body>\n";

        if ($this->config['title']) {
            $html .= "<h1>{$title}</h1>\n";
        }

        $tableClass = $this->config['table_class'];
        $html .= "<table class=\"{$tableClass}\">\n";

        fwrite($this->handle, $html);
    }

    /**
     * Get default CSS styles.
     */
    private function getDefaultStyles(): string
    {
        return <<<CSS
<style>
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; margin: 20px; }
h1 { color: #333; margin-bottom: 20px; }
.docura-table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
.docura-table th, .docura-table td { border: 1px solid #ddd; padding: 10px 12px; text-align: left; }
.docura-header th { background-color: #f5f5f5; font-weight: 600; color: #333; }
.docura-row:nth-child(even) { background-color: #fafafa; }
.docura-row:hover { background-color: #f0f0f0; }
</style>
CSS;
    }

    /**
     * {@inheritdoc}
     */
    public function writeHeader(array $headers): self
    {
        if ($this->handle === null) {
            throw new \RuntimeException('File not opened for writing');
        }

        $this->headers = $headers;
        $headerClass = $this->config['header_class'];

        $html = "<thead>\n<tr class=\"{$headerClass}\">\n";
        foreach ($headers as $header) {
            $escaped = htmlspecialchars((string) $header, ENT_QUOTES, 'UTF-8');
            $html .= "<th>{$escaped}</th>\n";
        }
        $html .= "</tr>\n</thead>\n<tbody>\n";

        fwrite($this->handle, $html);
        $this->headerWritten = true;

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function writeRow(array $row): self
    {
        if ($this->handle === null) {
            throw new \RuntimeException('File not opened for writing');
        }

        if (!$this->headerWritten && !empty($row)) {
            $this->writeHeader(array_keys($row));
        }

        $rowClass = $this->config['row_class'];
        $cellClass = $this->config['cell_class'];

        $html = "<tr class=\"{$rowClass}\">\n";
        foreach ($row as $value) {
            $escaped = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            $html .= "<td class=\"{$cellClass}\">{$escaped}</td>\n";
        }
        $html .= "</tr>\n";

        fwrite($this->handle, $html);

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function writeRows(array $rows): self
    {
        foreach ($rows as $row) {
            $this->writeRow($row);
        }
        return $this;
    }

    /**
     * Write rows from a generator (streaming).
     *
     * @param Generator<array<string, mixed>> $generator
     */
    public function writeFromGenerator(Generator $generator): self
    {
        foreach ($generator as $row) {
            $this->writeRow($row);
        }
        return $this;
    }

    /**
     * Save and close the file.
     */
    public function save(): string
    {
        $this->close();
        return $this->currentPath ?? '';
    }

    /**
     * {@inheritdoc}
     */
    public function close(): void
    {
        if ($this->handle !== null) {
            // Close table and HTML
            fwrite($this->handle, "</tbody>\n</table>\n</body>\n</html>");
            fclose($this->handle);
            $this->handle = null;
        }
        $this->headerWritten = false;
    }

    // ========== Reader Interface ==========

    /**
     * {@inheritdoc}
     */
    public function open(string $path, array $options = []): self
    {
        if (!file_exists($path)) {
            throw new \RuntimeException("File not found: {$path}");
        }

        $this->config = array_merge($this->config, $options);
        $this->currentPath = $path;

        // Parse HTML to extract table data
        $html = file_get_contents($path);
        $this->parseHtmlTable($html);

        return $this;
    }

    /**
     * Parse HTML table and extract headers.
     */
    private function parseHtmlTable(string $html): void
    {
        // Extract headers from <th> elements
        preg_match_all('/<th[^>]*>(.*?)<\/th>/is', $html, $headerMatches);
        if (!empty($headerMatches[1])) {
            $this->headers = array_map(
                fn($h) => trim(strip_tags(html_entity_decode($h, ENT_QUOTES, 'UTF-8'))),
                $headerMatches[1]
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * {@inheritdoc}
     */
    public function readAll(): array
    {
        if ($this->currentPath === null) {
            throw new \RuntimeException('File not opened');
        }

        $html = file_get_contents($this->currentPath);
        return $this->extractTableData($html);
    }

    /**
     * Extract table data from HTML.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractTableData(string $html): array
    {
        $data = [];

        // Extract all rows from <tbody>
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/is', $html, $bodyMatch);
        if (empty($bodyMatch[1])) {
            // Try to get rows directly if no tbody
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $html, $rowMatches);
            $rows = $rowMatches[1] ?? [];
        } else {
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $bodyMatch[1], $rowMatches);
            $rows = $rowMatches[1] ?? [];
        }

        foreach ($rows as $rowHtml) {
            // Extract cell values
            preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $rowHtml, $cellMatches);
            if (empty($cellMatches[1])) {
                continue;
            }

            $values = array_map(
                fn($v) => trim(strip_tags(html_entity_decode($v, ENT_QUOTES, 'UTF-8'))),
                $cellMatches[1]
            );

            if (!empty($this->headers)) {
                $row = [];
                foreach ($this->headers as $i => $header) {
                    $row[$header] = $values[$i] ?? '';
                }
                $data[] = $row;
            } else {
                $data[] = $values;
            }
        }

        return $data;
    }

    /**
     * {@inheritdoc}
     */
    public function readLazy(): Generator
    {
        foreach ($this->readAll() as $row) {
            yield $row;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function readChunked(int $chunkSize): Generator
    {
        $data = $this->readAll();
        $chunks = array_chunk($data, $chunkSize);

        foreach ($chunks as $chunk) {
            yield $chunk;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function count(): int
    {
        return count($this->readAll());
    }

    /**
     * Generate HTML string from data.
     *
     * @param array<int, array<string, mixed>> $data
     */
    public function generate(array $data, array $options = []): string
    {
        $config = array_merge($this->config, $options);

        $charset = $config['charset'];
        $title = htmlspecialchars($config['title'] ?: 'Document', ENT_QUOTES, 'UTF-8');
        $tableClass = $config['table_class'];
        $headerClass = $config['header_class'];
        $rowClass = $config['row_class'];
        $cellClass = $config['cell_class'];

        $html = "<!DOCTYPE html>\n<html>\n<head>\n";
        $html .= "<meta charset=\"{$charset}\">\n";
        $html .= "<title>{$title}</title>\n";

        if ($config['include_styles']) {
            $html .= $this->getDefaultStyles();
        }

        $html .= "</head>\n<body>\n";

        if ($config['title']) {
            $html .= "<h1>{$title}</h1>\n";
        }

        $html .= "<table class=\"{$tableClass}\">\n";

        // Extract headers from first row
        if (!empty($data)) {
            $headers = array_keys($data[0]);
            $html .= "<thead>\n<tr class=\"{$headerClass}\">\n";
            foreach ($headers as $header) {
                $escaped = htmlspecialchars((string) $header, ENT_QUOTES, 'UTF-8');
                $html .= "<th>{$escaped}</th>\n";
            }
            $html .= "</tr>\n</thead>\n";

            // Write rows
            $html .= "<tbody>\n";
            foreach ($data as $row) {
                $html .= "<tr class=\"{$rowClass}\">\n";
                foreach ($row as $value) {
                    $escaped = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
                    $html .= "<td class=\"{$cellClass}\">{$escaped}</td>\n";
                }
                $html .= "</tr>\n";
            }
            $html .= "</tbody>\n";
        }

        $html .= "</table>\n</body>\n</html>";

        return $html;
    }
}
