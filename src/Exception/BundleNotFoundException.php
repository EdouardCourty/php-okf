<?php

declare(strict_types=1);

namespace Ecourty\Okf\Exception;

final class BundleNotFoundException extends OkfException
{
    public function __construct(private readonly string $path)
    {
        parent::__construct(\sprintf('No OKF bundle was found at path "%s".', $this->path));
    }

    public function getPath(): string
    {
        return $this->path;
    }
}
