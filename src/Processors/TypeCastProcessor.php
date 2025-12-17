<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

use DateTime;
use DateTimeInterface;

/**
 * Processor that casts column values to specified types.
 */
final class TypeCastProcessor extends AbstractProcessor
{
    /** @var array<string, string> */
    private array $typeCasts;

    /**
     * @param array<string, string> $typeCasts Map of column name => type (int, float, bool, string, date, datetime, array, json)
     */
    public function __construct(array $typeCasts)
    {
        parent::__construct();
        $this->typeCasts = $typeCasts;
    }

    /**
     * {@inheritdoc}
     */
    public function processRow(array $row, int $index): ?array
    {
        foreach ($this->typeCasts as $column => $type) {
            if (!array_key_exists($column, $row)) {
                continue;
            }

            $row[$column] = $this->castValue($row[$column], $type);
        }

        return $row;
    }

    /**
     * Cast a value to the specified type.
     */
    private function castValue(mixed $value, string $type): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match (strtolower($type)) {
            'int', 'integer' => (int) $value,
            'float', 'double', 'decimal' => (float) $value,
            'bool', 'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'string' => (string) $value,
            'date' => $this->castToDate($value),
            'datetime' => $this->castToDateTime($value),
            'array' => is_array($value) ? $value : [$value],
            'json' => is_string($value) ? json_decode($value, true) : $value,
            default => $value,
        };
    }

    /**
     * Cast value to date string.
     */
    private function castToDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            return date('Y-m-d', (int) $value);
        }

        $timestamp = strtotime((string) $value);
        return $timestamp !== false ? date('Y-m-d', $timestamp) : null;
    }

    /**
     * Cast value to datetime string.
     */
    private function castToDateTime(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_numeric($value)) {
            return date('Y-m-d H:i:s', (int) $value);
        }

        $timestamp = strtotime((string) $value);
        return $timestamp !== false ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'type_cast';
    }
}
