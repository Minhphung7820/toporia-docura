<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers\Pdf;

use Toporia\Docura\Drivers\AbstractDriver;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * mPDF driver for PDF generation.
 *
 * Uses the mpdf/mpdf package.
 * Excellent for complex HTML/CSS and CJK character support.
 */
final class MpdfDriver extends AbstractDriver
{
    private mixed $mpdf = null;
    private string $html = '';

    /**
     * @inheritDoc
     */
    public function create(array $options = []): static
    {
        $this->options = $this->mergeOptions($options, $this->getDefaultOptions());

        $mpdfConfig = [
            'mode' => $this->options['mode'] ?? 'utf-8',
            'format' => $this->options['paper_size'] ?? 'A4',
            'orientation' => $this->options['orientation'] ?? 'P',
            'default_font' => $this->options['default_font'] ?? 'dejavusans',
            'default_font_size' => $this->options['default_font_size'] ?? 12,
            'margin_left' => $this->options['margin']['left'] ?? 10,
            'margin_right' => $this->options['margin']['right'] ?? 10,
            'margin_top' => $this->options['margin']['top'] ?? 10,
            'margin_bottom' => $this->options['margin']['bottom'] ?? 10,
            'margin_header' => $this->options['margin']['header'] ?? 5,
            'margin_footer' => $this->options['margin']['footer'] ?? 5,
        ];

        // Set temp directory
        if (isset($this->options['temp_dir'])) {
            $mpdfConfig['tempDir'] = $this->options['temp_dir'];
        } else {
            $mpdfConfig['tempDir'] = sys_get_temp_dir() . '/mpdf';
        }

        $this->mpdf = new \Mpdf\Mpdf($mpdfConfig);

        // Enable remote images
        if ($this->options['enable_remote_images'] ?? true) {
            $this->mpdf->curlAllowUnsafeSslRequests = true;
        }

        // Set document info
        $this->mpdf->SetCreator($this->options['creator'] ?? 'Docura');
        $this->mpdf->SetAuthor($this->options['author'] ?? '');
        $this->mpdf->SetTitle($this->options['title'] ?? '');
        $this->mpdf->SetSubject($this->options['subject'] ?? '');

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
        return $this;
    }

    /**
     * Write HTML content.
     *
     * @param string $html HTML content
     * @return static
     */
    public function writeHtml(string $html): static
    {
        $this->ensureCreated();
        $this->mpdf->WriteHTML($html);
        return $this;
    }

    /**
     * Add a new page.
     *
     * @param string|null $orientation P or L
     * @param string|null $format Page format
     * @return static
     */
    public function addPage(?string $orientation = null, ?string $format = null): static
    {
        $this->ensureCreated();
        $this->mpdf->AddPage($orientation ?? '', $format ?? '');
        return $this;
    }

    /**
     * Set header content.
     *
     * @param string $html Header HTML
     * @return static
     */
    public function setHeader(string $html): static
    {
        $this->ensureCreated();
        $this->mpdf->SetHTMLHeader($html);
        return $this;
    }

    /**
     * Set footer content.
     *
     * @param string $html Footer HTML
     * @return static
     */
    public function setFooter(string $html): static
    {
        $this->ensureCreated();
        $this->mpdf->SetHTMLFooter($html);
        return $this;
    }

    /**
     * Add watermark.
     *
     * @param string $text Watermark text
     * @param float $alpha Transparency (0-1)
     * @return static
     */
    public function setWatermark(string $text, float $alpha = 0.1): static
    {
        $this->ensureCreated();
        $this->mpdf->SetWatermarkText($text, $alpha);
        $this->mpdf->showWatermarkText = true;
        return $this;
    }

    /**
     * Add watermark image.
     *
     * @param string $path Image path
     * @param float $alpha Transparency (0-1)
     * @return static
     */
    public function setWatermarkImage(string $path, float $alpha = 0.2): static
    {
        $this->ensureCreated();
        $this->mpdf->SetWatermarkImage($path, $alpha);
        $this->mpdf->showWatermarkImage = true;
        return $this;
    }

    /**
     * Set document protection.
     *
     * @param array $permissions Allowed permissions
     * @param string $userPassword User password
     * @param string $ownerPassword Owner password
     * @return static
     */
    public function setProtection(
        array $permissions = [],
        string $userPassword = '',
        string $ownerPassword = ''
    ): static {
        $this->ensureCreated();
        $this->mpdf->SetProtection($permissions, $userPassword, $ownerPassword);
        return $this;
    }

    /**
     * Include a stylesheet.
     *
     * @param string $css CSS content
     * @return static
     */
    public function addStylesheet(string $css): static
    {
        $this->ensureCreated();
        $this->mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function render(): string
    {
        $this->ensureCreated();

        if (!empty($this->html)) {
            $this->mpdf->WriteHTML($this->html);
        }

        return $this->mpdf->Output('', 'S');
    }

    /**
     * @inheritDoc
     */
    public function save(string $path): string
    {
        $this->ensureCreated();

        if (!empty($this->html)) {
            $this->mpdf->WriteHTML($this->html);
        }

        $this->mpdf->Output($path, 'F');
        return $path;
    }

    /**
     * Stream PDF to browser.
     *
     * @param string $filename Filename for download
     * @return void
     */
    public function stream(string $filename = 'document.pdf'): void
    {
        $this->ensureCreated();

        if (!empty($this->html)) {
            $this->mpdf->WriteHTML($this->html);
        }

        $this->mpdf->Output($filename, 'D');
    }

    /**
     * Display PDF inline in browser.
     *
     * @param string $filename Filename
     * @return void
     */
    public function inline(string $filename = 'document.pdf'): void
    {
        $this->ensureCreated();

        if (!empty($this->html)) {
            $this->mpdf->WriteHTML($this->html);
        }

        $this->mpdf->Output($filename, 'I');
    }

    /**
     * Get mPDF instance for advanced operations.
     *
     * @return mixed mPDF instance
     */
    public function getMpdf(): mixed
    {
        $this->ensureCreated();
        return $this->mpdf;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'mpdf';
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return class_exists(\Mpdf\Mpdf::class);
    }

    /**
     * @inheritDoc
     */
    public function getRequirements(): array
    {
        return ['mpdf/mpdf'];
    }

    /**
     * Get default options.
     *
     * @return array
     */
    private function getDefaultOptions(): array
    {
        return [
            'mode' => 'utf-8',
            'paper_size' => 'A4',
            'orientation' => 'P',
            'default_font' => 'dejavusans',
            'default_font_size' => 12,
            'enable_remote_images' => true,
            'margin' => [
                'top' => 10,
                'right' => 10,
                'bottom' => 10,
                'left' => 10,
                'header' => 5,
                'footer' => 5,
            ],
        ];
    }

    /**
     * Ensure driver is created.
     *
     * @return void
     */
    private function ensureCreated(): void
    {
        if ($this->mpdf === null) {
            $this->create();
        }
    }
}
