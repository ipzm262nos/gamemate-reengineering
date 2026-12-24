<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    public function findByGenreId(int $genreId): array
    {
        return $this->createQueryBuilder('g')
            ->innerJoin('g.genres', 'genre')
            ->where('genre.id = :id')
            ->setParameter('id', $genreId)
            ->getQuery()
            ->getResult();
    }
}
