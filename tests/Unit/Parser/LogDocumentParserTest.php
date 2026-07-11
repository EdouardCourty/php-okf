<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Parser;

use Ecourty\Okf\Parser\LogDocumentParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LogDocumentParser::class)]
final class LogDocumentParserTest extends TestCase
{
    public function testKeepsRawBodyAsIs(): void
    {
        $raw = "# Directory Update Log\n\n## 2026-05-22\n* **Update**: Added the customers table.\n";

        $document = (new LogDocumentParser())->parse($raw, 'tables');

        self::assertSame('tables', $document->getDirectory());
        self::assertSame($raw, $document->getBody());
    }

    public function testEmptyLogHasEmptyBody(): void
    {
        $document = (new LogDocumentParser())->parse('', '');

        self::assertSame('', $document->getBody());
    }
}
