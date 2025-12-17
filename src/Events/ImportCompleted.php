<?php

declare(strict_types=1);

namespace Toporia\Docura\Events;

/**
 * Event fired when an import operation completes.
 */
final class ImportCompleted
{
    public function __construct(
        public readonly string $format,
        public readonly string $path,
        public readonly int $rowCount,
        public readonly float $duration,
        public readonly array $options = []
    ) {}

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
