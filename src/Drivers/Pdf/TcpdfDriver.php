<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers\Pdf;

use Toporia\Docura\Drivers\AbstractDriver;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * TCPDF driver for PDF generation.
 *
 * Uses the tecnickcom/tcpdf package.
 * Better for complex layouts and Asian character support.
 */
final class TcpdfDriver extends AbstractDriver
{
    private mixed $tcpdf = null;
    private string $html = '';

    /**
     * @inheritDoc
     */
    public function create(array $options = []): static
    {
        $this->options = $this->mergeOptions($options, $this->getDefaultOptions());

        $orientation = strtoupper(substr($this->options['orientation'] ?? 'P', 0, 1));
        $unit = $this->options['unit'] ?? 'mm';
        $format = $this->options['paper_size'] ?? 'A4';

        $this->tcpdf = new \TCPDF($orientation, $unit, $format, true, 'UTF-8', false);

        // Set document information
        $this->tcpdf->SetCreator($this->options['creator'] ?? 'Docura');
        $this->tcpdf->SetAuthor($this->options['author'] ?? '');
        $this->tcpdf->SetTitle($this->options['title'] ?? '');
        $this->tcpdf->SetSubject($this->options['subject'] ?? '');

        // Set default header/footer
        $this->tcpdf->setPrintHeader($this->options['print_header'] ?? false);
        $this->tcpdf->setPrintFooter($this->options['print_footer'] ?? false);

        // Set margins
        $margin = $this->options['margin'] ?? [];
        $this->tcpdf->SetMargins(
            $margin['left'] ?? 10,
            $margin['top'] ?? 10,
            $margin['right'] ?? 10
        );
        $this->tcpdf->SetAutoPageBreak(true, $margin['bottom'] ?? 10);

        // Set font
        $this->tcpdf->SetFont(
            $this->options['default_font'] ?? 'dejavusans',
            '',
            $this->options['default_font_size'] ?? 12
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
        $this->tcpdf->AddPage($orientation, $format);
        return $this;
    }

    /**
     * Write text.
     *
     * @param string $text Text content
     * @param array $options Text options
     * @return static
     */
    public function writeText(string $text, array $options = []): static
    {
        $this->ensureCreated();

        if (isset($options['font'])) {
            $this->tcpdf->SetFont(
                $options['font']['name'] ?? 'dejavusans',
                $options['font']['style'] ?? '',
                $options['font']['size'] ?? 12
            );
        }

        $this->tcpdf->Write(0, $text, '', false, '', true);
        return $this;
    }

    /**
     * Write HTML content.
     *
     * @param string $html HTML content
     * @param bool $lnAfter Add line break after
     * @return static
     */
    public function writeHtml(string $html, bool $lnAfter = true): static
    {
        $this->ensureCreated();
        $this->tcpdf->writeHTML($html, true, false, true, false, '');

        if ($lnAfter) {
            $this->tcpdf->Ln();
        }

        return $this;
    }

    /**
     * Add image.
     *
     * @param string $path Image path
     * @param float $x X position
     * @param float $y Y position
     * @param float $width Width
     * @param float $height Height
     * @return static
     */
    public function addImage(
        string $path,
        float $x = 0,
        float $y = 0,
        float $width = 0,
        float $height = 0
    ): static {
        $this->ensureCreated();
        $this->tcpdf->Image($path, $x, $y, $width, $height);
        return $this;
    }

    /**
     * Set header callback.
     *
     * @param callable $callback Header callback
     * @return static
     */
    public function setHeader(callable $callback): static
    {
        $this->ensureCreated();
        $this->tcpdf->setPrintHeader(true);
        // Note: TCPDF uses inheritance for custom headers
        // This is a simplified approach
        return $this;
    }

    /**
     * Set footer callback.
     *
     * @param callable $callback Footer callback
     * @return static
     */
    public function setFooter(callable $callback): static
    {
        $this->ensureCreated();
        $this->tcpdf->setPrintFooter(true);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function render(): string
    {
        $this->ensureCreated();

        // Add page if none exists
        if ($this->tcpdf->getPage() === 0) {
            $this->tcpdf->AddPage();
        }

        // Write HTML if set
        if (!empty($this->html)) {
            $this->tcpdf->writeHTML($this->html, true, false, true, false, '');
        }

        return $this->tcpdf->Output('', 'S');
    }

    /**
     * @inheritDoc
     */
    public function save(string $path): string
    {
        $this->ensureCreated();

        // Add page if none exists
        if ($this->tcpdf->getPage() === 0) {
            $this->tcpdf->AddPage();
        }

        // Write HTML if set
        if (!empty($this->html)) {
            $this->tcpdf->writeHTML($this->html, true, false, true, false, '');
        }

        $this->tcpdf->Output($path, 'F');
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

        if ($this->tcpdf->getPage() === 0) {
            $this->tcpdf->AddPage();
        }

        if (!empty($this->html)) {
            $this->tcpdf->writeHTML($this->html, true, false, true, false, '');
        }

        $this->tcpdf->Output($filename, 'D');
    }

    /**
     * Get TCPDF instance for advanced operations.
     *
     * @return mixed TCPDF instance
     */
    public function getTcpdf(): mixed
    {
        $this->ensureCreated();
        return $this->tcpdf;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'tcpdf';
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return class_exists(\TCPDF::class);
    }

    /**
     * @inheritDoc
     */
    public function getRequirements(): array
    {
        return ['tecnickcom/tcpdf'];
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
            'unit' => 'mm',
            'default_font' => 'dejavusans',
            'default_font_size' => 12,
            'print_header' => false,
            'print_footer' => false,
            'margin' => [
                'top' => 10,
                'right' => 10,
                'bottom' => 10,
                'left' => 10,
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
        if ($this->tcpdf === null) {
            $this->create();
        }
    }
}
