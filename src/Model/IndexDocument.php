<?php

declare(strict_types=1);

namespace Ecourty\Okf\Model;

/**
 * A parsed index.md. Index files never carry frontmatter, except the
 * bundle-root one, which MAY declare the `okf_version` it targets.
 *
 * The body is kept as raw Markdown rather than parsed into sections and
 * entries: the format is loosely conventional prose (spec §6), not a
 * strict grammar, and structural parsing of it is not worth the risk of
 * silently dropping content that doesn't fit the expected shape.
 */
final readonly class IndexDocument
{
    /**
     * @param string $directory Directory relative to the bundle root ("" for the bundle root)
     */
    public function __construct(
        private string $directory,
        private string $body,
        private ?string $okfVersion = null,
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

    public function getOkfVersion(): ?string
    {
        return $this->okfVersion;
    }
}
