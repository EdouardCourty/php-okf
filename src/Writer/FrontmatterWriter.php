<?php

declare(strict_types=1);

namespace Ecourty\Okf\Writer;

use Symfony\Component\Yaml\Yaml;

/**
 * Dumps a frontmatter array into a "---\n...\n---\n" delimited YAML block.
 * Key order is preserved as given (no sorting), so callers control field order.
 */
final class FrontmatterWriter
{
    /**
     * @param array<string, mixed> $frontmatter
     */
    public function write(array $frontmatter): string
    {
        // Yaml::dump() does not always end with a trailing newline (e.g. an
        // empty array dumps to "{}" with none) — normalize so the closing
        // delimiter always starts on its own line.
        $yaml = rtrim(Yaml::dump($frontmatter, 2, 2), "\n") . "\n";

        return "---\n" . $yaml . "---\n";
    }
}
