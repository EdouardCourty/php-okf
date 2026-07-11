<?php

declare(strict_types=1);

namespace Ecourty\Okf\Writer;

use Ecourty\Okf\Model\LogDocument;

final class LogDocumentWriter
{
    public function write(LogDocument $document): string
    {
        return $document->getBody();
    }
}
