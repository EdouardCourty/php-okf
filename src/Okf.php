<?php

declare(strict_types=1);

namespace Ecourty\Okf;

use Ecourty\Okf\Model\Bundle;
use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Parser\BundleParser;
use Ecourty\Okf\Writer\BundleWriter;

/**
 * Single entry point for reading and writing OKF bundles. Composes a
 * {@see BundleParser} and a {@see BundleWriter}; use {@see self::getParser()}
 * / {@see self::getWriter()} for lower-level access (e.g. lazy iteration,
 * writing a single concept).
 */
final class Okf
{
    private BundleParser $parser;
    private BundleWriter $writer;

    public function __construct(
        ?BundleParser $parser = null,
        ?BundleWriter $writer = null,
    ) {
        $this->parser = $parser ?? new BundleParser();
        $this->writer = $writer ?? new BundleWriter();
    }

    public function read(string $path): Bundle
    {
        return $this->parser->parse($path);
    }

    /**
     * @return \Generator<int, ConceptDocument>
     */
    public function iterateConcepts(string $path): \Generator
    {
        yield from $this->parser->iterateConcepts($path);
    }

    public function write(Bundle $bundle, ?string $path = null): void
    {
        $this->writer->write($bundle, $path);
    }

    public function getParser(): BundleParser
    {
        return $this->parser;
    }

    public function getWriter(): BundleWriter
    {
        return $this->writer;
    }
}
