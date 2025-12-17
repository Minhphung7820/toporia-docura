<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers\Pdf;

use Toporia\Docura\Drivers\AbstractDriver;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * DomPDF driver for PDF generation.
 *
 * Uses the dompdf/dompdf package.
 */
final class DompdfDriver extends AbstractDriver
{
    private mixed $dompdf = null;
    private string $html = '';

    /**
     * @inheritDoc
     */
    public function create(array $options = []): static
    {
        $this->options = $this->mergeOptions($options, $this->getDefaultOptions());

        $dompdfOptions = $this->createDompdfOptions();
        $this->dompdf = new \Dompdf\Dompdf($dompdfOptions);

        // Set paper size and orientation
        $this->dompdf->setPaper(
            $this->options['paper_size'] ?? 'A4',
            $this->options['orientation'] ?? 'portrait'
        );

        return $this;
    }

    /**
     * Set HTML content.
     *
     * @param string $html HTML content
     * @return static
     */
    public function setHtml(string $html): static
    {
        $this->html = $html;
        return $this;
    }

    /**
     * Load HTML content.
     *
     * @param string $html HTML content
     * @return static
     */
    public function loadHtml(string $html): static
    {
        $this->ensureCreated();
        $this->html = $html;
        $this->dompdf->loadHtml($html);
        return $this;
    }

    /**
     * Load HTML from file.
     *
     * @param string $path File path
     * @return static
     */
    public function loadHtmlFile(string $path): static
    {
        if (!file_exists($path)) {
            throw DocuraException::fileNotFound($path);
        }

        return $this->loadHtml(file_get_contents($path));
    }

    /**
     * Set paper size.
     *
     * @param string $size Paper size (A4, Letter, Legal, etc.)
     * @param string $orientation portrait or landscape
     * @return static
     */
    public function setPaper(string $size = 'A4', string $orientation = 'portrait'): static
    {
        $this->ensureCreated();
        $this->dompdf->setPaper($size, $orientation);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function render(): string
    {
        $this->ensureCreated();

        if (empty($this->html)) {
            throw DocuraException::exportFailed('No HTML content set');
        }

        $this->dompdf->render();
        return $this->dompdf->output();
    }

    /**
     * @inheritDoc
     */
    public function save(string $path): string
    {
        $content = $this->render();
        $this->getFileManager()->write($path, $content);
        return $path;
    }

    /**
     * Stream PDF to browser.
     *
     * @param string $filename Filename for download
     * @param array $options Stream options
     * @return void
     */
    public function stream(string $filename = 'document.pdf', array $options = []): void
    {
        $this->ensureCreated();
        $this->dompdf->render();
        $this->dompdf->stream($filename, $options);
    }

    /**
     * Get PDF output.
     *
     * @return string PDF binary content
     */
    public function output(): string
    {
        return $this->render();
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'dompdf';
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return class_exists(\Dompdf\Dompdf::class);
    }

    /**
     * @inheritDoc
     */
    public function getRequirements(): array
    {
        return ['dompdf/dompdf'];
    }

    /**
     * Create DomPDF options.
     *
     * @return \Dompdf\Options
     */
    private function createDompdfOptions(): mixed
    {
        $options = new \Dompdf\Options();

        // Set common options
        $options->set('isRemoteEnabled', $this->options['enable_remote_images'] ?? true);
        $options->set('isPhpEnabled', $this->options['enable_php'] ?? false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultFont', $this->options['default_font'] ?? 'DejaVu Sans');
        $options->set('dpi', $this->options['dpi'] ?? 96);

        // Set temp and font directory
        if (isset($this->options['temp_dir'])) {
            $options->set('tempDir', $this->options['temp_dir']);
        }

        if (isset($this->options['font_dir'])) {
            $options->set('fontDir', $this->options['font_dir']);
        }

        return $options;
    }

    /**
     * Get default options.
     *
     * @return array
     */
    private function getDefaultOptions(): array
    {
        return [
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'default_font' => 'DejaVu Sans',
            'default_font_size' => 12,
            'enable_remote_images' => true,
            'enable_php' => false,
            'dpi' => 96,
        ];
    }

    /**
     * Ensure driver is created.
     *
     * @return void
     */
    private function ensureCreated(): void
    {
        if ($this->dompdf === null) {
            $this->create();
        }
    }
}
