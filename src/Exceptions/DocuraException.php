<?php

declare(strict_types=1);

namespace Toporia\Docura\Exceptions;

use Exception;

/**
 * Base exception for Docura package.
 */
class DocuraException extends Exception
{
    /**
     * Create exception for unsupported format.
     */
    public static function unsupportedFormat(string $format): static
    {
        return new static("Unsupported document format: {$format}");
    }

    /**
     * Create exception for missing driver.
     */
    public static function driverNotFound(string $driver): static
    {
        return new static("Document driver not found: {$driver}");
    }

    /**
     * Create exception for missing dependency.
     */
    public static function missingDependency(string $package, string $driver): static
    {
        return new static(
            "The {$driver} driver requires the {$package} package. " .
            "Install it with: composer require {$package}"
        );
    }

    /**
     * Create exception for invalid file.
     */
    public static function invalidFile(string $path, string $reason = ''): static
    {
        $message = "Invalid file: {$path}";
        if ($reason) {
            $message .= " - {$reason}";
        }
        return new static($message);
    }

    /**
     * Create exception for file not found.
     */
    public static function fileNotFound(string $path): static
    {
        return new static("File not found: {$path}");
    }

    /**
     * Create exception for export failure.
     */
    public static function exportFailed(string $reason): static
    {
        return new static("Export failed: {$reason}");
    }

    /**
     * Create exception for import failure.
     */
    public static function importFailed(string $reason): static
    {
        return new static("Import failed: {$reason}");
    }

    /**
     * Create exception for template not found.
     */
    public static function templateNotFound(string $template): static
    {
        return new static("Template not found: {$template}");
    }

    /**
     * Create exception for write error.
     */
    public static function writeError(string $path, string $reason = ''): static
    {
        $message = "Failed to write to: {$path}";
        if ($reason) {
            $message .= " - {$reason}";
        }
        return new static($message);
    }

    /**
     * Create exception for read error.
     */
    public static function readError(string $path, string $reason = ''): static
    {
        $message = "Failed to read from: {$path}";
        if ($reason) {
            $message .= " - {$reason}";
        }
        return new static($message);
    }

    /**
     * Create exception for memory limit exceeded.
     */
    public static function memoryLimitExceeded(int $used, int $limit): static
    {
        $usedMb = round($used / 1024 / 1024, 2);
        $limitMb = round($limit / 1024 / 1024, 2);
        return new static("Memory limit exceeded: {$usedMb}MB used, {$limitMb}MB limit");
    }

    /**
     * Create exception for validation failure.
     */
    public static function validationFailed(array $errors): static
    {
        $message = "Document validation failed:\n";
        foreach ($errors as $field => $fieldErrors) {
            foreach ((array) $fieldErrors as $error) {
                $message .= "- {$field}: {$error}\n";
            }
        }
        return new static(trim($message));
    }
}
