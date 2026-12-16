<?php

namespace App\Repository;

use App\Entity\Seller;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Seller> */
class SellerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Seller::class);
    }

    public function findOneByUser(User $user): ?Seller
    {
        return $this->findOneBy(['user' => $user]);
    }
}
