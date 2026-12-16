<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Promo banner for the homepage hero block. Content comes from this table only. */
#[ORM\Entity]
#[ORM\Index(name: 'idx_banner_placement', columns: ['placement', 'active', 'position'])]
class Banner
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** "main" = big slider on the left, "side" = small tiles on the right. */
    #[ORM\Column(length: 20)]
    private string $placement;

    #[ORM\Column(length: 120)]
    private string $title;

    #[ORM\Column(length: 255)]
    private string $subtitle;

    #[ORM\Column(length: 40)]
    private string $ctaLabel;

    /** Link inside the app, for example "/product/elden-ring-pc-steam-key-global". */
    #[ORM\Column(length: 255)]
    private string $ctaUrl;

    #[ORM\Column(length: 255)]
    private string $imageUrl;

    #[ORM\Column]
    private int $position;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $startsAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $endsAt;

    public function __construct(string $placement, string $title, string $subtitle, string $ctaLabel, string $ctaUrl, string $imageUrl, int $position, ?\DateTimeImmutable $startsAt = null, ?\DateTimeImmutable $endsAt = null)
    {
        $this->placement = $placement;
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->ctaLabel = $ctaLabel;
        $this->ctaUrl = $ctaUrl;
        $this->imageUrl = $imageUrl;
        $this->position = $position;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
    }

    public function update(string $placement, string $title, string $subtitle, string $ctaLabel, string $ctaUrl, string $imageUrl, int $position, bool $active, ?\DateTimeImmutable $startsAt, ?\DateTimeImmutable $endsAt): void
    {
        $this->placement = $placement;
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->ctaLabel = $ctaLabel;
        $this->ctaUrl = $ctaUrl;
        $this->imageUrl = $imageUrl;
        $this->position = $position;
        $this->active = $active;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
    }

    public function isActive(): bool { return $this->active; }
    public function getStartsAt(): ?\DateTimeImmutable { return $this->startsAt; }
    public function getEndsAt(): ?\DateTimeImmutable { return $this->endsAt; }
    public function getId(): ?int { return $this->id; }
    public function getPlacement(): string { return $this->placement; }
    public function getTitle(): string { return $this->title; }
    public function getSubtitle(): string { return $this->subtitle; }
    public function getCtaLabel(): string { return $this->ctaLabel; }
    public function getCtaUrl(): string { return $this->ctaUrl; }
    public function getImageUrl(): string { return $this->imageUrl; }
    public function getPosition(): int { return $this->position; }
}
