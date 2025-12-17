<?php

declare(strict_types=1);

namespace Toporia\Docura\Facades;

use Generator;
use Toporia\Docura\DocuraManager;
use Toporia\Docura\Exporters\ExcelExporter;
use Toporia\Docura\Exporters\PdfExporter;
use Toporia\Docura\Exporters\WordExporter;
use Toporia\Docura\Support\FileManager;
use Toporia\Docura\Templates\TemplateEngine;

/**
 * Docura Facade.
 *
 * Provides static access to the DocuraManager.
 *
 * @method static string export(mixed $data, string $format, array $options = [])
 * @method static void download(mixed $data, string $filename, string $format, array $options = [])
 * @method static string store(mixed $data, string $path, string $format, array $options = [])
 * @method static string stream(Generator|iterable $data, string $path, string $format, array $options = [])
 * @method static string raw(mixed $data, string $format, array $options = [])
 * @method static array import(string $path, ?string $format = null, array $options = [])
 * @method static Generator importChunked(string $path, ?string $format = null, int $chunkSize = 1000, array $options = [])
 * @method static Generator importLazy(string $path, ?string $format = null, array $options = [])
 * @method static int each(string $path, callable $callback, ?string $format = null, array $options = [])
 * @method static array headers(string $path, ?string $format = null, array $options = [])
 * @method static array validateImport(string $path, ?string $format = null, array $rules = [], array $options = [])
 * @method static PdfExporter pdf()
 * @method static ExcelExporter excel()
 * @method static ExcelExporter csv()
 * @method static WordExporter word()
 * @method static static template(string $template)
 * @method static TemplateEngine createTemplate(string $template)
 * @method static string renderTemplate(string $template, array $data = [])
 * @method static FileManager files()
 * @method static int cleanup(int $maxAge = 3600)
 * @method static bool isDriverAvailable(string $driver)
 * @method static array getAvailableDrivers()
 * @method static mixed getConfig(?string $key = null, mixed $default = null)
 */
final class Docura
{
    /**
     * The resolved instance.
     */
    private static ?DocuraManager $instance = null;

    /**
     * Get the DocuraManager instance.
     *
     * @return DocuraManager
     */
    public static function getInstance(): DocuraManager
    {
        if (self::$instance === null) {
            self::$instance = self::resolveInstance();
        }

        return self::$instance;
    }

    /**
     * Set the DocuraManager instance.
     *
     * @param DocuraManager $instance
     * @return void
     */
    public static function setInstance(DocuraManager $instance): void
    {
        self::$instance = $instance;
    }

    /**
     * Clear the resolved instance.
     *
     * @return void
     */
    public static function clearInstance(): void
    {
        self::$instance = null;
    }

    /**
     * Resolve the DocuraManager instance.
     *
     * @return DocuraManager
     */
    private static function resolveInstance(): DocuraManager
    {
        // Try to resolve from container
        if (function_exists('app')) {
            try {
                return app(DocuraManager::class);
            } catch (\Throwable) {
                // Fall through to create new instance
            }
        }

        // Try to use docura() helper
        if (function_exists('docura')) {
            return docura();
        }

        // Create new instance with default config
        $config = [];
        if (function_exists('config')) {
            $config = config('docura', []);
        }

        return new DocuraManager($config);
    }

    /**
     * Handle dynamic static method calls.
     *
     * @param string $method Method name
     * @param array $arguments Method arguments
     * @return mixed
     */
    public static function __callStatic(string $method, array $arguments): mixed
    {
        return self::getInstance()->$method(...$arguments);
    }
}
