<?php

namespace App\Security\Voter;

use App\Entity\GameRoom;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Читати чат і писати в нього можуть лише учасники кімнати.
 *
 * @extends Voter<string, GameRoom>
 */
class RoomVoter extends Voter
{
    public const CHAT = 'ROOM_CHAT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::CHAT && $subject instanceof GameRoom;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->getParticipants()->contains($user);
    }
}
