<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Parser;

use Ecourty\Okf\Parser\IndexDocumentParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IndexDocumentParser::class)]
final class IndexDocumentParserTest extends TestCase
{
    public function testNonRootIndexKeepsRawBodyAndHasNoOkfVersion(): void
    {
        $raw = "# BigQuery Table\n\n* [Orders](tables/orders.md) - One row per order.\n";

        $document = (new IndexDocumentParser())->parse($raw, 'tables');

        self::assertSame('tables', $document->getDirectory());
        self::assertNull($document->getOkfVersion());
        self::assertSame($raw, $document->getBody());
    }

    public function testRootIndexMayDeclareOkfVersion(): void
    {
        $raw = "---\nokf_version: \"0.1\"\n---\n\n# Subdirectories\n\n* [Tables](tables/) - Table definitions.";

        $document = (new IndexDocumentParser())->parse($raw, '');

        self::assertSame('0.1', $document->getOkfVersion());
        self::assertSame("# Subdirectories\n\n* [Tables](tables/) - Table definitions.", $document->getBody());
    }

    public function testRootIndexWithoutFrontmatterHasNoOkfVersion(): void
    {
        $raw = "# Subdirectories\n\n* [Tables](tables/) - Table definitions.";

        $document = (new IndexDocumentParser())->parse($raw, '');

        self::assertNull($document->getOkfVersion());
        self::assertSame($raw, $document->getBody());
    }

    public function testNonRootIndexNeverAttemptsFrontmatterParsing(): void
    {
        $raw = "---\n# Heading\n\n* [A](a.md)\n";

        $document = (new IndexDocumentParser())->parse($raw, 'sub');

        self::assertNull($document->getOkfVersion());
        self::assertSame($raw, $document->getBody());
    }

    public function testEmptyIndexHasEmptyBody(): void
    {
        $document = (new IndexDocumentParser())->parse('', '');

        self::assertSame('', $document->getBody());
    }
}
