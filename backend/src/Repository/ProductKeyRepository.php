<?php

namespace App\Repository;

use App\Entity\Offer;
use App\Entity\ProductKey;
use App\Enum\KeyStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ProductKey> */
class ProductKeyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductKey::class);
    }

    /**
     * Takes the oldest available keys of an offer and locks them (SELECT ... FOR UPDATE),
     * so two buyers can never get the same key.
     *
     * @return list<ProductKey>
     */
    public function lockAvailableKeys(Offer $offer, int $quantity): array
    {
        return $this->createQueryBuilder('k')
            ->where('k.offer = :offer')
            ->andWhere('k.status = :status')
            ->setParameter('offer', $offer)
            ->setParameter('status', KeyStatus::Available)
            ->orderBy('k.id', 'ASC')
            ->setMaxResults($quantity)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getResult();
    }
}
