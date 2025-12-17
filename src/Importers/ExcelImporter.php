<?php

declare(strict_types=1);

namespace Toporia\Docura\Importers;

use Generator;
use Toporia\Docura\Contracts\ImporterInterface;
use Toporia\Docura\Drivers\Csv\NativeCsvDriver;
use Toporia\Docura\Drivers\Excel\PhpSpreadsheetDriver;
use Toporia\Docura\Exceptions\DocuraException;
use Toporia\Docura\Support\FileManager;

/**
 * Excel/CSV Importer - imports data from Excel and CSV files.
 */
final class ExcelImporter implements ImporterInterface
{
    private array $config;
    private FileManager $fileManager;
    private ?string $format = null;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->fileManager = new FileManager($config['storage'] ?? []);
    }

    /**
     * @inheritDoc
     */
    public function import(string $path, array $options = []): array
    {
        $driver = $this->getDriver($path, $options);
        $driver->open($path, $options);

        $data = $driver->readAll();
        $driver->close();

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function fromContent(string $content, array $options = []): array
    {
        $format = $options['format'] ?? $this->format ?? 'xlsx';
        $driver = $this->getDriverByFormat($format, $options);

        $driver->openFromContent($content, $options);
        $data = $driver->readAll();
        $driver->close();

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function chunk(string $path, int $chunkSize = 1000, array $options = []): Generator
    {
        $driver = $this->getDriver($path, $options);
        $driver->open($path, $options);

        foreach ($driver->readChunked($chunkSize) as $chunk) {
            yield $chunk;
        }

        $driver->close();
    }

    /**
     * @inheritDoc
     */
    public function lazy(string $path, array $options = []): Generator
    {
        $driver = $this->getDriver($path, $options);
        $driver->open($path, $options);

        foreach ($driver->readLazy() as $row) {
            yield $row;
        }

        $driver->close();
    }

    /**
     * @inheritDoc
     */
    public function each(string $path, callable $callback, array $options = []): int
    {
        $count = 0;

        foreach ($this->lazy($path, $options) as $row) {
            $callback($row, $count);
            $count++;
        }

        return $count;
    }

    /**
     * @inheritDoc
     */
    public function first(string $path, int $count = 1, array $options = []): array
    {
        $driver = $this->getDriver($path, $options);
        $driver->open($path, $options);

        $data = $driver->readRange(0, $count - 1);
        $driver->close();

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function headers(string $path, array $options = []): array
    {
        $driver = $this->getDriver($path, $options);
        $driver->open($path, $options);

        $headerList = $driver->getHeaders();
        $driver->close();

        return $headerList;
    }

    /**
     * @inheritDoc
     */
    public function count(string $path, array $options = []): int
    {
        $driver = $this->getDriver($path, $options);
        $driver->open($path, $options);

        $rowCount = $driver->count();
        $driver->close();

        return $rowCount;
    }

    /**
     * @inheritDoc
     */
    public function validate(string $path, array $rules = []): array
    {
        $errors = [];

        // Validate file exists
        if (!file_exists($path)) {
            return ['file' => ['File not found: ' . $path]];
        }

        // Validate extension
        $allowedExtensions = $this->config['security']['allowed_extensions'] ?? ['xlsx', 'xls', 'csv'];
        if (!$this->fileManager->validateExtension($path, $allowedExtensions)) {
            return ['file' => ['Invalid file extension']];
        }

        // Validate file size
        $maxSize = $this->config['security']['max_file_size'] ?? 52428800;
        if (!$this->fileManager->validateSize($path, $maxSize)) {
            return ['file' => ['File exceeds maximum size limit']];
        }

        // Validate data if rules provided
        if (!empty($rules)) {
            try {
                $firstRows = $this->first($path, 10);
                $errors = $this->validateData($firstRows, $rules);
            } catch (\Exception $e) {
                $errors['file'] = ['Unable to read file: ' . $e->getMessage()];
            }
        }

        return $errors;
    }

    /**
     * Set import format.
     *
     * @param string $format xlsx, xls, csv
     * @return static
     */
    public function format(string $format): static
    {
        $this->format = $format;
        return $this;
    }

    /**
     * Get sheet names from Excel file.
     *
     * @param string $path File path
     * @return array Sheet names
     */
    public function getSheets(string $path): array
    {
        $driver = $this->getDriver($path, []);
        $driver->open($path, []);

        $sheets = $driver->getSheets();
        $driver->close();

        return $sheets;
    }

    /**
     * Import specific sheet.
     *
     * @param string $path File path
     * @param string|int $sheet Sheet name or index
     * @param array $options Options
     * @return array Sheet data
     */
    public function importSheet(string $path, string|int $sheet, array $options = []): array
    {
        $driver = $this->getDriver($path, $options);
        $driver->open($path, $options);
        $driver->setSheet($sheet);

        $data = $driver->readAll();
        $driver->close();

        return $data;
    }

    /**
     * @inheritDoc
     */
    public function getFormat(): string
    {
        return $this->format ?? 'excel';
    }

    /**
     * @inheritDoc
     */
    public function getSupportedExtensions(): array
    {
        return ['xlsx', 'xls', 'csv', 'ods'];
    }

    /**
     * Get driver instance based on file path.
     *
     * @param string $path File path
     * @param array $options Options
     * @return PhpSpreadsheetDriver|NativeCsvDriver
     */
    private function getDriver(string $path, array $options): PhpSpreadsheetDriver|NativeCsvDriver
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return $this->getDriverByFormat($extension, $options);
    }

    /**
     * Get driver instance by format.
     *
     * @param string $format Format
     * @param array $options Options
     * @return PhpSpreadsheetDriver|NativeCsvDriver
     */
    private function getDriverByFormat(string $format, array $options): PhpSpreadsheetDriver|NativeCsvDriver
    {
        if ($format === 'csv') {
            return new NativeCsvDriver($this->config['csv'] ?? []);
        }

        return new PhpSpreadsheetDriver($this->config['excel'] ?? []);
    }

    /**
     * Validate data against rules.
     *
     * @param array $data Data rows
     * @param array $rules Validation rules
     * @return array Validation errors
     */
    private function validateData(array $data, array $rules): array
    {
        $errors = [];

        foreach ($data as $rowIndex => $row) {
            foreach ($rules as $column => $columnRules) {
                $value = $row[$column] ?? null;
                $columnRules = is_array($columnRules) ? $columnRules : explode('|', $columnRules);

                foreach ($columnRules as $rule) {
                    $error = $this->validateValue($value, $rule, $column);
                    if ($error !== null) {
                        $errors["row_{$rowIndex}"][$column][] = $error;
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Validate a single value.
     *
     * @param mixed $value Value
     * @param string $rule Rule
     * @param string $column Column name
     * @return string|null Error message or null
     */
    private function validateValue(mixed $value, string $rule, string $column): ?string
    {
        $parts = explode(':', $rule);
        $ruleName = $parts[0];
        $ruleParam = $parts[1] ?? null;

        return match ($ruleName) {
            'required' => empty($value) ? "{$column} is required" : null,
            'numeric' => !is_numeric($value) && !empty($value) ? "{$column} must be numeric" : null,
            'email' => !filter_var($value, FILTER_VALIDATE_EMAIL) && !empty($value) ? "{$column} must be a valid email" : null,
            'min' => strlen((string) $value) < (int) $ruleParam ? "{$column} must be at least {$ruleParam} characters" : null,
            'max' => strlen((string) $value) > (int) $ruleParam ? "{$column} must not exceed {$ruleParam} characters" : null,
            'in' => !in_array($value, explode(',', $ruleParam ?? '')) && !empty($value) ? "{$column} must be one of: {$ruleParam}" : null,
            default => null,
        };
    }
}
