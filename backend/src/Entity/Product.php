<?php

namespace App\Entity;

use App\Enum\ProductType;
use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * One sellable listing, like Eneba: "Elden Ring (PC) Steam Key GLOBAL".
 * The same game on another platform or region is a separate product.
 * Products of the same game share the same $gameGroup.
 */
#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Index(name: 'idx_product_type', columns: ['type'])]
#[ORM\Index(name: 'idx_product_game_group', columns: ['game_group'])]
#[ORM\Index(name: 'idx_product_release', columns: ['release_date'])]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 190, unique: true)]
    private string $slug;

    #[ORM\Column(length: 200)]
    private string $title;

    #[ORM\Column(length: 120)]
    private string $gameGroup;

    #[ORM\Column(length: 20, enumType: ProductType::class)]
    private ProductType $type;

    #[ORM\Column(type: 'text')]
    private string $description;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Platform $platform;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Region $region;

    /** @var Collection<int, Genre> */
    #[ORM\ManyToMany(targetEntity: Genre::class)]
    #[ORM\JoinTable(name: 'product_genre')]
    private Collection $genres;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $developer;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $publisher;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $releaseDate;

    /** Official retail price, used to show the discount. In cents. */
    #[ORM\Column]
    private int $msrpCents;

    /** Base popularity score (views, wishlist, ...). Real sales are added on top. */
    #[ORM\Column]
    private int $popularity;

    /** Extra words that should find this product, e.g. "gta 5, gtav". */
    #[ORM\Column(length: 255)]
    private string $searchAliases;

    #[ORM\Column(length: 255)]
    private string $coverUrl;

    /** @var Collection<int, Offer> */
    #[ORM\OneToMany(targetEntity: Offer::class, mappedBy: 'product')]
    private Collection $offers;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** Hidden products (active = false) are not shown in the store, search or homepage. */
    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    public function __construct(
        string $slug,
        string $title,
        string $gameGroup,
        ProductType $type,
        string $description,
        Platform $platform,
        Region $region,
        int $msrpCents,
        string $coverUrl,
        ?string $developer = null,
        ?string $publisher = null,
        ?\DateTimeImmutable $releaseDate = null,
        int $popularity = 0,
        string $searchAliases = '',
    ) {
        $this->slug = $slug;
        $this->title = $title;
        $this->gameGroup = $gameGroup;
        $this->type = $type;
        $this->description = $description;
        $this->platform = $platform;
        $this->region = $region;
        $this->msrpCents = $msrpCents;
        $this->coverUrl = $coverUrl;
        $this->developer = $developer;
        $this->publisher = $publisher;
        $this->releaseDate = $releaseDate;
        $this->popularity = $popularity;
        $this->searchAliases = $searchAliases;
        $this->genres = new ArrayCollection();
        $this->offers = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    /** Used by the admin panel. Slug and cover stay the same, so links keep working. */
    public function update(
        string $title,
        string $gameGroup,
        ProductType $type,
        string $description,
        Platform $platform,
        Region $region,
        int $msrpCents,
        ?string $developer,
        ?string $publisher,
        ?\DateTimeImmutable $releaseDate,
        int $popularity,
        string $searchAliases,
    ): void {
        $this->title = $title;
        $this->gameGroup = $gameGroup;
        $this->type = $type;
        $this->description = $description;
        $this->platform = $platform;
        $this->region = $region;
        $this->msrpCents = $msrpCents;
        $this->developer = $developer;
        $this->publisher = $publisher;
        $this->releaseDate = $releaseDate;
        $this->popularity = $popularity;
        $this->searchAliases = $searchAliases;
    }

    /** @param list<Genre> $genres */
    public function replaceGenres(array $genres): void
    {
        $this->genres->clear();
        foreach ($genres as $genre) {
            $this->genres->add($genre);
        }
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function addGenre(Genre $genre): void
    {
        if (!$this->genres->contains($genre)) {
            $this->genres->add($genre);
        }
    }

    public function getId(): ?int { return $this->id; }
    public function getSlug(): string { return $this->slug; }
    public function getTitle(): string { return $this->title; }
    public function getGameGroup(): string { return $this->gameGroup; }
    public function getType(): ProductType { return $this->type; }
    public function getDescription(): string { return $this->description; }
    public function getPlatform(): Platform { return $this->platform; }
    public function getRegion(): Region { return $this->region; }
    /** @return Collection<int, Genre> */
    public function getGenres(): Collection { return $this->genres; }
    public function getDeveloper(): ?string { return $this->developer; }
    public function getPublisher(): ?string { return $this->publisher; }
    public function getReleaseDate(): ?\DateTimeImmutable { return $this->releaseDate; }
    public function getMsrpCents(): int { return $this->msrpCents; }
    public function getPopularity(): int { return $this->popularity; }
    public function getSearchAliases(): string { return $this->searchAliases; }
    public function getCoverUrl(): string { return $this->coverUrl; }
    /** @return Collection<int, Offer> */
    public function getOffers(): Collection { return $this->offers; }
}
