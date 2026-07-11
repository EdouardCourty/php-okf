<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Integration;

use Ecourty\Okf\Okf;
use PHPUnit\Framework\TestCase;

/**
 * Exercises the most minimal valid OKF usage: no index.md or log.md
 * anywhere in the bundle, a concept with no frontmatter block at all,
 * and a concept with an empty frontmatter block.
 */
final class BareBundleTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/../Fixtures/bare-bundle';

    private string $outputDir;

    protected function setUp(): void
    {
        $this->outputDir = sys_get_temp_dir() . '/okf-php-bare-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->outputDir);
    }

    public function testBundleHasNoIndexOrLogAnywhere(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);

        self::assertNull($bundle->getIndex(''));
        self::assertNull($bundle->getIndex('notes'));
        self::assertNull($bundle->getLog(''));
        self::assertSame([], $bundle->listIndexes());
        self::assertSame([], $bundle->listLogs());
    }

    public function testConceptWithoutAnyFrontmatterIsTreatedAsPureBody(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $readme = $bundle->getConcept('readme');

        self::assertNull($readme->getFrontmatter()->getType());
        self::assertSame([], $readme->getFrontmatter()->toArray());
        self::assertStringContainsString('# Bare Bundle', $readme->getBody());
    }

    public function testConceptWithEmptyFrontmatterBlockParsesCleanly(): void
    {
        $bundle = (new Okf())->read(self::FIXTURE);
        $draft = $bundle->getConcept('notes/draft');

        self::assertNull($draft->getFrontmatter()->getType());
        self::assertSame([], $draft->getFrontmatter()->toArray());
        self::assertStringContainsString('Just a draft note', $draft->getBody());
    }

    public function testWriteThenReadPreservesBothConcepts(): void
    {
        $okf = new Okf();
        $bundle = $okf->read(self::FIXTURE);

        $okf->write($bundle, $this->outputDir);
        $rewritten = $okf->read($this->outputDir);

        self::assertSame(
            array_map(static fn ($c) => $c->getId(), $bundle->getConcepts()),
            array_map(static fn ($c) => $c->getId(), $rewritten->getConcepts()),
        );
        self::assertSame(
            $bundle->getConcept('readme')->getBody(),
            $rewritten->getConcept('readme')->getBody(),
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
