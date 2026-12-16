<?php

namespace App\Command;

use App\DataFixtures\CatalogData;
use App\Entity\Banner;
use App\Entity\Genre;
use App\Entity\HomepageBlock;
use App\Entity\Offer;
use App\Entity\Platform;
use App\Entity\Product;
use App\Entity\Region;
use App\Entity\SearchLog;
use App\Entity\Seller;
use App\Entity\User;
use App\Enum\ProductType;
use App\Repository\UserRepository;
use App\Service\Checkout\OrderService;
use App\Service\Payment\CardDetails;
use App\Service\Search\SearchIndex;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

#[AsCommand(name: 'app:seed', description: 'Fill the database with demo data (removes existing data).')]
final class SeedCommand extends Command
{
    public const DEMO_EMAIL = 'demo@eneba.test';
    public const DEMO_PASSWORD = 'demo12345';
    public const SELLER_EMAIL = 'seller@eneba.test';
    public const SELLER_PASSWORD = 'seller12345';
    public const ADMIN_EMAIL = 'admin@eneba.test';
    public const ADMIN_PASSWORD = 'admin12345';

    private const TABLES = ['refund', 'product_key', 'order_item', 'purchase_order', 'offer', 'product_genre', 'product', 'seller', 'genre', 'region', 'platform',
        'banner', 'homepage_block', 'search_log', 'api_token', 'app_user'];

