<?php

namespace App\Repository;

use App\Entity\Comment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }
    
    /* Найти комментарии с лайками больше 100*/
    public function findCommentsWithMoreThan100Likes(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.likes > 100')
            ->orderBy('c.likes', 'DESC')
            ->getQuery()
            ->getResult();
    }
    
    /*Найти одобренные комментарии с лайками больше 100*/
    public function findApprovedCommentsWithMoreThan100Likes(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.isApproved = :approved')
            ->andWhere('c.likes > 100')
            ->setParameter('approved', true)
            ->orderBy('c.likes', 'DESC')
            ->getQuery()
            ->getResult();
    }
 
    public function countCommentsWithMoreThan100Likes(): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.likes > 100')
            ->getQuery()
            ->getSingleScalarResult();
    }
}