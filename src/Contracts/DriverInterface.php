<?php

declare(strict_types=1);

namespace Toporia\Docura\Contracts;

/**
 * Interface for document drivers.
 *
 * Drivers handle the low-level document generation/parsing.
 */
interface DriverInterface
{
    /**
     * Create a new document instance.
     *
     * @param array $options Driver options
     * @return static
     */
    public function create(array $options = []): static;

    /**
     * Render the document to raw content.
     *
     * @return string Raw document content
     */
    public function render(): string;

    /**
     * Save the document to a file.
     *
     * @param string $path File path to save to
     * @return string Full file path
     */
    public function save(string $path): string;

    /**
     * Get the driver name.
     *
     * @return string Driver name
     */
    public function getName(): string;

    /**
     * Check if the driver is available (dependencies installed).
     *
     * @return bool
     */
    public function isAvailable(): bool;

    /**
     * Get driver requirements.
     *
     * @return array Required packages/extensions
     */
    public function getRequirements(): array;
}
