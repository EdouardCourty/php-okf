<?php

declare(strict_types=1);

namespace Ecourty\Okf\Model;

use Ecourty\Okf\Validator\ConceptDocumentValidator;

/**
 * The YAML frontmatter block of an OKF concept document.
 *
 * Only `type` is required by the OKF spec, and even that is not enforced
 * at construction time — validation is a separate, explicit step (see
 * {@see ConceptDocumentValidator}). Unknown keys are preserved in $extra
 * so a parse -> write round-trip never loses data.
 */
final readonly class Frontmatter
{
    /**
     * @param list<string>         $tags
     * @param array<string, mixed> $extra Producer-defined keys not covered by the OKF spec
     */
    public function __construct(
        private ?string $type = null,
        private ?string $title = null,
        private ?string $description = null,
        private ?string $resource = null,
        private array $tags = [],
        private ?string $timestamp = null,
        private array $extra = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = self::stringOrNull($data['type'] ?? null);
        $title = self::stringOrNull($data['title'] ?? null);
        $description = self::stringOrNull($data['description'] ?? null);
        $resource = self::stringOrNull($data['resource'] ?? null);
        $tags = self::tagsList($data['tags'] ?? []);
        $timestamp = self::stringOrNull($data['timestamp'] ?? null);

        $knownKeys = ['type', 'title', 'description', 'resource', 'tags', 'timestamp'];
        $extra = array_diff_key($data, array_flip($knownKeys));

        // A known key whose raw value failed typed coercion (e.g. `title` given as a
        // nested mapping, `tags` given as a scalar) must not simply vanish: keep the
        // raw value in $extra so a parse -> write round-trip never loses data.
        $stringFields = ['type' => $type, 'title' => $title, 'description' => $description, 'resource' => $resource, 'timestamp' => $timestamp];
        foreach ($stringFields as $key => $coerced) {
            if (null === $coerced && \array_key_exists($key, $data) && null !== $data[$key]) {
                $extra[$key] = $data[$key];
            }
        }
        if ([] === $tags && \array_key_exists('tags', $data) && null !== $data['tags'] && !\is_array($data['tags'])) {
            $extra['tags'] = $data['tags'];
        }

        return new self(
            type: $type,
            title: $title,
            description: $description,
            resource: $resource,
            tags: $tags,
            timestamp: $timestamp,
            extra: $extra,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [];

        if (null !== $this->type) {
            $data['type'] = $this->type;
        }
        if (null !== $this->title) {
            $data['title'] = $this->title;
        }
        if (null !== $this->description) {
            $data['description'] = $this->description;
        }
        if (null !== $this->resource) {
            $data['resource'] = $this->resource;
        }
        if ([] !== $this->tags) {
            $data['tags'] = $this->tags;
        }
        if (null !== $this->timestamp) {
            $data['timestamp'] = $this->timestamp;
        }

        return $data + $this->extra;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getResource(): ?string
    {
        return $this->resource;
    }

    /**
     * @return list<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    public function getTimestamp(): ?string
    {
        return $this->timestamp;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtra(): array
    {
        return $this->extra;
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return match (true) {
            null === $value => null,
            $value instanceof \DateTimeInterface => $value->format(\DATE_ATOM),
            \is_scalar($value) => (string) $value,
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    private static function tagsList(mixed $value): array
    {
        if (!\is_array($value)) {
            return [];
        }

        return array_values(array_map(
            static fn (mixed $tag): string => \is_scalar($tag) ? (string) $tag : '',
            $value,
        ));
    }
}
