<?php

declare(strict_types=1);

namespace Toporia\Docura\Jobs;

use Toporia\Docura\DocuraManager;
use Toporia\Docura\Events\ExportCompleted;
use Toporia\Docura\Events\ExportFailed;
use Toporia\Docura\Events\ExportStarted;
use Toporia\Framework\Bus\Contracts\ShouldQueue;
use Throwable;

/**
 * Queue job for background export operations.
 */
final class ExportJob implements ShouldQueue
{
    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(
        private readonly array $data,
        private readonly string $format,
        private readonly string $outputPath,
        private readonly array $options = [],
        private readonly ?string $notifyEmail = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(DocuraManager $docura): void
    {
        $startTime = microtime(true);

        try {
            // Dispatch start event
            if (function_exists('event')) {
                event(new ExportStarted($this->format, $this->options));
            }

            // Perform the export
            $docura->store($this->data, $this->outputPath, $this->format, $this->options);

            $duration = microtime(true) - $startTime;
            $rowCount = is_array($this->data) ? count($this->data) : 0;

            // Dispatch completion event
            if (function_exists('event')) {
                event(new ExportCompleted(
                    $this->format,
                    $this->outputPath,
                    $rowCount,
                    $duration,
                    $this->options
                ));
            }

            // Send notification if email provided
            if ($this->notifyEmail !== null) {
                $this->sendNotification($this->outputPath);
            }
        } catch (Throwable $e) {
            // Dispatch failure event
            if (function_exists('event')) {
                event(new ExportFailed($this->format, $e, $this->options));
            }

            throw $e;
        }
    }

    /**
     * Get the job's display name.
     */
    public function displayName(): string
    {
        return sprintf('Export to %s: %s', strtoupper($this->format), basename($this->outputPath));
    }

    /**
     * Get the tags for the job.
     */
    public function tags(): array
    {
        return ['docura', 'export', $this->format];
    }

    /**
     * Handle job failure.
     */
    public function failed(Throwable $exception): void
    {
        if (function_exists('log_error')) {
            log_error('Export job failed', [
                'format' => $this->format,
                'output_path' => $this->outputPath,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Send notification about completed export.
     */
    private function sendNotification(string $path): void
    {
        // Notification logic can be implemented here
        // For example, send email with download link
        if (function_exists('log_info')) {
            log_info('Export completed', [
                'path' => $path,
                'notify_email' => $this->notifyEmail,
            ]);
        }
    }

    /**
     * Get the data being exported.
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Get the export format.
     */
    public function getFormat(): string
    {
        return $this->format;
    }

    /**
     * Get the output path.
     */
    public function getOutputPath(): string
    {
        return $this->outputPath;
    }

    /**
     * Get export options.
     */
    public function getOptions(): array
    {
        return $this->options;
    }
}
