<?php

declare(strict_types=1);

namespace Ecourty\Okf\Writer;

use Ecourty\Okf\Model\ConceptDocument;

final class ConceptDocumentWriter
{
    public function __construct(
        private readonly FrontmatterWriter $frontmatterWriter = new FrontmatterWriter(),
    ) {
    }

    public function write(ConceptDocument $document): string
    {
        $frontmatterBlock = $this->frontmatterWriter->write($document->getFrontmatter()->toArray());

        return $frontmatterBlock . "\n" . $document->getBody();
    }
}
