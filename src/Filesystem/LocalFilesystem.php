<?php

declare(strict_types=1);

namespace Ecourty\Okf\Filesystem;

use Ecourty\Okf\Exception\FilesystemException;

final class LocalFilesystem implements FilesystemInterface
{
    public function exists(string $path): bool
    {
        return file_exists($path);
    }

    public function read(string $path): string
    {
        if (!is_file($path)) {
            throw new FilesystemException($path, 'read');
        }

        $contents = @file_get_contents($path);
        if (false === $contents) {
            throw new FilesystemException($path, 'read');
        }

        return $contents;
    }

    public function write(string $path, string $contents): void
    {
        $directory = \dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0o755, true) && !is_dir($directory)) {
            throw new FilesystemException($directory, 'mkdir');
        }

        if (false === @file_put_contents($path, $contents)) {
            throw new FilesystemException($path, 'write');
        }
    }

    public function listFiles(string $directory): iterable
    {
        if (!is_dir($directory)) {
            throw new FilesystemException($directory, 'listFiles');
        }

        $normalizedDirectory = rtrim($directory, '/' . \DIRECTORY_SEPARATOR);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($normalizedDirectory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY,
        );

        $files = [];
        /** @var \SplFileInfo $fileInfo */
        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }

            $relativePath = substr($fileInfo->getPathname(), \strlen($normalizedDirectory) + 1);
            $files[] = str_replace(\DIRECTORY_SEPARATOR, '/', $relativePath);
        }

        sort($files);

        return $files;
    }
}
