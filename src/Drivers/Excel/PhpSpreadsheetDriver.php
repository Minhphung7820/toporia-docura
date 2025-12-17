<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers\Excel;

use Generator;
use Toporia\Docura\Concerns\HasStyles;
use Toporia\Docura\Contracts\ReaderInterface;
use Toporia\Docura\Contracts\WriterInterface;
use Toporia\Docura\Drivers\AbstractDriver;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * PhpSpreadsheet driver for Excel document generation.
 *
 * Uses the phpoffice/phpspreadsheet package.
 */
final class PhpSpreadsheetDriver extends AbstractDriver implements WriterInterface, ReaderInterface
{
    use HasStyles;

    private mixed $spreadsheet = null;
    private mixed $activeSheet = null;
    private int $currentRow = 1;
    private array $columnWidths = [];
    /** @var callable|null */
    private $filterCallback = null;
    /** @var callable|null */
    private $mapCallback = null;
    private int $skipRows = 0;
    private int $limitRows = 0;
    private ?array $selectColumns = null;
    private int $headerRow = 1;
    private ?string $openedFile = null;

    /**
     * @inheritDoc
     */
    public function create(array $options = []): static
    {
        $this->options = $this->mergeOptions($options, $this->getDefaultOptions());

        $this->spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $this->activeSheet = $this->spreadsheet->getActiveSheet();
        $this->currentRow = 1;

        // Set document properties
        $properties = $this->spreadsheet->getProperties();
        if (isset($this->options['title'])) {
            $properties->setTitle($this->options['title']);
        }
        if (isset($this->options['subject'])) {
            $properties->setSubject($this->options['subject']);
        }
        if (isset($this->options['creator'])) {
            $properties->setCreator($this->options['creator']);
        }
        if (isset($this->options['company'])) {
            $properties->setCompany($this->options['company']);
        }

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
        $this->openedFile = $path;

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);

        // Optimize for read-only
        if ($options['read_only'] ?? true) {
            $reader->setReadDataOnly(true);
        }

