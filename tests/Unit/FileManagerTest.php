<?php

declare(strict_types=1);

namespace Toporia\Docura\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Toporia\Docura\Support\FileManager;

final class FileManagerTest extends TestCase
{
    private FileManager $fileManager;
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/docura_test_' . uniqid();
        mkdir($this->tempDir, 0755, true);

        $this->fileManager = new FileManager([
            'base_path' => $this->tempDir,
            'temp_path' => $this->tempDir . '/temp',
            'export_path' => $this->tempDir . '/exports',
            'import_path' => $this->tempDir . '/imports',
        ]);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testCreateTempFile(): void
    {
        $path = $this->fileManager->createTempFile('test_', 'txt');

        $this->assertFileExists($path);
        $this->assertStringStartsWith('test_', basename($path));
        $this->assertStringEndsWith('.txt', $path);

        unlink($path);
    }

    public function testCreateExportPath(): void
    {
        $path = $this->fileManager->createExportPath('export.xlsx');

        $this->assertStringEndsWith('export.xlsx', $path);
        $this->assertDirectoryExists(dirname($path));
    }

    public function testCreateExportPathWithSubdirectory(): void
    {
        $path = $this->fileManager->createExportPath('export.xlsx', 'reports/2024');

        $this->assertStringContainsString('reports/2024', $path);
        $this->assertDirectoryExists(dirname($path));
    }

    public function testValidateFile(): void
    {
        $tempFile = $this->tempDir . '/test.txt';
        file_put_contents($tempFile, 'test content');

        $this->assertTrue($this->fileManager->validateFile($tempFile));
        $this->assertFalse($this->fileManager->validateFile($this->tempDir . '/nonexistent.txt'));

        unlink($tempFile);
    }

    public function testValidateExtension(): void
    {
        $this->assertTrue(
            $this->fileManager->validateExtension('/path/to/file.xlsx', ['xlsx', 'xls', 'csv'])
        );
        $this->assertFalse(
            $this->fileManager->validateExtension('/path/to/file.exe', ['xlsx', 'xls', 'csv'])
        );
    }

    public function testValidateSize(): void
    {
        $tempFile = $this->tempDir . '/test.txt';
        file_put_contents($tempFile, str_repeat('a', 1000));

        $this->assertTrue($this->fileManager->validateSize($tempFile, 2000));
        $this->assertFalse($this->fileManager->validateSize($tempFile, 500));

        unlink($tempFile);
    }

    public function testGetFileSize(): void
    {
        $tempFile = $this->tempDir . '/test.txt';
        file_put_contents($tempFile, str_repeat('a', 100));

        $this->assertEquals(100, $this->fileManager->getFileSize($tempFile));

        unlink($tempFile);
    }

    public function testGetExtension(): void
    {
        $this->assertEquals('xlsx', $this->fileManager->getExtension('/path/to/file.xlsx'));
        $this->assertEquals('csv', $this->fileManager->getExtension('/path/to/file.CSV'));
        $this->assertEquals('', $this->fileManager->getExtension('/path/to/file'));
    }

    public function testGetMimeType(): void
    {
        $this->assertEquals('application/pdf', $this->fileManager->getMimeType('/path/to/file.pdf'));
        $this->assertEquals(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $this->fileManager->getMimeType('/path/to/file.xlsx')
        );
        $this->assertEquals('text/csv', $this->fileManager->getMimeType('/path/to/file.csv'));
        $this->assertEquals(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $this->fileManager->getMimeType('/path/to/file.docx')
        );
    }

    public function testReadAndWrite(): void
    {
        $path = $this->tempDir . '/test_rw.txt';
        $content = 'Hello, World!';

        $this->fileManager->write($path, $content);
        $this->assertFileExists($path);

        $readContent = $this->fileManager->read($path);
        $this->assertEquals($content, $readContent);

        unlink($path);
    }

    public function testAppend(): void
    {
        $path = $this->tempDir . '/test_append.txt';
        $this->fileManager->write($path, 'Hello');
        $this->fileManager->append($path, ', World!');

        $content = $this->fileManager->read($path);
        $this->assertEquals('Hello, World!', $content);

        unlink($path);
    }

    public function testDelete(): void
    {
        $path = $this->tempDir . '/test_delete.txt';
        file_put_contents($path, 'test');

        $this->assertTrue($this->fileManager->delete($path));
        $this->assertFileDoesNotExist($path);
    }

    public function testCopy(): void
    {
        $source = $this->tempDir . '/source.txt';
        $dest = $this->tempDir . '/dest.txt';
        file_put_contents($source, 'content');

        $this->assertTrue($this->fileManager->copy($source, $dest));
        $this->assertFileExists($dest);
        $this->assertEquals('content', file_get_contents($dest));

        unlink($source);
        unlink($dest);
    }

    public function testMove(): void
    {
        $source = $this->tempDir . '/source.txt';
        $dest = $this->tempDir . '/moved.txt';
        file_put_contents($source, 'content');

        $this->assertTrue($this->fileManager->move($source, $dest));
        $this->assertFileDoesNotExist($source);
        $this->assertFileExists($dest);

        unlink($dest);
    }

    public function testCleanupTemp(): void
    {
        // Create temp files with old timestamps
        $tempPath = $this->tempDir . '/temp';
        mkdir($tempPath, 0755, true);

        $oldFile = $tempPath . '/old_file.tmp';
        file_put_contents($oldFile, 'old');
        touch($oldFile, time() - 7200); // 2 hours old

        $newFile = $tempPath . '/new_file.tmp';
        file_put_contents($newFile, 'new');

        $deleted = $this->fileManager->cleanupTemp(3600); // Clean files older than 1 hour

        $this->assertEquals(1, $deleted);
        $this->assertFileDoesNotExist($oldFile);
        $this->assertFileExists($newFile);

        unlink($newFile);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
