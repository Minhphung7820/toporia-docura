<?php

declare(strict_types=1);

namespace Toporia\Docura\Events;

/**
 * Event fired when an import operation starts.
 */
final class ImportStarted
{
    public function __construct(
        public readonly string $format,
        public readonly string $path,
        public readonly array $options = []
    ) {}
}
