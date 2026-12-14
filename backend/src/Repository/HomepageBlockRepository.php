<?php

namespace App\Repository;

use App\Entity\HomepageBlock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<HomepageBlock> */
class HomepageBlockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HomepageBlock::class);
    }

    /** @return list<HomepageBlock> */
    public function findEnabledInOrder(): array
    {
        return $this->findBy(['enabled' => true], ['position' => 'ASC']);
    }

    public function findEnabledByKey(string $key): ?HomepageBlock
    {
        return $this->findOneBy(['blockKey' => $key, 'enabled' => true]);
    }
}
