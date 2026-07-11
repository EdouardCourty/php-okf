<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Parser;

use Ecourty\Okf\Exception\BundleNotFoundException;
use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Parser\BundleParser;
use Ecourty\Okf\Tests\Support\InMemoryFilesystem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BundleParser::class)]
final class BundleParserTest extends TestCase
{
    public function testParseClassifiesConceptsIndexesAndLogs(): void
    {
        $filesystem = new InMemoryFilesystem([
            '/bundle/index.md' => "# Subdirectories\n\n* [Tables](tables/) - Table definitions.",
            '/bundle/log.md' => "## 2026-05-15\n* Created foundational directory structure.",
            '/bundle/tables/orders.md' => "---\ntype: Table\ntitle: Orders\n---\n\nBody.",
            '/bundle/tables/index.md' => "# Table\n\n* [Orders](tables/orders.md)",
        ]);

        $bundle = (new BundleParser($filesystem))->parse('/bundle');

        self::assertCount(1, $bundle->getConcepts());
        self::assertTrue($bundle->hasConcept('tables/orders'));
        self::assertSame('Orders', $bundle->getConcept('tables/orders')->getFrontmatter()->getTitle());
        self::assertNotNull($bundle->getIndex(''));
        self::assertNotNull($bundle->getIndex('tables'));
        self::assertNotNull($bundle->getLog(''));
    }

    public function testParseThrowsWhenRootDoesNotExist(): void
    {
        $this->expectException(BundleNotFoundException::class);

        (new BundleParser(new InMemoryFilesystem()))->parse('/missing');
    }

    public function testIterateConceptsSkipsReservedFilesAndIsLazy(): void
    {
        $filesystem = new InMemoryFilesystem([
            '/bundle/index.md' => '# Subdirectories',
            '/bundle/tables/orders.md' => "---\ntype: Table\n---\n\nBody.",
            '/bundle/tables/customers.md' => "---\ntype: Table\n---\n\nBody.",
        ]);

        $generator = (new BundleParser($filesystem))->iterateConcepts('/bundle');

        self::assertInstanceOf(\Generator::class, $generator);

        $ids = [];
        foreach ($generator as $concept) {
            self::assertInstanceOf(ConceptDocument::class, $concept);
            $ids[] = $concept->getId();
        }

        sort($ids);
        self::assertSame(['tables/customers', 'tables/orders'], $ids);
    }
}
