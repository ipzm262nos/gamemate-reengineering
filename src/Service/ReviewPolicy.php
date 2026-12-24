<?php

namespace App\Service;

use App\Entity\Review;
use App\Entity\User;
use App\Repository\GameRoomRepository;
use App\Repository\ReviewRepository;

/** Правила, за якими гравець може залишити відгук про іншого. */
class ReviewPolicy
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly GameRoomRepository $rooms,
    ) {}

    /** Причина відмови або null, якщо відгук дозволено. */
    public function refusalReason(User $author, User $target): ?string
    {
        if ($author === $target) {
            return 'Ви не можете оцінювати самого себе.';
        }

        // Відхилений відгук можна написати наново
        $existing = $this->reviews->findOneBy(['author' => $author, 'target' => $target]);
        if ($existing && $existing->getStatus() !== Review::STATUS_REJECTED) {
            return 'Ви вже залишили відгук про цього гравця.';
        }

        if (!$this->rooms->havePlayedTogether($author, $target)) {
            return 'Відгук можна залишити лише після спільної гри.';
        }

        return null;
    }
}
