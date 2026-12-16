<?php

namespace App\Service\Admin;

use App\Entity\Genre;
use App\Entity\Platform;
use App\Entity\Product;
use App\Entity\Region;
use App\Enum\ProductType;
use App\Http\ApiException;
use App\Http\FieldValidator;
use App\Repository\ProductRepository;
use App\Service\Catalog\ProductTitle;
use App\Service\Media\MediaUrl;
use App\Service\Search\SearchIndex;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints as Assert;

/** Admin panel: add, edit, hide and show products. The search index is refreshed after each change. */
class ProductAdmin
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Connection $db,
        private readonly ProductRepository $products,
        private readonly FieldValidator $validator,
        private readonly SearchIndex $searchIndex,
    ) {
    }

    /** Product list with offer and stock numbers. $status: all, active or hidden. */
    public function list(string $query, string $status, int $page, int $perPage = 25): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ('' !== $query) {
            $where[] = '(p.title LIKE :q OR p.slug LIKE :q)';
            $params['q'] = '%'.addcslashes($query, '%_').'%';
        }
        if ('active' === $status) {
            $where[] = 'p.active = 1';
        } elseif ('hidden' === $status) {
            $where[] = 'p.active = 0';
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) $this->db->fetchOne("SELECT COUNT(*) FROM product p WHERE {$whereSql}", $params);
        $rows = $this->db->fetchAllAssociative(
            "SELECT p.id, p.slug, p.title, p.type, p.active, p.msrp_cents, p.cover_url, pl.name AS platform, r.name AS region,
                    (SELECT COUNT(*) FROM offer o WHERE o.product_id = p.id AND o.active = 1) AS offers,
                    (SELECT COALESCE(SUM(o.stock), 0) FROM offer o WHERE o.product_id = p.id AND o.active = 1) AS stock,
                    (SELECT MIN(o.price_cents) FROM offer o WHERE o.product_id = p.id AND o.active = 1 AND o.stock > 0) AS min_price
             FROM product p JOIN platform pl ON pl.id = p.platform_id JOIN region r ON r.id = p.region_id
             WHERE {$whereSql} ORDER BY p.id DESC LIMIT {$perPage} OFFSET ".(($page - 1) * $perPage),
            $params,
        );

        return [
            'items' => array_map(static fn (array $r) => [
                'id' => (int) $r['id'],
                'slug' => $r['slug'],
                'title' => $r['title'],
                'type' => $r['type'],
                'active' => (bool) $r['active'],
                'msrpCents' => (int) $r['msrp_cents'],
                'coverUrl' => MediaUrl::versioned($r['cover_url']),
                'platform' => $r['platform'],
                'region' => $r['region'],
                'offers' => (int) $r['offers'],
                'stock' => (int) $r['stock'],
                'minPriceCents' => null !== $r['min_price'] ? (int) $r['min_price'] : null,
            ], $rows),
            'total' => $total,
            'page' => $page,
            'pages' => (int) max(1, ceil($total / $perPage)),
        ];
    }

    public function get(int $id): Product
    {
        return $this->products->find($id) ?? throw ApiException::notFound('Product');
    }

    public function present(Product $p): array
    {
        return [
            'id' => $p->getId(),
            'slug' => $p->getSlug(),
            'title' => $p->getTitle(),
            'gameGroup' => $p->getGameGroup(),
            'type' => $p->getType()->value,
            'description' => $p->getDescription(),
            'platform' => $p->getPlatform()->getSlug(),
            'region' => $p->getRegion()->getSlug(),
            'genres' => array_values(array_map(static fn (Genre $g) => $g->getSlug(), $p->getGenres()->toArray())),
            'msrpCents' => $p->getMsrpCents(),
            'developer' => $p->getDeveloper(),
            'publisher' => $p->getPublisher(),
            'releaseDate' => $p->getReleaseDate()?->format('Y-m-d'),
            'popularity' => $p->getPopularity(),
            'searchAliases' => $p->getSearchAliases(),
            'coverUrl' => MediaUrl::versioned($p->getCoverUrl()),
            'active' => $p->isActive(),
        ];
    }

    public function create(array $data): Product
    {
        $f = $this->read($data);
        $slug = $this->uniqueSlug($f['title']);

        $product = new Product(
            $slug, $f['title'], $f['gameGroup'], $f['type'], $f['description'], $f['platform'], $f['region'],
            $f['msrpCents'], '/media/covers/'.$slug.'.svg', $f['developer'], $f['publisher'], $f['releaseDate'],
            $f['popularity'], $f['searchAliases'],
        );
        $product->replaceGenres($f['genres']);
        $this->em->persist($product);
        $this->em->flush();
        $this->searchIndex->invalidate();

        return $product;
    }

    public function update(Product $product, array $data): Product
    {
        $f = $this->read($data);
        $product->update(
            $f['title'], $f['gameGroup'], $f['type'], $f['description'], $f['platform'], $f['region'],
            $f['msrpCents'], $f['developer'], $f['publisher'], $f['releaseDate'], $f['popularity'], $f['searchAliases'],
        );
        $product->replaceGenres($f['genres']);
        $this->em->flush();
        $this->searchIndex->invalidate();

        return $product;
    }

    public function setActive(Product $product, bool $active): void
    {
        $product->setActive($active);
        $this->em->flush();
        $this->searchIndex->invalidate();
    }

    /** Reads and checks the product form. Throws one 422 error with a message per wrong field. */
    private function read(array $d): array
    {
        $title = trim((string) ($d['title'] ?? ''));
        $type = (string) ($d['type'] ?? '');
        $description = trim((string) ($d['description'] ?? ''));
        $msrp = $d['msrpCents'] ?? null;
        $release = trim((string) ($d['releaseDate'] ?? ''));
        $genreSlugs = array_values(array_filter(array_map('strval', (array) ($d['genres'] ?? []))));

        $this->validator->validate([
            'title' => [$title, [new Assert\NotBlank(message: 'Please enter a title.'), new Assert\Length(min: 3, max: 200)]],
            'type' => [$type, [new Assert\Choice(choices: array_map(static fn (ProductType $t) => $t->value, ProductType::cases()), message: 'Please pick a type.')]],
            'description' => [$description, [new Assert\Length(min: 10, max: 5000, minMessage: 'Please write at least a short description (10+ characters).')]],
            'msrpCents' => [$msrp, [new Assert\NotBlank(message: 'Please enter the retail price.'), new Assert\Type('integer', message: 'Price must be a whole number of cents.'), new Assert\Range(min: 1, max: 1_000_000)]],
            'releaseDate' => [$release, [new Assert\Date(message: 'Use the format YYYY-MM-DD.')]],
            'developer' => [(string) ($d['developer'] ?? ''), [new Assert\Length(max: 120)]],
            'publisher' => [(string) ($d['publisher'] ?? ''), [new Assert\Length(max: 120)]],
            'searchAliases' => [(string) ($d['searchAliases'] ?? ''), [new Assert\Length(max: 255)]],
            'popularity' => [(int) ($d['popularity'] ?? 0), [new Assert\Range(min: 0, max: 100000)]],
        ]);

        $platform = $this->em->getRepository(Platform::class)->findOneBy(['slug' => (string) ($d['platform'] ?? '')]);
        $region = $this->em->getRepository(Region::class)->findOneBy(['slug' => (string) ($d['region'] ?? '')]);
        $genres = [] !== $genreSlugs ? $this->em->getRepository(Genre::class)->findBy(['slug' => $genreSlugs]) : [];
        $errors = [];
        if (null === $platform) {
            $errors['platform'] = 'Please pick a platform.';
        }
        if (null === $region) {
            $errors['region'] = 'Please pick a region.';
        }
        if (\count($genres) !== \count(array_unique($genreSlugs))) {
            $errors['genres'] = 'Unknown genre.';
        }
        if ([] !== $errors) {
            throw ApiException::validation($errors);
        }

        $gameGroup = trim((string) ($d['gameGroup'] ?? ''));

        return [
            'title' => $title,
            'type' => ProductType::from($type),
            'description' => $description,
            'platform' => $platform,
            'region' => $region,
            'genres' => $genres,
            'msrpCents' => (int) $msrp,
            'developer' => trim((string) ($d['developer'] ?? '')) ?: null,
            'publisher' => trim((string) ($d['publisher'] ?? '')) ?: null,
            'releaseDate' => '' !== $release ? new \DateTimeImmutable($release) : null,
            'popularity' => (int) ($d['popularity'] ?? 0),
            'searchAliases' => trim((string) ($d['searchAliases'] ?? '')),
            // Editions of the same game share a group ("Other editions" on the product page).
            'gameGroup' => '' !== $gameGroup ? substr($gameGroup, 0, 120) : strtolower((string) (new AsciiSlugger())->slug(ProductTitle::baseName($title))),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = substr(strtolower((string) (new AsciiSlugger())->slug($title)), 0, 180) ?: 'product';
        $slug = $base;
        for ($i = 2; null !== $this->products->findOneBy(['slug' => $slug]); ++$i) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
