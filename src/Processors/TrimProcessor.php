<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

/**
 * Processor that trims string values.
 */
final class TrimProcessor extends AbstractProcessor
{
    /** @var array<string>|null */
    private ?array $columns;
    private string $characters;

    /**
     * @param array<string>|null $columns Columns to trim, null for all
     * @param string $characters Characters to trim
     */
    public function __construct(?array $columns = null, string $characters = " \t\n\r\0\x0B")
    {
        parent::__construct();
        $this->columns = $columns;
        $this->characters = $characters;
    }

    /**
     * {@inheritdoc}
     */
    public function processRow(array $row, int $index): ?array
    {
        foreach ($row as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            if ($this->columns === null || in_array($key, $this->columns, true)) {
                $row[$key] = trim($value, $this->characters);
            }
        }

        return $row;
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'trim';
    }
}
