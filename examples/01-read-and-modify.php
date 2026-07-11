<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;
use Ecourty\Okf\Okf;

$sourceBundle = __DIR__ . '/../tests/Fixtures/minimal-bundle';
$outputBundle = sys_get_temp_dir() . '/okf-php-example-' . bin2hex(random_bytes(4));

$okf = new Okf();

// 1. Read the bundle and list its concepts.
$bundle = $okf->read($sourceBundle);

echo "Concepts in \"{$sourceBundle}\":\n";
foreach ($bundle->getConcepts() as $concept) {
    echo \sprintf(" - %s (%s)\n", $concept->getId(), $concept->getFrontmatter()->getType() ?? 'untyped');
}

// 2. Read a single concept's content.
$orders = $bundle->getConcept('tables/orders');
echo "\n\"tables/orders\" tags: " . implode(', ', $orders->getFrontmatter()->getTags()) . "\n";

// 3. Modify its frontmatter (concepts are immutable, so build a new one).
$updatedFrontmatter = new Frontmatter(
    type: $orders->getFrontmatter()->getType(),
    title: $orders->getFrontmatter()->getTitle(),
    description: $orders->getFrontmatter()->getDescription(),
    resource: $orders->getFrontmatter()->getResource(),
    tags: [...$orders->getFrontmatter()->getTags(), 'reviewed'],
    timestamp: $orders->getFrontmatter()->getTimestamp(),
    extra: $orders->getFrontmatter()->getExtra(),
);
$updatedOrders = new ConceptDocument($orders->getId(), $orders->getPath(), $updatedFrontmatter, $orders->getBody());

// 4. Write the single modified concept back to a fresh output directory.
$okf->getWriter()->writeConcept($outputBundle, $updatedOrders);

echo "\nWrote updated concept to: {$outputBundle}/{$updatedOrders->getPath()}\n";
echo 'New tags: ' . implode(', ', $okf->read($outputBundle)->getConcept('tables/orders')->getFrontmatter()->getTags()) . "\n";
