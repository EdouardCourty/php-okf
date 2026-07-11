<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Model;

use Ecourty\Okf\Exception\ConceptNotFoundException;
use Ecourty\Okf\Model\Bundle;
use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;
use Ecourty\Okf\Model\IndexDocument;
use Ecourty\Okf\Model\LogDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Bundle::class)]
final class BundleTest extends TestCase
{
    public function testListConceptsIsSortedById(): void
    {
        $bundle = new Bundle('/bundle', [
            'tables/orders' => $this->concept('tables/orders'),
            'datasets/sales' => $this->concept('datasets/sales'),
        ]);

        $ids = array_map(static fn (ConceptDocument $c): string => $c->getId(), $bundle->getConcepts());

        self::assertSame(['datasets/sales', 'tables/orders'], $ids);
    }

    public function testGetConceptReturnsMatchingDocument(): void
    {
        $concept = $this->concept('tables/orders');
        $bundle = new Bundle('/bundle', ['tables/orders' => $concept]);

        self::assertSame($concept, $bundle->getConcept('tables/orders'));
        self::assertTrue($bundle->hasConcept('tables/orders'));
        self::assertFalse($bundle->hasConcept('tables/missing'));
    }

    public function testGetConceptThrowsWhenMissing(): void
    {
        $bundle = new Bundle('/bundle');

        $this->expectException(ConceptNotFoundException::class);

        $bundle->getConcept('tables/missing');
    }

    public function testListIndexesAndListLogsAreSortedByDirectory(): void
    {
        $bundle = new Bundle(
            '/bundle',
            [],
            ['tables' => new IndexDocument('tables', ''), '' => new IndexDocument('', '')],
            ['tables' => new LogDocument('tables', ''), '' => new LogDocument('', '')],
        );

        self::assertSame(['', 'tables'], array_map(static fn ($i) => $i->getDirectory(), $bundle->listIndexes()));
        self::assertSame(['', 'tables'], array_map(static fn ($l) => $l->getDirectory(), $bundle->listLogs()));
    }

    private function concept(string $id): ConceptDocument
    {
        return new ConceptDocument($id, $id . '.md', new Frontmatter(type: 'Table'), 'Body.');
    }
}
