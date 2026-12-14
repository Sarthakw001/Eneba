<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\User;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Order> */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function findOneForUser(string $reference, User $user): ?Order
    {
        return $this->findOneBy(['reference' => $reference, 'user' => $user]);
    }

    /** @return list<Order> */
    public function findForUser(User $user, int $limit = 50): array
    {
        return $this->createQueryBuilder('o')
            ->addSelect('i')
            ->leftJoin('o.items', 'i')
            ->where('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', 'DESC')
            ->addOrderBy('o.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<int> ids of pending orders whose reservation time is over */
    public function findOverduePendingIds(\DateTimeImmutable $now, int $limit = 100): array
    {
        return $this->createQueryBuilder('o')
            ->select('o.id')
            ->where('o.status = :status')
            ->andWhere('o.expiresAt <= :now')
            ->setParameter('status', OrderStatus::Pending)
            ->setParameter('now', $now)
            ->setMaxResults($limit)
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function findForUpdate(int $id): ?Order
    {
        return $this->getEntityManager()->find(Order::class, $id, LockMode::PESSIMISTIC_WRITE);
    }

    public function referenceExists(string $reference): bool
    {
        return null !== $this->findOneBy(['reference' => $reference]);
    }
}
