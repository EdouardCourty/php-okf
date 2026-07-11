<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ecourty\Okf\Okf;
use Ecourty\Okf\Validator\ConceptDocumentValidator;
use Ecourty\Okf\Validator\ValidationMode;

$bundlePath = __DIR__ . '/../tests/Fixtures/nonconformant-bundle';

$bundle = (new Okf())->read($bundlePath);
$validator = new ConceptDocumentValidator();

$hasViolations = false;

foreach ($bundle->getConcepts() as $concept) {
    $violations = $validator->getViolations($concept, ValidationMode::Lenient);

    if ([] === $violations) {
        continue;
    }

    $hasViolations = true;
    echo "{$concept->getId()}:\n";
    foreach ($violations as $violation) {
        echo "  - {$violation}\n";
    }
}

if (!$hasViolations) {
    echo "All concepts are conformant.\n";
}
