<?php

declare(strict_types=1);

namespace Toporia\Docura\Concerns;

/**
 * Trait for handling document styles.
 */
trait HasStyles
{
    /**
     * Current styles to apply.
     */
    protected array $styles = [];

    /**
     * Default styles.
     */
    protected array $defaultStyles = [];

    /**
     * Set styles for next write operation.
     *
     * @param array $styles Style configuration
     * @return static
     */
    public function withStyle(array $styles): static
    {
        $this->styles = array_merge($this->styles, $styles);
        return $this;
    }

    /**
     * Set font style.
     *
     * @param string $name Font name
     * @param int $size Font size
     * @param bool $bold Bold
     * @param bool $italic Italic
     * @param string|null $color Font color (hex)
     * @return static
     */
    public function font(
        string $name = 'Arial',
        int $size = 11,
        bool $bold = false,
        bool $italic = false,
        ?string $color = null
    ): static {
        $this->styles['font'] = [
            'name' => $name,
            'size' => $size,
            'bold' => $bold,
            'italic' => $italic,
            'color' => $color,
        ];
        return $this;
    }

    /**
     * Set bold style.
     *
     * @param bool $bold
     * @return static
     */
    public function bold(bool $bold = true): static
    {
        $this->styles['font']['bold'] = $bold;
        return $this;
    }

    /**
     * Set italic style.
     *
     * @param bool $italic
     * @return static
     */
    public function italic(bool $italic = true): static
    {
        $this->styles['font']['italic'] = $italic;
        return $this;
    }

    /**
     * Set underline style.
     *
     * @param bool $underline
     * @return static
     */
    public function underline(bool $underline = true): static
    {
        $this->styles['font']['underline'] = $underline;
        return $this;
    }

    /**
     * Set background color.
     *
     * @param string $color Hex color code
     * @return static
     */
    public function background(string $color): static
    {
        $this->styles['fill'] = [
            'type' => 'solid',
            'color' => ltrim($color, '#'),
        ];
        return $this;
    }

    /**
     * Set border style.
     *
     * @param string $style Border style (thin, medium, thick)
     * @param string $color Border color (hex)
     * @return static
     */
    public function border(string $style = 'thin', string $color = '000000'): static
    {
        $this->styles['borders'] = [
            'outline' => [
                'style' => $style,
                'color' => ltrim($color, '#'),
            ],
        ];
        return $this;
    }

    /**
     * Set text alignment.
     *
     * @param string $horizontal left, center, right
     * @param string $vertical top, center, bottom
     * @return static
     */
    public function align(string $horizontal = 'left', string $vertical = 'center'): static
    {
        $this->styles['alignment'] = [
            'horizontal' => $horizontal,
            'vertical' => $vertical,
        ];
        return $this;
    }

    /**
     * Set number format.
     *
     * @param string $format Number format string
     * @return static
     */
    public function numberFormat(string $format): static
    {
        $this->styles['numberFormat'] = $format;
        return $this;
    }

    /**
     * Set currency format.
     *
     * @param string $symbol Currency symbol
     * @param int $decimals Decimal places
     * @return static
     */
    public function currency(string $symbol = '$', int $decimals = 2): static
    {
        $this->styles['numberFormat'] = $symbol . '#,##0.' . str_repeat('0', $decimals);
        return $this;
    }

    /**
     * Set percentage format.
     *
     * @param int $decimals Decimal places
     * @return static
     */
    public function percentage(int $decimals = 2): static
    {
        $this->styles['numberFormat'] = '0.' . str_repeat('0', $decimals) . '%';
        return $this;
    }

    /**
     * Set date format.
     *
     * @param string $format Date format
     * @return static
     */
    public function dateFormat(string $format = 'YYYY-MM-DD'): static
    {
        $this->styles['numberFormat'] = $format;
        return $this;
    }

    /**
     * Reset styles to default.
     *
     * @return static
     */
    public function resetStyles(): static
    {
        $this->styles = $this->defaultStyles;
        return $this;
    }

    /**
     * Get current styles.
     *
     * @return array
     */
    public function getStyles(): array
    {
        return $this->styles;
    }

    /**
     * Set default styles.
     *
     * @param array $styles
     * @return static
     */
    public function setDefaultStyles(array $styles): static
    {
        $this->defaultStyles = $styles;
        $this->styles = $styles;
        return $this;
    }

    /**
     * Consume and reset styles after use.
     *
     * @return array
     */
    protected function consumeStyles(): array
    {
        $currentStyles = $this->styles;
        $this->styles = $this->defaultStyles;
        return $currentStyles;
    }
}
