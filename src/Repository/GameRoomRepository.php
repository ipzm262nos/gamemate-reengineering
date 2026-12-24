<?php

namespace App\Repository;

use App\Dto\LobbyRoom;
use App\Entity\Game;
use App\Entity\GameRoom;
use App\Entity\Message;
use App\Entity\User;
use App\Enum\RoomStatus;
use App\Form\Data\LobbyFilterData;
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
     * @param bool|null $member true: лише кімнати гравця, false: лише чужі, null: усі
     *
     * @return LobbyRoom[]
     */
    public function findForLobby(User $viewer, ?LobbyFilterData $filter = null, ?bool $member = null, ?int $limit = null): array
    {
        $query = $this->createQueryBuilder('r')
            ->select('r.id, r.maxPlayers, r.skillLevel, r.description, SIZE(r.participants) AS players, g.id AS gameId, g.title')
            ->addSelect('COALESCE(ownerProfile.nickname, owner.username) AS ownerName')
            ->addSelect('CASE WHEN :viewer MEMBER OF r.participants THEN 1 ELSE 0 END AS isMember')
            ->innerJoin('r.game', 'g')
            ->innerJoin('r.owner', 'owner')
            ->leftJoin('owner.profile', 'ownerProfile')
            ->where('r.status = :status')
            ->setParameter('status', RoomStatus::Open)
            ->setParameter('viewer', $viewer)
            ->orderBy('r.id', 'DESC')
            ->setMaxResults($limit);
        if ($member !== null) {
            $query->andWhere($member ? ':viewer MEMBER OF r.participants' : ':viewer NOT MEMBER OF r.participants');
        }
        if ($filter?->game) {
            $query->andWhere('g = :game')->setParameter('game', $filter->game);
        }
        if ($filter?->genre) {
            $query->andWhere(':genre MEMBER OF g.genres')->setParameter('genre', $filter->genre);
        }
        if ($filter?->skill) {
            // Кімната без рівня відкрита для всіх, тож підходить під будь-який фільтр
            $query->andWhere('r.skillLevel = :skill OR r.skillLevel IS NULL')->setParameter('skill', $filter->skill);
        }
        if ($filter?->free) {
            $query->andWhere('SIZE(r.participants) < r.maxPlayers');
        }

        $rows = $query->getQuery()->getArrayResult();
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
            $row['ownerName'],
            $row['skillLevel']?->value,
            $row['description'],
            (bool) $row['isMember'],
        ), $rows);
    }

    /**
     * Найновіша кімната кожного власника, куди гравець ще може вступити.
     *
     * @param list<int> $ownerIds
     *
     * @return array<int, int> id власника => id кімнати
     */
    public function findJoinableByOwners(array $ownerIds, User $viewer): array
    {
        $rows = $ownerIds === [] ? [] : $this->createQueryBuilder('r')
            ->select('IDENTITY(r.owner) AS ownerId, MAX(r.id) AS roomId')
            ->where('r.owner IN (:owners)')
            ->andWhere('r.status = :status')
            ->andWhere('SIZE(r.participants) < r.maxPlayers')
            ->andWhere(':viewer NOT MEMBER OF r.participants')
            ->groupBy('r.owner')
            ->setParameter('owners', $ownerIds)
            ->setParameter('status', RoomStatus::Open)
            ->setParameter('viewer', $viewer)
            ->getQuery()
            ->getArrayResult();

        return array_map(intval(...), array_column($rows, 'roomId', 'ownerId'));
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
