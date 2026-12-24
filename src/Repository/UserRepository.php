<?php

namespace App\Repository;

use App\Entity\GameRoom;
use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReviewStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<User> */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /** @return User[] */
    public function findAllWithProfiles(): array
    {
        return $this->withProfile()->orderBy('u.id')->getQuery()->getResult();
    }

    /** @return User[] */
    public function findParticipants(GameRoom $room): array
    {
        return $this->withProfile()
            ->innerJoin(GameRoom::class, 'r', 'WITH', 'u MEMBER OF r.participants')
            ->where('r = :room')
            ->setParameter('room', $room)
            ->orderBy('u.id')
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
            ->setParameter('status', ReviewStatus::Approved)
            ->getQuery()
            ->getResult();
    }

    private function withProfile(): QueryBuilder
    {
        return $this->createQueryBuilder('u')->leftJoin('u.profile', 'p')->addSelect('p');
    }
}
