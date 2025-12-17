<?php

declare(strict_types=1);

namespace Toporia\Docura\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Toporia\Docura\Templates\TemplateEngine;

final class TemplateEngineTest extends TestCase
{
    public function testRenderSimpleVariables(): void
    {
        $template = TemplateEngine::fromString('Hello, {{ name }}!');
        $result = $template->render(['name' => 'World']);

        $this->assertEquals('Hello, World!', $result);
    }

    public function testRenderDotNotation(): void
    {
        $template = TemplateEngine::fromString('{{ user.name }} - {{ user.email }}');
        $result = $template->render([
            'user' => [
                'name' => 'John',
                'email' => 'john@example.com',
            ],
        ]);

        $this->assertEquals('John - john@example.com', $result);
    }

    public function testRenderWithFilters(): void
    {
        $template = TemplateEngine::fromString('{{ name|upper }}');
        $result = $template->render(['name' => 'john']);

        $this->assertEquals('JOHN', $result);
    }

    public function testRenderMultipleFilters(): void
    {
        $template = TemplateEngine::fromString('{{ name|lower }} {{ title|capitalize }}');
        $result = $template->render(['name' => 'JOHN', 'title' => 'doe']);

        $this->assertEquals('john Doe', $result);
    }

    public function testRenderLoop(): void
    {
        $template = TemplateEngine::fromString(
            '@foreach items as item
{{ item }}
@endforeach'
        );

        $result = $template->render(['items' => ['A', 'B', 'C']]);

        $this->assertStringContainsString('A', $result);
        $this->assertStringContainsString('B', $result);
        $this->assertStringContainsString('C', $result);
    }

    public function testRenderLoopWithObject(): void
    {
        $template = TemplateEngine::fromString(
            '@foreach users as user
{{ user.name }}
@endforeach'
        );

        $result = $template->render([
            'users' => [
                ['name' => 'John'],
                ['name' => 'Jane'],
            ],
        ]);

        $this->assertStringContainsString('John', $result);
        $this->assertStringContainsString('Jane', $result);
    }

    public function testRenderLoopVariables(): void
    {
        $template = TemplateEngine::fromString(
            '@foreach items as item
{{ loop.index }}-{{ loop.iteration }}-{{ item }}
@endforeach'
        );

        $result = $template->render(['items' => ['A', 'B']]);

        $this->assertStringContainsString('0-1-A', $result);
        $this->assertStringContainsString('1-2-B', $result);
    }

    public function testRenderConditionalIf(): void
    {
        $template = TemplateEngine::fromString(
            '@if show
Visible
@endif'
        );

        $resultTrue = $template->render(['show' => true]);
        $resultFalse = $template->render(['show' => false]);

        $this->assertStringContainsString('Visible', $resultTrue);
        $this->assertStringNotContainsString('Visible', $resultFalse);
    }

    public function testRenderConditionalIfElse(): void
    {
        $template = TemplateEngine::fromString(
            '@if active
Active
@else
Inactive
@endif'
        );

        $resultTrue = $template->render(['active' => true]);
        $resultFalse = $template->render(['active' => false]);

        $this->assertStringContainsString('Active', $resultTrue);
        $this->assertStringContainsString('Inactive', $resultFalse);
    }

    public function testRenderConditionalComparison(): void
    {
        $template = TemplateEngine::fromString(
            '@if count > 5
Many
@else
Few
@endif'
        );

        $resultMany = $template->render(['count' => 10]);
        $resultFew = $template->render(['count' => 3]);

        $this->assertStringContainsString('Many', $resultMany);
        $this->assertStringContainsString('Few', $resultFew);
    }

    public function testRenderConditionalEquality(): void
    {
        $template = TemplateEngine::fromString(
            '@if status == "active"
Active Status
@endif'
        );

        $result = $template->render(['status' => 'active']);

        $this->assertStringContainsString('Active Status', $result);
    }

    public function testRenderConditionalNegation(): void
    {
        $template = TemplateEngine::fromString(
            '@if !disabled
Enabled
@endif'
        );

        $result = $template->render(['disabled' => false]);

        $this->assertStringContainsString('Enabled', $result);
    }

    public function testWithMethod(): void
    {
        $template = TemplateEngine::fromString('{{ greeting }}, {{ name }}!');
        $result = $template
            ->with(['greeting' => 'Hello'])
            ->render(['name' => 'World']);

        $this->assertEquals('Hello, World!', $result);
    }

    public function testSetMethod(): void
    {
        $template = TemplateEngine::fromString('{{ name }}');
        $result = $template->set('name', 'John')->render();

        $this->assertEquals('John', $result);
    }

    public function testEscapeFilter(): void
    {
        $template = TemplateEngine::fromString('{{ html|escape }}');
        $result = $template->render(['html' => '<script>alert("xss")</script>']);

        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $result);
    }

    public function testDateFilter(): void
    {
        $date = new \DateTime('2024-01-15');
        $template = TemplateEngine::fromString('{{ date|date }}');
        $result = $template->render(['date' => $date]);

        $this->assertEquals('2024-01-15', $result);
    }

    public function testNumberFilter(): void
    {
        $template = TemplateEngine::fromString('{{ amount|number }}');
        $result = $template->render(['amount' => 1234.567]);

        $this->assertEquals('1,234.57', $result);
    }

    public function testCurrencyFilter(): void
    {
        $template = TemplateEngine::fromString('{{ amount|currency }}');
        $result = $template->render(['amount' => 1234.5]);

        $this->assertEquals('$1,234.50', $result);
    }
}
