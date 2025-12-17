<?php

declare(strict_types=1);

namespace Toporia\Docura\Exporters;

use Toporia\Docura\Contracts\ExporterInterface;
use Toporia\Docura\Drivers\Pdf\DompdfDriver;
use Toporia\Docura\Drivers\Pdf\MpdfDriver;
use Toporia\Docura\Drivers\Pdf\TcpdfDriver;
use Toporia\Docura\Exceptions\DocuraException;
use Toporia\Docura\Support\DataTransformer;
use Toporia\Docura\Support\FileManager;
use Toporia\Docura\Templates\TemplateEngine;

/**
 * PDF Exporter - exports data to PDF format.
 */
final class PdfExporter implements ExporterInterface
{
    private array $config;
    private FileManager $fileManager;
    private mixed $driver = null;
    private ?string $template = null;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->fileManager = new FileManager($config['storage'] ?? []);
    }

    /**
     * @inheritDoc
     */
    public function export(mixed $data, array $options = []): string
    {
        $path = $options['path'] ?? $this->fileManager->createExportPath(
            $this->generateFilename($options)
        );

        return $this->store($data, $path, $options);
    }

    /**
     * @inheritDoc
     */
    public function raw(mixed $data, array $options = []): string
    {
        $driver = $this->getDriver($options);
        $html = $this->generateHtml($data, $options);

        $driver->create($options)->loadHtml($html);

        return $driver->render();
    }

    /**
     * @inheritDoc
     */
    public function download(mixed $data, string $filename, array $options = []): void
    {
        $driver = $this->getDriver($options);
        $html = $this->generateHtml($data, $options);

        $driver->create($options)->loadHtml($html);

        // Set headers for download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        echo $driver->render();
        exit;
    }

    /**
     * @inheritDoc
     */
    public function store(mixed $data, string $path, array $options = []): string
    {
        $driver = $this->getDriver($options);
        $html = $this->generateHtml($data, $options);

        $driver->create($options)->loadHtml($html);

        return $driver->save($path);
    }

    /**
     * @inheritDoc
     */
    public function queue(mixed $data, string $path, array $options = []): string
    {
        // Generate a unique job ID
        $jobId = uniqid('pdf_export_', true);

        // In a real implementation, this would dispatch to a queue
        // For now, we'll process synchronously and return the job ID
        $this->store($data, $path, $options);

        return $jobId;
    }

    /**
     * Set template for PDF generation.
     *
     * @param string $template Template name or path
     * @return static
     */
    public function template(string $template): static
    {
        $this->template = $template;
        return $this;
    }

    /**
     * Set driver to use.
     *
     * @param string $driver Driver name (dompdf, tcpdf, mpdf)
     * @return static
     */
    public function using(string $driver): static
    {
        $this->config['pdf_driver'] = $driver;
        return $this;
    }

    /**
     * Set paper size.
     *
     * @param string $size Paper size (A4, Letter, etc.)
     * @param string $orientation portrait or landscape
     * @return static
     */
    public function paper(string $size = 'A4', string $orientation = 'portrait'): static
    {
        $this->config['paper_size'] = $size;
        $this->config['orientation'] = $orientation;
        return $this;
    }

    /**
     * Set margins.
     *
     * @param float $top Top margin
     * @param float $right Right margin
     * @param float $bottom Bottom margin
     * @param float $left Left margin
     * @return static
     */
    public function margins(float $top, float $right, float $bottom, float $left): static
    {
        $this->config['margin'] = [
            'top' => $top,
            'right' => $right,
            'bottom' => $bottom,
            'left' => $left,
        ];
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getFormat(): string
    {
        return 'pdf';
    }

    /**
     * @inheritDoc
     */
    public function getMimeType(): string
    {
        return 'application/pdf';
    }

    /**
     * @inheritDoc
     */
    public function getExtension(): string
    {
        return 'pdf';
    }

    /**
     * Generate HTML from data.
     *
     * @param mixed $data Data
     * @param array $options Options
     * @return string HTML content
     */
    private function generateHtml(mixed $data, array $options = []): string
    {
        // If HTML is directly provided
        if (isset($options['html'])) {
            return $options['html'];
        }

        // If template is specified
        $templateName = $options['template'] ?? $this->template;
        if ($templateName !== null) {
            $template = TemplateEngine::make($templateName, $this->config['templates'] ?? []);
            return $template->render([
                'data' => $data,
                'rows' => DataTransformer::toExportArray($data),
                'options' => $options,
            ]);
        }

        // Generate default table HTML
        return $this->generateTableHtml($data, $options);
    }

    /**
     * Generate default table HTML for data.
     *
     * @param mixed $data Data
     * @param array $options Options
     * @return string HTML
     */
    private function generateTableHtml(mixed $data, array $options = []): string
    {
        $rows = DataTransformer::toExportArray($data);
        $headers = DataTransformer::extractHeaders($rows, $options['headers'] ?? null);

        $title = $options['title'] ?? 'Export';

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{$title}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        h1 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #fafafa;
        }
        .footer {
            margin-top: 20px;
            font-size: 10px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
HTML;

        if (!empty($title) && ($options['show_title'] ?? true)) {
            $html .= "<h1>{$title}</h1>";
        }

        $html .= '<table><thead><tr>';

        foreach ($headers as $header) {
            $html .= '<th>' . htmlspecialchars((string) $header) . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($headers as $key => $header) {
                $value = $row[$key] ?? '';
                $html .= '<td>' . htmlspecialchars((string) $value) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        if ($options['show_footer'] ?? true) {
            $date = date('Y-m-d H:i:s');
            $html .= "<div class=\"footer\">Generated on {$date} by Docura</div>";
        }

        $html .= '</body></html>';

        return $html;
    }

    /**
     * Get PDF driver instance.
     *
     * @param array $options Options
     * @return DompdfDriver|TcpdfDriver|MpdfDriver
     */
    private function getDriver(array $options = []): DompdfDriver|TcpdfDriver|MpdfDriver
    {
        $driverName = $options['driver'] ?? $this->config['pdf_driver'] ?? 'dompdf';

        return match ($driverName) {
            'dompdf' => new DompdfDriver($this->config['pdf'] ?? []),
            'tcpdf' => new TcpdfDriver($this->config['pdf'] ?? []),
            'mpdf' => new MpdfDriver($this->config['pdf'] ?? []),
            default => throw DocuraException::driverNotFound($driverName),
        };
    }

    /**
     * Generate export filename.
     *
     * @param array $options Options
     * @return string
     */
    private function generateFilename(array $options = []): string
    {
        $prefix = $options['filename_prefix'] ?? 'export';
        $timestamp = date('Y-m-d_His');
        return "{$prefix}_{$timestamp}.pdf";
    }
}
