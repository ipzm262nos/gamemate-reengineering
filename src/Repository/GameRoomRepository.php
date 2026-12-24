<?php

namespace App\Repository;

use App\Entity\GameRoom;
use App\Entity\Message;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class GameRoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameRoom::class);
    }

    public function findOpenRooms(): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.status = :status')
            ->setParameter('status', GameRoom::STATUS_OPEN)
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
