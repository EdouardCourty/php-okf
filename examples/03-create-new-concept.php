<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ecourty\Okf\Model\ConceptDocument;
use Ecourty\Okf\Model\Frontmatter;
use Ecourty\Okf\Okf;

$outputDir = sys_get_temp_dir() . '/okf-php-example-new-concept-' . bin2hex(random_bytes(4));

$concept = new ConceptDocument(
    id: 'metrics/daily-active-users',
    path: 'metrics/daily-active-users.md',
    frontmatter: new Frontmatter(
        type: 'Metric',
        title: 'Daily Active Users',
        description: 'Count of distinct users who performed at least one action in a day.',
        tags: ['growth', 'engagement'],
        timestamp: (new DateTimeImmutable())->format(\DATE_ATOM),
    ),
    body: "# Definition\n\nCounted from the `events` table, deduplicated by `user_id` per UTC day.\n",
);

$okf = new Okf();
$okf->getWriter()->writeConcept($outputDir, $concept);

echo "Wrote new concept to: {$outputDir}/{$concept->getPath()}\n";
echo $okf->read($outputDir)->getConcept('metrics/daily-active-users')->getFrontmatter()->getTitle() . "\n";
