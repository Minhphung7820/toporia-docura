<?php

declare(strict_types=1);

namespace Toporia\Docura\Events;

/**
 * Event fired when an export operation completes.
 */
final class ExportCompleted
{
    public function __construct(
        public readonly string $format,
        public readonly string $path,
        public readonly int $rowCount,
        public readonly float $duration,
        public readonly array $options = []
    ) {}

    /**
     * Get file size in bytes.
     */
    public function getFileSize(): int
    {
        return file_exists($this->path) ? filesize($this->path) : 0;
    }

    /**
     * Get formatted duration.
     */
    public function getFormattedDuration(): string
    {
        if ($this->duration < 1) {
            return round($this->duration * 1000, 2) . 'ms';
        }
        return round($this->duration, 2) . 's';
    }
}
