<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    //    /**
    //     * @return User[] Returns an array of User objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?User
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
 * 1. Список людей и количество их заказов
 */
public function findUsersWithOrderCount(): array
{
    return $this->createQueryBuilder('u')
        ->select('u.name', 'u.email', 'COUNT(o.id) as orderCount')
        ->leftJoin('u.orders', 'o')
        ->groupBy('u.id')
        ->getQuery()
        ->getResult();
}

/**
 * 2. Топ-N клиентов по потраченным деньгам
 */
public function findTopCustomersBySpentMoney(int $limit = 3): array
{
    return $this->createQueryBuilder('u')
        ->select('u.name', 'u.email', 'SUM(oi.quantity * b.price) as totalSpent')
        ->join('u.orders', 'o')
        ->join('o.orderItems', 'oi')
        ->join('oi.book', 'b')
        ->groupBy('u.id')
        ->orderBy('totalSpent', 'DESC')
        ->setMaxResults($limit)
        ->getQuery()
        ->getResult();
}
}
