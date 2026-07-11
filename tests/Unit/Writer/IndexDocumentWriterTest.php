<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Writer;

use Ecourty\Okf\Model\IndexDocument;
use Ecourty\Okf\Writer\IndexDocumentWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IndexDocumentWriter::class)]
final class IndexDocumentWriterTest extends TestCase
{
    public function testWritesBodyAsIsWhenNoOkfVersion(): void
    {
        $document = new IndexDocument('tables', "# BigQuery Table\n\n* [Orders](tables/orders.md)\n");

        self::assertSame(
            "# BigQuery Table\n\n* [Orders](tables/orders.md)\n",
            (new IndexDocumentWriter())->write($document),
        );
    }

    public function testWritesOkfVersionFrontmatterForRootIndex(): void
    {
        $document = new IndexDocument('', '# Subdirectories', '0.1');

        $text = (new IndexDocumentWriter())->write($document);

        self::assertSame("---\nokf_version: '0.1'\n---\n\n# Subdirectories", $text);
    }

    public function testEmptyDocumentWritesEmptyString(): void
    {
        self::assertSame('', (new IndexDocumentWriter())->write(new IndexDocument('', '')));
    }
}
