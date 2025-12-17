<?php

declare(strict_types=1);

namespace Toporia\Docura\Console;

use Toporia\Framework\Console\Command;
use Toporia\Docura\DocuraManager;

/**
 * Export data to various document formats.
 */
final class ExportCommand extends Command
{
    protected string $signature = 'docura:export
        {source : Source file or data (JSON file path)}
        {output : Output file path}
        {--format=xlsx : Export format (pdf, xlsx, csv, docx)}
        {--template= : Template to use for export}
        {--title= : Document title}
        {--chunk=1000 : Chunk size for large files}';

    protected string $description = 'Export data to PDF, Excel, Word, or CSV format';

    public function handle(): int
    {
        $source = $this->argument('source');
        $output = $this->argument('output');
        $format = $this->option('format');
        $template = $this->option('template');
        $title = $this->option('title');
        $chunkSize = (int) $this->option('chunk');

        $this->info("Exporting to {$format} format...");

        try {
            $data = $this->loadSourceData($source);

            $options = [];
            if ($template) {
                $options['template'] = $template;
            }
            if ($title) {
                $options['title'] = $title;
            }

            $docura = $this->getDocuraManager();
            $result = $docura->store($data, $output, $format, $options);

            $this->info("Export completed: {$result}");
            $this->info("File size: " . $this->formatFileSize(filesize($result)));

            return 0;
        } catch (\Exception $e) {
            $this->error("Export failed: " . $e->getMessage());
            return 1;
        }
    }

    /**
     * Load source data from file or JSON.
     */
    private function loadSourceData(string $source): array
    {
        if (file_exists($source)) {
            $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));

            if ($extension === 'json') {
                $content = file_get_contents($source);
                return json_decode($content, true) ?? [];
            }

            // Import from Excel/CSV
            return $this->getDocuraManager()->import($source);
        }

        // Try to decode as JSON string
        $decoded = json_decode($source, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }

        throw new \RuntimeException("Cannot load source data from: {$source}");
    }

    /**
     * Get DocuraManager instance.
     */
    private function getDocuraManager(): DocuraManager
    {
        if ($this->container->has(DocuraManager::class)) {
            return $this->container->get(DocuraManager::class);
        }

        return new DocuraManager();
    }

    /**
     * Format file size for display.
     */
    private function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getSignature(): string
    {
        return $this->signature;
    }
}
