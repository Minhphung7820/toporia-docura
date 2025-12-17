<?php

declare(strict_types=1);

namespace Toporia\Docura\Console;

use Toporia\Framework\Console\Command;
use Toporia\Docura\DocuraManager;

/**
 * Import data from various document formats.
 */
final class ImportCommand extends Command
{
    protected string $signature = 'docura:import
        {file : File to import}
        {--format= : Import format (auto-detected if not specified)}
        {--sheet= : Sheet name or index for Excel files}
        {--limit=0 : Limit number of rows to import}
        {--output=json : Output format (json, table, count)}
        {--validate : Validate file before importing}';

    protected string $description = 'Import data from Excel, CSV, or other supported formats';

    public function handle(): int
    {
        $file = $this->argument('file');
        $format = $this->option('format');
        $sheet = $this->option('sheet');
        $limit = (int) $this->option('limit');
        $output = $this->option('output');
        $validate = $this->option('validate');

        if (!file_exists($file)) {
            $this->error("File not found: {$file}");
            return 1;
        }

        $this->info("Importing from: {$file}");

        try {
            $docura = $this->getDocuraManager();

            // Validate if requested
            if ($validate) {
                $errors = $docura->validateImport($file, $format);
                if (!empty($errors)) {
                    $this->error("Validation failed:");
                    foreach ($errors as $field => $fieldErrors) {
                        foreach ((array) $fieldErrors as $error) {
                            $this->error("  - {$field}: {$error}");
                        }
                    }
                    return 1;
                }
                $this->info("Validation passed!");
            }

            $options = [];
            if ($limit > 0) {
                $options['limit'] = $limit;
            }

            $data = $docura->import($file, $format, $options);

            $this->displayOutput($data, $output);

            return 0;
        } catch (\Exception $e) {
            $this->error("Import failed: " . $e->getMessage());
            return 1;
        }
    }

    /**
     * Display output in specified format.
     */
    private function displayOutput(array $data, string $format): void
    {
        switch ($format) {
            case 'json':
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
                break;

            case 'table':
                if (empty($data)) {
                    $this->info("No data found.");
                    return;
                }

                $headers = array_keys(reset($data));
                $rows = array_map('array_values', $data);

                $this->table($headers, $rows);
                break;

            case 'count':
                $this->info("Total rows imported: " . count($data));
                break;

            default:
                $this->info("Imported " . count($data) . " rows");
                break;
        }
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

    public function getSignature(): string
    {
        return $this->signature;
    }
}
