<?php

declare(strict_types=1);

namespace Ecourty\Okf\Exception;

final class FrontmatterParseException extends OkfException
{
    public function __construct(
        private readonly string $source,
        private readonly string $reason,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            \sprintf('Failed to parse frontmatter for "%s": %s', $this->source, $this->reason),
            previous: $previous,
        );
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}
