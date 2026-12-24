<?php

namespace App\Service;

use App\Entity\Chat;
use App\Entity\Game;
use App\Entity\GameRoom;
use App\Entity\User;
use App\Enum\SkillLevel;
use App\Exception\DomainRuleException;
use App\Repository\GameRoomRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Життєвий цикл кімнати: створення, вступ, вихід, закриття. */
class RoomService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ChatService $chat,
        private readonly GameRoomRepository $rooms,
    ) {}

    public function create(User $owner, Game $game, int $maxPlayers, ?SkillLevel $skillLevel = null, ?string $description = null): GameRoom
    {
        $room = (new GameRoom())
            ->setRoomCode(strtoupper(bin2hex(random_bytes(3))))
            ->setMaxPlayers($maxPlayers)
            ->setSkillLevel($skillLevel)
            ->setDescription($description)
            ->setGame($game)
            ->setOwner($owner)
            ->addParticipant($owner)
            ->setChat(new Chat());
        $this->em->persist($room);
        // Перше повідомлення фіксує час створення: за ним видно, коли кімната стала неактивною
        $this->chat->post($room, $owner, $owner->getDisplayName().' створив кімнату 🎮');

        return $room;
    }

    public function join(GameRoom $room, User $user): void
    {
        $this->em->wrapInTransaction(function () use ($room, $user): void {
            // Блокування рядка: двоє гравців не займуть одночасно останнє місце
            $this->em->refresh($room, LockMode::PESSIMISTIC_WRITE);

            if (!$room->isOpen()) {
                throw new DomainRuleException('Цю кімнату вже закрито.');
            }
            if ($room->getParticipants()->contains($user)) {
                return;
            }
            if ($room->isFull()) {
                throw new DomainRuleException('Кімната заповнена!');
            }

            $room->addParticipant($user);
            $this->chat->post($room, $user, $user->getDisplayName().' приєднався 👋');
        });
    }

    /** Вихід власника закриває кімнату. */
    public function leave(GameRoom $room, User $user): void
    {
        if (!$room->getParticipants()->contains($user)) {
            return;
        }

        $room->removeParticipant($user);
        if ($room->getOwner() === $user) {
            $room->close();
        }
        $this->chat->post($room, $user, $user->getDisplayName().' залишив кімнату 🚪');
    }

    /** Закриває відкриті кімнати без нових повідомлень. Дані лишаються в базі. */
    public function closeInactive(\DateTimeImmutable $since): int
    {
        $rooms = $this->rooms->findInactive($since);
        foreach ($rooms as $room) {
            $room->close();
        }
        $this->em->flush();

        return count($rooms);
    }
}
