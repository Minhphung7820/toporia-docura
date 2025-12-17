<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

/**
 * Processor that filters rows based on conditions.
 */
final class FilterProcessor extends AbstractProcessor
{
    /** @var array<array{column: string, operator: string, value: mixed}> */
    private array $conditions;
    private string $logic;

    /**
     * @param array<array{column: string, operator: string, value: mixed}> $conditions
     * @param string $logic 'and' or 'or'
     */
    public function __construct(array $conditions, string $logic = 'and')
    {
        parent::__construct();
        $this->conditions = $conditions;
        $this->logic = strtolower($logic);
    }

    /**
     * {@inheritdoc}
     */
    public function processRow(array $row, int $index): ?array
    {
        $results = [];

        foreach ($this->conditions as $condition) {
            $column = $condition['column'];
            $operator = $condition['operator'];
            $expected = $condition['value'];
            $actual = $row[$column] ?? null;

            $results[] = $this->evaluateCondition($actual, $operator, $expected);
        }

        $passes = $this->logic === 'or'
            ? in_array(true, $results, true)
            : !in_array(false, $results, true);

        return $passes ? $row : null;
    }

    /**
     * Evaluate a single condition.
     */
    private function evaluateCondition(mixed $actual, string $operator, mixed $expected): bool
    {
        return match ($operator) {
            '=' , '==' => $actual == $expected,
            '===' => $actual === $expected,
            '!=' , '<>' => $actual != $expected,
            '!==' => $actual !== $expected,
            '>' => $actual > $expected,
            '>=' => $actual >= $expected,
            '<' => $actual < $expected,
            '<=' => $actual <= $expected,
            'like' => $this->matchLike($actual, $expected),
            'not_like' => !$this->matchLike($actual, $expected),
            'in' => in_array($actual, (array) $expected, true),
            'not_in' => !in_array($actual, (array) $expected, true),
            'null', 'is_null' => $actual === null,
            'not_null', 'is_not_null' => $actual !== null,
            'empty' => empty($actual),
            'not_empty' => !empty($actual),
            'contains' => is_string($actual) && str_contains($actual, (string) $expected),
            'starts_with' => is_string($actual) && str_starts_with($actual, (string) $expected),
            'ends_with' => is_string($actual) && str_ends_with($actual, (string) $expected),
            'regex' => is_string($actual) && preg_match((string) $expected, $actual) === 1,
            default => false,
        };
    }

    /**
     * Match LIKE pattern (SQL-style with % wildcards).
     */
    private function matchLike(mixed $value, mixed $pattern): bool
    {
        if (!is_string($value) || !is_string($pattern)) {
            return false;
        }

        $regex = '/^' . str_replace(
            ['%', '_'],
            ['.*', '.'],
            preg_quote($pattern, '/')
        ) . '$/i';

        return preg_match($regex, $value) === 1;
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'filter';
    }

    /**
     * Create a simple equals condition.
     */
    public static function equals(string $column, mixed $value): array
    {
        return ['column' => $column, 'operator' => '=', 'value' => $value];
    }

    /**
     * Create a greater than condition.
     */
    public static function greaterThan(string $column, mixed $value): array
    {
        return ['column' => $column, 'operator' => '>', 'value' => $value];
    }

    /**
     * Create a less than condition.
     */
    public static function lessThan(string $column, mixed $value): array
    {
        return ['column' => $column, 'operator' => '<', 'value' => $value];
    }

    /**
     * Create a contains condition.
     */
    public static function contains(string $column, string $value): array
    {
        return ['column' => $column, 'operator' => 'contains', 'value' => $value];
    }

    /**
     * Create an in condition.
     */
    public static function in(string $column, array $values): array
    {
        return ['column' => $column, 'operator' => 'in', 'value' => $values];
    }
}
