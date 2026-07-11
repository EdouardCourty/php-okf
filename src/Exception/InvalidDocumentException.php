<?php

declare(strict_types=1);

namespace Ecourty\Okf\Exception;

final class InvalidDocumentException extends OkfException
{
    /**
     * @param list<string> $violations
     */
    public function __construct(
        private readonly string $conceptId,
        private readonly array $violations,
    ) {
        parent::__construct(\sprintf(
            'Concept "%s" failed validation: %s',
            $this->conceptId,
            implode(', ', $this->violations),
        ));
    }

    public function getConceptId(): string
    {
        return $this->conceptId;
    }

    /**
     * @return list<string>
     */
    public function getViolations(): array
    {
        return $this->violations;
    }
}
