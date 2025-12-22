<?php

namespace App\Repository;

use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }
    public function getAverageRatingForUser(User $user): float
    {
        $result = $this->createQueryBuilder('r')
            ->select('AVG(r.score)')
            ->where('r.target = :target')
            ->andWhere('r.status = :status')
            ->setParameter('target', $user)
            ->setParameter('status', Review::STATUS_APPROVED)
            ->getQuery()
            ->getSingleScalarResult();

        return $result !== null ? (float) $result : 5.0;
    }
}
