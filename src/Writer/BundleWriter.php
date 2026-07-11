<?php

declare(strict_types=1);

namespace Ecourty\Okf\Writer;

use Ecourty\Okf\Filesystem\BundlePath;
use Ecourty\Okf\Filesystem\FilesystemInterface;
use Ecourty\Okf\Filesystem\LocalFilesystem;
use Ecourty\Okf\Model\Bundle;
use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\IndexDocument;
use Ecourty\Okf\Model\LogDocument;

final class BundleWriter
{
    public function __construct(
        private readonly FilesystemInterface $filesystem = new LocalFilesystem(),
        private readonly ConceptDocumentWriter $conceptWriter = new ConceptDocumentWriter(),
        private readonly IndexDocumentWriter $indexWriter = new IndexDocumentWriter(),
        private readonly LogDocumentWriter $logWriter = new LogDocumentWriter(),
    ) {
    }

    /**
     * Writes every concept, index and log document of the bundle to disk.
     */
    public function write(Bundle $bundle, ?string $rootPath = null): void
    {
        $rootPath ??= $bundle->getRootPath();

        foreach ($bundle->getConcepts() as $concept) {
            $this->writeConcept($rootPath, $concept);
        }

        foreach ($bundle->listIndexes() as $index) {
            $this->writeIndex($rootPath, $index);
        }

        foreach ($bundle->listLogs() as $log) {
            $this->writeLog($rootPath, $log);
        }
    }

    public function writeConcept(string $rootPath, ConceptDocument $document): void
    {
        $this->filesystem->write(
            BundlePath::join($rootPath, $document->getPath()),
            $this->conceptWriter->write($document),
        );
    }

    public function writeIndex(string $rootPath, IndexDocument $document): void
    {
        $this->filesystem->write(
            BundlePath::join($rootPath, BundlePath::reservedFilePath($document->getDirectory(), BundlePath::INDEX_FILENAME)),
            $this->indexWriter->write($document),
        );
    }

    public function writeLog(string $rootPath, LogDocument $document): void
    {
        $this->filesystem->write(
            BundlePath::join($rootPath, BundlePath::reservedFilePath($document->getDirectory(), BundlePath::LOG_FILENAME)),
            $this->logWriter->write($document),
        );
    }
}
