<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Integration;

use Ecourty\Okf\Okf;
use Ecourty\Okf\Validator\ConceptDocumentValidator;
use Ecourty\Okf\Validator\ValidationMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies this library against real bundles produced by the OKF reference
 * implementation itself (vendored under tests/Fixtures/real-world/), not
 * just our own hand-written fixtures.
 */
final class RealWorldBundleTest extends TestCase
{
    private string $outputDir;

    protected function setUp(): void
    {
        $this->outputDir = sys_get_temp_dir() . '/okf-php-real-world-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->outputDir);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function bundleProvider(): iterable
    {
        yield 'crypto_bitcoin' => ['crypto_bitcoin', 5];
        yield 'ga4' => ['ga4', 11];
        yield 'stackoverflow' => ['stackoverflow', 49];
    }

    #[DataProvider('bundleProvider')]
    public function testReadsWithoutErrorAndFindsEveryConcept(string $bundleName, int $expectedConceptCount): void
    {
        $bundle = (new Okf())->read(__DIR__ . '/../Fixtures/real-world/' . $bundleName);

        self::assertCount($expectedConceptCount, $bundle->getConcepts());
    }

    #[DataProvider('bundleProvider')]
    public function testEveryConceptIsConformantInBothValidationModes(string $bundleName, int $expectedConceptCount): void
    {
        $bundle = (new Okf())->read(__DIR__ . '/../Fixtures/real-world/' . $bundleName);
        $validator = new ConceptDocumentValidator();

        foreach ($bundle->getConcepts() as $concept) {
            self::assertSame([], $validator->getViolations($concept, ValidationMode::Lenient), $concept->getId());
            self::assertSame([], $validator->getViolations($concept, ValidationMode::Strict), $concept->getId());
        }
    }

    #[DataProvider('bundleProvider')]
    public function testWriteThenReadPreservesEveryConceptExactly(string $bundleName, int $expectedConceptCount): void
    {
        $okf = new Okf();
        $bundle = $okf->read(__DIR__ . '/../Fixtures/real-world/' . $bundleName);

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
