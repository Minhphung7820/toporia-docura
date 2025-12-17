<?php

declare(strict_types=1);

namespace Toporia\Docura\Importers;

use Generator;
use Toporia\Docura\Contracts\ImporterInterface;
use Toporia\Docura\Drivers\Csv\NativeCsvDriver;
use Toporia\Docura\Processors\ProcessorInterface;
use Toporia\Docura\Processors\ProcessorPipeline;

/**
 * CSV importer using NativeCsvDriver.
 */
final class CsvImporter implements ImporterInterface
{
    private NativeCsvDriver $driver;
    private ProcessorPipeline $pipeline;

    public function __construct(?NativeCsvDriver $driver = null)
    {
        $this->driver = $driver ?? new NativeCsvDriver();
        $this->pipeline = new ProcessorPipeline();
    }

    /**
     * Add a processor to the import pipeline.
     */
    public function addProcessor(ProcessorInterface $processor): self
    {
        $this->pipeline->add($processor);
        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function import(string $path, array $options = []): array
    {
        $this->driver->open($path, $options);
        $data = $this->driver->readAll();
        $this->driver->close();

        if (!empty($this->pipeline->getProcessors())) {
            $data = $this->pipeline->processAll($data);
        }

        return $data;
    }

    /**
     * {@inheritdoc}
     */
    public function importChunked(string $path, int $chunkSize, array $options = []): Generator
    {
        $this->driver->open($path, $options);

        foreach ($this->driver->readChunked($chunkSize) as $chunk) {
            if (!empty($this->pipeline->getProcessors())) {
                $chunk = $this->pipeline->processAll($chunk);
            }
            yield $chunk;
        }

        $this->driver->close();
    }

    /**
     * {@inheritdoc}
     */
    public function importLazy(string $path, array $options = []): Generator
    {
        $this->driver->open($path, $options);
        $index = 0;

        foreach ($this->driver->readLazy() as $row) {
            if (!empty($this->pipeline->getProcessors())) {
                $row = $this->pipeline->processRow($row, $index);
                if ($row === null) {
                    $index++;
                    continue;
                }
            }
            yield $row;
            $index++;
        }

        $this->driver->close();
    }

    /**
     * {@inheritdoc}
     */
    public function headers(string $path, array $options = []): array
    {
        $this->driver->open($path, $options);
        $headers = $this->driver->getHeaders();
        $this->driver->close();

        return $headers;
    }

    /**
     * {@inheritdoc}
     */
    public function count(string $path, array $options = []): int
    {
        $this->driver->open($path, $options);
        $count = $this->driver->count();
        $this->driver->close();

        return $count;
    }

    /**
     * Get the format name.
     */
    public function getFormat(): string
    {
        return 'csv';
    }
}
