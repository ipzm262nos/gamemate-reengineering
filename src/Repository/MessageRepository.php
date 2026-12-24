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
     * Повідомлення кімнати з авторами та їхніми профілями одним запитом.
     *
     * @return Message[]
     */
    public function findByRoom(GameRoom $room): array
    {
        return $this->createQueryBuilder('m')
            ->innerJoin('m.author', 'a')
            ->leftJoin('a.profile', 'p')
            ->addSelect('a', 'p')
            ->where('m.chat = :chat')
            ->setParameter('chat', $room->getChat())
            ->orderBy('m.createdAt')
            ->addOrderBy('m.id')
            ->getQuery()
            ->getResult();
    }
}
