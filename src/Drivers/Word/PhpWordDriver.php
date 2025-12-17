<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers\Word;

use Toporia\Docura\Drivers\AbstractDriver;
use Toporia\Docura\Exceptions\DocuraException;

/**
 * PHPWord driver for Word document generation.
 *
 * Uses the phpoffice/phpword package.
 */
final class PhpWordDriver extends AbstractDriver
{
    private mixed $phpWord = null;
    private mixed $currentSection = null;

    /**
     * @inheritDoc
     */
    public function create(array $options = []): static
    {
        $this->options = $this->mergeOptions($options, $this->getDefaultOptions());

        $this->phpWord = new \PhpOffice\PhpWord\PhpWord();

        // Set default font
        $this->phpWord->setDefaultFontName($this->options['default_font'] ?? 'Arial');
        $this->phpWord->setDefaultFontSize($this->options['default_font_size'] ?? 11);

        // Set document properties
        $properties = $this->phpWord->getDocInfo();
        if (isset($this->options['title'])) {
            $properties->setTitle($this->options['title']);
        }
        if (isset($this->options['subject'])) {
            $properties->setSubject($this->options['subject']);
        }
        if (isset($this->options['creator'])) {
            $properties->setCreator($this->options['creator']);
        }
        if (isset($this->options['company'])) {
            $properties->setCompany($this->options['company']);
        }

        return $this;
    }

    /**
     * Add a new section.
     *
     * @param array $style Section style
     * @return static
     */
    public function addSection(array $style = []): static
    {
        $this->ensureCreated();

        $defaultStyle = [
            'orientation' => $this->options['orientation'] ?? 'portrait',
            'pageSizeW' => $this->options['page_width'] ?? \PhpOffice\PhpWord\Shared\Converter::inchToTwip(8.5),
            'pageSizeH' => $this->options['page_height'] ?? \PhpOffice\PhpWord\Shared\Converter::inchToTwip(11),
            'marginTop' => $this->options['margin']['top'] ?? 1440,
            'marginRight' => $this->options['margin']['right'] ?? 1440,
            'marginBottom' => $this->options['margin']['bottom'] ?? 1440,
            'marginLeft' => $this->options['margin']['left'] ?? 1440,
        ];

        $this->currentSection = $this->phpWord->addSection(array_merge($defaultStyle, $style));
        return $this;
    }

    /**
     * Add text to current section.
     *
     * @param string $text Text content
     * @param array $fontStyle Font style
     * @param array $paragraphStyle Paragraph style
     * @return static
     */
    public function addText(string $text, array $fontStyle = [], array $paragraphStyle = []): static
    {
        $this->ensureSection();
        $this->currentSection->addText($text, $fontStyle, $paragraphStyle);
        return $this;
    }

    /**
     * Add heading.
     *
     * @param string $text Heading text
     * @param int $level Heading level (1-6)
     * @return static
     */
    public function addHeading(string $text, int $level = 1): static
    {
        $this->ensureSection();

        $fontStyle = [
            'bold' => true,
            'size' => max(24 - ($level * 2), 12),
        ];

        $paragraphStyle = [
            'spaceBefore' => 240 * $level,
            'spaceAfter' => 120,
        ];

        $this->currentSection->addTitle($text, $level);
        return $this;
    }

    /**
     * Add paragraph.
     *
     * @param string $text Paragraph text
     * @param array $style Paragraph style
     * @return static
     */
    public function addParagraph(string $text, array $style = []): static
    {
        $this->ensureSection();

        $defaultStyle = [
            'spaceAfter' => 120,
            'lineHeight' => 1.5,
        ];

        $this->currentSection->addText($text, [], array_merge($defaultStyle, $style));
        return $this;
    }

    /**
     * Add line break.
     *
     * @param int $count Number of breaks
     * @return static
     */
    public function addBreak(int $count = 1): static
    {
        $this->ensureSection();

        for ($i = 0; $i < $count; $i++) {
            $this->currentSection->addTextBreak();
        }

        return $this;
    }

    /**
     * Add page break.
     *
     * @return static
     */
    public function addPageBreak(): static
    {
        $this->ensureSection();
        $this->currentSection->addPageBreak();
        return $this;
    }

    /**
     * Add image.
     *
     * @param string $path Image path
     * @param array $style Image style
     * @return static
     */
    public function addImage(string $path, array $style = []): static
    {
        $this->ensureSection();

        $defaultStyle = [
            'width' => 200,
            'height' => 200,
            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
        ];

        $this->currentSection->addImage($path, array_merge($defaultStyle, $style));
        return $this;
    }

    /**
     * Add table.
     *
     * @param array $rows Table rows
     * @param array $style Table style
     * @return static
     */
    public function addTable(array $rows, array $style = []): static
    {
        $this->ensureSection();

        $defaultStyle = [
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 80,
        ];

        $table = $this->currentSection->addTable(array_merge($defaultStyle, $style));

        foreach ($rows as $rowIndex => $row) {
            $table->addRow();
            foreach ($row as $cellValue) {
                $cellStyle = $rowIndex === 0 ? ['bgColor' => 'EEEEEE', 'bold' => true] : [];
                $table->addCell(2000, $cellStyle)->addText((string) $cellValue);
            }
        }

        return $this;
    }

