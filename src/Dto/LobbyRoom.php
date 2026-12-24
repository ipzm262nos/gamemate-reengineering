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
    ) {
        $this->isFull = $currentPlayers >= $maxPlayers;
    }
}
