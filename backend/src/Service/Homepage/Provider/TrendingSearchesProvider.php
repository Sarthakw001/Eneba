<?php

namespace App\Service\Homepage\Provider;

use App\Entity\HomepageBlock;
use App\Service\Homepage\BlockProviderInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/** What people search for right now. Data source: the search_log table. */
#[AsTaggedItem('trending_searches')]
final class TrendingSearchesProvider implements BlockProviderInterface
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function display(): string
    {
        return 'search_chips';
    }

    public function provide(HomepageBlock $block): array
    {
        $s = $block->getSettings();
        $limit = (int) ($s['limit'] ?? 10);
        $days = (int) ($s['days'] ?? 14);

        $rows = $this->db->fetchAllAssociative(
            'SELECT query, COUNT(*) AS searches FROM search_log
             WHERE created_at >= :since AND results_count > 0
             GROUP BY query ORDER BY searches DESC, query LIMIT '.$limit,
            ['since' => (new \DateTimeImmutable("-{$days} days"))->format('Y-m-d H:i:s')],
        );

        return ['chips' => array_map(static fn (array $r) => [
            'label' => $r['query'],
            'url' => '/store?q='.rawurlencode($r['query']),
            'searches' => (int) $r['searches'],
        ], $rows)];
    }
}
