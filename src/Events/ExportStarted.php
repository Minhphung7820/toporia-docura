<?php

declare(strict_types=1);

namespace Toporia\Docura\Events;

/**
 * Event fired when an export operation starts.
 */
final class ExportStarted
{
    public function __construct(
        public readonly string $format,
        public readonly ?string $path = null,
        public readonly array $options = []
    ) {}
}
