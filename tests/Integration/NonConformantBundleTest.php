<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Integration;

use Ecourty\Okf\Okf;
use Ecourty\Okf\Validator\ConceptDocumentValidator;
use Ecourty\Okf\Validator\ValidationMode;
use PHPUnit\Framework\TestCase;

/**
 * Exercises a bundle containing a concept that violates OKF conformance
 * (SPEC.md §9): its frontmatter has no `type` field. Per §9, consumers
 * MUST NOT reject a bundle for this — parsing must succeed, and only an
 * explicit validation pass should flag it.
 */
final class NonConformantBundleTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/../Fixtures/nonconformant-bundle';

    public function testParsingNeverThrowsDespiteTheMissingTypeField(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);

        self::assertTrue($bundle->hasConcept('concepts/missing-type'));

        $concept = $bundle->getConcept('concepts/missing-type');
        self::assertNull($concept->getFrontmatter()->getType());
        self::assertSame('Something Untyped', $concept->getFrontmatter()->getTitle());
    }

    public function testLenientValidationFlagsOnlyTheMissingTypeField(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $concept = $bundle->getConcept('concepts/missing-type');

        $violations = (new ConceptDocumentValidator())->getViolations($concept, ValidationMode::Lenient);

        self::assertCount(1, $violations);
    }

    public function testStrictValidationAlsoFlagsTheMissingTimestampField(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $concept = $bundle->getConcept('concepts/missing-type');

        $violations = (new ConceptDocumentValidator())->getViolations($concept, ValidationMode::Strict);

        self::assertCount(2, $violations);
    }
}
