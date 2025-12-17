<?php

declare(strict_types=1);

namespace Toporia\Docura\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Toporia\Docura\Support\DataTransformer;

final class DataTransformerTest extends TestCase
{
    public function testToExportArrayWithArray(): void
    {
        $data = [
            ['name' => 'John', 'age' => 30],
            ['name' => 'Jane', 'age' => 25],
        ];

        $result = DataTransformer::toExportArray($data);

        $this->assertCount(2, $result);
        $this->assertEquals('John', $result[0]['name']);
        $this->assertEquals(30, $result[0]['age']);
    }

    public function testToExportArrayWithSingleRow(): void
    {
        $data = ['name' => 'John', 'age' => 30];

        $result = DataTransformer::toExportArray($data);

        $this->assertCount(1, $result);
        $this->assertEquals('John', $result[0]['name']);
    }

    public function testExtractHeaders(): void
    {
        $data = [
            ['first_name' => 'John', 'last_name' => 'Doe', 'email_address' => 'john@example.com'],
        ];

        $headers = DataTransformer::extractHeaders($data);

        $this->assertCount(3, $headers);
        $this->assertEquals('First Name', $headers[0]);
        $this->assertEquals('Last Name', $headers[1]);
        $this->assertEquals('Email Address', $headers[2]);
    }

    public function testExtractHeadersWithCustomMapping(): void
    {
        $data = [
            ['first_name' => 'John', 'email' => 'john@example.com'],
        ];

        $customHeaders = ['first_name' => 'Nome', 'email' => 'E-mail'];
        $headers = DataTransformer::extractHeaders($data, $customHeaders);

        $this->assertEquals('Nome', $headers[0]);
        $this->assertEquals('E-mail', $headers[1]);
    }

    public function testMapColumns(): void
    {
        $data = [
            ['old_name' => 'John', 'old_email' => 'john@example.com'],
        ];

        $mapping = ['old_name' => 'name', 'old_email' => 'email'];
        $result = DataTransformer::mapColumns($data, $mapping);

        $this->assertArrayHasKey('name', $result[0]);
        $this->assertArrayHasKey('email', $result[0]);
        $this->assertEquals('John', $result[0]['name']);
    }

    public function testSelectColumns(): void
    {
        $data = [
            ['name' => 'John', 'age' => 30, 'email' => 'john@example.com'],
        ];

        $result = DataTransformer::selectColumns($data, ['name', 'email']);

        $this->assertArrayHasKey('name', $result[0]);
        $this->assertArrayHasKey('email', $result[0]);
        $this->assertArrayNotHasKey('age', $result[0]);
    }

    public function testTransformValues(): void
    {
        $data = [
            ['name' => 'john', 'amount' => 1000],
        ];

        $transformers = [
            'name' => fn($value) => strtoupper($value),
            'amount' => fn($value) => '$' . number_format($value, 2),
        ];

        $result = DataTransformer::transformValues($data, $transformers);

        $this->assertEquals('JOHN', $result[0]['name']);
        $this->assertEquals('$1,000.00', $result[0]['amount']);
    }

    public function testNormalizeValueWithNull(): void
    {
        $result = DataTransformer::normalizeValue(null);
        $this->assertEquals('', $result);
    }

    public function testNormalizeValueWithBoolean(): void
    {
        $this->assertEquals('Yes', DataTransformer::normalizeValue(true));
        $this->assertEquals('No', DataTransformer::normalizeValue(false));
    }

    public function testNormalizeValueWithDateTime(): void
    {
        $date = new \DateTime('2024-01-15 10:30:00');
        $result = DataTransformer::normalizeValue($date);

        $this->assertEquals('2024-01-15 10:30:00', $result);
    }

    public function testNormalizeValueWithArray(): void
    {
        $data = ['key' => 'value'];
        $result = DataTransformer::normalizeValue($data);

        $this->assertEquals('{"key":"value"}', $result);
    }

    public function testHumanizeKey(): void
    {
        $this->assertEquals('First Name', DataTransformer::humanizeKey('first_name'));
        $this->assertEquals('Email Address', DataTransformer::humanizeKey('emailAddress'));
        $this->assertEquals('Created At', DataTransformer::humanizeKey('created_at'));
    }

    public function testToLazyExportArray(): void
    {
        $data = [
            ['name' => 'John'],
            ['name' => 'Jane'],
        ];

        $generator = DataTransformer::toLazyExportArray($data);

        $results = [];
        foreach ($generator as $row) {
            $results[] = $row;
        }

        $this->assertCount(2, $results);
        $this->assertEquals('John', $results[0]['name']);
    }
}
