<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers\Csv;

use Generator;
use Toporia\Docura\Contracts\ReaderInterface;
use Toporia\Docura\Contracts\WriterInterface;
use Toporia\Docura\Drivers\AbstractDriver;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * Native CSV driver for CSV file handling.
 *
 * Uses PHP's native file functions for high-performance streaming.
 * No external dependencies required.
 */
final class NativeCsvDriver extends AbstractDriver implements WriterInterface, ReaderInterface
{
    /** @var resource|null */
    private mixed $handle = null;
    private string $mode = 'w';
    private int $rowCount = 0;
    private array $headers = [];
    /** @var callable|null */
    private $filterCallback = null;
    /** @var callable|null */
    private $mapCallback = null;
    private int $skipRows = 0;
    private int $limitRows = 0;
    private ?array $selectColumns = null;
    private int $headerRow = 1;
    private ?string $filePath = null;

    /**
     * @inheritDoc
     */
    public function create(array $options = []): static
    {
        $this->options = $this->mergeOptions($options, $this->getDefaultOptions());
        $this->mode = 'w';
        $this->rowCount = 0;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function open(string $path, array $options = []): static
    {
        if (!file_exists($path)) {
            throw DocuraException::fileNotFound($path);
        }

        $this->options = $this->mergeOptions($options, $this->getDefaultOptions());
        $this->filePath = $path;
        $this->mode = 'r';
        $this->handle = fopen($path, 'r');

        if ($this->handle === false) {
            throw DocuraException::readError($path);
        }

        // Read headers
        $this->readHeaderRow();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function openFromContent(string $content, array $options = []): static
    {
        $tempFile = $this->createTempFile('csv');
        file_put_contents($tempFile, $content);
        return $this->open($tempFile, $options);
    }

    /**
     * Open file for writing.
     *
     * @param string $path File path
     * @return static
     */
    public function openForWrite(string $path): static
    {
        $this->filePath = $path;
        $this->getFileManager()->ensureDirectory(dirname($path));

        $this->handle = fopen($path, 'w');

        if ($this->handle === false) {
            throw DocuraException::writeError($path);
        }

        // Add BOM for UTF-8 Excel compatibility
        if ($this->options['bom'] ?? true) {
            fwrite($this->handle, "\xEF\xBB\xBF");
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function writeRow(array $row): static
    {
        $this->ensureWriteHandle();

        $delimiter = $this->options['delimiter'] ?? ',';
        $enclosure = $this->options['enclosure'] ?? '"';
        $escape = $this->options['escape'] ?? '\\';

        fputcsv($this->handle, array_values($row), $delimiter, $enclosure, $escape);
        $this->rowCount++;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function writeRows(iterable $rows): static
    {
        foreach ($rows as $row) {
            $this->writeRow($row);
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function writeHeader(array $headers): static
    {
        $this->headers = $headers;
        return $this->writeRow($headers);
    }

    /**
     * @inheritDoc
     */
    public function writeBlankRow(int $count = 1): static
    {
        for ($i = 0; $i < $count; $i++) {
            $this->writeRow([]);
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function withStyle(array $styles): static
    {
        // CSV doesn't support styles, ignore silently
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setColumnWidths(array $widths): static
    {
        // CSV doesn't support column widths, ignore silently
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function freezePane(int $row = 1, int $column = 0): static
    {
        // CSV doesn't support freeze pane, ignore silently
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function addSheet(string $name): static
    {
        // CSV doesn't support multiple sheets, ignore silently
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setSheet(string|int $sheet): static
    {
        // CSV doesn't support multiple sheets, ignore silently
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getRowCount(): int
    {
        return $this->rowCount;
    }

    /**
     * @inheritDoc
     */
    public function flush(): static
    {
        if ($this->handle !== null) {
            fflush($this->handle);
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function close(): string
    {
        if ($this->handle !== null) {
            fclose($this->handle);
            $this->handle = null;
        }
        return $this->filePath ?? '';
    }

    /**
     * @inheritDoc
     */
    public function readAll(): array
    {
        $this->ensureReadHandle();
        $this->rewindToData();

        $data = [];
        $rowIndex = 0;

        while (($row = $this->readNextRow()) !== false) {
            if ($this->skipRows > 0 && $rowIndex < $this->skipRows) {
                $rowIndex++;
                continue;
            }

            if ($this->limitRows > 0 && count($data) >= $this->limitRows) {
                break;
            }

            $rowData = $this->mapRowToHeaders($row);

            if ($this->filterCallback !== null && !($this->filterCallback)($rowData)) {
                $rowIndex++;
                continue;
            }

            if ($this->mapCallback !== null) {
                $rowData = ($this->mapCallback)($rowData);
            }

            $data[] = $rowData;
            $rowIndex++;
        }

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function readLazy(): Generator
    {
        $this->ensureReadHandle();
        $this->rewindToData();

        $rowIndex = 0;
        $returned = 0;

        while (($row = $this->readNextRow()) !== false) {
            if ($this->skipRows > 0 && $rowIndex < $this->skipRows) {
                $rowIndex++;
                continue;
            }

            if ($this->limitRows > 0 && $returned >= $this->limitRows) {
                break;
            }

            $rowData = $this->mapRowToHeaders($row);

            if ($this->filterCallback !== null && !($this->filterCallback)($rowData)) {
                $rowIndex++;
                continue;
            }

            if ($this->mapCallback !== null) {
                $rowData = ($this->mapCallback)($rowData);
            }

            yield $rowData;
            $rowIndex++;
            $returned++;
        }
    }

    /**
     * @inheritDoc
     */
    public function readChunked(int $size = 1000): Generator
    {
        $chunk = [];
        $count = 0;

        foreach ($this->readLazy() as $row) {
            $chunk[] = $row;
            $count++;

            if ($count >= $size) {
                yield $chunk;
                $chunk = [];
                $count = 0;
            }
        }

        if (!empty($chunk)) {
            yield $chunk;
        }
    }

    /**
     * @inheritDoc
     */
    public function readRow(int $index): ?array
    {
        $this->ensureReadHandle();
        $this->rewindToData();

        $currentIndex = 0;
        while (($row = $this->readNextRow()) !== false) {
            if ($currentIndex === $index) {
                return $this->mapRowToHeaders($row);
            }
            $currentIndex++;
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function readRange(int $start, int $end): array
    {
        $this->ensureReadHandle();
        $this->rewindToData();

        $data = [];
        $currentIndex = 0;

        while (($row = $this->readNextRow()) !== false) {
            if ($currentIndex >= $start && $currentIndex <= $end) {
                $data[] = $this->mapRowToHeaders($row);
            }

            if ($currentIndex > $end) {
                break;
            }

            $currentIndex++;
        }

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * @inheritDoc
     */
    public function setHeaderRow(int $index): static
    {
        $this->headerRow = $index;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function skip(int $count): static
    {
        $this->skipRows = $count;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function limit(int $count): static
    {
        $this->limitRows = $count;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function select(array $columns): static
    {
        $this->selectColumns = $columns;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function filter(callable $callback): static
    {
        $this->filterCallback = $callback;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function map(callable $callback): static
    {
        $this->mapCallback = $callback;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        $this->ensureReadHandle();

        $count = 0;
        $position = ftell($this->handle);
        rewind($this->handle);

        while (fgets($this->handle) !== false) {
            $count++;
        }

        fseek($this->handle, $position);

        return max(0, $count - $this->headerRow);
    }

    /**
     * @inheritDoc
     */
    public function getSheets(): array
    {
        return ['Sheet1'];
    }

    /**
     * @inheritDoc
     */
    public function render(): string
    {
        if ($this->filePath !== null && file_exists($this->filePath)) {
            return file_get_contents($this->filePath);
        }
        return '';
    }

    /**
     * @inheritDoc
     */
    public function save(string $path): string
    {
        // If we have a handle, close it first
        if ($this->handle !== null && $this->mode === 'w') {
            fclose($this->handle);
            $this->handle = null;
        }

        // If the file was already written to a different location, copy it
        if ($this->filePath !== null && $this->filePath !== $path && file_exists($this->filePath)) {
            copy($this->filePath, $path);
        }

        return $path;
    }

    /**
     * Stream CSV to browser output.
     *
     * @param string $filename Download filename
     * @return void
     */
    public function stream(string $filename = 'export.csv'): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Add BOM for UTF-8 Excel compatibility
        if ($this->options['bom'] ?? true) {
            echo "\xEF\xBB\xBF";
        }

        // Stream the file content
        if ($this->filePath !== null && file_exists($this->filePath)) {
            readfile($this->filePath);
        }
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'native-csv';
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return true; // Native PHP, always available
    }

    /**
     * @inheritDoc
     */
    public function getRequirements(): array
    {
        return []; // No requirements
    }

    /**
     * Get default options.
     *
     * @return array
     */
    private function getDefaultOptions(): array
    {
        return [
            'delimiter' => ',',
            'enclosure' => '"',
            'escape' => '\\',
            'encoding' => 'UTF-8',
            'bom' => true,
            'line_ending' => "\r\n",
        ];
    }

    /**
     * Ensure write handle is open.
     *
     * @return void
     */
    private function ensureWriteHandle(): void
    {
        if ($this->handle === null) {
            if ($this->filePath === null) {
                $this->filePath = $this->createTempFile('csv');
            }
            $this->openForWrite($this->filePath);
        }
    }

    /**
     * Ensure read handle is open.
     *
     * @return void
     */
    private function ensureReadHandle(): void
    {
        if ($this->handle === null) {
            throw DocuraException::readError('No file opened for reading');
        }
    }

    /**
     * Read header row.
     *
     * @return void
     */
    private function readHeaderRow(): void
    {
        rewind($this->handle);

        // Skip to header row
        for ($i = 1; $i < $this->headerRow; $i++) {
            fgetcsv(
                $this->handle,
                0,
                $this->options['delimiter'] ?? ',',
                $this->options['enclosure'] ?? '"',
                $this->options['escape'] ?? '\\'
            );
        }

        $headers = fgetcsv(
            $this->handle,
            0,
            $this->options['delimiter'] ?? ',',
            $this->options['enclosure'] ?? '"',
            $this->options['escape'] ?? '\\'
        );

        // Remove BOM from first header if present
        if (!empty($headers) && isset($headers[0])) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        }

        $this->headers = $headers ?: [];
    }

    /**
     * Rewind to start of data (after headers).
     *
     * @return void
     */
    private function rewindToData(): void
    {
        rewind($this->handle);

        // Skip header row(s)
        for ($i = 0; $i < $this->headerRow; $i++) {
            fgetcsv(
                $this->handle,
                0,
                $this->options['delimiter'] ?? ',',
                $this->options['enclosure'] ?? '"',
                $this->options['escape'] ?? '\\'
            );
        }
    }

    /**
     * Read next row from CSV.
     *
     * @return array|false
     */
    private function readNextRow(): array|false
    {
        return fgetcsv(
            $this->handle,
            0,
            $this->options['delimiter'] ?? ',',
            $this->options['enclosure'] ?? '"',
            $this->options['escape'] ?? '\\'
        );
    }

    /**
     * Map row values to headers.
     *
     * @param array $row Row values
     * @return array Mapped row
     */
    private function mapRowToHeaders(array $row): array
    {
        $mapped = [];

        foreach ($this->headers as $index => $header) {
            // Apply column selection
            if ($this->selectColumns !== null && !in_array($header, $this->selectColumns)) {
                continue;
            }

            $mapped[$header] = $row[$index] ?? null;
        }

        return $mapped;
    }

    /**
     * Destructor to ensure handle is closed.
     */
    public function __destruct()
    {
        if ($this->handle !== null) {
            fclose($this->handle);
        }
    }
}
