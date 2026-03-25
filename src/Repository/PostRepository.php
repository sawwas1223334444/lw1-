<?php

namespace App\Repository;

use App\Entity\Post;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }
    
    /**
     * Найти посты, у которых есть комментарии с лайками больше 100
     */
    public function findPostsWithCommentsMoreThan100Likes(): array
    {
        $entityManager = $this->getEntityManager();
        
        $query = $entityManager->createQuery(
            'SELECT p FROM App\Entity\Post p
             JOIN p.comments c
             WHERE c.likes > 100
             GROUP BY p.id'
        );
        
        return $query->getResult();
    }
    
    /**
     * Найти посты, у которых есть одобренные комментарии с лайками больше 100
     */
    public function findPostsWithApprovedCommentsMoreThan100Likes(): array
    {
        $entityManager = $this->getEntityManager();
        
        $query = $entityManager->createQuery(
            'SELECT p FROM App\Entity\Post p
             JOIN p.comments c
             WHERE c.isApproved = true AND c.likes > 100
             GROUP BY p.id'
        );
        
        return $query->getResult();
    }
}