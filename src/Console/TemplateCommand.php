<?php

declare(strict_types=1);

namespace Toporia\Docura\Console;

use Toporia\Framework\Console\Command;

/**
 * Manage document templates.
 */
final class TemplateCommand extends Command
{
    protected string $signature = 'docura:template
        {action : Action to perform (create, list, preview)}
        {name? : Template name}
        {--type=pdf : Template type (pdf, excel, word)}
        {--data= : JSON data for preview}';

    protected string $description = 'Manage and preview document templates';

    public function handle(): int
    {
        $action = $this->argument('action');
        $name = $this->argument('name');

        return match ($action) {
            'create' => $this->createTemplate($name),
            'list' => $this->listTemplates(),
            'preview' => $this->previewTemplate($name),
            default => $this->showHelp(),
        };
    }

    /**
     * Create a new template.
     */
    private function createTemplate(?string $name): int
    {
        if (empty($name)) {
            $this->error("Template name is required.");
            return 1;
        }

        $type = $this->option('type');
        $templatePath = $this->getTemplatePath();
        $fullPath = $templatePath . '/' . $name . '.html';

        if (file_exists($fullPath)) {
            $this->error("Template already exists: {$fullPath}");
            return 1;
        }

        // Ensure directory exists
        if (!is_dir($templatePath)) {
            mkdir($templatePath, 0755, true);
        }

        $content = $this->getTemplateStub($type, $name);
        file_put_contents($fullPath, $content);

        $this->info("Template created: {$fullPath}");
        return 0;
    }

    /**
     * List available templates.
     */
    private function listTemplates(): int
    {
        $templatePath = $this->getTemplatePath();

        if (!is_dir($templatePath)) {
            $this->info("No templates found. Template directory: {$templatePath}");
            return 0;
        }

        $files = glob($templatePath . '/*.html');

        if (empty($files)) {
            $this->info("No templates found.");
            return 0;
        }

        $this->info("Available templates:");
        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $size = filesize($file);
            $modified = date('Y-m-d H:i:s', filemtime($file));
            $this->line("  - {$name} ({$size} bytes, modified: {$modified})");
        }

        return 0;
    }

    /**
     * Preview a template with sample data.
     */
    private function previewTemplate(?string $name): int
    {
        if (empty($name)) {
            $this->error("Template name is required.");
            return 1;
        }

        $templatePath = $this->getTemplatePath();
        $fullPath = $templatePath . '/' . $name . '.html';

        if (!file_exists($fullPath)) {
            $this->error("Template not found: {$fullPath}");
            return 1;
        }

        $dataOption = $this->option('data');
        $data = [];

        if ($dataOption) {
            if (file_exists($dataOption)) {
                $data = json_decode(file_get_contents($dataOption), true) ?? [];
            } else {
                $data = json_decode($dataOption, true) ?? [];
            }
        } else {
            // Sample data
            $data = [
                'title' => 'Sample Document',
                'rows' => [
                    ['name' => 'Item 1', 'value' => 100],
                    ['name' => 'Item 2', 'value' => 200],
                    ['name' => 'Item 3', 'value' => 300],
                ],
            ];
        }

        try {
            $content = file_get_contents($fullPath);
            $rendered = $this->renderTemplate($content, $data);

            $this->info("Preview of template: {$name}");
            $this->line(str_repeat('-', 50));
            echo $rendered . PHP_EOL;
            $this->line(str_repeat('-', 50));

            return 0;
        } catch (\Exception $e) {
            $this->error("Preview failed: " . $e->getMessage());
            return 1;
        }
    }

    /**
     * Show help information.
     */
    private function showHelp(): int
    {
        $this->info("Docura Template Command");
        $this->line("");
        $this->line("Actions:");
        $this->line("  create <name>  - Create a new template");
        $this->line("  list           - List available templates");
        $this->line("  preview <name> - Preview a template");
        $this->line("");
        $this->line("Options:");
        $this->line("  --type=pdf     - Template type (pdf, excel, word)");
        $this->line("  --data={}      - JSON data for preview");

        return 0;
    }

    /**
     * Get template path.
     */
    private function getTemplatePath(): string
    {
        if (function_exists('base_path')) {
            return base_path('resources/docura/templates');
        }
        return getcwd() . '/resources/docura/templates';
    }

    /**
     * Get template stub content.
     */
    private function getTemplateStub(string $type, string $name): string
    {
        $title = ucwords(str_replace(['-', '_'], ' ', $name));

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
            color: #333;
        }
        h1 {
            font-size: 24px;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #3498db;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
        }
    </style>
</head>
<body>
    <h1>{{ title }}</h1>

    @if rows
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach rows as row
            <tr>
                <td>{{ loop.iteration }}</td>
                <td>{{ row.name }}</td>
                <td>{{ row.value }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No data available.</p>
    @endif

    <div class="footer">
        Generated on {{ date }} by Docura
    </div>
</body>
</html>
HTML;
    }

    /**
     * Simple template rendering.
     */
    private function renderTemplate(string $content, array $data): string
    {
        // Add date to data
        $data['date'] = date('Y-m-d H:i:s');

        // Simple variable replacement
        $content = preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/', function ($matches) use ($data) {
            return $data[$matches[1]] ?? '';
        }, $content);

        return $content;
    }

    public function getSignature(): string
    {
        return $this->signature;
    }
}
