<?php

declare(strict_types=1);

namespace Ecourty\Okf\Filesystem;

/**
 * Path conventions shared by the parser and writer layers, so both stay
 * symmetric when mapping between a bundle root, a file relative to it,
 * a concept ID, a directory key, and a reserved filename.
 */
final class BundlePath
{
    public const string INDEX_FILENAME = 'index.md';
    public const string LOG_FILENAME = 'log.md';

    private function __construct()
    {
    }

    public static function join(string $rootPath, string $relativePath): string
    {
        return rtrim($rootPath, '/') . '/' . $relativePath;
    }

    public static function reservedFilePath(string $directory, string $filename): string
    {
        return '' === $directory ? $filename : $directory . '/' . $filename;
    }

    public static function directoryOf(string $relativePath): string
    {
        $directory = \dirname($relativePath);

        return '.' === $directory ? '' : $directory;
    }

    public static function conceptId(string $relativePath): string
    {
        return substr($relativePath, 0, -3);
    }
}
