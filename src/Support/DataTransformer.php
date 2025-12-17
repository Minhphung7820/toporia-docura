<?php

declare(strict_types=1);

namespace Toporia\Docura\Support;

use Generator;

/**
 * Data transformer for document operations.
 *
 * Handles data normalization and transformation for imports/exports.
 */
final class DataTransformer
{
    /**
     * Transform data to array format suitable for export.
     *
     * @param mixed $data Input data
     * @return array Transformed data
     */
    public static function toExportArray(mixed $data): array
    {
        if (is_array($data)) {
            return self::normalizeArray($data);
        }

        if (is_iterable($data)) {
            return self::normalizeIterable($data);
        }

        if (is_object($data)) {
            if (method_exists($data, 'toArray')) {
                return [self::normalizeRow($data->toArray())];
            }
            return [self::normalizeRow((array) $data)];
        }

        return [];
    }

    /**
     * Transform data lazily for memory-efficient processing.
     *
     * @param mixed $data Input data
     * @return Generator
     */
    public static function toLazyExportArray(mixed $data): Generator
    {
        if (is_array($data)) {
            foreach ($data as $row) {
                yield self::normalizeRow($row);
            }
            return;
        }

        if (is_iterable($data)) {
            foreach ($data as $row) {
                yield self::normalizeRow($row);
            }
            return;
        }

        if (is_object($data) && method_exists($data, 'toArray')) {
            yield self::normalizeRow($data->toArray());
        }
    }

    /**
     * Extract headers from data.
     *
     * @param array $data Data array
     * @param array|null $customHeaders Custom header mapping
     * @return array Headers
     */
    public static function extractHeaders(array $data, ?array $customHeaders = null): array
    {
        if (empty($data)) {
            return [];
        }

        $firstRow = reset($data);
        if (!is_array($firstRow)) {
            return [];
        }

        $keys = array_keys($firstRow);

        if ($customHeaders !== null) {
            return array_map(fn($key) => $customHeaders[$key] ?? self::humanizeKey($key), $keys);
        }

        return array_map([self::class, 'humanizeKey'], $keys);
    }

    /**
     * Map data columns based on mapping configuration.
     *
     * @param array $data Data array
     * @param array $mapping Column mapping (from => to)
     * @return array Mapped data
     */
    public static function mapColumns(array $data, array $mapping): array
    {
        if (empty($mapping)) {
            return $data;
        }

        return array_map(function ($row) use ($mapping) {
            $mapped = [];
            foreach ($row as $key => $value) {
                $newKey = $mapping[$key] ?? $key;
                $mapped[$newKey] = $value;
            }
            return $mapped;
        }, $data);
    }

    /**
     * Filter columns to only include specified ones.
     *
     * @param array $data Data array
     * @param array $columns Columns to include
     * @return array Filtered data
     */
    public static function selectColumns(array $data, array $columns): array
    {
        if (empty($columns)) {
            return $data;
        }

        return array_map(function ($row) use ($columns) {
            return array_intersect_key($row, array_flip($columns));
        }, $data);
    }

    /**
     * Transform values based on transformers.
     *
     * @param array $data Data array
     * @param array $transformers Column transformers (column => callable)
     * @return array Transformed data
     */
    public static function transformValues(array $data, array $transformers): array
    {
        if (empty($transformers)) {
            return $data;
        }

        return array_map(function ($row) use ($transformers) {
            foreach ($transformers as $column => $transformer) {
                if (isset($row[$column]) && is_callable($transformer)) {
                    $row[$column] = $transformer($row[$column], $row);
                }
            }
            return $row;
        }, $data);
    }

    /**
     * Normalize a single row of data.
     *
     * @param mixed $row Row data
     * @return array Normalized row
     */
    public static function normalizeRow(mixed $row): array
    {
        if (is_array($row)) {
            return self::normalizeValues($row);
        }

        if (is_object($row)) {
            if (method_exists($row, 'toArray')) {
                return self::normalizeValues($row->toArray());
            }
            return self::normalizeValues((array) $row);
        }

        return [];
    }

    /**
     * Normalize array values for export.
     *
     * @param array $row Row data
     * @return array Normalized row
     */
    public static function normalizeValues(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalized[$key] = self::normalizeValue($value);
        }

        return $normalized;
    }

    /**
     * Normalize a single value for export.
     *
     * @param mixed $value Value to normalize
     * @return mixed Normalized value
     */
    public static function normalizeValue(mixed $value): mixed
    {
        // Handle null
        if ($value === null) {
            return '';
        }

        // Handle booleans
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        // Handle DateTime objects
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        // Handle arrays/objects (convert to JSON)
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return $value;
    }

    /**
     * Convert key to human-readable format.
     *
     * @param string $key Original key
     * @return string Humanized key
     */
    public static function humanizeKey(string $key): string
    {
        // Handle snake_case
        $key = str_replace('_', ' ', $key);

        // Handle camelCase
        $key = preg_replace('/([a-z])([A-Z])/', '$1 $2', $key);

        // Capitalize words
        return ucwords(strtolower($key));
    }

    /**
     * Normalize array data.
     *
     * @param array $data Array data
     * @return array Normalized array
     */
    private static function normalizeArray(array $data): array
    {
        // Check if this is a list of rows or a single row
        if (self::isAssociativeArray($data)) {
            return [self::normalizeRow($data)];
        }

        return array_map([self::class, 'normalizeRow'], $data);
    }

    /**
     * Normalize iterable data.
     *
     * @param iterable $data Iterable data
     * @return array Normalized array
     */
    private static function normalizeIterable(iterable $data): array
    {
        $result = [];
        foreach ($data as $row) {
            $result[] = self::normalizeRow($row);
        }
        return $result;
    }

    /**
     * Check if array is associative.
     *
     * @param array $array Array to check
     * @return bool
     */
    private static function isAssociativeArray(array $array): bool
    {
        if (empty($array)) {
            return false;
        }

        return array_keys($array) !== range(0, count($array) - 1);
    }
}
