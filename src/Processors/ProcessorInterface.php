<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

/**
 * Interface for data processors.
 */
interface ProcessorInterface
{
    /**
     * Process a single row of data.
     *
     * @param array<string, mixed> $row
     * @param int $index
     * @return array<string, mixed>|null Return null to skip the row
     */
    public function processRow(array $row, int $index): ?array;

    /**
     * Process all data at once.
     *
     * @param array<int, array<string, mixed>> $data
     * @return array<int, array<string, mixed>>
     */
    public function processAll(array $data): array;

    /**
     * Get processor name.
     */
    public function getName(): string;
}
