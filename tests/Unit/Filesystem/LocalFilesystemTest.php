<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Filesystem;

use Ecourty\Okf\Exception\FilesystemException;
use Ecourty\Okf\Filesystem\LocalFilesystem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LocalFilesystem::class)]
final class LocalFilesystemTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/okf-php-test-' . bin2hex(random_bytes(8));
        mkdir($this->tmpDir);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tmpDir);
    }

    public function testWriteThenReadRoundTrips(): void
    {
        $filesystem = new LocalFilesystem();
        $path = $this->tmpDir . '/tables/orders.md';

        $filesystem->write($path, 'Hello.');

        self::assertTrue($filesystem->exists($path));
        self::assertSame('Hello.', $filesystem->read($path));
    }

    public function testReadMissingFileThrows(): void
    {
        $this->expectException(FilesystemException::class);

        (new LocalFilesystem())->read($this->tmpDir . '/missing.md');
    }

    public function testListFilesReturnsRelativeSortedPaths(): void
    {
        $filesystem = new LocalFilesystem();
        $filesystem->write($this->tmpDir . '/index.md', 'a');
        $filesystem->write($this->tmpDir . '/tables/orders.md', 'b');
        $filesystem->write($this->tmpDir . '/tables/customers.md', 'c');

        $files = iterator_to_array($filesystem->listFiles($this->tmpDir), false);
        sort($files);

        self::assertSame(['index.md', 'tables/customers.md', 'tables/orders.md'], $files);
    }

    public function testListFilesToleratesTrailingSlashOnRootDirectory(): void
    {
        $filesystem = new LocalFilesystem();
        $filesystem->write($this->tmpDir . '/tables/orders.md', 'b');

        $files = iterator_to_array($filesystem->listFiles($this->tmpDir . '/'), false);

        self::assertSame(['tables/orders.md'], $files);
    }

    public function testListFilesOnMissingDirectoryThrows(): void
    {
        $this->expectException(FilesystemException::class);

        (new LocalFilesystem())->listFiles($this->tmpDir . '/missing');
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);
        foreach ($items === false ? [] : $items as $item) {
            if ('.' === $item || '..' === $item) {
                continue;
            }

            $path = $directory . '/' . $item;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