    /**
     * Add list.
     *
     * @param array $items List items
     * @param string $type List type (bullet, number)
     * @return static
     */
    public function addList(array $items, string $type = 'bullet'): static
    {
        $this->ensureSection();

        $listStyle = $type === 'number'
            ? ['listType' => \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER]
            : ['listType' => \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET_FILLED];

        foreach ($items as $item) {
            if (is_array($item)) {
                // Nested list
                $this->currentSection->addListItem($item['text'] ?? '', 0, null, $listStyle);
                if (isset($item['children'])) {
                    foreach ($item['children'] as $child) {
                        $this->currentSection->addListItem($child, 1, null, $listStyle);
                    }
                }
            } else {
                $this->currentSection->addListItem($item, 0, null, $listStyle);
            }
        }

        return $this;
    }

    /**
     * Add HTML content.
     *
     * @param string $html HTML content
     * @return static
     */
    public function addHtml(string $html): static
    {
        $this->ensureSection();
        \PhpOffice\PhpWord\Shared\Html::addHtml($this->currentSection, $html, false, false);
        return $this;
    }

    /**
     * Add header.
     *
     * @param string $text Header text
     * @param string $alignment left, center, right
     * @return static
     */
    public function addHeader(string $text, string $alignment = 'center'): static
    {
        $this->ensureSection();
        $header = $this->currentSection->addHeader();
        $header->addText($text, [], ['alignment' => $this->mapAlignment($alignment)]);
        return $this;
    }

    /**
     * Add footer.
     *
     * @param string $text Footer text
     * @param string $alignment left, center, right
     * @return static
     */
    public function addFooter(string $text, string $alignment = 'center'): static
    {
        $this->ensureSection();
        $footer = $this->currentSection->addFooter();
        $footer->addText($text, [], ['alignment' => $this->mapAlignment($alignment)]);
        return $this;
    }

    /**
     * Add page number to footer.
     *
     * @param string $format Format string (e.g., "Page {PAGE} of {NUMPAGES}")
     * @return static
     */
    public function addPageNumber(string $format = 'Page {PAGE} of {NUMPAGES}'): static
    {
        $this->ensureSection();
        $footer = $this->currentSection->addFooter();
        $footer->addPreserveText($format, null, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function render(): string
    {
        $this->ensureCreated();

        $tempFile = $this->createTempFile('docx');

        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($this->phpWord, 'Word2007');
        $writer->save($tempFile);

        $content = file_get_contents($tempFile);
        unlink($tempFile);

        return $content;
    }

    /**
     * @inheritDoc
     */
    public function save(string $path): string
    {
        $this->ensureCreated();

        $format = $this->getFormatFromPath($path);
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($this->phpWord, $format);
        $writer->save($path);

        return $path;
    }

    /**
     * Save as specific format.
     *
     * @param string $path File path
     * @param string $format Format (Word2007, ODText, RTF, HTML, PDF)
     * @return string
     */
    public function saveAs(string $path, string $format): string
    {
        $this->ensureCreated();

        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($this->phpWord, $format);
        $writer->save($path);

        return $path;
    }

    /**
     * Get PHPWord instance for advanced operations.
     *
     * @return mixed PHPWord instance
     */
    public function getPhpWord(): mixed
    {
        $this->ensureCreated();
        return $this->phpWord;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'phpword';
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return class_exists(\PhpOffice\PhpWord\PhpWord::class);
    }

    /**
     * @inheritDoc
     */
    public function getRequirements(): array
    {
        return ['phpoffice/phpword'];
    }

    /**
     * Get default options.
     *
     * @return array
     */
    private function getDefaultOptions(): array
    {
        return [
            'default_font' => 'Arial',
            'default_font_size' => 11,
            'orientation' => 'portrait',
            'margin' => [
                'top' => 1440,
                'right' => 1440,
                'bottom' => 1440,
                'left' => 1440,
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
        if ($this->phpWord === null) {
            $this->create();
        }
    }

    /**
     * Ensure section exists.
     *
     * @return void
     */
    private function ensureSection(): void
    {
        $this->ensureCreated();

        if ($this->currentSection === null) {
            $this->addSection();
        }
    }

    /**
     * Map alignment string to PHPWord constant.
     *
     * @param string $alignment Alignment string
     * @return string
     */
    private function mapAlignment(string $alignment): string
    {
        return match (strtolower($alignment)) {
            'left' => \PhpOffice\PhpWord\SimpleType\Jc::LEFT,
            'right' => \PhpOffice\PhpWord\SimpleType\Jc::RIGHT,
            'center' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
            'justify' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH,
            default => \PhpOffice\PhpWord\SimpleType\Jc::LEFT,
        };
    }

    /**
     * Get format from file path.
     *
     * @param string $path File path
     * @return string
     */
    private function getFormatFromPath(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'docx' => 'Word2007',
            'doc' => 'MsDoc',
            'odt' => 'ODText',
            'rtf' => 'RTF',
            'html' => 'HTML',
            'pdf' => 'PDF',
            default => 'Word2007',
        };
    }
}
