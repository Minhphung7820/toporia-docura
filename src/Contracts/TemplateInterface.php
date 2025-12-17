<?php

declare(strict_types=1);

namespace Toporia\Docura\Contracts;

/**
 * Interface for document templates.
 *
 * Templates define the structure and styling of exported documents.
 */
interface TemplateInterface
{
    /**
     * Set template data/variables.
     *
     * @param array $data Template variables
     * @return static
     */
    public function with(array $data): static;

    /**
     * Set a single template variable.
     *
     * @param string $key Variable name
     * @param mixed $value Variable value
     * @return static
     */
    public function set(string $key, mixed $value): static;

    /**
     * Render the template with data.
     *
     * @param array $data Optional additional data
     * @return string Rendered content
     */
    public function render(array $data = []): string;

    /**
     * Get template path.
     *
     * @return string Template file path
     */
    public function getPath(): string;

    /**
     * Get template format (html, blade, etc).
     *
     * @return string Template format
     */
    public function getFormat(): string;

    /**
     * Check if template exists.
     *
     * @return bool
     */
    public function exists(): bool;

    /**
     * Get compiled/cached template path.
     *
     * @return string|null Cached path or null if not cached
     */
    public function getCachedPath(): ?string;
}
