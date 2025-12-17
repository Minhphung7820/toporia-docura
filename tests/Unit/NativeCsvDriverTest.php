<?php

declare(strict_types=1);

namespace Toporia\Docura\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Toporia\Docura\Drivers\Csv\NativeCsvDriver;

final class NativeCsvDriverTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/docura_csv_test_' . uniqid();
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testWriteAndReadCsv(): void
    {
        $driver = new NativeCsvDriver();
        $path = $this->tempDir . '/test.csv';

        // Write
        $driver->create()->openForWrite($path);
        $driver->writeHeader(['Name', 'Age', 'City']);
        $driver->writeRow(['John', 30, 'New York']);
        $driver->writeRow(['Jane', 25, 'Los Angeles']);
        $driver->close();

        $this->assertFileExists($path);

        // Read
        $reader = new NativeCsvDriver();
        $reader->open($path);

        $data = $reader->readAll();
        $reader->close();

        $this->assertCount(2, $data);
        $this->assertEquals('John', $data[0]['Name']);
        $this->assertEquals('30', $data[0]['Age']);
        $this->assertEquals('Jane', $data[1]['Name']);
    }

    public function testReadLazy(): void
    {
        $driver = new NativeCsvDriver();
        $path = $this->createTestCsv([
            ['Name', 'Age'],
            ['John', '30'],
            ['Jane', '25'],
            ['Bob', '35'],
        ]);

        $driver->open($path);

        $results = [];
        foreach ($driver->readLazy() as $row) {
            $results[] = $row;
        }

        $driver->close();

        $this->assertCount(3, $results);
    }

    public function testReadChunked(): void
    {
        $path = $this->createTestCsv([
            ['Name', 'Age'],
            ['A', '1'],
            ['B', '2'],
            ['C', '3'],
            ['D', '4'],
            ['E', '5'],
        ]);

        $driver = new NativeCsvDriver();
        $driver->open($path);

        $chunks = [];
        foreach ($driver->readChunked(2) as $chunk) {
            $chunks[] = $chunk;
        }

        $driver->close();

        $this->assertCount(3, $chunks);
        $this->assertCount(2, $chunks[0]);
        $this->assertCount(2, $chunks[1]);
        $this->assertCount(1, $chunks[2]);
    }

    public function testReadWithSkipAndLimit(): void
    {
        $path = $this->createTestCsv([
            ['Name', 'Age'],
            ['A', '1'],
            ['B', '2'],
            ['C', '3'],
            ['D', '4'],
        ]);

        $driver = new NativeCsvDriver();
        $driver->open($path)
            ->skip(1)
            ->limit(2);

        $data = $driver->readAll();
        $driver->close();

        $this->assertCount(2, $data);
        $this->assertEquals('B', $data[0]['Name']);
        $this->assertEquals('C', $data[1]['Name']);
    }

    public function testReadWithFilter(): void
    {
        $path = $this->createTestCsv([
            ['Name', 'Age'],
            ['John', '30'],
            ['Jane', '25'],
            ['Bob', '35'],
        ]);

        $driver = new NativeCsvDriver();
        $driver->open($path)
            ->filter(fn($row) => (int) $row['Age'] >= 30);

        $data = $driver->readAll();
        $driver->close();

        $this->assertCount(2, $data);
    }

    public function testReadWithMap(): void
    {
        $path = $this->createTestCsv([
            ['Name', 'Age'],
            ['john', '30'],
        ]);

        $driver = new NativeCsvDriver();
        $driver->open($path)
            ->map(fn($row) => array_merge($row, ['Name' => strtoupper($row['Name'])]));

        $data = $driver->readAll();
        $driver->close();

        $this->assertEquals('JOHN', $data[0]['Name']);
    }

    public function testReadWithSelect(): void
    {
        $path = $this->createTestCsv([
            ['Name', 'Age', 'City'],
            ['John', '30', 'NYC'],
        ]);

        $driver = new NativeCsvDriver();
        $driver->open($path)
            ->select(['Name', 'City']);

        $data = $driver->readAll();
        $driver->close();

        $this->assertArrayHasKey('Name', $data[0]);
        $this->assertArrayHasKey('City', $data[0]);
        $this->assertArrayNotHasKey('Age', $data[0]);
    }

    public function testGetHeaders(): void
    {
        $path = $this->createTestCsv([
            ['First Name', 'Last Name', 'Email'],
            ['John', 'Doe', 'john@example.com'],
        ]);

        $driver = new NativeCsvDriver();
        $driver->open($path);

        $headers = $driver->getHeaders();
        $driver->close();

        $this->assertEquals(['First Name', 'Last Name', 'Email'], $headers);
    }

    public function testCount(): void
    {
        $path = $this->createTestCsv([
            ['Name', 'Age'],
            ['A', '1'],
            ['B', '2'],
            ['C', '3'],
        ]);

        $driver = new NativeCsvDriver();
        $driver->open($path);

        $count = $driver->count();
        $driver->close();

        $this->assertEquals(3, $count);
    }

    public function testCustomDelimiter(): void
    {
        $path = $this->tempDir . '/semicolon.csv';
        file_put_contents($path, "Name;Age\nJohn;30\nJane;25");

        $driver = new NativeCsvDriver(['delimiter' => ';']);
        $driver->open($path, ['delimiter' => ';']);

        $data = $driver->readAll();
        $driver->close();

        $this->assertCount(2, $data);
        $this->assertEquals('John', $data[0]['Name']);
    }

    public function testDriverIsAlwaysAvailable(): void
    {
        $driver = new NativeCsvDriver();

        $this->assertTrue($driver->isAvailable());
        $this->assertEquals('native-csv', $driver->getName());
        $this->assertEmpty($driver->getRequirements());
    }

    private function createTestCsv(array $rows): string
    {
        $path = $this->tempDir . '/test_' . uniqid() . '.csv';
        $handle = fopen($path, 'w');

        // Add BOM
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);
        return $path;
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
