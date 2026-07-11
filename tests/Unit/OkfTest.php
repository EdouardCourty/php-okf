<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit;

use Ecourty\Okf\Model\Bundle;
use Ecourty\Okf\Okf;
use Ecourty\Okf\Parser\BundleParser;
use Ecourty\Okf\Tests\Support\InMemoryFilesystem;
use Ecourty\Okf\Writer\BundleWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Okf::class)]
final class OkfTest extends TestCase
{
    public function testReadReturnsBundle(): void
    {
        $filesystem = new InMemoryFilesystem(['/bundle/tables/orders.md' => "---\ntype: Table\n---\n\nBody."]);
        $okf = new Okf(new BundleParser($filesystem), new BundleWriter($filesystem));

        $bundle = $okf->read('/bundle');

        self::assertInstanceOf(Bundle::class, $bundle);
        self::assertTrue($bundle->hasConcept('tables/orders'));
    }

    public function testIterateConceptsDelegatesToParser(): void
    {
        $filesystem = new InMemoryFilesystem(['/bundle/tables/orders.md' => "---\ntype: Table\n---\n\nBody."]);
        $okf = new Okf(new BundleParser($filesystem), new BundleWriter($filesystem));

        $ids = [];
        foreach ($okf->iterateConcepts('/bundle') as $concept) {
            $ids[] = $concept->getId();
        }

        self::assertSame(['tables/orders'], $ids);
    }

    public function testWriteDelegatesToWriter(): void
    {
        $filesystem = new InMemoryFilesystem(['/bundle/tables/orders.md' => "---\ntype: Table\n---\n\nBody."]);
        $okf = new Okf(new BundleParser($filesystem), new BundleWriter($filesystem));

        $bundle = $okf->read('/bundle');
        $okf->write($bundle, '/other-bundle');

        self::assertArrayHasKey('/other-bundle/tables/orders.md', $filesystem->getFiles());
    }

    public function testEscapeHatchesExposeUnderlyingComponents(): void
    {
        $parser = new BundleParser();
        $writer = new BundleWriter();
        $okf = new Okf($parser, $writer);

        self::assertSame($parser, $okf->getParser());
        self::assertSame($writer, $okf->getWriter());
    }
}
