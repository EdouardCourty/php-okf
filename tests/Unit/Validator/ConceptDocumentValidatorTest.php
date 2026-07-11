<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Validator;

use Ecourty\Okf\Exception\InvalidDocumentException;
use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;
use Ecourty\Okf\Validator\ConceptDocumentValidator;
use Ecourty\Okf\Validator\ValidationMode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConceptDocumentValidator::class)]
final class ConceptDocumentValidatorTest extends TestCase
{
    public function testLenientModeOnlyRequiresType(): void
    {
        $document = new ConceptDocument('tables/orders', 'tables/orders.md', new Frontmatter(type: 'Table'), '');

        self::assertSame([], (new ConceptDocumentValidator())->getViolations($document, ValidationMode::Lenient));
    }

    public function testLenientModeFailsWithoutType(): void
    {
        $document = new ConceptDocument('tables/orders', 'tables/orders.md', new Frontmatter(), '');

        $violations = (new ConceptDocumentValidator())->getViolations($document, ValidationMode::Lenient);

        self::assertCount(1, $violations);
    }

    public function testStrictModeRequiresTitleDescriptionAndTimestamp(): void
    {
        $document = new ConceptDocument('tables/orders', 'tables/orders.md', new Frontmatter(type: 'Table'), '');

        $violations = (new ConceptDocumentValidator())->getViolations($document, ValidationMode::Strict);

        self::assertCount(3, $violations);
    }

    public function testStrictModePassesWithAllRequiredFields(): void
    {
        $frontmatter = new Frontmatter(
            type: 'Table',
            title: 'Orders',
            description: 'One row per order.',
            timestamp: '2026-05-28T14:30:00Z',
        );
        $document = new ConceptDocument('tables/orders', 'tables/orders.md', $frontmatter, '');

        self::assertSame([], (new ConceptDocumentValidator())->getViolations($document, ValidationMode::Strict));
    }

    public function testValidateThrowsWithViolations(): void
    {
        $document = new ConceptDocument('tables/orders', 'tables/orders.md', new Frontmatter(), '');

        $this->expectException(InvalidDocumentException::class);

        (new ConceptDocumentValidator())->validate($document);
    }
}