    private AsciiSlugger $slugger;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Connection $db,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly OrderService $orders,
        private readonly UserRepository $users,
        private readonly SearchIndex $searchIndex,
        /** On a public server set ADMIN_PASSWORD, so the admin login is not the one written in the README. */
        #[Autowire('%env(default::ADMIN_PASSWORD)%')]
        private readonly ?string $adminPasswordFromEnv = null,
    ) {
        parent::__construct();
        $this->slugger = new AsciiSlugger();
    }

    protected function configure(): void
    {
        $this->addOption('if-empty', null, InputOption::VALUE_NONE, 'Only seed when there are no products yet (safe to run on every deploy).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('if-empty') && (int) $this->db->fetchOne('SELECT COUNT(*) FROM product') > 0) {
            $io->success('Database already has data. Nothing to do.');

            return Command::SUCCESS;
        }

        mt_srand(2027); // same "random" data on every run

        $this->truncate();
        [$platforms, $regions, $genres] = $this->reference();
        $sellers = $this->sellers();
        $products = $this->products($platforms, $regions, $genres);
        $offers = $this->offers($products, $sellers);
        $keyCount = $this->keys($offers);
        $this->homepage($products);
        $this->searchLogs();
        $this->searchIndex->invalidate();
        $this->demoUser();
        $this->staffAccounts();

        $io->success(\sprintf('Seeded %d products, %d offers, %d keys.', \count($products), \count($offers), $keyCount));
        $io->table(['Role', 'Email', 'Password'], [
            ['Buyer', self::DEMO_EMAIL, self::DEMO_PASSWORD],
            ['Seller (PixelPeak)', self::SELLER_EMAIL, self::SELLER_PASSWORD],
            ['Admin', self::ADMIN_EMAIL, $this->adminPasswordFromEnv ? '(the ADMIN_PASSWORD env variable)' : self::ADMIN_PASSWORD],
        ]);

        return Command::SUCCESS;
    }

    private function truncate(): void
    {
        $this->db->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLES as $table) {
            $this->db->executeStatement('TRUNCATE TABLE '.$table);
        }
        $this->db->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        $this->em->clear();
    }

    /** @return array{0: array<string, Platform>, 1: array<string, Region>, 2: array<string, Genre>} */
    private function reference(): array
    {
        $platforms = $regions = $genres = [];
        $i = 0;
        foreach (CatalogData::PLATFORMS as $slug => [$name, $hint]) {
            $this->em->persist($platforms[$slug] = new Platform($slug, $name, $hint, ++$i));
        }
        $i = 0;
        foreach (CatalogData::REGIONS as $slug => [$name, $description]) {
            $this->em->persist($regions[$slug] = new Region($slug, $name, $description, ++$i));
        }
        foreach (CatalogData::GENRES as $slug => $name) {
            $this->em->persist($genres[$slug] = new Genre($slug, $name));
        }
        $this->em->flush();

        return [$platforms, $regions, $genres];
    }

    /** @return list<Seller> */
    private function sellers(): array
    {
        $sellers = [];
        foreach (CatalogData::SELLERS as [$slug, $name, $rating, $reviews, $verified, $color, $joined]) {
            $this->em->persist($sellers[] = new Seller($slug, $name, $rating, $reviews, $verified, $color, new \DateTimeImmutable($joined)));
        }
        $this->em->flush();

        return $sellers;
    }

    /**
     * @param array<string, Platform> $platforms
     * @param array<string, Region>   $regions
     * @param array<string, Genre>    $genres
     *
     * @return array<string, Product> by slug
     */
    private function products(array $platforms, array $regions, array $genres): array
    {
        $products = [];
        $add = function (ProductType $type, string $group, string $title, string $platform, string $region, float $msrp, int $popularity, string $aliases, string $description, ?string $developer = null, ?string $publisher = null, ?string $date = null, array $genreSlugs = []) use (&$products, $platforms, $regions, $genres): void {
            $slug = strtolower((string) $this->slugger->slug($title));
            $product = new Product(
                $slug, $title, $group, $type, $description, $platforms[$platform], $regions[$region],
                (int) round($msrp * 100), '/media/covers/'.$slug.'.svg',
                $developer, $publisher, $date ? new \DateTimeImmutable($date) : null, $popularity, $aliases,
            );
            foreach ($genreSlugs as $g) {
                $product->addGenre($genres[$g]);
            }
            $this->em->persist($product);
            $products[$slug] = $product;
        };

        foreach ([[ProductType::Game, CatalogData::games()], [ProductType::Dlc, CatalogData::dlcs()]] as [$type, $list]) {
            foreach ($list as [$group, $name, $dev, $pub, $date, $msrp, $pop, $genreSlugs, $aliases, $description, $editions]) {
                if (ProductType::Dlc === $type) {
                    $group = strtolower((string) $this->slugger->slug($name));
                }
                foreach ($editions as $n => $edition) {
                    [$platform, $region] = $edition;
                    [, , $store, $defaultDevice] = CatalogData::PLATFORMS[$platform];
                    $device = $edition[2] ?? $defaultDevice;
                    $title = \sprintf('%s (%s) %s Key %s', $name, $device, $store, strtoupper(CatalogData::REGIONS[$region][0]));
                    // The first edition is the most popular one, others a bit less.
                    $popularity = (int) round($pop * [1.0, 0.72, 0.6, 0.5][min($n, 3)]);
                    $add($type, $group, $title, $platform, $region, $msrp, $popularity, $aliases, $description, $dev, $pub, $date, $genreSlugs);
                }
            }
        }

        foreach (CatalogData::digital() as [$type, $group, $name, $platform, $region, $msrp, $pop, $aliases, $description]) {
            $type = ProductType::from($type);
            $store = CatalogData::PLATFORMS[$platform][2];
            $title = match (true) {
                ProductType::Software === $type => \sprintf('%s (PC) Key %s', $name, strtoupper(CatalogData::REGIONS[$region][0])),
                'official' === $platform => \sprintf('%s Key %s', $name, strtoupper(CatalogData::REGIONS[$region][0])),
                default => \sprintf('%s %s Key %s', $name, $store, strtoupper(CatalogData::REGIONS[$region][0])),
            };
            $add($type, $group, $title, $platform, $region, $msrp, $pop, $aliases, $description, null, null, null, []);
        }

        $this->em->flush();

        return $products;
    }

    /**
     * @param array<string, Product> $products
     * @param list<Seller>           $sellers
     *
     * @return list<array{0: Offer, 1: int}> offer + number of keys to create
     */
    private function offers(array $products, array $sellers): array
    {
        $offers = [];
        foreach ($products as $slug => $product) {
            $type = $product->getType();
            $count = mt_rand(3, ProductType::Game === $type ? 7 : 5);
            $picked = $sellers;
            shuffle($picked);
            $msrp = $product->getMsrpCents();

            // Marketplace prices: games are cheaper than retail, gift cards cost a bit more than face value.
            // Each product gets a base price, and every seller is a little above or below it.
            $base = match ($type) {
                ProductType::GiftCard => mt_rand(101, 106) / 100,
                ProductType::GamePoints => mt_rand(84, 98) / 100,
                ProductType::Subscription => mt_rand(72, 90) / 100,
                ProductType::Software => mt_rand(5, 10) / 100,
                default => mt_rand(30, 80) / 100,
            };

            foreach (\array_slice($picked, 0, $count) as $seller) {
                $ratio = $base * mt_rand(95, 122) / 100;
                $price = max(99, (int) round($msrp * $ratio));
                $offer = new Offer($product, $seller, $price);
                $this->em->persist($offer);

                // Some offers are sold out. One product has no stock at all, to show that state.
                $stock = str_contains($slug, 'north-america') && str_contains($slug, 'mario-kart-world') ? 0
                    : (mt_rand(1, 100) <= 8 ? 0 : mt_rand(2, 25));
                $offers[] = [$offer, $stock];
            }
        }
        $this->em->flush();

        return $offers;
    }

    /** @param list<array{0: Offer, 1: int}> $offers */
    private function keys(array $offers): int
    {
        $rows = [];
        $total = 0;
        foreach ($offers as [$offer, $count]) {
            for ($i = 0; $i < $count; ++$i) {
                $rows[] = '('.$offer->getId().", '".self::keyCode()."', 'available')";
                ++$total;
                if (\count($rows) >= 500) {
                    $this->db->executeStatement('INSERT INTO product_key (offer_id, code, status) VALUES '.implode(',', $rows));
                    $rows = [];
                }
            }
        }
        if ([] !== $rows) {
            $this->db->executeStatement('INSERT INTO product_key (offer_id, code, status) VALUES '.implode(',', $rows));
        }

        // offer.stock = number of available keys
        $this->db->executeStatement("UPDATE offer o SET o.stock = (SELECT COUNT(*) FROM product_key k WHERE k.offer_id = o.id AND k.status = 'available')");
        $this->em->clear();

        return $total;
    }

    /** @param array<string, Product> $products */
    private function homepage(array $products): void
    {
        $find = static function (string $startsWith) use ($products): string {
            foreach ($products as $slug => $product) {
                if (str_starts_with($slug, $startsWith)) {
                    return '/product/'.$slug;
                }
            }

            return '/store';
        };

        $banners = [
            ['main', 'Winter Sale is live', 'Up to 80% off top games and gift cards. Grab them before they are gone.', 'Shop the sale', '/store?sort=discount', 'winter-sale'],
            ['main', 'Shadow of the Erdtree', 'The huge Elden Ring expansion. New lands, new weapons, very hard bosses.', 'Buy now', $find('elden-ring-shadow-of-the-erdtree'), 'erdtree'],
            ['main', 'Game Pass Ultimate', 'Hundreds of games on console, PC and cloud. One low price.', 'Get Game Pass', $find('xbox-game-pass-ultimate'), 'game-pass'],
            ['main', 'Clair Obscur: Expedition 33', 'One of the best RPGs of the year, now at a better price.', 'See offers', $find('clair-obscur-expedition-33-pc-steam'), 'expedition'],
            ['side', 'Gift cards', 'Steam, PSN, Xbox and more', 'Top up', '/store?type=gift_card,game_points', 'gift-cards'],
            ['side', 'New releases', 'The latest games in one place', 'Explore', '/store?type=game&sort=newest', 'new-games'],
            ['side', 'Under 10 EUR', 'Great games, tiny prices', 'Browse', '/store?type=game&priceMax=10&sort=popular', 'cheap'],
        ];
        foreach ($banners as $i => [$placement, $title, $subtitle, $cta, $url, $art]) {
            $this->em->persist(new Banner($placement, $title, $subtitle, $cta, $url, '/media/banners/'.$art.'.svg', $i + 1));
        }

        // The homepage layout: order, titles and settings of every block.
        $blocks = [
            ['hero', 'banners', null, [], null],
            ['categories', 'category_tiles', null, [], null],
            ['best-sellers', 'best_sellers', 'Best sellers', ['limit' => 10, 'days' => 30], '/store?sort=popular'],
            ['hot-deals', 'deals', 'Hot deals', ['limit' => 10, 'minDiscountPercent' => 50], '/store?sort=discount'],
            ['gift-cards', 'collection', 'Popular gift cards and top-ups', ['type' => ['gift_card', 'game_points'], 'limit' => 10], '/store?type=gift_card,game_points'],
            ['trending', 'trending_searches', 'Trending searches', ['limit' => 10, 'days' => 14], null],
            ['new-releases', 'new_releases', 'New releases', ['limit' => 10], '/store?type=game&sort=newest'],
            ['subscriptions', 'collection', 'Subscriptions', ['type' => ['subscription'], 'limit' => 10], '/store?type=subscription'],
            ['top-steam', 'collection', 'Top Steam games', ['platform' => ['steam'], 'type' => ['game'], 'limit' => 10], '/store?platform=steam&type=game'],
        ];
        foreach ($blocks as $i => [$key, $provider, $title, $settings, $viewAll]) {
            $this->em->persist(new HomepageBlock($key, $provider, $title, ($i + 1) * 10, $settings, $viewAll));
        }
        $this->em->flush();
    }

    private function searchLogs(): void
    {
        $queries = ['elden ring' => 14, 'gta 5' => 12, 'minecraft' => 11, 'steam gift card' => 9, 'cyberpunk' => 8, 'fc 25' => 7,
            'baldurs gate 3' => 6, 'game pass' => 6, 'hogwarts legacy' => 5, 'zelda' => 4, 'robux' => 4, 'expedition 33' => 3];
        foreach ($queries as $query => $times) {
            for ($i = 0; $i < $times; ++$i) {
                $this->em->persist(new SearchLog($query, mt_rand(1, 6), new \DateTimeImmutable('-'.mt_rand(1, 160).' hours')));
            }
        }
        $this->em->flush();
    }

    /** A ready-made account with two paid orders, so order history is not empty for reviewers. */
    private function demoUser(): void
    {
        $user = new User(self::DEMO_EMAIL, 'Demo Buyer');
        $user->setPassword($this->hasher->hashPassword($user, self::DEMO_PASSWORD));
        $this->em->persist($user);
        $this->em->flush();

        $card = CardDetails::fromArray(['cardNumber' => '4242424242424242', 'expMonth' => 12, 'expYear' => (int) date('Y') + 3, 'cvc' => '123', 'holder' => 'Demo Buyer']);
        $offerIds = $this->db->fetchFirstColumn(
            "SELECT o.id FROM offer o JOIN product p ON p.id = o.product_id
             WHERE o.stock > 3 AND p.slug IN ('elden-ring-pc-steam-key-global', 'steam-wallet-gift-card-20-eur-steam-key-europe', 'hades-pc-steam-key-global')
             ORDER BY o.price_cents"
        );
        if (\count($offerIds) >= 2) {
            $order = $this->orders->place($user, [(int) $offerIds[0] => 1]);
            $this->orders->pay($user, $order->getReference(), $card);
            $order = $this->orders->place($user, [(int) $offerIds[1] => 2]);
            $this->orders->pay($user, $order->getReference(), $card);
        }
    }

    /** A seller account that manages the demo shop "PixelPeak", and an admin account. */
    private function staffAccounts(): void
    {
        $seller = new User(self::SELLER_EMAIL, 'PixelPeak Team');
        $seller->setPassword($this->hasher->hashPassword($seller, self::SELLER_PASSWORD));
        $seller->addRole('ROLE_SELLER');
        $this->em->persist($seller);

        $admin = new User(self::ADMIN_EMAIL, 'Store Admin');
        $admin->setPassword($this->hasher->hashPassword($admin, $this->adminPasswordFromEnv ?: self::ADMIN_PASSWORD));
        $admin->addRole('ROLE_ADMIN');
        $this->em->persist($admin);

        $shop = $this->em->getRepository(Seller::class)->findOneBy(['slug' => 'pixelpeak']);
        $shop?->setUser($seller);
        $this->em->flush();
    }

    private static function keyCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $groups = [];
        for ($g = 0; $g < 3; ++$g) {
            $part = '';
            for ($i = 0; $i < 5; ++$i) {
                $part .= $chars[mt_rand(0, 31)];
            }
            $groups[] = $part;
        }

        return implode('-', $groups);
    }
}
