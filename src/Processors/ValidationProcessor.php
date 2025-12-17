<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

/**
 * Processor that validates rows and optionally filters invalid ones.
 */
final class ValidationProcessor extends AbstractProcessor
{
    /** @var array<string, array<string>> */
    private array $rules;
    private bool $skipInvalid;

    /** @var array<int, array<string, array<string>>> */
    private array $errors = [];

    /**
     * @param array<string, array<string>> $rules Validation rules per column
     * @param bool $skipInvalid If true, skip invalid rows instead of including them
     */
    public function __construct(array $rules, bool $skipInvalid = false)
    {
        parent::__construct();
        $this->rules = $rules;
        $this->skipInvalid = $skipInvalid;
    }

    /**
     * {@inheritdoc}
     */
    public function processRow(array $row, int $index): ?array
    {
        $rowErrors = [];

        foreach ($this->rules as $column => $rules) {
            $value = $row[$column] ?? null;
            $columnErrors = $this->validateValue($value, $rules, $column);

            if (!empty($columnErrors)) {
                $rowErrors[$column] = $columnErrors;
            }
        }

        if (!empty($rowErrors)) {
            $this->errors[$index] = $rowErrors;

            if ($this->skipInvalid) {
                return null;
            }
        }

        return $row;
    }

    /**
     * Validate a single value against rules.
     *
     * @return array<string>
     */
    private function validateValue(mixed $value, array $rules, string $column): array
    {
        $errors = [];

        foreach ($rules as $rule) {
            $error = $this->applyRule($value, $rule, $column);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /**
     * Apply a single validation rule.
     */
    private function applyRule(mixed $value, string $rule, string $column): ?string
    {
        $parts = explode(':', $rule, 2);
        $ruleName = $parts[0];
        $params = isset($parts[1]) ? explode(',', $parts[1]) : [];

        return match ($ruleName) {
            'required' => $this->validateRequired($value, $column),
            'email' => $this->validateEmail($value, $column),
            'numeric' => $this->validateNumeric($value, $column),
            'integer' => $this->validateInteger($value, $column),
            'min' => $this->validateMin($value, $column, $params[0] ?? 0),
            'max' => $this->validateMax($value, $column, $params[0] ?? PHP_INT_MAX),
            'between' => $this->validateBetween($value, $column, $params[0] ?? 0, $params[1] ?? PHP_INT_MAX),
            'regex' => $this->validateRegex($value, $column, $params[0] ?? ''),
            'in' => $this->validateIn($value, $column, $params),
            default => null,
        };
    }

    private function validateRequired(mixed $value, string $column): ?string
    {
        if ($value === null || $value === '') {
            return "{$column} is required";
        }
        return null;
    }

    private function validateEmail(mixed $value, string $column): ?string
    {
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return "{$column} must be a valid email";
        }
        return null;
    }

    private function validateNumeric(mixed $value, string $column): ?string
    {
        if ($value !== null && $value !== '' && !is_numeric($value)) {
            return "{$column} must be numeric";
        }
        return null;
    }

    private function validateInteger(mixed $value, string $column): ?string
    {
        if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
            return "{$column} must be an integer";
        }
        return null;
    }

    private function validateMin(mixed $value, string $column, mixed $min): ?string
    {
        if (is_numeric($value) && $value < $min) {
            return "{$column} must be at least {$min}";
        }
        if (is_string($value) && strlen($value) < $min) {
            return "{$column} must be at least {$min} characters";
        }
        return null;
    }

    private function validateMax(mixed $value, string $column, mixed $max): ?string
    {
        if (is_numeric($value) && $value > $max) {
            return "{$column} must not exceed {$max}";
        }
        if (is_string($value) && strlen($value) > $max) {
            return "{$column} must not exceed {$max} characters";
        }
        return null;
    }

    private function validateBetween(mixed $value, string $column, mixed $min, mixed $max): ?string
    {
        if (is_numeric($value) && ($value < $min || $value > $max)) {
            return "{$column} must be between {$min} and {$max}";
        }
        return null;
    }

    private function validateRegex(mixed $value, string $column, string $pattern): ?string
    {
        if ($value !== null && $value !== '' && !preg_match($pattern, (string) $value)) {
            return "{$column} format is invalid";
        }
        return null;
    }

    private function validateIn(mixed $value, string $column, array $allowed): ?string
    {
        if ($value !== null && $value !== '' && !in_array($value, $allowed, true)) {
            return "{$column} must be one of: " . implode(', ', $allowed);
        }
        return null;
    }

    /**
     * Get all validation errors.
     *
     * @return array<int, array<string, array<string>>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Check if there are any validation errors.
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Clear validation errors.
     */
    public function clearErrors(): void
    {
        $this->errors = [];
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'validation';
    }
}
