<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Where the key can be activated: Global, Europe, North America, ... */
#[ORM\Entity]
class Region
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60, unique: true)]
    private string $slug;

    #[ORM\Column(length: 80)]
    private string $name;

    #[ORM\Column(length: 255)]
    private string $description;

    #[ORM\Column]
    private int $sortOrder;

    public function __construct(string $slug, string $name, string $description, int $sortOrder)
    {
        $this->slug = $slug;
        $this->name = $name;
        $this->description = $description;
        $this->sortOrder = $sortOrder;
    }

    public function getId(): ?int { return $this->id; }
    public function getSlug(): string { return $this->slug; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
}
