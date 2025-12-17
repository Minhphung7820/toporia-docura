<?php

declare(strict_types=1);

namespace Toporia\Docura\Support;

use Toporia\Docura\Exceptions\DocuraException;

/**
 * File manager for document operations.
 *
 * Handles file system operations for imports/exports.
 */
final class FileManager
{
    private string $tempPath;
    private string $exportPath;
    private string $importPath;

    public function __construct(array $config = [])
    {
        $basePath = $config['base_path'] ?? getcwd();

        $this->tempPath = $config['temp_path'] ?? $basePath . '/storage/docura/temp';
        $this->exportPath = $config['export_path'] ?? $basePath . '/storage/docura/exports';
        $this->importPath = $config['import_path'] ?? $basePath . '/storage/docura/imports';
    }

    /**
     * Create a temporary file.
     *
     * @param string $prefix File prefix
     * @param string $extension File extension
     * @return string Temporary file path
     */
    public function createTempFile(string $prefix = 'docura_', string $extension = ''): string
    {
        $this->ensureDirectory($this->tempPath);

        $filename = $prefix . uniqid() . '_' . time();
        if ($extension) {
            $filename .= '.' . ltrim($extension, '.');
        }

        $path = $this->tempPath . '/' . $filename;
        touch($path);

        return $path;
    }

    /**
     * Create export file path.
     *
     * @param string $filename Filename
     * @param string|null $subdirectory Optional subdirectory
     * @return string Export file path
     */
    public function createExportPath(string $filename, ?string $subdirectory = null): string
    {
        $path = $this->exportPath;

        if ($subdirectory) {
            $path .= '/' . trim($subdirectory, '/');
        }

        $this->ensureDirectory($path);

        return $path . '/' . $filename;
    }

    /**
     * Resolve import file path.
     *
     * @param string $filename Filename or path
     * @return string Full file path
     */
    public function resolveImportPath(string $filename): string
    {
        // If it's already an absolute path
        if ($this->isAbsolutePath($filename)) {
            return $filename;
        }

        // Check if file exists relative to import path
        $importFullPath = $this->importPath . '/' . $filename;
        if (file_exists($importFullPath)) {
            return $importFullPath;
        }

        // Check if file exists relative to current directory
        if (file_exists($filename)) {
            return realpath($filename);
        }

        throw DocuraException::fileNotFound($filename);
    }

    /**
     * Validate file exists and is readable.
     *
     * @param string $path File path
     * @return bool
     */
    public function validateFile(string $path): bool
    {
        return file_exists($path) && is_readable($path);
    }

    /**
     * Validate file extension.
     *
     * @param string $path File path
     * @param array $allowedExtensions Allowed extensions
     * @return bool
     */
    public function validateExtension(string $path, array $allowedExtensions): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($extension, array_map('strtolower', $allowedExtensions), true);
    }

    /**
     * Validate file size.
     *
     * @param string $path File path
     * @param int $maxSize Maximum size in bytes
     * @return bool
     */
    public function validateSize(string $path, int $maxSize): bool
    {
        return filesize($path) <= $maxSize;
    }

    /**
     * Get file size.
     *
     * @param string $path File path
     * @return int Size in bytes
     */
    public function getFileSize(string $path): int
    {
        return filesize($path) ?: 0;
    }

    /**
     * Get file extension.
     *
     * @param string $path File path
     * @return string Extension without dot
     */
    public function getExtension(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    /**
     * Get MIME type of file.
     *
     * @param string $path File path
     * @return string MIME type
     */
    public function getMimeType(string $path): string
    {
        $extension = $this->getExtension($path);

        return match ($extension) {
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'csv' => 'text/csv',
            'html', 'htm' => 'text/html',
            'txt' => 'text/plain',
            'json' => 'application/json',
            'xml' => 'application/xml',
            default => mime_content_type($path) ?: 'application/octet-stream',
        };
    }

    /**
     * Delete a file.
     *
     * @param string $path File path
     * @return bool
     */
    public function delete(string $path): bool
    {
        if (file_exists($path)) {
            return unlink($path);
        }
        return false;
    }

    /**
     * Move a file.
     *
     * @param string $from Source path
     * @param string $to Destination path
     * @return bool
     */
    public function move(string $from, string $to): bool
    {
        $this->ensureDirectory(dirname($to));
        return rename($from, $to);
    }

    /**
     * Copy a file.
     *
     * @param string $from Source path
     * @param string $to Destination path
     * @return bool
     */
    public function copy(string $from, string $to): bool
    {
        $this->ensureDirectory(dirname($to));
        return copy($from, $to);
    }

    /**
     * Read file contents.
     *
     * @param string $path File path
     * @return string File contents
     */
    public function read(string $path): string
    {
        if (!$this->validateFile($path)) {
            throw DocuraException::fileNotFound($path);
        }

        return file_get_contents($path) ?: '';
    }

    /**
     * Write content to file.
     *
     * @param string $path File path
     * @param string $content Content to write
     * @return int Bytes written
     */
    public function write(string $path, string $content): int
    {
        $this->ensureDirectory(dirname($path));

        $result = file_put_contents($path, $content, LOCK_EX);

        if ($result === false) {
            throw DocuraException::writeError($path);
        }

        return $result;
    }

    /**
     * Append content to file.
     *
     * @param string $path File path
     * @param string $content Content to append
     * @return int Bytes written
     */
    public function append(string $path, string $content): int
    {
        $this->ensureDirectory(dirname($path));

        $result = file_put_contents($path, $content, FILE_APPEND | LOCK_EX);

        if ($result === false) {
            throw DocuraException::writeError($path);
        }

        return $result;
    }

    /**
     * Clean up old temporary files.
     *
     * @param int $maxAge Maximum age in seconds
     * @return int Number of files deleted
     */
    public function cleanupTemp(int $maxAge = 3600): int
    {
        $deleted = 0;
        $now = time();

        if (!is_dir($this->tempPath)) {
            return 0;
        }

        $files = glob($this->tempPath . '/*');
        foreach ($files as $file) {
            if (is_file($file) && ($now - filemtime($file)) > $maxAge) {
                if (unlink($file)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * Get temp path.
     *
     * @return string
     */
    public function getTempPath(): string
    {
        return $this->tempPath;
    }

    /**
     * Get export path.
     *
     * @return string
     */
    public function getExportPath(): string
    {
        return $this->exportPath;
    }

    /**
     * Get import path.
     *
     * @return string
     */
    public function getImportPath(): string
    {
        return $this->importPath;
    }

    /**
     * Ensure directory exists.
     *
     * @param string $path Directory path
     * @return void
     */
    public function ensureDirectory(string $path): void
    {
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }

    /**
     * Check if path is absolute.
     *
     * @param string $path Path to check
     * @return bool
     */
    private function isAbsolutePath(string $path): bool
    {
        // Unix absolute path
        if (str_starts_with($path, '/')) {
            return true;
        }

        // Windows absolute path
        if (preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            return true;
        }

        return false;
    }
}
