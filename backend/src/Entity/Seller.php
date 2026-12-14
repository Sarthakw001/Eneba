<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** A merchant who sells keys on the marketplace. */
#[ORM\Entity]
class Seller
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    private string $slug;

    #[ORM\Column(length: 80)]
    private string $name;

    /** Rating from 0.00 to 10.00, like on Eneba. */
    #[ORM\Column(type: 'decimal', precision: 4, scale: 2)]
    private string $rating;

    #[ORM\Column]
    private int $reviewsCount;

    #[ORM\Column]
    private bool $verified;

    /** Color used for the seller's avatar circle. */
    #[ORM\Column(length: 7)]
    private string $avatarColor;

    #[ORM\Column]
    private \DateTimeImmutable $joinedAt;

    public function __construct(string $slug, string $name, float $rating, int $reviewsCount, bool $verified, string $avatarColor, \DateTimeImmutable $joinedAt)
    {
        $this->slug = $slug;
        $this->name = $name;
        $this->rating = number_format($rating, 2, '.', '');
        $this->reviewsCount = $reviewsCount;
        $this->verified = $verified;
        $this->avatarColor = $avatarColor;
        $this->joinedAt = $joinedAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getSlug(): string { return $this->slug; }
    public function getName(): string { return $this->name; }
    public function getRating(): float { return (float) $this->rating; }
    public function getReviewsCount(): int { return $this->reviewsCount; }
    public function isVerified(): bool { return $this->verified; }
    public function getAvatarColor(): string { return $this->avatarColor; }
    public function getJoinedAt(): \DateTimeImmutable { return $this->joinedAt; }
}
