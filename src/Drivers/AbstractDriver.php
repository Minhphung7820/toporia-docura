<?php

declare(strict_types=1);

namespace Toporia\Docura\Drivers;

use Toporia\Docura\Contracts\DriverInterface;
use Toporia\Docura\Exceptions\DocuraException;
use Toporia\Docura\Support\FileManager;

/**
 * Abstract base class for document drivers.
 */
abstract class AbstractDriver implements DriverInterface
{
    protected array $config = [];
    protected array $options = [];
    protected ?FileManager $fileManager = null;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->validateRequirements();
    }

    /**
     * Set file manager.
     *
     * @param FileManager $fileManager
     * @return static
     */
    public function setFileManager(FileManager $fileManager): static
    {
        $this->fileManager = $fileManager;
        return $this;
    }

    /**
     * Get file manager instance.
     *
     * @return FileManager
     */
    protected function getFileManager(): FileManager
    {
        if ($this->fileManager === null) {
            $this->fileManager = new FileManager($this->config['storage'] ?? []);
        }
        return $this->fileManager;
    }

    /**
     * Validate driver requirements.
     *
     * @return void
     * @throws DocuraException
     */
    protected function validateRequirements(): void
    {
        if (!$this->isAvailable()) {
            $requirements = $this->getRequirements();
            $package = reset($requirements);
            throw DocuraException::missingDependency($package, $this->getName());
        }
    }

    /**
     * Get configuration value.
     *
     * @param string $key Config key (dot notation supported)
     * @param mixed $default Default value
     * @return mixed
     */
    protected function getConfig(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Merge options with defaults.
     *
     * @param array $options User options
     * @param array $defaults Default options
     * @return array Merged options
     */
    protected function mergeOptions(array $options, array $defaults = []): array
    {
        return array_merge($defaults, $this->config, $options);
    }

    /**
     * Create a temporary file.
     *
     * @param string $extension File extension
     * @return string Temp file path
     */
    protected function createTempFile(string $extension = ''): string
    {
        return $this->getFileManager()->createTempFile('docura_', $extension);
    }

    /**
     * Get options for current operation.
     *
     * @return array
     */
    protected function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Set options for current operation.
     *
     * @param array $options
     * @return static
     */
    protected function setOptions(array $options): static
    {
        $this->options = $options;
        return $this;
    }
}
