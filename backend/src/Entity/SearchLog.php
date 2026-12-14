<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Every full search is saved. The "Trending searches" homepage block reads from here. */
#[ORM\Entity]
#[ORM\Index(name: 'idx_search_log_created', columns: ['created_at'])]
class SearchLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $query;

    #[ORM\Column]
    private int $resultsCount;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $query, int $resultsCount, ?\DateTimeImmutable $createdAt = null)
    {
        $this->query = mb_substr($query, 0, 100);
        $this->resultsCount = $resultsCount;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }
}
