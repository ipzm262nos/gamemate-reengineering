<?php

namespace App\Service;

use App\Entity\GameRoom;
use App\Entity\Message;
use App\Entity\User;
use App\Exception\DomainRuleException;
use Doctrine\ORM\EntityManagerInterface;

class ChatService
{
    public const MAX_LENGTH = 1000;

    public function __construct(private readonly EntityManagerInterface $em) {}

    public function post(GameRoom $room, User $author, string $text): Message
    {
        $text = trim($text);
        if ($text === '') {
            throw new DomainRuleException('Повідомлення не може бути порожнім');
        }
        if (mb_strlen($text) > self::MAX_LENGTH) {
            throw new DomainRuleException(sprintf('Повідомлення не може бути довшим за %d символів', self::MAX_LENGTH));
        }

        $message = (new Message())->setChat($room->getChat())->setAuthor($author)->setText($text);
        $this->em->persist($message);
        $this->em->flush();

        return $message;
    }
}
