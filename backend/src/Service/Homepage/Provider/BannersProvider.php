<?php

namespace App\Service\Homepage\Provider;

use App\Entity\Banner;
use App\Entity\HomepageBlock;
use App\Service\Homepage\BlockProviderInterface;
use App\Service\Media\MediaUrl;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/** Hero banners. Data source: the "banner" table (with start/end dates for campaigns). */
#[AsTaggedItem('banners')]
final class BannersProvider implements BlockProviderInterface
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function display(): string
    {
        return 'hero';
    }

    public function provide(HomepageBlock $block): array
    {
        $now = new \DateTimeImmutable();
        /** @var list<Banner> $banners */
        $banners = $this->em->createQueryBuilder()
            ->select('b')
            ->from(Banner::class, 'b')
            ->where('b.active = true')
            ->andWhere('b.startsAt IS NULL OR b.startsAt <= :now')
            ->andWhere('b.endsAt IS NULL OR b.endsAt > :now')
            ->setParameter('now', $now)
            ->orderBy('b.position', 'ASC')
            ->getQuery()
            ->getResult();

        $out = ['main' => [], 'side' => []];
        foreach ($banners as $banner) {
            $out['side' === $banner->getPlacement() ? 'side' : 'main'][] = [
                'id' => $banner->getId(),
                'title' => $banner->getTitle(),
                'subtitle' => $banner->getSubtitle(),
                'ctaLabel' => $banner->getCtaLabel(),
                'ctaUrl' => $banner->getCtaUrl(),
                'imageUrl' => MediaUrl::versioned($banner->getImageUrl()),
            ];
        }

        return $out;
    }
}
