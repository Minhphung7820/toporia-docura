<?php

declare(strict_types=1);

namespace Toporia\Docura\Contracts;

use Generator;

/**
 * Interface for document readers.
 *
 * Readers handle reading data from documents with streaming support.
 */
interface ReaderInterface
{
    /**
     * Open a document for reading.
     *
     * @param string $path File path
     * @param array $options Reader options
     * @return static
     */
    public function open(string $path, array $options = []): static;

    /**
     * Open from raw content.
     *
     * @param string $content Raw content
     * @param array $options Reader options
     * @return static
     */
    public function openFromContent(string $content, array $options = []): static;

    /**
     * Read all rows from the document.
     *
     * @return array All rows
     */
    public function readAll(): array;

    /**
     * Read rows lazily using a generator.
     *
     * @return Generator
     */
    public function readLazy(): Generator;

    /**
     * Read rows in chunks.
     *
     * @param int $size Chunk size
     * @return Generator Yields arrays of rows
     */
    public function readChunked(int $size = 1000): Generator;

    /**
     * Read a specific row.
     *
     * @param int $index Row index (0-based)
     * @return array|null Row data or null if not found
     */
    public function readRow(int $index): ?array;

    /**
     * Read a range of rows.
     *
     * @param int $start Start index
     * @param int $end End index
     * @return array Rows in range
     */
    public function readRange(int $start, int $end): array;

    /**
     * Get header row.
     *
     * @return array Headers
     */
    public function getHeaders(): array;

    /**
     * Set header row index.
     *
     * @param int $index Row index containing headers
     * @return static
     */
    public function setHeaderRow(int $index): static;

    /**
     * Skip rows from the beginning.
     *
     * @param int $count Number of rows to skip
     * @return static
     */
    public function skip(int $count): static;

    /**
     * Limit number of rows to read.
     *
     * @param int $count Maximum rows
     * @return static
     */
    public function limit(int $count): static;

    /**
     * Select specific columns.
     *
     * @param array $columns Column names or indexes
     * @return static
     */
    public function select(array $columns): static;

    /**
     * Filter rows based on condition.
     *
     * @param callable $callback Filter callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Map rows through a transformation.
     *
     * @param callable $callback Transform callback
     * @return static
     */
    public function map(callable $callback): static;

    /**
     * Get total row count.
     *
     * @return int
     */
    public function count(): int;

    /**
     * Get available sheets (for spreadsheets).
     *
     * @return array Sheet names
     */
    public function getSheets(): array;

    /**
     * Select a specific sheet.
     *
     * @param string|int $sheet Sheet name or index
     * @return static
     */
    public function setSheet(string|int $sheet): static;

    /**
     * Close the reader and free resources.
     *
     * @return void
     */
    public function close(): void;
}
