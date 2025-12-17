<?php

declare(strict_types=1);

namespace Toporia\Docura\Concerns;

use Toporia\Docura\DocuraManager;
use Toporia\Docura\Exporters\ExcelExporter;
use Toporia\Docura\Exporters\CsvExporter;
use Toporia\Docura\Exporters\PdfExporter;

/**
 * Trait for making models/collections exportable.
 *
 * Add this trait to your models or collections to enable easy document exports.
 */
trait Exportable
{
    /**
     * Export to Excel format.
     *
     * @param array $options Export options
     * @return string File path
     */
    public function toExcel(array $options = []): string
    {
        return $this->exportAs('xlsx', $options);
    }

    /**
     * Export to CSV format.
     *
     * @param array $options Export options
     * @return string File path
     */
    public function toCsv(array $options = []): string
    {
        return $this->exportAs('csv', $options);
    }

    /**
     * Export to PDF format.
     *
     * @param array $options Export options
     * @return string File path
     */
    public function toPdf(array $options = []): string
    {
        return $this->exportAs('pdf', $options);
    }

    /**
     * Export to Word format.
     *
     * @param array $options Export options
     * @return string File path
     */
    public function toWord(array $options = []): string
    {
        return $this->exportAs('docx', $options);
    }

    /**
     * Export to specified format.
     *
     * @param string $format Export format
     * @param array $options Export options
     * @return string File path
     */
    public function exportAs(string $format, array $options = []): string
    {
        $data = $this->getExportableData();

        return docura()->export($data, $format, $options);
    }

    /**
     * Download as Excel.
     *
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    public function downloadAsExcel(string $filename = 'export.xlsx', array $options = []): void
    {
        $this->downloadAs($filename, 'xlsx', $options);
    }

    /**
     * Download as CSV.
     *
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    public function downloadAsCsv(string $filename = 'export.csv', array $options = []): void
    {
        $this->downloadAs($filename, 'csv', $options);
    }

    /**
     * Download as PDF.
     *
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    public function downloadAsPdf(string $filename = 'export.pdf', array $options = []): void
    {
        $this->downloadAs($filename, 'pdf', $options);
    }

    /**
     * Download as specified format.
     *
     * @param string $filename Download filename
     * @param string $format Export format
     * @param array $options Export options
     * @return void
     */
    public function downloadAs(string $filename, string $format, array $options = []): void
    {
        $data = $this->getExportableData();

        docura()->download($data, $filename, $format, $options);
    }

    /**
     * Get exportable data from the model/collection.
     *
     * Override this method to customize export data.
     *
     * @return array
     */
    protected function getExportableData(): array
    {
        // If this is a collection or array
        if (is_iterable($this)) {
            $data = [];
            foreach ($this as $item) {
                if (is_object($item) && method_exists($item, 'toArray')) {
                    $data[] = $item->toArray();
                } elseif (is_array($item)) {
                    $data[] = $item;
                } else {
                    $data[] = (array) $item;
                }
            }
            return $data;
        }

        // If this is a single model
        if (method_exists($this, 'toArray')) {
            return [$this->toArray()];
        }

        return [(array) $this];
    }

    /**
     * Get export columns/headers.
     *
     * Override this method to customize export columns.
     *
     * @return array|null Columns or null for auto-detection
     */
    protected function getExportColumns(): ?array
    {
        return null;
    }

    /**
     * Get export column mappings (database column => display name).
     *
     * Override this method to customize column headers.
     *
     * @return array
     */
    protected function getExportColumnMap(): array
    {
        return [];
    }
}
