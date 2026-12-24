<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Profile;
use App\Enum\SkillLevel;

/**
 * Сумісність двох гравців від 0 до 100:
 * спільні ігри до 60, близькість рівня до 25, рейтинг до 15.
 */
class CompatibilityCalculator
{
    private const GAMES_WEIGHT = 60;
    private const RATING_WEIGHT = 15;
    private const SKILL_POINTS = [0 => 25, 1 => 12, 2 => 0]; // різниця рівнів => бали

    /** @param float|null $rating рейтинг кандидата або null, якщо оцінок ще немає */
    public function score(Profile $player, Profile $candidate, ?float $rating): int
    {
        $total = $player->getFavoriteGames()->count() + $candidate->getFavoriteGames()->count();
        // Коефіцієнт Дайса: 1, якщо набори ігор однакові, 0, якщо спільних немає
        $games = $total === 0 ? 0.0 : 2 * count($this->commonGames($player, $candidate)) / $total;
        $distance = abs($this->position($player->getSkillLevel()) - $this->position($candidate->getSkillLevel()));
        // Новачок без оцінок отримує половину балів: ні переваги, ні покарання
        $ratingShare = $rating === null ? 0.5 : $rating / 5;

        return (int) round(self::GAMES_WEIGHT * $games + self::SKILL_POINTS[$distance] + self::RATING_WEIGHT * $ratingShare);
    }

    /** @return list<Game> */
    public function commonGames(Profile $player, Profile $candidate): array
    {
        return array_values($player->getFavoriteGames()->filter(
            static fn (Game $game): bool => $candidate->getFavoriteGames()->contains($game),
        )->toArray());
    }

    private function position(SkillLevel $level): int
    {
        return (int) array_search($level, SkillLevel::cases(), true);
    }
}
