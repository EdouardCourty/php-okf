<?php

declare(strict_types=1);

namespace Ecourty\Okf\Model;

/**
 * A parsed log.md. Log files never carry frontmatter.
 *
 * The body is kept as raw Markdown rather than parsed into dated entries:
 * the date-heading convention (spec §7) is prose with only a loose
 * structural convention ("the leading bold word is a convention, not a
 * requirement"), so structural parsing of it is not worth the risk of
 * silently dropping content that doesn't fit the expected shape.
 */
final readonly class LogDocument
{
    /**
     * @param string $directory Directory relative to the bundle root ("" for the bundle root)
     */
    public function __construct(
        private string $directory,
        private string $body,
    ) {
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }

    public function getBody(): string
    {
        return $this->body;
    }
}
