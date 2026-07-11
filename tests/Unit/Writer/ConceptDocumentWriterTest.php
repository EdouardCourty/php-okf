<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Writer;

use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;
use Ecourty\Okf\Parser\ConceptDocumentParser;
use Ecourty\Okf\Writer\ConceptDocumentWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConceptDocumentWriter::class)]
final class ConceptDocumentWriterTest extends TestCase
{
    public function testWritesFrontmatterAndBody(): void
    {
        $document = new ConceptDocument(
            id: 'tables/orders',
            path: 'tables/orders.md',
            frontmatter: new Frontmatter(type: 'Table', title: 'Orders'),
            body: "# Schema\n\nSome content.",
        );

        $text = (new ConceptDocumentWriter())->write($document);

        self::assertSame("---\ntype: Table\ntitle: Orders\n---\n\n# Schema\n\nSome content.", $text);
    }

    public function testParseThenWriteRoundTrips(): void
    {
        $raw = "---\ntype: Table\ntitle: Orders\ntags:\n  - sales\n---\n\n# Schema\n\nSome content.";

        $document = (new ConceptDocumentParser())->parse($raw, 'tables/orders', 'tables/orders.md');
        $rewritten = (new ConceptDocumentWriter())->write($document);

        self::assertSame($raw, $rewritten);
    }
}
