<?php

declare(strict_types=1);

namespace Toporia\Docura\Exporters;

use Generator;
use Toporia\Docura\Contracts\ExporterInterface;
use Toporia\Docura\Drivers\Csv\NativeCsvDriver;
use Toporia\Docura\Drivers\Excel\PhpSpreadsheetDriver;
use Toporia\Docura\Exceptions\DocuraException;
use Toporia\Docura\Support\DataTransformer;
use Toporia\Docura\Support\FileManager;

/**
 * Excel Exporter - exports data to Excel/CSV format.
 */
final class ExcelExporter implements ExporterInterface
{
    private array $config;
    private FileManager $fileManager;
    private string $format = 'xlsx';
    private ?array $headers = null;
    private ?array $columnWidths = null;
    private array $styles = [];
    private ?callable $rowCallback = null;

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
        $driver = $this->getDriver($options);
        $driver->create($options);

        $this->writeData($driver, $data, $options);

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
        $driver = $this->getDriver($options);
        $driver->create($options);

        $this->writeData($driver, $data, $options);

        return $driver->save($path);
    }

    /**
     * @inheritDoc
     */
    public function queue(mixed $data, string $path, array $options = []): string
    {
        $jobId = uniqid('excel_export_', true);
        $this->store($data, $path, $options);
        return $jobId;
    }

    /**
     * Export using streaming for large datasets.
     *
     * @param Generator|iterable $data Data generator
     * @param string $path Output path
     * @param array $options Options
     * @return string File path
     */
    public function stream(Generator|iterable $data, string $path, array $options = []): string
    {
        $format = $options['format'] ?? $this->format;

        // For CSV, use native streaming driver
        if ($format === 'csv') {
            return $this->streamCsv($data, $path, $options);
        }

        // For Excel, process in chunks
        return $this->streamExcel($data, $path, $options);
    }

    /**
     * Set export format.
     *
     * @param string $format xlsx, xls, csv
     * @return static
     */
    public function format(string $format): static
    {
        $this->format = $format;
        return $this;
    }

    /**
     * Set custom headers.
     *
     * @param array $headers Headers (column names)
     * @return static
     */
    public function withHeaders(array $headers): static
    {
        $this->headers = $headers;
        return $this;
    }

    /**
     * Set column widths.
     *
     * @param array $widths Column widths
     * @return static
     */
    public function columnWidths(array $widths): static
    {
        $this->columnWidths = $widths;
        return $this;
    }

    /**
     * Set header styles.
     *
     * @param array $styles Style configuration
     * @return static
     */
    public function headerStyles(array $styles): static
    {
        $this->styles['header'] = $styles;
        return $this;
    }

    /**
     * Set row callback for custom row processing.
     *
     * @param callable $callback Callback(row, index) => row
     * @return static
     */
    public function eachRow(callable $callback): static
    {
        $this->rowCallback = $callback;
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
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'csv' => 'text/csv',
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
     * Write data to driver.
     *
     * @param PhpSpreadsheetDriver|NativeCsvDriver $driver Driver
     * @param mixed $data Data
     * @param array $options Options
     * @return void
     */
    private function writeData(PhpSpreadsheetDriver|NativeCsvDriver $driver, mixed $data, array $options = []): void
    {
        $rows = DataTransformer::toExportArray($data);

        // Extract headers
        $headers = $this->headers ?? DataTransformer::extractHeaders($rows, $options['header_map'] ?? null);

        // Write headers
        if (!empty($headers)) {
            $driver->writeHeader($headers);
        }

        // Set column widths if specified
        if ($this->columnWidths !== null && $driver instanceof PhpSpreadsheetDriver) {
            $driver->setColumnWidths($this->columnWidths);
        }

        // Freeze header row
        if ($options['freeze_header'] ?? true) {
            if ($driver instanceof PhpSpreadsheetDriver) {
                $driver->freezePane(1);
            }
        }

        // Write data rows
        $index = 0;
        foreach ($rows as $row) {
            // Apply row callback if set
            if ($this->rowCallback !== null) {
                $row = ($this->rowCallback)($row, $index);
                if ($row === null) {
                    $index++;
                    continue;
                }
            }

            // Ensure row values match header order
            $orderedRow = [];
            foreach ($headers as $key => $header) {
                $orderedRow[] = $row[$key] ?? '';
            }

            $driver->writeRow($orderedRow);
            $index++;
        }
    }

    /**
     * Stream CSV export.
     *
     * @param Generator|iterable $data Data
     * @param string $path Output path
     * @param array $options Options
     * @return string File path
     */
    private function streamCsv(Generator|iterable $data, string $path, array $options = []): string
    {
        $driver = new NativeCsvDriver($this->config['csv'] ?? []);
        $driver->create($options)->openForWrite($path);

        $headersWritten = false;

        foreach ($data as $index => $row) {
            $row = DataTransformer::normalizeRow($row);

            // Write headers from first row
            if (!$headersWritten) {
                $headers = $this->headers ?? array_keys($row);
                $driver->writeHeader($headers);
                $headersWritten = true;
            }

            // Apply row callback
            if ($this->rowCallback !== null) {
                $row = ($this->rowCallback)($row, $index);
                if ($row === null) {
                    continue;
                }
            }

            $driver->writeRow(array_values($row));

            // Flush periodically
            if ($index % 1000 === 0) {
                $driver->flush();
            }
        }

        $driver->close();
        return $path;
    }

    /**
     * Stream Excel export using chunks.
     *
     * @param Generator|iterable $data Data
     * @param string $path Output path
     * @param array $options Options
     * @return string File path
     */
    private function streamExcel(Generator|iterable $data, string $path, array $options = []): string
    {
        $driver = new PhpSpreadsheetDriver($this->config['excel'] ?? []);
        $driver->create($options);

        $headersWritten = false;
        $index = 0;

        foreach ($data as $row) {
            $row = DataTransformer::normalizeRow($row);

            // Write headers from first row
            if (!$headersWritten) {
                $headers = $this->headers ?? array_keys($row);
                $driver->writeHeader($headers);
                $headersWritten = true;
            }

            // Apply row callback
            if ($this->rowCallback !== null) {
                $row = ($this->rowCallback)($row, $index);
                if ($row === null) {
                    $index++;
                    continue;
                }
            }

            $driver->writeRow(array_values($row));
            $index++;
        }

        return $driver->save($path);
    }

    /**
     * Get driver instance.
     *
     * @param array $options Options
     * @return PhpSpreadsheetDriver|NativeCsvDriver
     */
    private function getDriver(array $options = []): PhpSpreadsheetDriver|NativeCsvDriver
    {
        $format = $options['format'] ?? $this->format;

        if ($format === 'csv') {
            return new NativeCsvDriver($this->config['csv'] ?? []);
        }

        return new PhpSpreadsheetDriver($this->config['excel'] ?? []);
    }

    /**
     * Generate export filename.
     *
     * @param array $options Options
     * @return string
     */
    private function generateFilename(array $options = []): string
    {
        $prefix = $options['filename_prefix'] ?? 'export';
        $timestamp = date('Y-m-d_His');
        $format = $options['format'] ?? $this->format;
        return "{$prefix}_{$timestamp}.{$format}";
    }
}
