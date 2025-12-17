<?php

declare(strict_types=1);

use Toporia\Docura\DocuraManager;
use Toporia\Docura\Exporters\ExcelExporter;
use Toporia\Docura\Exporters\PdfExporter;
use Toporia\Docura\Exporters\WordExporter;

if (!function_exists('docura')) {
    /**
     * Get the Docura manager instance.
     *
     * @return DocuraManager
     */
    function docura(): DocuraManager
    {
        if (function_exists('app')) {
            return app(DocuraManager::class);
        }

        static $instance = null;

        if ($instance === null) {
            $config = [];

            // Try to load config if function exists
            if (function_exists('config')) {
                $config = config('docura', []);
            }

            $instance = new DocuraManager($config);
        }

        return $instance;
    }
}

if (!function_exists('export_pdf')) {
    /**
     * Export data to PDF.
     *
     * @param mixed $data Data to export
     * @param array $options Export options
     * @return string File path
     */
    function export_pdf(mixed $data, array $options = []): string
    {
        return docura()->export($data, 'pdf', $options);
    }
}

if (!function_exists('export_excel')) {
    /**
     * Export data to Excel.
     *
     * @param mixed $data Data to export
     * @param array $options Export options
     * @return string File path
     */
    function export_excel(mixed $data, array $options = []): string
    {
        return docura()->export($data, 'xlsx', $options);
    }
}

if (!function_exists('export_csv')) {
    /**
     * Export data to CSV.
     *
     * @param mixed $data Data to export
     * @param array $options Export options
     * @return string File path
     */
    function export_csv(mixed $data, array $options = []): string
    {
        return docura()->export($data, 'csv', $options);
    }
}

if (!function_exists('export_word')) {
    /**
     * Export data to Word document.
     *
     * @param mixed $data Data to export
     * @param array $options Export options
     * @return string File path
     */
    function export_word(mixed $data, array $options = []): string
    {
        return docura()->export($data, 'docx', $options);
    }
}

if (!function_exists('import_excel')) {
    /**
     * Import data from Excel file.
     *
     * @param string $path File path
     * @param array $options Import options
     * @return array Imported data
     */
    function import_excel(string $path, array $options = []): array
    {
        return docura()->import($path, 'excel', $options);
    }
}

if (!function_exists('import_csv')) {
    /**
     * Import data from CSV file.
     *
     * @param string $path File path
     * @param array $options Import options
     * @return array Imported data
     */
    function import_csv(string $path, array $options = []): array
    {
        return docura()->import($path, 'csv', $options);
    }
}

if (!function_exists('download_excel')) {
    /**
     * Download data as Excel file.
     *
     * @param mixed $data Data to export
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    function download_excel(mixed $data, string $filename = 'export.xlsx', array $options = []): void
    {
        docura()->download($data, $filename, 'xlsx', $options);
    }
}

if (!function_exists('download_csv')) {
    /**
     * Download data as CSV file.
     *
     * @param mixed $data Data to export
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    function download_csv(mixed $data, string $filename = 'export.csv', array $options = []): void
    {
        docura()->download($data, $filename, 'csv', $options);
    }
}

if (!function_exists('download_pdf')) {
    /**
     * Download data as PDF file.
     *
     * @param mixed $data Data to export
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    function download_pdf(mixed $data, string $filename = 'export.pdf', array $options = []): void
    {
        docura()->download($data, $filename, 'pdf', $options);
    }
}

if (!function_exists('download_word')) {
    /**
     * Download data as Word file.
     *
     * @param mixed $data Data to export
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    function download_word(mixed $data, string $filename = 'document.docx', array $options = []): void
    {
        docura()->download($data, $filename, 'docx', $options);
    }
}
