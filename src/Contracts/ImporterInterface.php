<?php

declare(strict_types=1);

namespace Toporia\Docura\Contracts;

use Generator;

/**
 * Interface for document importers.
 *
 * Defines the contract for importing data from various document formats.
 */
interface ImporterInterface
{
    /**
     * Import data from a document file.
     *
     * @param string $path File path to import from
     * @param array $options Import options
     * @return array Imported data
     */
    public function import(string $path, array $options = []): array;

    /**
     * Import data from raw content.
     *
     * @param string $content Raw document content
     * @param array $options Import options
     * @return array Imported data
     */
    public function fromContent(string $content, array $options = []): array;

    /**
     * Import data using chunked/streaming approach.
     *
     * @param string $path File path to import from
     * @param int $chunkSize Number of rows per chunk
     * @param array $options Import options
     * @return Generator Yields chunks of data
     */
    public function chunk(string $path, int $chunkSize = 1000, array $options = []): Generator;

    /**
     * Import data lazily using a generator (memory-efficient).
     *
     * @param string $path File path to import from
     * @param array $options Import options
     * @return Generator Yields one row at a time
     */
    public function lazy(string $path, array $options = []): Generator;

    /**
     * Import and process each row with a callback.
     *
     * @param string $path File path to import from
     * @param callable $callback Callback for each row
     * @param array $options Import options
     * @return int Number of processed rows
     */
    public function each(string $path, callable $callback, array $options = []): int;

    /**
     * Get the first row(s) from the document.
     *
     * @param string $path File path to import from
     * @param int $count Number of rows to get
     * @param array $options Import options
     * @return array First rows
     */
    public function first(string $path, int $count = 1, array $options = []): array;

    /**
     * Get headers/column names from the document.
     *
     * @param string $path File path to import from
     * @param array $options Import options
     * @return array Headers
     */
    public function headers(string $path, array $options = []): array;

    /**
     * Count total rows in the document.
     *
     * @param string $path File path to import from
     * @param array $options Import options
     * @return int Row count
     */
    public function count(string $path, array $options = []): int;

    /**
     * Validate the document before importing.
     *
     * @param string $path File path to validate
     * @param array $rules Validation rules
     * @return array Validation errors (empty if valid)
     */
    public function validate(string $path, array $rules = []): array;

    /**
     * Get supported import format.
     *
     * @return string Format identifier
     */
    public function getFormat(): string;

    /**
     * Get supported file extensions.
     *
     * @return array File extensions
     */
    public function getSupportedExtensions(): array;
}
