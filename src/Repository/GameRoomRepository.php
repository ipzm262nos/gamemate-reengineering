<?php

namespace App\Repository;

use App\Dto\LobbyRoom;
use App\Entity\Game;
use App\Entity\GameRoom;
use App\Entity\Message;
use App\Entity\User;
use App\Enum\RoomStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<GameRoom> */
class GameRoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameRoom::class);
    }

    /**
     * Відкриті кімнати, нові спочатку. Завжди два запити, скільки б кімнат не було.
     *
     * @return LobbyRoom[]
     */
    public function findForLobby(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.id, r.maxPlayers, SIZE(r.participants) AS players, g.id AS gameId, g.title')
            ->innerJoin('r.game', 'g')
            ->where('r.status = :status')
            ->setParameter('status', RoomStatus::Open)
            ->orderBy('r.id', 'DESC')
            ->getQuery()
            ->getArrayResult();
        if ($rows === []) {
            return [];
        }

        $genreRows = $this->getEntityManager()->createQueryBuilder()
            ->select('g.id AS gameId, genre.title')
            ->from(Game::class, 'g')
            ->innerJoin('g.genres', 'genre')
            ->where('g.id IN (:games)')
            ->setParameter('games', array_unique(array_column($rows, 'gameId')))
            ->orderBy('genre.id')
            ->getQuery()
            ->getArrayResult();
        $genres = [];
        foreach ($genreRows as $row) {
            $genres[$row['gameId']][] = $row['title'];
        }

        return array_map(static fn (array $row): LobbyRoom => new LobbyRoom(
            $row['id'],
            (int) $row['players'],
            $row['maxPlayers'],
            $row['title'],
            implode(', ', $genres[$row['gameId']] ?? []) ?: Game::NO_GENRE,
        ), $rows);
    }

    /**
     * Відкриті кімнати, де останнє повідомлення старше за вказаний час.
     *
     * @return GameRoom[]
     */
    public function findInactive(\DateTimeImmutable $since): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.chat', 'c')
            ->addSelect('c')
            ->innerJoin('c.messages', 'm')
            ->where('r.status = :status')
            ->groupBy('r.id, c.id')
            ->having('MAX(m.createdAt) < :since')
            ->setParameter('status', RoomStatus::Open)
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();
    }

    /**
     * Чи були обидва гравці в одній кімнаті. Хто вже вийшов, лишається автором
     * системних повідомлень про вхід і вихід, тож його участь теж видно.
     */
    public function havePlayedTogether(User $a, User $b): bool
    {
        $wasIn = static fn (string $p): string => "(r.owner = :$p OR :$p MEMBER OF r.participants"
            .' OR EXISTS (SELECT m_'.$p.'.id FROM '.Message::class." m_$p WHERE m_$p.chat = c AND m_$p.author = :$p))";

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->leftJoin('r.chat', 'c')
            ->where($wasIn('a'))
            ->andWhere($wasIn('b'))
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
