<?php

namespace App\Service;

use App\Entity\Review;
use App\Entity\User;
use App\Entity;
use Doctrine\ORM\EntityManagerInterface;

class RatingService
{
    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    public function recalcUserRating(User $target): void
    {
        $result = $this->em->createQueryBuilder()
            ->select('AVG(r.score)')
            ->from(Review::class, 'r')
            ->where('r.target = :targetId')
            ->andWhere('r.status = :status')
            ->setParameter('targetId', $target->getId())
            ->setParameter('status', Review::STATUS_APPROVED)
            ->getQuery()
            ->getSingleScalarResult();

        $avg = ($result !== null) ? (float)$result : 5.0;

        $finalRating = (float)round($avg, 2);

        $target->setRating($finalRating);

        $this->em->persist($target);
        $this->em->flush();
    }
}
