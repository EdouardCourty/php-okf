<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Writer;

use Ecourty\Okf\Model\LogDocument;
use Ecourty\Okf\Writer\LogDocumentWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LogDocumentWriter::class)]
final class LogDocumentWriterTest extends TestCase
{
    public function testWritesBodyAsIs(): void
    {
        $raw = "## 2026-05-22\n\n* **Update**: Added the customers table.\n";

        self::assertSame($raw, (new LogDocumentWriter())->write(new LogDocument('', $raw)));
    }

    public function testEmptyDocumentWritesEmptyString(): void
    {
        self::assertSame('', (new LogDocumentWriter())->write(new LogDocument('', '')));
    }
}
