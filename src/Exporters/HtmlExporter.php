<?php

declare(strict_types=1);

namespace Toporia\Docura\Exporters;

use Generator;
use Toporia\Docura\Contracts\ExporterInterface;
use Toporia\Docura\Drivers\Html\HtmlDriver;
use Toporia\Docura\Support\FileManager;

/**
 * HTML exporter using HtmlDriver.
 */
final class HtmlExporter implements ExporterInterface
{
    private HtmlDriver $driver;
    private FileManager $fileManager;
    private array $options = [];
    private ?string $title = null;
    private array $headers = [];
    private bool $includeStyles = true;
    private string $tableClass = 'docura-table';

    /** @var callable|null */
    private $rowCallback = null;

    public function __construct(?HtmlDriver $driver = null, ?FileManager $fileManager = null)
    {
        $this->driver = $driver ?? new HtmlDriver();
        $this->fileManager = $fileManager ?? new FileManager();
    }

    /**
     * Set document title.
     */
    public function title(string $title): self
    {
        $this->title = $title;
        return $this;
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
     * Enable or disable default styles.
     */
    public function includeStyles(bool $include = true): self
    {
        $this->includeStyles = $include;
        return $this;
    }

    /**
     * Set table CSS class.
     */
    public function tableClass(string $class): self
    {
        $this->tableClass = $class;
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
        $path = $this->fileManager->createTempFile('export_', 'html');

        return $this->store($data, $path, $options);
    }

    /**
     * {@inheritdoc}
     */
    public function store(array $data, string $path, array $options = []): string
    {
        $this->options = array_merge($this->options, $options);

        $driverOptions = [
            'title' => $this->title ?? $this->options['title'] ?? '',
            'include_styles' => $this->includeStyles,
            'table_class' => $this->tableClass,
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
            $this->driver->writeRow($row);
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
            'title' => $this->title ?? $this->options['title'] ?? '',
            'include_styles' => $this->includeStyles,
            'table_class' => $this->tableClass,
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

            $this->driver->writeRow($row);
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

        header('Content-Type: text/html; charset=utf-8');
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
        $driverOptions = [
            'title' => $this->title ?? $options['title'] ?? '',
            'include_styles' => $this->includeStyles,
            'table_class' => $this->tableClass,
        ];

        return $this->driver->generate($data, $driverOptions);
    }

    /**
     * Get the format name.
     */
    public function getFormat(): string
    {
        return 'html';
    }
}
