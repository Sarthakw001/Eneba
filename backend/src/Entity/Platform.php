<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Where the key is activated: Steam, Xbox, PlayStation, ... */
#[ORM\Entity]
class Platform
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60, unique: true)]
    private string $slug;

    #[ORM\Column(length: 80)]
    private string $name;

    /** Short text shown on the product page: where to redeem the key. */
    #[ORM\Column(length: 255)]
    private string $activationHint;

    #[ORM\Column]
    private int $sortOrder;

    public function __construct(string $slug, string $name, string $activationHint, int $sortOrder)
    {
        $this->slug = $slug;
        $this->name = $name;
        $this->activationHint = $activationHint;
        $this->sortOrder = $sortOrder;
    }

    public function getId(): ?int { return $this->id; }
    public function getSlug(): string { return $this->slug; }
    public function getName(): string { return $this->name; }
    public function getActivationHint(): string { return $this->activationHint; }
    public function getSortOrder(): int { return $this->sortOrder; }
}
