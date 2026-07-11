<?php

declare(strict_types=1);

namespace Ecourty\Okf\Model;

/**
 * A single OKF concept: its identity within the bundle, its frontmatter,
 * and its Markdown body.
 */
final readonly class ConceptDocument
{
    public function __construct(
        private string $id,
        private string $path,
        private Frontmatter $frontmatter,
        private string $body,
    ) {
    }

    /**
     * Concept ID: the file path relative to the bundle root, without the ".md" suffix.
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * File path relative to the bundle root, including the ".md" suffix.
     */
    public function getPath(): string
    {
        return $this->path;
    }

    public function getFrontmatter(): Frontmatter
    {
        return $this->frontmatter;
    }

    public function getBody(): string
    {
        return $this->body;
    }
}
