<?php

declare(strict_types=1);

namespace Ecourty\Okf\Model;

use Ecourty\Okf\Exception\ConceptNotFoundException;

/**
 * The root aggregate of a parsed OKF bundle: every concept, index and log
 * document found under the bundle root.
 */
final readonly class Bundle
{
    /**
     * @param array<string, ConceptDocument> $concepts Keyed by concept ID
     * @param array<string, IndexDocument>   $indexes  Keyed by directory ("" for the bundle root)
     * @param array<string, LogDocument>     $logs     Keyed by directory ("" for the bundle root)
     */
    public function __construct(
        private string $rootPath,
        private array $concepts = [],
        private array $indexes = [],
        private array $logs = [],
    ) {
    }

    public function getRootPath(): string
    {
        return $this->rootPath;
    }

    /**
     * @return list<ConceptDocument>
     */
    public function getConcepts(): array
    {
        $concepts = array_values($this->concepts);
        usort($concepts, static fn (ConceptDocument $a, ConceptDocument $b): int => $a->getId() <=> $b->getId());

        return $concepts;
    }

    public function hasConcept(string $id): bool
    {
        return isset($this->concepts[$id]);
    }

    public function getConcept(string $id): ConceptDocument
    {
        return $this->concepts[$id] ?? throw new ConceptNotFoundException($id);
    }

    public function getIndex(string $directory = ''): ?IndexDocument
    {
        return $this->indexes[$directory] ?? null;
    }

    public function getLog(string $directory = ''): ?LogDocument
    {
        return $this->logs[$directory] ?? null;
    }

    /**
     * @return list<IndexDocument>
     */
    public function listIndexes(): array
    {
        $indexes = $this->indexes;
        ksort($indexes);

        return array_values($indexes);
    }

    /**
     * @return list<LogDocument>
     */
    public function listLogs(): array
    {
        $logs = $this->logs;
        ksort($logs);

        return array_values($logs);
    }
}
