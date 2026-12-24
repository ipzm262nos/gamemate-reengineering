<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Game> */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /** Ігри разом із жанрами одним запитом. */
    public function createCatalogQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('g')
            ->leftJoin('g.genres', 'genre')
            ->addSelect('genre')
            ->orderBy('g.id');
    }

    /** @return Game[] */
    public function findForCatalog(?int $genreId = null): array
    {
        $query = $this->createCatalogQuery();
        if ($genreId !== null) {
            $query->innerJoin('g.genres', 'filter', 'WITH', 'filter.id = :genre')->setParameter('genre', $genreId);
        }

        return $query->getQuery()->getResult();
    }
}
