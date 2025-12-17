<?php

declare(strict_types=1);

namespace Toporia\Docura\Exporters;

use Generator;
use Toporia\Docura\Contracts\ExporterInterface;
use Toporia\Docura\Drivers\Csv\NativeCsvDriver;
use Toporia\Docura\Support\FileManager;

/**
 * CSV exporter using NativeCsvDriver.
 */
final class CsvExporter implements ExporterInterface
{
    private NativeCsvDriver $driver;
    private FileManager $fileManager;
    private array $options = [];
    private array $headers = [];
    private string $delimiter = ',';
    private string $enclosure = '"';

    /** @var callable|null */
    private $rowCallback = null;

    public function __construct(?NativeCsvDriver $driver = null, ?FileManager $fileManager = null)
    {
        $this->driver = $driver ?? new NativeCsvDriver();
        $this->fileManager = $fileManager ?? new FileManager();
    }

    /**
     * Set column headers.
     *
     * @param array<string> $headers
     */
    public function withHeaders(array $headers): self
    {
        $this->headers = $headers;
        return $this;
    }

    /**
     * Set CSV delimiter.
     */
    public function delimiter(string $delimiter): self
    {
        $this->delimiter = $delimiter;
        return $this;
    }

    /**
     * Set CSV enclosure character.
     */
    public function enclosure(string $enclosure): self
    {
        $this->enclosure = $enclosure;
        return $this;
    }

    /**
     * Set row callback for transforming each row.
     */
    public function eachRow(callable $callback): self
    {
        $this->rowCallback = $callback;
        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function export(array $data, array $options = []): string
    {
        $this->options = array_merge($this->options, $options);
        $path = $this->fileManager->createTempFile('export_', 'csv');

        return $this->store($data, $path, $options);
    }

    /**
     * {@inheritdoc}
     */
    public function store(array $data, string $path, array $options = []): string
    {
        $this->options = array_merge($this->options, $options);

        $driverOptions = [
            'delimiter' => $this->delimiter,
            'enclosure' => $this->enclosure,
        ];

        $this->driver->create()->openForWrite($path, $driverOptions);

        // Write headers
        $headers = $this->headers;
        if (empty($headers) && !empty($data)) {
            $headers = array_keys($data[0]);
        }
        if (!empty($headers)) {
            $this->driver->writeHeader($headers);
        }

        // Write data
        foreach ($data as $index => $row) {
            if ($this->rowCallback !== null) {
                $row = ($this->rowCallback)($row, $index);
                if ($row === null) {
                    continue;
                }
            }
            $this->driver->writeRow(array_values($row));
        }

        $this->driver->close();

        return $path;
    }

    /**
     * {@inheritdoc}
     */
    public function stream(Generator $generator, string $path, array $options = []): string
    {
        $this->options = array_merge($this->options, $options);

        $driverOptions = [
            'delimiter' => $this->delimiter,
            'enclosure' => $this->enclosure,
        ];

        $this->driver->create()->openForWrite($path, $driverOptions);

        $headersWritten = false;
        $index = 0;

        foreach ($generator as $row) {
            if (!$headersWritten) {
                $headers = $this->headers ?: array_keys($row);
                $this->driver->writeHeader($headers);
                $headersWritten = true;
            }

            if ($this->rowCallback !== null) {
                $row = ($this->rowCallback)($row, $index);
                if ($row === null) {
                    $index++;
                    continue;
                }
            }

            $this->driver->writeRow(array_values($row));
            $index++;
        }

        $this->driver->close();

        return $path;
    }

    /**
     * {@inheritdoc}
     */
    public function download(array $data, string $filename, array $options = []): never
    {
        $path = $this->export($data, $options);
        $content = file_get_contents($path);
        unlink($path);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: max-age=0');

        echo $content;
        exit;
    }

    /**
     * {@inheritdoc}
     */
    public function raw(array $data, array $options = []): string
    {
        $path = $this->export($data, $options);
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    /**
     * Get the format name.
     */
    public function getFormat(): string
    {
        return 'csv';
    }
}
