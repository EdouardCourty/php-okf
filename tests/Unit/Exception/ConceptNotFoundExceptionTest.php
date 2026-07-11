<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Exception;

use Ecourty\Okf\Exception\ConceptNotFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConceptNotFoundException::class)]
final class ConceptNotFoundExceptionTest extends TestCase
{
    public function testExposesConceptId(): void
    {
        $exception = new ConceptNotFoundException('tables/missing');

        self::assertSame('tables/missing', $exception->getConceptId());
        self::assertStringContainsString('tables/missing', $exception->getMessage());
    }
}
