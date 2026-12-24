<?php

namespace App\Repository;

use App\Entity\Profile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Profile> */
class ProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profile::class);
    }

    /**
     * Незаблоковані гравці, у яких є спільні ігри з даним; найбільше спільних спочатку.
     *
     * @return list<Profile>
     */
    public function findCandidates(Profile $player, int $limit): array
    {
        $ids = $this->createQueryBuilder('p')
            ->select('p.id, COUNT(g.id) AS HIDDEN shared')
            ->innerJoin('p.user', 'u')
            ->innerJoin('p.favoriteGames', 'g')
            ->where('g IN (:games)')
            ->andWhere('p != :player')
            ->andWhere('u.blocked = false')
            ->groupBy('p.id')
            ->orderBy('shared', 'DESC')
            ->addOrderBy('p.id')
            ->setParameter('games', $player->getFavoriteGames()->toArray())
            ->setParameter('player', $player)
            ->setMaxResults($limit)
            ->getQuery()
            ->getSingleColumnResult();

        return $ids === [] ? [] : $this->createQueryBuilder('p')
            ->innerJoin('p.user', 'u')
            ->innerJoin('p.favoriteGames', 'g')
            ->addSelect('u', 'g')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }
}
