<?php

declare(strict_types=1);

namespace Ecourty\Okf\Validator;

enum ValidationMode
{
    /**
     * Only `type` is required, per OKF SPEC.md §9 conformance rules.
     */
    case Lenient;

    /**
     * `type`, `title`, `description` and `timestamp` are all required.
     */
    case Strict;
}
