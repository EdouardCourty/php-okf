<?php

declare(strict_types=1);

namespace Ecourty\Okf\Parser;

use Ecourty\Okf\Filesystem\BundlePath;
use Ecourty\Okf\Model\IndexDocument;

/**
 * Parses an index.md. Index files never carry frontmatter, except the
 * bundle-root one, which MAY declare `okf_version`.
 */
final class IndexDocumentParser
{
    public function __construct(
        private readonly FrontmatterParser $frontmatterParser = new FrontmatterParser(),
    ) {
    }

    /**
     * @param string $directory Directory relative to the bundle root ("" for the bundle root)
     */
    public function parse(string $rawContents, string $directory): IndexDocument
    {
        if ('' !== $directory) {
            return new IndexDocument($directory, $rawContents);
        }

        $parsed = $this->frontmatterParser->parse($rawContents, BundlePath::INDEX_FILENAME);

        $okfVersionValue = $parsed['frontmatter']['okf_version'] ?? null;
        $okfVersion = \is_scalar($okfVersionValue) ? (string) $okfVersionValue : null;

        return new IndexDocument($directory, $parsed['body'], $okfVersion);
    }
}
