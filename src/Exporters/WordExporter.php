<?php

declare(strict_types=1);

namespace Toporia\Docura\Exporters;

use Toporia\Docura\Contracts\ExporterInterface;
use Toporia\Docura\Drivers\Word\PhpWordDriver;
use Toporia\Docura\Exceptions\DocuraException;
use Toporia\Docura\Support\DataTransformer;
use Toporia\Docura\Support\FileManager;

/**
 * Word Exporter - exports data to Word document format.
 */
final class WordExporter implements ExporterInterface
{
    private array $config;
    private FileManager $fileManager;
    private string $format = 'docx';

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->fileManager = new FileManager($config['storage'] ?? []);
    }

    /**
     * @inheritDoc
     */
    public function export(mixed $data, array $options = []): string
    {
        $path = $options['path'] ?? $this->fileManager->createExportPath(
            $this->generateFilename($options)
        );

        return $this->store($data, $path, $options);
    }

    /**
     * @inheritDoc
     */
    public function raw(mixed $data, array $options = []): string
    {
        $driver = $this->createDriver($options);
        $this->buildDocument($driver, $data, $options);
        return $driver->render();
    }

    /**
     * @inheritDoc
     */
    public function download(mixed $data, string $filename, array $options = []): void
    {
        $content = $this->raw($data, $options);
        $mimeType = $this->getMimeType();

        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        echo $content;
        exit;
    }

    /**
     * @inheritDoc
     */
    public function store(mixed $data, string $path, array $options = []): string
    {
        $driver = $this->createDriver($options);
        $this->buildDocument($driver, $data, $options);
        return $driver->save($path);
    }

    /**
     * @inheritDoc
     */
    public function queue(mixed $data, string $path, array $options = []): string
    {
        $jobId = uniqid('word_export_', true);
        $this->store($data, $path, $options);
        return $jobId;
    }

    /**
     * Set export format.
     *
     * @param string $format docx, doc, odt, rtf, html
     * @return static
     */
    public function format(string $format): static
    {
        $this->format = $format;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getFormat(): string
    {
        return $this->format;
    }

    /**
     * @inheritDoc
     */
    public function getMimeType(): string
    {
        return match ($this->format) {
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'odt' => 'application/vnd.oasis.opendocument.text',
            'rtf' => 'application/rtf',
            'html' => 'text/html',
            default => 'application/octet-stream',
        };
    }

    /**
     * @inheritDoc
     */
    public function getExtension(): string
    {
        return $this->format;
    }

    /**
     * Build the Word document.
     *
     * @param PhpWordDriver $driver Driver instance
     * @param mixed $data Data
     * @param array $options Options
     * @return void
     */
    private function buildDocument(PhpWordDriver $driver, mixed $data, array $options = []): void
    {
        // Add title if specified
        if (isset($options['title'])) {
            $driver->addHeading($options['title'], 1);
            $driver->addBreak();
        }

        // Add subtitle/description if specified
        if (isset($options['description'])) {
            $driver->addParagraph($options['description']);
            $driver->addBreak();
        }

        // Handle different data types
        if (is_string($data)) {
            // HTML content
            if (str_contains($data, '<') && str_contains($data, '>')) {
                $driver->addHtml($data);
            } else {
                $driver->addParagraph($data);
            }
        } elseif (isset($options['sections'])) {
            // Structured document with sections
            $this->buildStructuredDocument($driver, $data, $options['sections']);
        } else {
            // Data table
            $this->buildDataTable($driver, $data, $options);
        }

        // Add footer if specified
        if (isset($options['footer'])) {
            $driver->addBreak(2);
            $driver->addParagraph($options['footer'], ['size' => 9, 'color' => '666666']);
        }

        // Add page numbers if requested
        if ($options['page_numbers'] ?? false) {
            $driver->addPageNumber();
        }
    }

    /**
     * Build structured document with sections.
     *
     * @param PhpWordDriver $driver Driver
     * @param mixed $data Data
     * @param array $sections Section definitions
     * @return void
     */
    private function buildStructuredDocument(PhpWordDriver $driver, mixed $data, array $sections): void
    {
        foreach ($sections as $section) {
            $type = $section['type'] ?? 'paragraph';

            switch ($type) {
                case 'heading':
                    $level = $section['level'] ?? 2;
                    $driver->addHeading($section['content'], $level);
                    break;

                case 'paragraph':
                    $driver->addParagraph($section['content'], $section['style'] ?? []);
                    break;

                case 'html':
                    $driver->addHtml($section['content']);
                    break;

                case 'table':
                    $tableData = $section['data'] ?? $data;
                    $this->buildDataTable($driver, $tableData, $section['options'] ?? []);
                    break;

                case 'list':
                    $listType = $section['list_type'] ?? 'bullet';
                    $driver->addList($section['items'], $listType);
                    break;

                case 'image':
                    $driver->addImage($section['path'], $section['style'] ?? []);
                    break;

                case 'break':
                    $driver->addBreak($section['count'] ?? 1);
                    break;

                case 'page_break':
                    $driver->addPageBreak();
                    break;
            }
        }
    }

    /**
     * Build data table.
     *
     * @param PhpWordDriver $driver Driver
     * @param mixed $data Data
     * @param array $options Options
     * @return void
     */
    private function buildDataTable(PhpWordDriver $driver, mixed $data, array $options = []): void
    {
        $rows = DataTransformer::toExportArray($data);

        if (empty($rows)) {
            $driver->addParagraph('No data available.');
            return;
        }

        // Extract headers
        $headers = DataTransformer::extractHeaders($rows, $options['headers'] ?? null);

        // Prepare table data with headers as first row
        $tableData = [$headers];
        foreach ($rows as $row) {
            $tableRow = [];
            foreach ($headers as $key => $header) {
                $tableRow[] = $row[$key] ?? '';
            }
            $tableData[] = $tableRow;
        }

        $driver->addTable($tableData, $options['table_style'] ?? []);
    }

    /**
     * Create driver instance.
     *
     * @param array $options Options
     * @return PhpWordDriver
     */
    private function createDriver(array $options = []): PhpWordDriver
    {
        $driver = new PhpWordDriver($this->config['word'] ?? []);
        return $driver->create($options)->addSection();
    }

    /**
     * Generate export filename.
     *
     * @param array $options Options
     * @return string
     */
    private function generateFilename(array $options = []): string
    {
        $prefix = $options['filename_prefix'] ?? 'document';
        $timestamp = date('Y-m-d_His');
        return "{$prefix}_{$timestamp}.{$this->format}";
    }
}
