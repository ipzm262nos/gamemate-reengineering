<?php

namespace App\Dto;

use App\Entity\Game;
use App\Entity\Profile;

/** Рекомендований напарник. */
final class TeammateMatch
{
    /** @param list<Game> $commonGames */
    public function __construct(
        public readonly Profile $profile,
        public readonly int $score,
        public readonly array $commonGames,
        public readonly ?float $rating,
        public readonly ?int $openRoomId,
    ) {}
}
