<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Integration;

use Ecourty\Okf\Okf;
use PHPUnit\Framework\TestCase;

final class BundleRoundTripTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/../Fixtures/minimal-bundle';

    private string $outputDir;

    protected function setUp(): void
    {
        $this->outputDir = sys_get_temp_dir() . '/okf-php-roundtrip-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->outputDir);
    }

    public function testReadsTheMinimalSpecBundle(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);

        $ids = array_map(static fn ($c) => $c->getId(), $bundle->getConcepts());
        self::assertSame(['datasets/sales', 'tables/customers', 'tables/orders'], $ids);

        $orders = $bundle->getConcept('tables/orders');
        self::assertSame('BigQuery Table', $orders->getFrontmatter()->getType());
        self::assertSame(['sales', 'orders', 'revenue'], $orders->getFrontmatter()->getTags());
        self::assertSame('data-platform', $orders->getFrontmatter()->getExtra()['owner_team']);
        self::assertStringContainsString('# Schema', $orders->getBody());

        $rootIndex = $bundle->getIndex('');
        self::assertNotNull($rootIndex);
        self::assertStringContainsString('[Tables](tables/)', $rootIndex->getBody());

        $tablesIndex = $bundle->getIndex('tables');
        self::assertNotNull($tablesIndex);
        self::assertStringContainsString('[Orders](orders.md)', $tablesIndex->getBody());
        self::assertStringContainsString('[Customers](customers.md)', $tablesIndex->getBody());
    }

    public function testWriteThenReadPreservesConceptsAndUnknownKeys(): void
    {
        $okf = new Okf();
        $bundle = $okf->read(self::FIXTURE);

        $okf->write($bundle, $this->outputDir);
        $rewritten = $okf->read($this->outputDir);

        self::assertSame(
            array_map(static fn ($c) => $c->getId(), $bundle->getConcepts()),
            array_map(static fn ($c) => $c->getId(), $rewritten->getConcepts()),
        );

        foreach ($bundle->getConcepts() as $original) {
            $roundTripped = $rewritten->getConcept($original->getId());

            self::assertSame($original->getFrontmatter()->toArray(), $roundTripped->getFrontmatter()->toArray());
            self::assertSame($original->getBody(), $roundTripped->getBody());
        }

        self::assertSame($bundle->getIndex('')?->getBody(), $rewritten->getIndex('')?->getBody());
        self::assertSame($bundle->getIndex('tables')?->getBody(), $rewritten->getIndex('tables')?->getBody());

        self::assertSame(
            'data-platform',
            $rewritten->getConcept('tables/orders')->getFrontmatter()->getExtra()['owner_team'],
        );
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);
        foreach (false === $items ? [] : $items as $item) {
            if ('.' === $item || '..' === $item) {
                continue;
            }

            $path = $directory . '/' . $item;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
