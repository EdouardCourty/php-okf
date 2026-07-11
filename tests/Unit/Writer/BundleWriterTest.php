<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Writer;

use Ecourty\Okf\Model\Bundle;
use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;
use Ecourty\Okf\Model\IndexDocument;
use Ecourty\Okf\Model\LogDocument;
use Ecourty\Okf\Tests\Support\InMemoryFilesystem;
use Ecourty\Okf\Writer\BundleWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BundleWriter::class)]
final class BundleWriterTest extends TestCase
{
    public function testWriteConceptUsesConceptPath(): void
    {
        $filesystem = new InMemoryFilesystem();
        $document = new ConceptDocument('tables/orders', 'tables/orders.md', new Frontmatter(type: 'Table'), 'Body.');

        (new BundleWriter($filesystem))->writeConcept('/bundle', $document);

        self::assertArrayHasKey('/bundle/tables/orders.md', $filesystem->getFiles());
        self::assertStringContainsString('Body.', $filesystem->getFiles()['/bundle/tables/orders.md']);
    }

    public function testWriteIndexUsesDirectoryIndexPath(): void
    {
        $filesystem = new InMemoryFilesystem();

        (new BundleWriter($filesystem))->writeIndex('/bundle', new IndexDocument('tables', ''));

        self::assertArrayHasKey('/bundle/tables/index.md', $filesystem->getFiles());
    }

    public function testWriteLogAtBundleRoot(): void
    {
        $filesystem = new InMemoryFilesystem();
        $log = new LogDocument('', "## 2026-05-22\n\n* **Update**: Did something.\n");

        (new BundleWriter($filesystem))->writeLog('/bundle', $log);

        self::assertArrayHasKey('/bundle/log.md', $filesystem->getFiles());
    }

    public function testWriteBundleWritesEveryDocument(): void
    {
        $filesystem = new InMemoryFilesystem();
        $bundle = new Bundle(
            '/bundle',
            ['tables/orders' => new ConceptDocument('tables/orders', 'tables/orders.md', new Frontmatter(type: 'Table'), 'Body.')],
            ['' => new IndexDocument('', '')],
            ['' => new LogDocument('', '')],
        );

        (new BundleWriter($filesystem))->write($bundle);

        self::assertCount(3, $filesystem->getFiles());
        self::assertArrayHasKey('/bundle/tables/orders.md', $filesystem->getFiles());
        self::assertArrayHasKey('/bundle/index.md', $filesystem->getFiles());
        self::assertArrayHasKey('/bundle/log.md', $filesystem->getFiles());
    }
}
