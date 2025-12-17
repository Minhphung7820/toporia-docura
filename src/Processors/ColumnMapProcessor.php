<?php

declare(strict_types=1);

namespace Toporia\Docura\Processors;

/**
 * Processor that maps column names to new names.
 */
final class ColumnMapProcessor extends AbstractProcessor
{
    /** @var array<string, string> */
    private array $columnMap;
    private bool $removeUnmapped;

    /**
     * @param array<string, string> $columnMap Map of old column name => new column name
     * @param bool $removeUnmapped If true, remove columns not in the map
     */
    public function __construct(array $columnMap, bool $removeUnmapped = false)
    {
        parent::__construct();
        $this->columnMap = $columnMap;
        $this->removeUnmapped = $removeUnmapped;
    }

    /**
     * {@inheritdoc}
     */
    public function processRow(array $row, int $index): ?array
    {
        $result = [];

        foreach ($row as $key => $value) {
            if (isset($this->columnMap[$key])) {
                $result[$this->columnMap[$key]] = $value;
            } elseif (!$this->removeUnmapped) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'column_map';
    }
}
