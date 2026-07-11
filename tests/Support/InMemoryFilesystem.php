<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Support;

use Ecourty\Okf\Exception\FilesystemException;
use Ecourty\Okf\Filesystem\FilesystemInterface;

/**
 * In-memory test double for {@see FilesystemInterface}, used to exercise
 * the parser and writer layers without touching a real filesystem.
 */
final class InMemoryFilesystem implements FilesystemInterface
{
    /**
     * @param array<string, string> $files
     */
    public function __construct(private array $files = [])
    {
    }

    public function exists(string $path): bool
    {
        if (isset($this->files[$path])) {
            return true;
        }

        $prefix = rtrim($path, '/') . '/';
        foreach (array_keys($this->files) as $file) {
            if (str_starts_with($file, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function read(string $path): string
    {
        return $this->files[$path] ?? throw new FilesystemException($path, 'read');
    }

    public function write(string $path, string $contents): void
    {
        $this->files[$path] = $contents;
    }

    public function listFiles(string $directory): iterable
    {
        $prefix = rtrim($directory, '/') . '/';
        $result = [];

        foreach (array_keys($this->files) as $path) {
            if (str_starts_with($path, $prefix)) {
                $result[] = substr($path, \strlen($prefix));
            }
        }

        sort($result);

        return $result;
    }

    /**
     * @return array<string, string>
     */
    public function getFiles(): array
    {
        return $this->files;
    }
}
