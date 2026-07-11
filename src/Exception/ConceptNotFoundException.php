<?php

declare(strict_types=1);

namespace Ecourty\Okf\Exception;

final class ConceptNotFoundException extends OkfException
{
    public function __construct(private readonly string $conceptId)
    {
        parent::__construct(\sprintf('Concept "%s" was not found in the bundle.', $this->conceptId));
    }

    public function getConceptId(): string
    {
        return $this->conceptId;
    }
}
