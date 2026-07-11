<?php

declare(strict_types=1);

namespace Ecourty\Okf\Writer;

use Ecourty\Okf\Model\IndexDocument;

final class IndexDocumentWriter
{
    public function __construct(
        private readonly FrontmatterWriter $frontmatterWriter = new FrontmatterWriter(),
    ) {
    }

    public function write(IndexDocument $document): string
    {
        if (null === $document->getOkfVersion()) {
            return $document->getBody();
        }

        return $this->frontmatterWriter->write(['okf_version' => $document->getOkfVersion()]) . "\n" . $document->getBody();
    }
}
