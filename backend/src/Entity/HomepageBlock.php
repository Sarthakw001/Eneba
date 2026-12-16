<?php

namespace App\Entity;

use App\Repository\HomepageBlockRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * One block of the homepage layout. The order, titles and settings live in the database,
 * so the homepage can change without a frontend deploy.
 * $provider says which backend service fills the block with content.
 */
#[ORM\Entity(repositoryClass: HomepageBlockRepository::class)]
class HomepageBlock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Stable public key, used in the block URL: /api/homepage/blocks/{key} */
    #[ORM\Column(length: 60, unique: true)]
    private string $blockKey;

    /** Name of the provider service, e.g. "best_sellers", "deals", "banners". */
    #[ORM\Column(length: 40)]
    private string $provider;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $title;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $viewAllUrl;

    #[ORM\Column]
    private int $position;

    #[ORM\Column]
    private bool $enabled = true;

    /** Provider settings, e.g. {"limit": 10, "type": "gift_card"}. */
    #[ORM\Column]
    private array $settings;

    public function __construct(string $blockKey, string $provider, ?string $title, int $position, array $settings = [], ?string $viewAllUrl = null)
    {
        $this->blockKey = $blockKey;
        $this->provider = $provider;
        $this->title = $title;
        $this->position = $position;
        $this->settings = $settings;
        $this->viewAllUrl = $viewAllUrl;
    }

    public function update(?string $title, ?string $viewAllUrl, int $position, bool $enabled, array $settings): void
    {
        $this->title = $title;
        $this->viewAllUrl = $viewAllUrl;
        $this->position = $position;
        $this->enabled = $enabled;
        $this->settings = $settings;
    }

    public function getId(): ?int { return $this->id; }
    public function getBlockKey(): string { return $this->blockKey; }
    public function getProvider(): string { return $this->provider; }
    public function getTitle(): ?string { return $this->title; }
    public function getViewAllUrl(): ?string { return $this->viewAllUrl; }
    public function getPosition(): int { return $this->position; }
    public function isEnabled(): bool { return $this->enabled; }
    public function getSettings(): array { return $this->settings; }
}
