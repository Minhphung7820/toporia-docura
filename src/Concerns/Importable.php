<?php

declare(strict_types=1);

namespace Toporia\Docura\Concerns;

use Generator;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * Trait for making models importable from documents.
 *
 * Add this trait to your models to enable easy document imports.
 */
trait Importable
{
    /**
     * Import data from Excel file.
     *
     * @param string $path File path
     * @param array $options Import options
     * @return array Created models
     */
    public static function importFromExcel(string $path, array $options = []): array
    {
        return static::importFrom($path, 'xlsx', $options);
    }

    /**
     * Import data from CSV file.
     *
     * @param string $path File path
     * @param array $options Import options
     * @return array Created models
     */
    public static function importFromCsv(string $path, array $options = []): array
    {
        return static::importFrom($path, 'csv', $options);
    }

    /**
     * Import data from any supported format.
     *
     * @param string $path File path
     * @param string|null $format Format (auto-detected if null)
     * @param array $options Import options
     * @return array Created models
     */
    public static function importFrom(string $path, ?string $format = null, array $options = []): array
    {
        $format = $format ?? static::detectFormat($path);
        $data = docura()->import($path, $format, $options);

        return static::createFromImportData($data, $options);
    }

    /**
     * Import data in chunks (memory-efficient).
     *
     * @param string $path File path
     * @param int $chunkSize Chunk size
     * @param callable|null $callback Callback for each chunk
     * @param array $options Import options
     * @return int Total imported count
     */
    public static function importChunked(
        string $path,
        int $chunkSize = 1000,
        ?callable $callback = null,
        array $options = []
    ): int {
        $format = $options['format'] ?? static::detectFormat($path);
        $total = 0;

        foreach (docura()->importChunked($path, $format, $chunkSize, $options) as $chunk) {
            $models = static::createFromImportData($chunk, $options);
            $total += count($models);

            if ($callback !== null) {
                $callback($models, $total);
            }
        }

        return $total;
    }

    /**
     * Import data lazily using a generator.
     *
     * @param string $path File path
     * @param array $options Import options
     * @return Generator Yields models one at a time
     */
    public static function importLazy(string $path, array $options = []): Generator
    {
        $format = $options['format'] ?? static::detectFormat($path);

        foreach (docura()->importLazy($path, $format, $options) as $row) {
            yield static::createFromRow($row, $options);
        }
    }

    /**
     * Validate import data without actually importing.
     *
     * @param string $path File path
     * @param array $rules Validation rules
     * @param array $options Import options
     * @return array Validation errors
     */
    public static function validateImport(string $path, array $rules = [], array $options = []): array
    {
        $format = $options['format'] ?? static::detectFormat($path);
        $rules = array_merge(static::getImportValidationRules(), $rules);

        return docura()->validateImport($path, $format, $rules, $options);
    }

    /**
     * Create models from imported data.
     *
     * @param array $data Imported rows
     * @param array $options Import options
     * @return array Created models
     */
    protected static function createFromImportData(array $data, array $options = []): array
    {
        $models = [];
        $columnMap = array_merge(static::getImportColumnMap(), $options['column_map'] ?? []);

        foreach ($data as $row) {
            $mappedRow = static::mapImportRow($row, $columnMap);
            $model = static::createFromRow($mappedRow, $options);

            if ($model !== null) {
                $models[] = $model;
            }
        }

        return $models;
    }

    /**
     * Create a single model from an imported row.
     *
     * @param array $row Row data
     * @param array $options Import options
     * @return static|null Created model or null if skipped
     */
    protected static function createFromRow(array $row, array $options = []): ?static
    {
        // Filter to only fillable fields if model has $fillable
        if (property_exists(static::class, 'fillable')) {
            $fillable = static::$fillable ?? [];
            if (!empty($fillable)) {
                $row = array_intersect_key($row, array_flip($fillable));
            }
        }

        // Skip empty rows
        if (empty(array_filter($row))) {
            return null;
        }

        // Use upsert if unique key specified
        if (isset($options['unique_by'])) {
            return static::updateOrCreate(
                array_intersect_key($row, array_flip((array) $options['unique_by'])),
                $row
            );
        }

        return static::create($row);
    }

    /**
     * Map import row columns to model attributes.
     *
     * @param array $row Original row
     * @param array $columnMap Column mappings
     * @return array Mapped row
     */
    protected static function mapImportRow(array $row, array $columnMap): array
    {
        if (empty($columnMap)) {
            return $row;
        }

        $mapped = [];
        foreach ($row as $key => $value) {
            $mappedKey = $columnMap[$key] ?? $key;
            $mapped[$mappedKey] = $value;
        }

        return $mapped;
    }

    /**
     * Detect file format from extension.
     *
     * @param string $path File path
     * @return string Format
     */
    protected static function detectFormat(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'xlsx', 'xls' => 'excel',
            'csv' => 'csv',
            'pdf' => 'pdf',
            'docx', 'doc' => 'word',
            default => throw DocuraException::unsupportedFormat($extension),
        };
    }

    /**
     * Get column mapping for imports (file column => model attribute).
     *
     * Override this method to customize column mapping.
     *
     * @return array
     */
    protected static function getImportColumnMap(): array
    {
        return [];
    }

    /**
     * Get validation rules for imports.
     *
     * Override this method to customize validation.
     *
     * @return array
     */
    protected static function getImportValidationRules(): array
    {
        return [];
    }
}
