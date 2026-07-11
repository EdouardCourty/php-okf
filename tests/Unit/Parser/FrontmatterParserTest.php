<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Parser;

use Ecourty\Okf\Exception\FrontmatterParseException;
use Ecourty\Okf\Parser\FrontmatterParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FrontmatterParser::class)]
final class FrontmatterParserTest extends TestCase
{
    public function testParsesFrontmatterAndBody(): void
    {
        $text = <<<MD
            ---
            type: BigQuery Table
            title: Customer Orders
            tags: [sales, orders]
            ---

            # Schema

            Some content.
            MD;

        $result = (new FrontmatterParser())->parse($text);

        self::assertSame('BigQuery Table', $result['frontmatter']['type']);
        self::assertSame('Customer Orders', $result['frontmatter']['title']);
        self::assertSame(['sales', 'orders'], $result['frontmatter']['tags']);
        self::assertSame("# Schema\n\nSome content.", $result['body']);
    }

    public function testFileWithoutFrontmatterIsTreatedAsBodyOnly(): void
    {
        $text = "# Just a heading\n\nNo frontmatter here.";

        $result = (new FrontmatterParser())->parse($text);

        self::assertSame([], $result['frontmatter']);
        self::assertSame($text, $result['body']);
    }

    public function testUnterminatedFrontmatterBlockThrows(): void
    {
        $this->expectException(FrontmatterParseException::class);
        $this->expectExceptionMessage('Unterminated');

        (new FrontmatterParser())->parse("---\ntype: Foo\n\n# No closing delimiter");
    }

    public function testNonMappingFrontmatterThrows(): void
    {
        $this->expectException(FrontmatterParseException::class);

        (new FrontmatterParser())->parse("---\n- one\n- two\n---\n\nBody.");
    }

    public function testInvalidYamlThrows(): void
    {
        $this->expectException(FrontmatterParseException::class);

        (new FrontmatterParser())->parse("---\nkey: [unterminated\n---\n\nBody.");
    }

    public function testEmptyFrontmatterBlockYieldsEmptyArray(): void
    {
        $result = (new FrontmatterParser())->parse("---\n---\n\nBody only.");

        self::assertSame([], $result['frontmatter']);
        self::assertSame('Body only.', $result['body']);
    }

    public function testUnknownKeysArePreserved(): void
    {
        $result = (new FrontmatterParser())->parse("---\ntype: Metric\ncustom_field: hello\n---\n\nBody.");

        self::assertSame('hello', $result['frontmatter']['custom_field']);
    }
}
