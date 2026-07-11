<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Integration;

use Ecourty\Okf\Okf;
use PHPUnit\Framework\TestCase;

/**
 * Exercises a bundle that uses every optional structural feature the OKF
 * spec allows at once: a root index.md declaring `okf_version`, a nested
 * index.md, a log.md, concepts nested two directories deep, full and
 * minimal frontmatter, unknown/extra frontmatter keys, a wrongly-typed
 * known field (`tags` given as a scalar), and both absolute and relative
 * cross-links in concept bodies.
 */
final class FullFeaturedBundleTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/../Fixtures/full-featured-bundle';

    private string $outputDir;

    protected function setUp(): void
    {
        $this->outputDir = sys_get_temp_dir() . '/okf-php-full-featured-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->outputDir);
    }

    public function testDiscoversEveryConceptAcrossNestedDirectories(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);

        $ids = array_map(static fn ($c) => $c->getId(), $bundle->getConcepts());

        self::assertSame(
            ['playbooks/ops/incident-response', 'tables/customers', 'tables/orders'],
            $ids,
        );
    }

    public function testRootIndexDeclaresOkfVersionAndListsSubdirectories(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);

        $rootIndex = $bundle->getIndex('');
        self::assertNotNull($rootIndex);
        self::assertSame('0.1', $rootIndex->getOkfVersion());
        self::assertStringContainsString('[Tables](tables/)', $rootIndex->getBody());
        self::assertStringContainsString('[Playbooks](playbooks/)', $rootIndex->getBody());
    }

    public function testNestedIndexHasNoOkfVersion(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);

        $tablesIndex = $bundle->getIndex('tables');
        self::assertNotNull($tablesIndex);
        self::assertNull($tablesIndex->getOkfVersion());
        self::assertStringContainsString('[Orders](orders.md)', $tablesIndex->getBody());

        self::assertNull($bundle->getIndex('playbooks'));
        self::assertNull($bundle->getIndex('playbooks/ops'));
    }

    public function testRootLogListsDatedEntries(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);

        $log = $bundle->getLog('');
        self::assertNotNull($log);
        self::assertStringContainsString('## 2026-05-22', $log->getBody());
        self::assertStringContainsString('## 2026-05-15', $log->getBody());
    }

    public function testFullFrontmatterAndExtraKeysAreAllReadable(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $orders = $bundle->getConcept('tables/orders')->getFrontmatter();

        self::assertSame('BigQuery Table', $orders->getType());
        self::assertSame('Customer Orders', $orders->getTitle());
        self::assertSame(['sales', 'orders', 'revenue'], $orders->getTags());
        self::assertSame('data-platform', $orders->getExtra()['owner_team']);
        self::assertFalse($orders->getExtra()['pii']);
    }

    public function testMinimalFrontmatterConceptOnlyHasType(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $playbook = $bundle->getConcept('playbooks/ops/incident-response')->getFrontmatter();

        self::assertSame('Playbook', $playbook->getType());
        self::assertNull($playbook->getTitle());
        self::assertSame([], $playbook->getTags());
    }

    public function testWronglyTypedTagsFieldIsPreservedNotLost(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $customers = $bundle->getConcept('tables/customers')->getFrontmatter();

        self::assertSame([], $customers->getTags());
        self::assertSame('important', $customers->getExtra()['tags']);
    }

    public function testBodyContainsAbsoluteAndRelativeCrossLinks(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $body = $bundle->getConcept('tables/orders')->getBody();

        self::assertStringContainsString('[customers](/tables/customers.md)', $body);
        self::assertStringContainsString('[incident response playbook](../playbooks/ops/incident-response.md)', $body);
    }

    public function testWriteThenReadPreservesEverything(): void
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

        $rewrittenRootIndex = $rewritten->getIndex('');
        self::assertNotNull($rewrittenRootIndex);
        self::assertSame('0.1', $rewrittenRootIndex->getOkfVersion());
        self::assertSame($bundle->getIndex('')?->getBody(), $rewrittenRootIndex->getBody());
        self::assertSame($bundle->getIndex('tables')?->getBody(), $rewritten->getIndex('tables')?->getBody());
        self::assertSame($bundle->getLog('')?->getBody(), $rewritten->getLog('')?->getBody());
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
