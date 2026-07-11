<?php

declare(strict_types=1);

namespace Ecourty\Okf\Parser;

use Ecourty\Okf\Model\LogDocument;

/**
 * Parses a log.md. Log files never carry frontmatter.
 */
final class LogDocumentParser
{
    /**
     * @param string $directory Directory relative to the bundle root ("" for the bundle root)
     */
    public function parse(string $rawContents, string $directory): LogDocument
    {
        return new LogDocument($directory, $rawContents);
    }
}
