<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

/**
 * Abstract base class for data processors.
 */
abstract class AbstractProcessor implements ProcessorInterface
{
    protected array $options = [];

    public function __construct(array $options = [])
    {
        $this->options = $options;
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
     * Get an option value.
     */
    protected function getOption(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }
}
