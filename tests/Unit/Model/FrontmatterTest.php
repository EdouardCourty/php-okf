<?php

declare(strict_types=1);

namespace Ecourty\Okf\Tests\Unit\Model;

use Ecourty\Okf\Model\Frontmatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Frontmatter::class)]
final class FrontmatterTest extends TestCase
{
    public function testFromArrayExtractsKnownFields(): void
    {
        $frontmatter = Frontmatter::fromArray([
            'type' => 'BigQuery Table',
            'title' => 'Customer Orders',
            'description' => 'One row per order.',
            'resource' => 'https://example.com/orders',
            'tags' => ['sales', 'orders'],
            'timestamp' => '2026-05-28T14:30:00Z',
        ]);

        self::assertSame('BigQuery Table', $frontmatter->getType());
        self::assertSame('Customer Orders', $frontmatter->getTitle());
        self::assertSame('One row per order.', $frontmatter->getDescription());
        self::assertSame('https://example.com/orders', $frontmatter->getResource());
        self::assertSame(['sales', 'orders'], $frontmatter->getTags());
        self::assertSame('2026-05-28T14:30:00Z', $frontmatter->getTimestamp());
        self::assertSame([], $frontmatter->getExtra());
    }

    public function testUnknownKeysArePreservedInExtra(): void
    {
        $frontmatter = Frontmatter::fromArray([
            'type' => 'Metric',
            'owner_team' => 'data-platform',
            'confidence' => 0.9,
        ]);

        self::assertSame(['owner_team' => 'data-platform', 'confidence' => 0.9], $frontmatter->getExtra());
    }

    public function testMissingFieldsAreNull(): void
    {
        $frontmatter = Frontmatter::fromArray([]);

        self::assertNull($frontmatter->getType());
        self::assertNull($frontmatter->getTitle());
        self::assertSame([], $frontmatter->getTags());
    }

    public function testToArrayRoundTripsKnownAndUnknownKeys(): void
    {
        $data = [
            'type' => 'Playbook',
            'title' => 'Incident Response',
            'tags' => ['ops'],
            'custom_field' => 'preserved',
        ];

        self::assertSame($data, Frontmatter::fromArray($data)->toArray());
    }

    public function testToArrayOmitsNullAndEmptyOptionalFields(): void
    {
        $frontmatter = Frontmatter::fromArray(['type' => 'Metric']);

        self::assertSame(['type' => 'Metric'], $frontmatter->toArray());
    }

    public function testWronglyTypedKnownFieldIsPreservedInExtraInsteadOfLost(): void
    {
        $data = ['type' => 'Table', 'title' => ['en' => 'Hello', 'fr' => 'Bonjour']];

        $frontmatter = Frontmatter::fromArray($data);

        self::assertNull($frontmatter->getTitle());
        self::assertSame(['en' => 'Hello', 'fr' => 'Bonjour'], $frontmatter->getExtra()['title']);
        self::assertSame($data, $frontmatter->toArray());
    }

    public function testScalarTagsValueIsPreservedInExtraInsteadOfLost(): void
    {
        $data = ['type' => 'Table', 'tags' => 'important'];

        $frontmatter = Frontmatter::fromArray($data);

        self::assertSame([], $frontmatter->getTags());
        self::assertSame('important', $frontmatter->getExtra()['tags']);
        self::assertSame($data, $frontmatter->toArray());
    }
}
