<?php

declare(strict_types=1);

namespace Ecourty\Okf\Filesystem;

use Ecourty\Okf\Exception\FilesystemException;

/**
 * Filesystem access used by the parser and writer layers to read, write
 * and enumerate the files of an OKF bundle.
 */
interface FilesystemInterface
{
    public function exists(string $path): bool;

    /**
     * @throws FilesystemException if the file cannot be read
     */
    public function read(string $path): string;

    /**
     * Creates any missing parent directories and writes (or overwrites) the file.
     *
     * @throws FilesystemException if the file cannot be written
     */
    public function write(string $path, string $contents): void;

    /**
     * Recursively lists every regular file under $directory.
     *
     * @throws FilesystemException if $directory does not exist or is not a directory
     *
     * @return iterable<string> file paths relative to $directory, using "/" separators
     */
    public function listFiles(string $directory): iterable;
}