        $this->spreadsheet = $reader->load($path);
        $this->activeSheet = $this->spreadsheet->getActiveSheet();
        $this->currentRow = 1;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function openFromContent(string $content, array $options = []): static
    {
        $tempFile = $this->createTempFile('xlsx');
        file_put_contents($tempFile, $content);

        $this->open($tempFile, $options);
        unlink($tempFile);

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function writeRow(array $row): static
    {
        $this->ensureCreated();

        $column = 1;
        $styles = $this->consumeStyles();

        foreach ($row as $value) {
            $cell = $this->activeSheet->getCellByColumnAndRow($column, $this->currentRow);
            $cell->setValue($value);

            if (!empty($styles)) {
                $this->applyCellStyles($cell, $styles);
            }

            $column++;
        }

        $this->currentRow++;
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
        $this->bold(true)->background('F0F0F0')->align('center');
        $this->writeRow($headers);

        // Auto-size columns based on headers
        if ($this->options['auto_size_columns'] ?? true) {
            foreach (range('A', chr(ord('A') + count($headers) - 1)) as $col) {
                $this->activeSheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function writeBlankRow(int $count = 1): static
    {
        $this->currentRow += $count;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setColumnWidths(array $widths): static
    {
        $this->ensureCreated();

        foreach ($widths as $column => $width) {
            $colLetter = is_int($column)
                ? \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column + 1)
                : $column;

            if ($width === 'auto') {
                $this->activeSheet->getColumnDimension($colLetter)->setAutoSize(true);
            } else {
                $this->activeSheet->getColumnDimension($colLetter)->setWidth($width);
            }
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function freezePane(int $row = 1, int $column = 0): static
    {
        $this->ensureCreated();

        $colLetter = $column > 0
            ? \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column + 1)
            : 'A';

        $this->activeSheet->freezePane($colLetter . ($row + 1));
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function addSheet(string $name): static
    {
        $this->ensureCreated();

        $sheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($this->spreadsheet, $name);
        $this->spreadsheet->addSheet($sheet);
        $this->activeSheet = $sheet;
        $this->currentRow = 1;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setSheet(string|int $sheet): static
    {
        $this->ensureCreated();

        if (is_int($sheet)) {
            $this->activeSheet = $this->spreadsheet->getSheet($sheet);
        } else {
            $this->activeSheet = $this->spreadsheet->getSheetByName($sheet);
        }

        if ($this->activeSheet === null) {
            throw DocuraException::exportFailed("Sheet not found: {$sheet}");
        }

        $this->currentRow = 1;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getRowCount(): int
    {
        return $this->currentRow - 1;
    }

    /**
     * @inheritDoc
     */
    public function flush(): static
    {
        // PhpSpreadsheet doesn't support streaming, so this is a no-op
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function close(): string
    {
        $tempFile = $this->createTempFile('xlsx');
        $this->save($tempFile);
        return $tempFile;
    }

    /**
     * @inheritDoc
     */
    public function readAll(): array
    {
        $this->ensureOpened();

        $data = [];
        $highestRow = $this->activeSheet->getHighestRow();
        $highestColumn = $this->activeSheet->getHighestColumn();

        $headers = $this->getHeaders();

        $startRow = $this->headerRow + 1 + $this->skipRows;
        $endRow = $this->limitRows > 0
            ? min($startRow + $this->limitRows - 1, $highestRow)
            : $highestRow;

        for ($row = $startRow; $row <= $endRow; $row++) {
            $rowData = $this->readRowData($row, $highestColumn, $headers);

            if ($this->filterCallback !== null && !($this->filterCallback)($rowData)) {
                continue;
            }

            if ($this->mapCallback !== null) {
                $rowData = ($this->mapCallback)($rowData);
            }

            $data[] = $rowData;
        }

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function readLazy(): Generator
    {
        $this->ensureOpened();

        $highestRow = $this->activeSheet->getHighestRow();
        $highestColumn = $this->activeSheet->getHighestColumn();
        $headers = $this->getHeaders();

        $startRow = $this->headerRow + 1 + $this->skipRows;
        $endRow = $this->limitRows > 0
            ? min($startRow + $this->limitRows - 1, $highestRow)
            : $highestRow;

        for ($row = $startRow; $row <= $endRow; $row++) {
            $rowData = $this->readRowData($row, $highestColumn, $headers);

            if ($this->filterCallback !== null && !($this->filterCallback)($rowData)) {
                continue;
            }

            if ($this->mapCallback !== null) {
                $rowData = ($this->mapCallback)($rowData);
            }

            yield $rowData;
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
        $this->ensureOpened();

        $actualRow = $this->headerRow + 1 + $index;
        $highestRow = $this->activeSheet->getHighestRow();

        if ($actualRow > $highestRow) {
            return null;
        }

        $highestColumn = $this->activeSheet->getHighestColumn();
        $headers = $this->getHeaders();

        return $this->readRowData($actualRow, $highestColumn, $headers);
    }

    /**
     * @inheritDoc
     */
    public function readRange(int $start, int $end): array
    {
        $data = [];
        for ($i = $start; $i <= $end; $i++) {
            $row = $this->readRow($i);
            if ($row !== null) {
                $data[] = $row;
            }
        }
        return $data;
    }

    /**
     * @inheritDoc
     */
    public function getHeaders(): array
    {
        $this->ensureOpened();

        $headers = [];
        $highestColumn = $this->activeSheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $value = $this->activeSheet->getCellByColumnAndRow($col, $this->headerRow)->getValue();
            $headers[] = $value ?? "Column{$col}";
        }

        if ($this->selectColumns !== null) {
            $headers = array_intersect($headers, $this->selectColumns);
        }

        return $headers;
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
        $this->ensureOpened();
        return $this->activeSheet->getHighestRow() - $this->headerRow;
    }

    /**
     * @inheritDoc
     */
    public function getSheets(): array
    {
        $this->ensureOpened();
        return $this->spreadsheet->getSheetNames();
    }

    /**
     * @inheritDoc
     */
    public function render(): string
    {
        $this->ensureCreated();

        $tempFile = $this->createTempFile('xlsx');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($this->spreadsheet);
        $writer->save($tempFile);

        $content = file_get_contents($tempFile);
        unlink($tempFile);

        return $content;
    }

    /**
     * @inheritDoc
     */
    public function save(string $path): string
    {
        $this->ensureCreated();

        $format = $this->getFormatFromPath($path);
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($this->spreadsheet, $format);

        // CSV-specific settings
        if ($format === 'Csv') {
            $writer->setDelimiter($this->options['csv_delimiter'] ?? ',');
            $writer->setEnclosure($this->options['csv_enclosure'] ?? '"');
            $writer->setUseBOM($this->options['csv_bom'] ?? true);
        }

        $writer->save($path);
        return $path;
    }

    /**
     * Get Spreadsheet instance for advanced operations.
     *
     * @return mixed Spreadsheet instance
     */
    public function getSpreadsheet(): mixed
    {
        $this->ensureCreated();
        return $this->spreadsheet;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'phpspreadsheet';
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class);
    }

    /**
     * @inheritDoc
     */
    public function getRequirements(): array
    {
        return ['phpoffice/phpspreadsheet'];
    }

    /**
     * Get default options.
     *
     * @return array
     */
    private function getDefaultOptions(): array
    {
        return [
            'auto_size_columns' => true,
            'csv_delimiter' => ',',
            'csv_enclosure' => '"',
            'csv_bom' => true,
        ];
    }

    /**
     * Ensure driver is created.
     *
     * @return void
     */
    private function ensureCreated(): void
    {
        if ($this->spreadsheet === null) {
            $this->create();
        }
    }

    /**
     * Ensure file is opened.
     *
     * @return void
     */
    private function ensureOpened(): void
    {
        if ($this->spreadsheet === null) {
            throw DocuraException::readError('No file opened');
        }
    }

    /**
     * Read row data.
     *
     * @param int $row Row number
     * @param string $highestColumn Highest column letter
     * @param array $headers Headers
     * @return array Row data
     */
    private function readRowData(int $row, string $highestColumn, array $headers): array
    {
        $rowData = [];
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $value = $this->activeSheet->getCellByColumnAndRow($col, $row)->getValue();
            $header = $headers[$col - 1] ?? "Column{$col}";

            // Apply column selection
            if ($this->selectColumns !== null && !in_array($header, $this->selectColumns)) {
                continue;
            }

            $rowData[$header] = $value;
        }

        return $rowData;
    }

    /**
     * Apply cell styles.
     *
     * @param mixed $cell Cell object
     * @param array $styles Styles to apply
     * @return void
     */
    private function applyCellStyles(mixed $cell, array $styles): void
    {
        $styleObject = $cell->getStyle();

        if (isset($styles['font'])) {
            $font = $styleObject->getFont();
            if (isset($styles['font']['name'])) {
                $font->setName($styles['font']['name']);
            }
            if (isset($styles['font']['size'])) {
                $font->setSize($styles['font']['size']);
            }
            if (isset($styles['font']['bold'])) {
                $font->setBold($styles['font']['bold']);
            }
            if (isset($styles['font']['italic'])) {
                $font->setItalic($styles['font']['italic']);
            }
            if (isset($styles['font']['underline'])) {
                $font->setUnderline($styles['font']['underline']);
            }
            if (isset($styles['font']['color'])) {
                $font->getColor()->setRGB($styles['font']['color']);
            }
        }

        if (isset($styles['fill'])) {
            $fill = $styleObject->getFill();
            $fill->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
            $fill->getStartColor()->setRGB($styles['fill']['color']);
        }

        if (isset($styles['alignment'])) {
            $alignment = $styleObject->getAlignment();
            if (isset($styles['alignment']['horizontal'])) {
                $alignment->setHorizontal($styles['alignment']['horizontal']);
            }
            if (isset($styles['alignment']['vertical'])) {
                $alignment->setVertical($styles['alignment']['vertical']);
            }
        }

        if (isset($styles['borders'])) {
            $borders = $styleObject->getBorders();
            if (isset($styles['borders']['outline'])) {
                $borders->getOutline()
                    ->setBorderStyle($styles['borders']['outline']['style'])
                    ->getColor()->setRGB($styles['borders']['outline']['color']);
            }
        }

        if (isset($styles['numberFormat'])) {
            $styleObject->getNumberFormat()->setFormatCode($styles['numberFormat']);
        }
    }

    /**
     * Get format from file path.
     *
     * @param string $path File path
     * @return string
     */
    private function getFormatFromPath(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'xlsx' => 'Xlsx',
            'xls' => 'Xls',
            'csv' => 'Csv',
            'ods' => 'Ods',
            'html' => 'Html',
            'pdf' => 'Pdf',
            default => 'Xlsx',
        };
    }
}
