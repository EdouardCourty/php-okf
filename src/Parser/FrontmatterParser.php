<?php

declare(strict_types=1);

namespace Ecourty\Okf\Parser;

use Ecourty\Okf\Exception\FrontmatterParseException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Splits a raw OKF document into its YAML frontmatter and Markdown body.
 *
 * A file that does not open with a "---" line has no frontmatter at all
 * (the whole file is treated as body; this is not an error). A "---"
 * block that is opened but never closed is an error.
 */
final class FrontmatterParser
{
    private const string DELIMITER = '---';

    /**
     * @return array{frontmatter: array<string, mixed>, body: string}
     */
    public function parse(string $text, string $source = ''): array
    {
        $lines = preg_split('/\R/', str_replace("\r\n", "\n", $text)) ?: [];

        if (self::DELIMITER !== rtrim($lines[0] ?? '')) {
            return ['frontmatter' => [], 'body' => $text];
        }

        $closingIndex = $this->findClosingDelimiter($lines, $source);
        $yamlBlock = implode("\n", \array_slice($lines, 1, $closingIndex - 1));
        $frontmatter = $this->parseYamlBlock($yamlBlock, $source);

        $bodyLines = \array_slice($lines, $closingIndex + 1);
        if ('' === ($bodyLines[0] ?? null)) {
            array_shift($bodyLines);
        }

        return ['frontmatter' => $frontmatter, 'body' => implode("\n", $bodyLines)];
    }

    /**
     * @param list<string> $lines
     */
    private function findClosingDelimiter(array $lines, string $source): int
    {
        for ($i = 1, $count = \count($lines); $i < $count; ++$i) {
            if (self::DELIMITER === rtrim($lines[$i])) {
                return $i;
            }
        }

        throw new FrontmatterParseException($source, 'Unterminated YAML frontmatter block.');
    }

    /**
     * @return array<string, mixed>
     */
    private function parseYamlBlock(string $yamlBlock, string $source): array
    {
        try {
            $frontmatter = Yaml::parse($yamlBlock);
        } catch (ParseException $exception) {
            throw new FrontmatterParseException($source, 'Invalid YAML: ' . $exception->getMessage(), $exception);
        }

        $frontmatter ??= [];

        if (!\is_array($frontmatter)) {
            throw new FrontmatterParseException($source, 'Frontmatter must decode to a YAML mapping.');
        }

        if ([] !== $frontmatter && array_is_list($frontmatter)) {
            throw new FrontmatterParseException($source, 'Frontmatter must be a YAML mapping, not a sequence.');
        }

        $normalized = [];
        foreach ($frontmatter as $key => $value) {
            $normalized[(string) $key] = $value;
        }

        return $normalized;
    }
}
