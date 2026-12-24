<?php

namespace App\Repository;

use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findActiveUsers(): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.isBlocked = false')
            ->getQuery()
            ->getResult();
    }

    /**
     * Гравці, на чий рейтинг впливають схвалені відгуки цього автора.
     *
     * @return User[]
     */
    public function findRatedBy(User $author): array
    {
        return $this->createQueryBuilder('u')
            ->distinct()
            ->innerJoin(Review::class, 'r', 'WITH', 'r.target = u')
            ->where('r.author = :author')
            ->andWhere('r.status = :status')
            ->setParameter('author', $author)
            ->setParameter('status', Review::STATUS_APPROVED)
            ->getQuery()
            ->getResult();
    }
}
