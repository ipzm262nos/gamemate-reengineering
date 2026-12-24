<?php

namespace App\Service;

use App\Dto\TeammateMatch;
use App\Entity\Profile;
use App\Entity\User;
use App\Repository\GameRoomRepository;
use App\Repository\ProfileRepository;
use App\Repository\ReviewRepository;

/** Підбір напарників за спільними іграми, рівнем і рейтингом. */
class TeammateService
{
    /** Скільки найближчих за іграми гравців порівнювати докладно. */
    private const CANDIDATES = 100;

    public function __construct(
        private readonly ProfileRepository $profiles,
        private readonly ReviewRepository $reviews,
        private readonly GameRoomRepository $rooms,
        private readonly CompatibilityCalculator $calculator,
    ) {}

    /** @return list<TeammateMatch> найкращі спочатку */
    public function recommend(User $user, int $limit): array
    {
        $player = $user->getProfile();
        if ($player === null || $player->getFavoriteGames()->isEmpty()) {
            return [];
        }

        $candidates = $this->profiles->findCandidates($player, self::CANDIDATES);
        $ids = array_map(static fn (Profile $p): int => (int) $p->getUser()->getId(), $candidates);
        $rated = array_flip($this->reviews->findRatedPlayerIds($ids));
        $openRooms = $this->rooms->findJoinableByOwners($ids, $user);

        $matches = array_map(function (Profile $candidate) use ($player, $rated, $openRooms): TeammateMatch {
            $id = (int) $candidate->getUser()->getId();
            $rating = isset($rated[$id]) ? $candidate->getUser()->getRating() : null;

            return new TeammateMatch(
                $candidate,
                $this->calculator->score($player, $candidate, $rating),
                $this->calculator->commonGames($player, $candidate),
                $rating,
                $openRooms[$id] ?? null,
            );
        }, $candidates);
        usort($matches, static fn (TeammateMatch $a, TeammateMatch $b): int => $b->score <=> $a->score
            ?: $a->profile->getId() <=> $b->profile->getId());

        return array_slice($matches, 0, $limit);
    }
}
