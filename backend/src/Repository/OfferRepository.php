<?php

namespace App\Repository;

use App\Entity\Offer;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Offer> */
class OfferRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offer::class);
    }

    /**
     * All offers of a product, cheapest first. Out of stock offers go last.
     *
     * @return list<Offer>
     */
    public function findForProduct(Product $product): array
    {
        return $this->createQueryBuilder('o')
            ->addSelect('s')
            ->join('o.seller', 's')
            ->where('o.product = :product')
            ->andWhere('o.active = true')
            ->setParameter('product', $product)
            ->addOrderBy('CASE WHEN o.stock > 0 THEN 0 ELSE 1 END', 'ASC')
            ->addOrderBy('o.priceCents', 'ASC')
            ->addOrderBy('s.rating', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, Offer> offers indexed by id
     */
    public function findByIdsWithProduct(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $offers = $this->createQueryBuilder('o')
            ->addSelect('p', 's', 'pl', 'r')
            ->join('o.product', 'p')
            ->join('o.seller', 's')
            ->join('p.platform', 'pl')
            ->join('p.region', 'r')
            ->where('o.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $byId = [];
        foreach ($offers as $offer) {
            $byId[$offer->getId()] = $offer;
        }

        return $byId;
    }

    /** Loads the offer and locks its row until the transaction ends. */
    public function findForUpdate(int $id): ?Offer
    {
        return $this->getEntityManager()->find(Offer::class, $id, LockMode::PESSIMISTIC_WRITE);
    }
}
