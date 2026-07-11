<?php

declare(strict_types=1);

namespace Ecourty\Okf\Parser;

use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;

final class ConceptDocumentParser
{
    public function __construct(
        private readonly FrontmatterParser $frontmatterParser = new FrontmatterParser(),
    ) {
    }

    /**
     * @param string $id   Concept ID (the path relative to the bundle root, without ".md")
     * @param string $path File path relative to the bundle root, including ".md"
     */
    public function parse(string $rawContents, string $id, string $path): ConceptDocument
    {
        $parsed = $this->frontmatterParser->parse($rawContents, $path);

        return new ConceptDocument(
            id: $id,
            path: $path,
            frontmatter: Frontmatter::fromArray($parsed['frontmatter']),
            body: $parsed['body'],
        );
    }
}
