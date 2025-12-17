<?php

declare(strict_types=1);

namespace Toporia\Docura;

use Generator;
use Toporia\Docura\Contracts\ExporterInterface;
use Toporia\Docura\Contracts\ImporterInterface;
use Toporia\Docura\Exceptions\DocuraException;
use Toporia\Docura\Exporters\ExcelExporter;
use Toporia\Docura\Exporters\PdfExporter;
use Toporia\Docura\Exporters\WordExporter;
use Toporia\Docura\Importers\ExcelImporter;
use Toporia\Docura\Support\FileManager;
use Toporia\Docura\Templates\TemplateEngine;

/**
 * DocuraManager - Main entry point for document operations.
 *
 * Provides a fluent API for importing and exporting documents
 * in various formats (PDF, Excel, Word, CSV, HTML).
 */
final class DocuraManager
{
    private array $config;
    private FileManager $fileManager;
    private ?string $template = null;

    /** @var array<string, ExporterInterface> */
    private array $exporters = [];

    /** @var array<string, ImporterInterface> */
    private array $importers = [];

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->fileManager = new FileManager($config['storage'] ?? []);
    }

    // ==========================================
    // Export Operations
    // ==========================================

    /**
     * Export data to a specific format.
     *
     * @param mixed $data Data to export
     * @param string $format Export format (pdf, xlsx, csv, docx)
     * @param array $options Export options
     * @return string File path
     */
    public function export(mixed $data, string $format, array $options = []): string
    {
        $exporter = $this->getExporter($format);
        return $exporter->export($data, $options);
    }

    /**
     * Export and download directly to browser.
     *
     * @param mixed $data Data to export
     * @param string $filename Download filename
     * @param string $format Export format
     * @param array $options Export options
     * @return void
     */
    public function download(mixed $data, string $filename, string $format, array $options = []): void
    {
        $exporter = $this->getExporter($format);
        $exporter->download($data, $filename, $options);
    }

    /**
     * Export and store to disk.
     *
     * @param mixed $data Data to export
     * @param string $path Storage path
     * @param string $format Export format
     * @param array $options Export options
     * @return string Full file path
     */
    public function store(mixed $data, string $path, string $format, array $options = []): string
    {
        $exporter = $this->getExporter($format);
        return $exporter->store($data, $path, $options);
    }

    /**
     * Export data using streaming (memory-efficient for large datasets).
     *
     * @param Generator|iterable $data Data generator
     * @param string $path Output path
     * @param string $format Export format
     * @param array $options Export options
     * @return string File path
     */
    public function stream(Generator|iterable $data, string $path, string $format, array $options = []): string
    {
        $exporter = $this->getExporter($format);

        if ($exporter instanceof ExcelExporter) {
            return $exporter->stream($data, $path, $options);
        }

        // For other formats, collect and export
        $collectedData = [];
        foreach ($data as $row) {
            $collectedData[] = $row;
        }

        return $exporter->store($collectedData, $path, $options);
    }

    /**
     * Get raw export content without saving.
     *
     * @param mixed $data Data to export
     * @param string $format Export format
     * @param array $options Export options
     * @return string Raw content
     */
    public function raw(mixed $data, string $format, array $options = []): string
    {
        $exporter = $this->getExporter($format);
        return $exporter->raw($data, $options);
    }

    // ==========================================
    // Import Operations
    // ==========================================

    /**
     * Import data from a file.
     *
     * @param string $path File path
     * @param string|null $format Import format (auto-detected if null)
     * @param array $options Import options
     * @return array Imported data
     */
    public function import(string $path, ?string $format = null, array $options = []): array
    {
        $format = $format ?? $this->detectFormat($path);
        $importer = $this->getImporter($format);
        return $importer->import($path, $options);
    }

    /**
     * Import data in chunks.
     *
     * @param string $path File path
     * @param string|null $format Import format
     * @param int $chunkSize Chunk size
     * @param array $options Import options
     * @return Generator
     */
    public function importChunked(string $path, ?string $format = null, int $chunkSize = 1000, array $options = []): Generator
    {
        $format = $format ?? $this->detectFormat($path);
        $importer = $this->getImporter($format);
        return $importer->chunk($path, $chunkSize, $options);
    }

    /**
     * Import data lazily (one row at a time).
     *
     * @param string $path File path
     * @param string|null $format Import format
     * @param array $options Import options
     * @return Generator
     */
    public function importLazy(string $path, ?string $format = null, array $options = []): Generator
    {
        $format = $format ?? $this->detectFormat($path);
        $importer = $this->getImporter($format);
        return $importer->lazy($path, $options);
    }

    /**
     * Process each row with a callback.
     *
     * @param string $path File path
     * @param callable $callback Callback for each row
     * @param string|null $format Import format
     * @param array $options Import options
     * @return int Number of processed rows
     */
    public function each(string $path, callable $callback, ?string $format = null, array $options = []): int
    {
        $format = $format ?? $this->detectFormat($path);
        $importer = $this->getImporter($format);
        return $importer->each($path, $callback, $options);
    }

    /**
     * Get headers from a file.
     *
     * @param string $path File path
     * @param string|null $format Import format
     * @param array $options Import options
     * @return array Headers
     */
    public function headers(string $path, ?string $format = null, array $options = []): array
    {
        $format = $format ?? $this->detectFormat($path);
        $importer = $this->getImporter($format);
        return $importer->headers($path, $options);
    }

    /**
     * Validate import file.
     *
     * @param string $path File path
     * @param string|null $format Import format
     * @param array $rules Validation rules
     * @param array $options Import options
     * @return array Validation errors
     */
    public function validateImport(string $path, ?string $format = null, array $rules = [], array $options = []): array
    {
        $format = $format ?? $this->detectFormat($path);
        $importer = $this->getImporter($format);
        return $importer->validate($path, $rules);
    }

    // ==========================================
    // Specialized Exporters
    // ==========================================

    /**
     * Get PDF exporter.
     *
     * @return PdfExporter
     */
    public function pdf(): PdfExporter
    {
        return $this->getExporter('pdf');
    }

    /**
     * Get Excel exporter.
     *
     * @return ExcelExporter
     */
    public function excel(): ExcelExporter
    {
        return $this->getExporter('xlsx');
    }

    /**
     * Get CSV exporter.
     *
     * @return ExcelExporter
     */
    public function csv(): ExcelExporter
    {
        return $this->getExporter('csv');
    }

    /**
     * Get Word exporter.
     *
     * @return WordExporter
     */
    public function word(): WordExporter
    {
        return $this->getExporter('docx');
    }

    // ==========================================
    // Template Operations
    // ==========================================

    /**
     * Set template for next export operation.
     *
     * @param string $template Template name or path
     * @return static
     */
    public function template(string $template): static
    {
        $this->template = $template;
        return $this;
    }

    /**
     * Create a template instance.
     *
     * @param string $template Template name or path
     * @return TemplateEngine
     */
    public function createTemplate(string $template): TemplateEngine
    {
        return TemplateEngine::make($template, $this->config['templates'] ?? []);
    }

    /**
     * Render a template with data.
     *
     * @param string $template Template name or path
     * @param array $data Template data
     * @return string Rendered content
     */
    public function renderTemplate(string $template, array $data = []): string
    {
        return $this->createTemplate($template)->render($data);
    }

    // ==========================================
    // File Management
    // ==========================================

    /**
     * Get file manager instance.
     *
     * @return FileManager
     */
    public function files(): FileManager
    {
        return $this->fileManager;
    }

    /**
     * Clean up temporary files.
     *
     * @param int $maxAge Maximum age in seconds
     * @return int Number of files cleaned
     */
    public function cleanup(int $maxAge = 3600): int
    {
        return $this->fileManager->cleanupTemp($maxAge);
    }

    // ==========================================
    // Utility Methods
    // ==========================================

    /**
     * Check if a driver is available.
     *
     * @param string $driver Driver name
     * @return bool
     */
    public function isDriverAvailable(string $driver): bool
    {
        return match ($driver) {
            'dompdf' => class_exists(\Dompdf\Dompdf::class),
            'tcpdf' => class_exists(\TCPDF::class),
            'mpdf' => class_exists(\Mpdf\Mpdf::class),
            'phpword' => class_exists(\PhpOffice\PhpWord\PhpWord::class),
            'phpspreadsheet' => class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class),
            default => true,
        };
    }

    /**
     * Get available drivers.
     *
     * @return array
     */
    public function getAvailableDrivers(): array
    {
        $drivers = [];

        $driverChecks = [
            'dompdf' => \Dompdf\Dompdf::class,
            'tcpdf' => \TCPDF::class,
            'mpdf' => \Mpdf\Mpdf::class,
            'phpword' => \PhpOffice\PhpWord\PhpWord::class,
            'phpspreadsheet' => \PhpOffice\PhpSpreadsheet\Spreadsheet::class,
        ];

        foreach ($driverChecks as $driver => $class) {
            $drivers[$driver] = class_exists($class);
        }

        // Native drivers always available
        $drivers['native-csv'] = true;

        return $drivers;
    }

    /**
     * Get configuration.
     *
     * @param string|null $key Config key (dot notation)
     * @param mixed $default Default value
     * @return mixed
     */
    public function getConfig(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->config;
        }

        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    // ==========================================
    // Private Methods
    // ==========================================

    /**
     * Get exporter instance for format.
     *
     * @param string $format Export format
     * @return ExporterInterface
     */
    private function getExporter(string $format): ExporterInterface
    {
        $format = $this->normalizeFormat($format);

        if (!isset($this->exporters[$format])) {
            $this->exporters[$format] = $this->createExporter($format);
        }

        return $this->exporters[$format];
    }

    /**
     * Get importer instance for format.
     *
     * @param string $format Import format
     * @return ImporterInterface
     */
    private function getImporter(string $format): ImporterInterface
    {
        $format = $this->normalizeFormat($format);

        if (!isset($this->importers[$format])) {
            $this->importers[$format] = $this->createImporter($format);
        }

        return $this->importers[$format];
    }

    /**
     * Create exporter instance.
     *
     * @param string $format Export format
     * @return ExporterInterface
     */
    private function createExporter(string $format): ExporterInterface
    {
        return match ($format) {
            'pdf' => new PdfExporter($this->config),
            'xlsx', 'xls', 'excel' => (new ExcelExporter($this->config))->format($format === 'excel' ? 'xlsx' : $format),
            'csv' => (new ExcelExporter($this->config))->format('csv'),
            'docx', 'doc', 'word', 'odt', 'rtf' => (new WordExporter($this->config))->format($format === 'word' ? 'docx' : $format),
            default => throw DocuraException::unsupportedFormat($format),
        };
    }

    /**
     * Create importer instance.
     *
     * @param string $format Import format
     * @return ImporterInterface
     */
    private function createImporter(string $format): ImporterInterface
    {
        return match ($format) {
            'xlsx', 'xls', 'excel', 'csv', 'ods' => (new ExcelImporter($this->config))->format($format === 'excel' ? 'xlsx' : $format),
            default => throw DocuraException::unsupportedFormat($format),
        };
    }

    /**
     * Detect format from file path.
     *
     * @param string $path File path
     * @return string Format
     */
    private function detectFormat(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'xlsx', 'xls' => 'excel',
            'csv' => 'csv',
            'pdf' => 'pdf',
            'docx', 'doc' => 'word',
            'ods' => 'ods',
            default => throw DocuraException::unsupportedFormat($extension),
        };
    }

    /**
     * Normalize format string.
     *
     * @param string $format Format string
     * @return string Normalized format
     */
    private function normalizeFormat(string $format): string
    {
        return strtolower(trim($format));
    }
}
