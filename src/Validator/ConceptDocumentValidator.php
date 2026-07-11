<?php

declare(strict_types=1);

namespace Ecourty\Okf\Validator;

use Ecourty\Okf\Exception\InvalidDocumentException;
use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;

/**
 * Applies OKF conformance rules (SPEC.md §9) to a concept document.
 *
 * This is never invoked implicitly by the parser or writer: parsing a
 * concept with a missing required field never throws, only an explicit
 * call to {@see self::validate()} does.
 */
final class ConceptDocumentValidator
{
    /**
     * @return list<string> Human-readable violations, empty when the document is valid
     */
    public function getViolations(ConceptDocument $document, ValidationMode $mode = ValidationMode::Lenient): array
    {
        $frontmatter = $document->getFrontmatter();
        $violations = [];

        if (self::isBlank($frontmatter->getType())) {
            $violations[] = 'Missing required "type" field.';
        }

        if (ValidationMode::Strict === $mode) {
            $violations = [...$violations, ...$this->getStrictViolations($frontmatter)];
        }

        return $violations;
    }

    /**
     * @throws InvalidDocumentException if the document does not satisfy $mode
     */
    public function validate(ConceptDocument $document, ValidationMode $mode = ValidationMode::Lenient): void
    {
        $violations = $this->getViolations($document, $mode);

        if ([] !== $violations) {
            throw new InvalidDocumentException($document->getId(), $violations);
        }
    }

    /**
     * @return list<string>
     */
    private function getStrictViolations(Frontmatter $frontmatter): array
    {
        $violations = [];

        if (self::isBlank($frontmatter->getTitle())) {
            $violations[] = 'Missing required "title" field.';
        }
        if (self::isBlank($frontmatter->getDescription())) {
            $violations[] = 'Missing required "description" field.';
        }
        if (self::isBlank($frontmatter->getTimestamp())) {
            $violations[] = 'Missing required "timestamp" field.';
        }

        return $violations;
    }

    private static function isBlank(?string $value): bool
    {
        return null === $value || '' === $value;
    }
}
