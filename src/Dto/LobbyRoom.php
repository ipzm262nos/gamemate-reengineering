<?php

namespace App\Dto;

/** Рядок лобі: лише потрібні поля, без завантаження сутностей. */
final class LobbyRoom
{
    public readonly bool $isFull;

    public function __construct(
        public readonly int $id,
        public readonly int $currentPlayers,
        public readonly int $maxPlayers,
        public readonly string $gameTitle,
        public readonly string $gameGenre,
        public readonly string $ownerName,
        public readonly ?string $skillLevel,
        public readonly ?string $description,
        public readonly bool $isMember,
    ) {
        $this->isFull = $currentPlayers >= $maxPlayers;
    }
}
