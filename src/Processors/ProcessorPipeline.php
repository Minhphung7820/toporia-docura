<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

/**
 * Pipeline for chaining multiple processors.
 */
final class ProcessorPipeline implements ProcessorInterface
{
    /** @var array<ProcessorInterface> */
    private array $processors = [];

    /**
     * Add a processor to the pipeline.
     */
    public function add(ProcessorInterface $processor): self
    {
        $this->processors[] = $processor;
        return $this;
    }

    /**
     * Add multiple processors.
     *
     * @param array<ProcessorInterface> $processors
     */
    public function addMany(array $processors): self
    {
        foreach ($processors as $processor) {
            $this->add($processor);
        }
        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function processRow(array $row, int $index): ?array
    {
        foreach ($this->processors as $processor) {
            $row = $processor->processRow($row, $index);
            if ($row === null) {
                return null;
            }
        }

        return $row;
    }

    /**
     * {@inheritdoc}
     */
    public function processAll(array $data): array
    {
        $result = [];

        foreach ($data as $index => $row) {
            $processed = $this->processRow($row, $index);
            if ($processed !== null) {
                $result[] = $processed;
            }
        }

        return $result;
    }

    /**
     * Process data as a generator for memory efficiency.
     *
     * @param iterable<array<string, mixed>> $data
     * @return \Generator<array<string, mixed>>
     */
    public function processLazy(iterable $data): \Generator
    {
        $index = 0;
        foreach ($data as $row) {
            $processed = $this->processRow($row, $index++);
            if ($processed !== null) {
                yield $processed;
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'pipeline';
    }

    /**
     * Get all processors in the pipeline.
     *
     * @return array<ProcessorInterface>
     */
    public function getProcessors(): array
    {
        return $this->processors;
    }

    /**
     * Clear all processors.
     */
    public function clear(): self
    {
        $this->processors = [];
        return $this;
    }

    /**
     * Create a new pipeline with processors.
     *
     * @param array<ProcessorInterface> $processors
     */
    public static function make(array $processors = []): self
    {
        $pipeline = new self();
        return $pipeline->addMany($processors);
    }
}
