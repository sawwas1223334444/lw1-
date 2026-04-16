<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findActiveUsersWithPaidOrders(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->createQueryBuilder('u')
            ->select('u.id, u.email')
            ->addSelect('COUNT(o.id) as totalOrders')
            ->addSelect('SUM(o.amount) as totalAmount')
            ->addSelect('AVG(o.amount) as avgAmount')
            ->join('u.orders', 'o')
            ->where('u.isActive = true')
            ->andWhere('o.status = :status')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'paid')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('u.id')
            ->having('SUM(o.amount) > 1000')
            ->orderBy('totalAmount', 'DESC')
            ->getQuery()
            ->getResult();
    }
}