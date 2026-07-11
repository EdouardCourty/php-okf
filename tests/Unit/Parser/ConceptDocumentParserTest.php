<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Parser;

use Ecourty\Okf\Parser\ConceptDocumentParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConceptDocumentParser::class)]
final class ConceptDocumentParserTest extends TestCase
{
    public function testParsesIdPathFrontmatterAndBody(): void
    {
        $raw = "---\ntype: Table\ntitle: Orders\n---\n\n# Schema\n\nSome content.";

        $document = (new ConceptDocumentParser())->parse($raw, 'tables/orders', 'tables/orders.md');

        self::assertSame('tables/orders', $document->getId());
        self::assertSame('tables/orders.md', $document->getPath());
        self::assertSame('Table', $document->getFrontmatter()->getType());
        self::assertSame('Orders', $document->getFrontmatter()->getTitle());
        self::assertSame("# Schema\n\nSome content.", $document->getBody());
    }

    public function testDoesNotThrowOnMissingRequiredFields(): void
    {
        $document = (new ConceptDocumentParser())->parse('No frontmatter at all.', 'notes', 'notes.md');

        self::assertNull($document->getFrontmatter()->getType());
        self::assertSame('No frontmatter at all.', $document->getBody());
    }
}
