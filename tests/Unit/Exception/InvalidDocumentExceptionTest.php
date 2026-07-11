<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Exception;

use Ecourty\Okf\Exception\InvalidDocumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InvalidDocumentException::class)]
final class InvalidDocumentExceptionTest extends TestCase
{
    public function testExposesConceptIdAndViolations(): void
    {
        $exception = new InvalidDocumentException('tables/orders', ['Missing required "type" field.']);

        self::assertSame('tables/orders', $exception->getConceptId());
        self::assertSame(['Missing required "type" field.'], $exception->getViolations());
        self::assertStringContainsString('tables/orders', $exception->getMessage());
    }
}
