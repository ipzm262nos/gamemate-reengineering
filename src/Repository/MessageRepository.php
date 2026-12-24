<?php

namespace App\Repository;

use App\Entity\GameRoom;
use App\Entity\Message;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Message> */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * Повідомлення кімнати, новіші за вказане, з авторами та їхніми профілями одним запитом.
     *
     * @return Message[]
     */
    public function findByRoom(GameRoom $room, int $afterId = 0): array
    {
        return $this->createQueryBuilder('m')
            ->innerJoin('m.author', 'a')
            ->leftJoin('a.profile', 'p')
            ->addSelect('a', 'p')
            ->where('m.chat = :chat')
            ->andWhere('m.id > :after')
            ->setParameter('chat', $room->getChat())
            ->setParameter('after', $afterId)
            ->orderBy('m.id')
            ->getQuery()
            ->getResult();
    }
}
