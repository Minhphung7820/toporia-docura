<?php

declare(strict_types=1);

namespace Toporia\Docura\Contracts;

/**
 * Interface for document writers.
 *
 * Writers handle writing data to documents with various formatting options.
 */
interface WriterInterface
{
    /**
     * Write a single row of data.
     *
     * @param array $row Row data
     * @return static
     */
    public function writeRow(array $row): static;

    /**
     * Write multiple rows of data.
     *
     * @param iterable $rows Rows to write
     * @return static
     */
    public function writeRows(iterable $rows): static;

    /**
     * Write header row.
     *
     * @param array $headers Header columns
     * @return static
     */
    public function writeHeader(array $headers): static;

    /**
     * Write a blank row.
     *
     * @param int $count Number of blank rows
     * @return static
     */
    public function writeBlankRow(int $count = 1): static;

    /**
     * Apply styling to current row/cell.
     *
     * @param array $styles Style configuration
     * @return static
     */
    public function withStyle(array $styles): static;

    /**
     * Set column widths.
     *
     * @param array $widths Column widths (index => width or 'auto')
     * @return static
     */
    public function setColumnWidths(array $widths): static;

    /**
     * Freeze rows/columns.
     *
     * @param int $row Row to freeze at
     * @param int $column Column to freeze at
     * @return static
     */
    public function freezePane(int $row = 1, int $column = 0): static;

    /**
     * Add a new sheet (for spreadsheets).
     *
     * @param string $name Sheet name
     * @return static
     */
    public function addSheet(string $name): static;

    /**
     * Switch to a specific sheet.
     *
     * @param string|int $sheet Sheet name or index
     * @return static
     */
    public function setSheet(string|int $sheet): static;

    /**
     * Get total rows written.
     *
     * @return int
     */
    public function getRowCount(): int;

    /**
     * Flush buffer to output (for streaming).
     *
     * @return static
     */
    public function flush(): static;

    /**
     * Close the writer and finalize document.
     *
     * @return string Final document path or content
     */
    public function close(): string;
}
