<?php

declare(strict_types=1);

namespace Toporia\Docura\Jobs;

use Toporia\Docura\DocuraManager;
use Toporia\Docura\Events\ImportCompleted;
use Toporia\Docura\Events\ImportFailed;
use Toporia\Docura\Events\ImportStarted;
use Toporia\Framework\Bus\Contracts\ShouldQueue;
use Throwable;

/**
 * Queue job for background import operations.
 */
final class ImportJob implements ShouldQueue
{
    public int $tries = 3;
    public int $timeout = 600;

    /** @var callable|null */
    private $callback;

    public function __construct(
        private readonly string $path,
        private readonly ?string $format = null,
        private readonly array $options = [],
        ?callable $callback = null,
        private readonly int $chunkSize = 1000
    ) {
        $this->callback = $callback;
    }

    /**
     * Execute the job.
     */
    public function handle(DocuraManager $docura): void
    {
        $startTime = microtime(true);
        $format = $this->format ?? $this->detectFormat();

        try {
            // Dispatch start event
            if (function_exists('event')) {
                event(new ImportStarted($format, $this->path, $this->options));
            }

            $totalRows = 0;

            if ($this->callback !== null) {
                // Process with callback in chunks
                foreach ($docura->importChunked($this->path, $format, $this->chunkSize, $this->options) as $chunk) {
                    ($this->callback)($chunk, $totalRows);
                    $totalRows += count($chunk);
                }
            } else {
                // Standard import
                $data = $docura->import($this->path, $format, $this->options);
                $totalRows = count($data);
            }

            $duration = microtime(true) - $startTime;

            // Dispatch completion event
            if (function_exists('event')) {
                event(new ImportCompleted(
                    $format,
                    $this->path,
                    $totalRows,
                    $duration,
                    $this->options
                ));
            }
        } catch (Throwable $e) {
            // Dispatch failure event
            if (function_exists('event')) {
                event(new ImportFailed($format, $this->path, $e, $this->options));
            }

            throw $e;
        }
    }

    /**
     * Detect format from file extension.
     */
    private function detectFormat(): string
    {
        $extension = strtolower(pathinfo($this->path, PATHINFO_EXTENSION));

        return match ($extension) {
            'xlsx', 'xls' => 'excel',
            'csv' => 'csv',
            'docx', 'doc' => 'word',
            default => $extension,
        };
    }

    /**
     * Get the job's display name.
     */
    public function displayName(): string
    {
        return sprintf('Import from: %s', basename($this->path));
    }

    /**
     * Get the tags for the job.
     */
    public function tags(): array
    {
        return ['docura', 'import', $this->format ?? 'auto'];
    }

    /**
     * Handle job failure.
     */
    public function failed(Throwable $exception): void
    {
        if (function_exists('log_error')) {
            log_error('Import job failed', [
                'path' => $this->path,
                'format' => $this->format,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Get the import path.
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Get the format.
     */
    public function getFormat(): ?string
    {
        return $this->format;
    }

    /**
     * Get import options.
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Get chunk size.
     */
    public function getChunkSize(): int
    {
        return $this->chunkSize;
    }
}
