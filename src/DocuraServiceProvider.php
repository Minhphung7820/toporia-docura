<?php

declare(strict_types=1);

namespace Toporia\Docura;

use Toporia\Framework\Container\Contracts\ContainerInterface;
use Toporia\Framework\Foundation\ServiceProvider;

/**
 * Docura Service Provider.
 *
 * Registers the Docura package services in the application container.
 */
final class DocuraServiceProvider extends ServiceProvider
{
    /**
     * Indicates if loading of the provider is deferred.
     */
    protected bool $defer = true;

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides(): array
    {
        return [
            DocuraManager::class,
            'docura',
        ];
    }

    /**
     * Register services in the container.
     *
     * @param ContainerInterface $container
     * @return void
     */
    public function register(ContainerInterface $container): void
    {
        // Load configuration
        $config = $this->loadConfig($container);

        // Register the main Docura manager
        $container->singleton(DocuraManager::class, function () use ($config) {
            return new DocuraManager($config);
        });

        // Register alias for convenience
        $container->bind('docura', function ($containerInstance) {
            return $containerInstance->get(DocuraManager::class);
        });
    }

    /**
     * Bootstrap services after registration.
     *
     * @param ContainerInterface $container
     * @return void
     */
    public function boot(ContainerInterface $container): void
    {
        // Publish configuration file
        $this->publishes([
            __DIR__ . '/../config/docura.php' => 'config/docura.php',
        ], 'docura-config');

        // Create required directories
        $this->ensureDirectoriesExist($container);
    }

    /**
     * Load configuration.
     *
     * @param ContainerInterface $container
     * @return array
     */
    private function loadConfig(ContainerInterface $container): array
    {
        // Try to get config from container
        if ($container->has('config')) {
            $configManager = $container->get('config');
            if (method_exists($configManager, 'get')) {
                return $configManager->get('docura', $this->getDefaultConfig());
            }
        }

        return $this->getDefaultConfig();
    }

    /**
     * Get default configuration.
     *
     * @return array
     */
    private function getDefaultConfig(): array
    {
        $configFile = __DIR__ . '/../config/docura.php';

        if (file_exists($configFile)) {
            return require $configFile;
        }

        return [
            'pdf_driver' => 'dompdf',
            'excel_driver' => 'phpspreadsheet',
            'word_driver' => 'phpword',
            'storage' => [
                'temp_path' => 'storage/docura/temp',
                'export_path' => 'storage/docura/exports',
                'import_path' => 'storage/docura/imports',
                'template_path' => 'resources/docura/templates',
            ],
        ];
    }

    /**
     * Ensure required directories exist.
     *
     * @param ContainerInterface $container
     * @return void
     */
    private function ensureDirectoriesExist(ContainerInterface $container): void
    {
        $config = $this->loadConfig($container);
        $basePath = $this->getBasePath($container);

        $directories = [
            $config['storage']['temp_path'] ?? 'storage/docura/temp',
            $config['storage']['export_path'] ?? 'storage/docura/exports',
            $config['storage']['import_path'] ?? 'storage/docura/imports',
            $config['templates']['cache_path'] ?? 'storage/docura/cache/templates',
        ];

        foreach ($directories as $dir) {
            $fullPath = $basePath . '/' . ltrim($dir, '/');
            if (!is_dir($fullPath)) {
                @mkdir($fullPath, 0755, true);
            }
        }
    }

    /**
     * Get application base path.
     *
     * @param ContainerInterface $container
     * @return string
     */
    private function getBasePath(ContainerInterface $container): string
    {
        if ($container->has('path.base')) {
            return $container->get('path.base');
        }

        if (function_exists('base_path')) {
            return base_path();
        }

        return getcwd();
    }
}
