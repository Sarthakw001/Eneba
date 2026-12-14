<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Product> */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findOneBySlugWithDetails(string $slug): ?Product
    {
        return $this->createQueryBuilder('p')
            ->addSelect('pl', 'r', 'g')
            ->join('p.platform', 'pl')
            ->join('p.region', 'r')
            ->leftJoin('p.genres', 'g')
            ->where('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
