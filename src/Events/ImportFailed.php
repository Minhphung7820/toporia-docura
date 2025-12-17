<?php

declare(strict_types=1);

namespace Toporia\Docura\Events;

use Throwable;

/**
 * Event fired when an import operation fails.
 */
final class ImportFailed
{
    public function __construct(
        public readonly string $format,
        public readonly string $path,
        public readonly Throwable $exception,
        public readonly array $options = []
    ) {}

    /**
     * Get error message.
     */
    public function getMessage(): string
    {
        return $this->exception->getMessage();
    }

    /**
     * Get error code.
     */
    public function getCode(): int
    {
        return (int) $this->exception->getCode();
    }
}
