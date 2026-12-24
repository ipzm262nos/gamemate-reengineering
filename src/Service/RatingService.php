<?php

namespace App\Service;

use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReviewStatus;
use Doctrine\ORM\EntityManagerInterface;

class RatingService
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    public function recalcUserRating(User $target): void
    {
        $result = $this->em->createQueryBuilder()
            ->select('AVG(r.score)')
            ->from(Review::class, 'r')
            ->where('r.target = :target')
            ->andWhere('r.status = :status')
            ->setParameter('target', $target)
            ->setParameter('status', ReviewStatus::Approved)
            ->getQuery()
            ->getSingleScalarResult();

        $target->setRating($result !== null ? round((float) $result, 2) : 5.0);
        $this->em->flush();
    }
}
