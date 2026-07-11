<?php

declare(strict_types=1);

namespace Ecourty\Okf\Exception;

final class FilesystemException extends OkfException
{
    public function __construct(
        private readonly string $path,
        private readonly string $operation,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            \sprintf('Filesystem operation "%s" failed for path "%s".', $this->operation, $this->path),
            previous: $previous,
        );
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getOperation(): string
    {
        return $this->operation;
    }
}
