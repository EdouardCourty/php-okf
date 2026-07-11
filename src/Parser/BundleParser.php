<?php

declare(strict_types=1);

namespace Ecourty\Okf\Parser;

use Ecourty\Okf\Exception\BundleNotFoundException;
use Ecourty\Okf\Filesystem\BundlePath;
use Ecourty\Okf\Filesystem\FilesystemInterface;
use Ecourty\Okf\Filesystem\LocalFilesystem;
use Ecourty\Okf\Model\Bundle;
use Ecourty\Okf\Model\ConceptDocument;

/**
 * Walks a bundle directory and classifies every ".md" file as a reserved
 * "index.md"/"log.md" or a concept document.
 */
final class BundleParser
{
    public function __construct(
        private readonly FilesystemInterface $filesystem = new LocalFilesystem(),
        private readonly ConceptDocumentParser $conceptParser = new ConceptDocumentParser(),
        private readonly IndexDocumentParser $indexParser = new IndexDocumentParser(),
        private readonly LogDocumentParser $logParser = new LogDocumentParser(),
    ) {
    }

    /**
     * Eagerly parses the whole bundle: every concept, index and log document.
     */
    public function parse(string $rootPath): Bundle
    {
        $this->assertBundleExists($rootPath);

        $concepts = [];
        $indexes = [];
        $logs = [];

        foreach ($this->filesystem->listFiles($rootPath) as $relativePath) {
            if (!self::isMarkdownFile($relativePath)) {
                continue;
            }

            $contents = $this->filesystem->read(BundlePath::join($rootPath, $relativePath));
            $directory = BundlePath::directoryOf($relativePath);
            $filename = basename($relativePath);

            if (BundlePath::INDEX_FILENAME === $filename) {
                $indexes[$directory] = $this->indexParser->parse($contents, $directory);
                continue;
            }

            if (BundlePath::LOG_FILENAME === $filename) {
                $logs[$directory] = $this->logParser->parse($contents, $directory);
                continue;
            }

            $id = BundlePath::conceptId($relativePath);
            $concepts[$id] = $this->conceptParser->parse($contents, $id, $relativePath);
        }

        return new Bundle($rootPath, $concepts, $indexes, $logs);
    }

    /**
     * Lazily yields every concept document in the bundle, skipping
     * index.md/log.md files, without building the full Bundle aggregate.
     *
     * @return \Generator<int, ConceptDocument>
     */
    public function iterateConcepts(string $rootPath): \Generator
    {
        $this->assertBundleExists($rootPath);

        foreach ($this->filesystem->listFiles($rootPath) as $relativePath) {
            if (!self::isMarkdownFile($relativePath) || self::isReserved($relativePath)) {
                continue;
            }

            $contents = $this->filesystem->read(BundlePath::join($rootPath, $relativePath));
            $id = BundlePath::conceptId($relativePath);

            yield $this->conceptParser->parse($contents, $id, $relativePath);
        }
    }

    private function assertBundleExists(string $rootPath): void
    {
        if (!$this->filesystem->exists($rootPath)) {
            throw new BundleNotFoundException($rootPath);
        }
    }

    private static function isMarkdownFile(string $relativePath): bool
    {
        return str_ends_with($relativePath, '.md');
    }

    private static function isReserved(string $relativePath): bool
    {
        $filename = basename($relativePath);

        return BundlePath::INDEX_FILENAME === $filename || BundlePath::LOG_FILENAME === $filename;
    }
}
