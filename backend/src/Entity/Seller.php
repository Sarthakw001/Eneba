<?php

namespace App\Entity;

use App\Repository\SellerRepository;
use Doctrine\ORM\Mapping as ORM;

/** A merchant who sells keys on the marketplace. */
#[ORM\Entity(repositoryClass: SellerRepository::class)]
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

    /** The account that manages this seller in the seller dashboard (demo sellers have none). */
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: true, unique: true, onDelete: 'SET NULL')]
    private ?User $user = null;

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

    /** A new shop opened from the seller dashboard: no rating yet, not verified. */
    public static function open(User $owner, string $slug, string $name, string $avatarColor): self
    {
        $seller = new self($slug, $name, 0, 0, false, $avatarColor, new \DateTimeImmutable());
        $seller->user = $owner;

        return $seller;
    }

    public function setUser(?User $user): void { $this->user = $user; }
    public function getUser(): ?User { return $this->user; }
    public function setVerified(bool $verified): void { $this->verified = $verified; }

    public function getId(): ?int { return $this->id; }
    public function getSlug(): string { return $this->slug; }
    public function getName(): string { return $this->name; }
    public function getRating(): float { return (float) $this->rating; }
    public function getReviewsCount(): int { return $this->reviewsCount; }
    public function isVerified(): bool { return $this->verified; }
    public function getAvatarColor(): string { return $this->avatarColor; }
    public function getJoinedAt(): \DateTimeImmutable { return $this->joinedAt; }
}
