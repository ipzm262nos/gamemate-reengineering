<?php

namespace App\Repository;

use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReviewStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Review> */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /** @return Review[] */
    public function findPending(): array
    {
        return $this->withPlayers()
            ->where('r.status = :status')
            ->setParameter('status', ReviewStatus::Pending)
            ->orderBy('r.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return Review[] */
    public function findForProfile(User $target, bool $withPending): array
    {
        return $this->withPlayers()
            ->where('r.target = :target')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('target', $target)
            ->setParameter('statuses', $withPending ? [ReviewStatus::Approved, ReviewStatus::Pending] : [ReviewStatus::Approved])
            ->orderBy('r.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Хто з гравців має хоча б один схвалений відгук.
     *
     * @param list<int> $playerIds
     *
     * @return list<int>
     */
    public function findRatedPlayerIds(array $playerIds): array
    {
        return $playerIds === [] ? [] : array_map(intval(...), $this->createQueryBuilder('r')
            ->select('DISTINCT IDENTITY(r.target)')
            ->where('r.target IN (:players)')
            ->andWhere('r.status = :status')
            ->setParameter('players', $playerIds)
            ->setParameter('status', ReviewStatus::Approved)
            ->getQuery()
            ->getSingleColumnResult());
    }

    private function withPlayers(): QueryBuilder
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.author', 'author')->addSelect('author')
            ->leftJoin('author.profile', 'authorProfile')->addSelect('authorProfile')
            ->innerJoin('r.target', 'target')->addSelect('target')
            ->leftJoin('target.profile', 'targetProfile')->addSelect('targetProfile');
    }
}
