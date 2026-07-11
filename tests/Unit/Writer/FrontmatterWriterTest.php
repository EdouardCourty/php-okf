<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Writer;

use Ecourty\Okf\Parser\FrontmatterParser;
use Ecourty\Okf\Writer\FrontmatterWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FrontmatterWriter::class)]
final class FrontmatterWriterTest extends TestCase
{
    public function testWritesDelimitedYamlBlock(): void
    {
        $yaml = (new FrontmatterWriter())->write(['type' => 'Table', 'title' => 'Orders']);

        self::assertSame("---\ntype: Table\ntitle: Orders\n---\n", $yaml);
    }

    public function testPreservesKeyOrder(): void
    {
        $yaml = (new FrontmatterWriter())->write(['zeta' => 1, 'alpha' => 2]);

        self::assertSame("---\nzeta: 1\nalpha: 2\n---\n", $yaml);
    }

    public function testEmptyFrontmatterClosingDelimiterStaysOnItsOwnLine(): void
    {
        // The exact YAML dump of an empty array ("{}" vs "{  }") is a Symfony
        // Yaml implementation detail that varies across versions — assert the
        // actual invariant instead: the closing delimiter is on its own line,
        // so re-parsing never merges it with a trailing body.
        $yaml = (new FrontmatterWriter())->write([]);

        $parsed = (new FrontmatterParser())->parse($yaml . "\nBody.");

        self::assertSame([], $parsed['frontmatter']);
        self::assertSame('Body.', $parsed['body']);
    }
}
