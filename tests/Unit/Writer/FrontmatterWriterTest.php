<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Writer;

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
        $yaml = (new FrontmatterWriter())->write([]);

        self::assertSame("---\n{}\n---\n", $yaml);
    }
}
