<?php

namespace App\Security\Voter;

use App\Entity\Review;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Модератор не вирішує долю власних відгуків і відгуків про себе.
 * Наявність ролі модератора перевіряє контролер.
 *
 * @extends Voter<string, Review>
 */
class ReviewVoter extends Voter
{
    public const MODERATE = 'REVIEW_MODERATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::MODERATE && $subject instanceof Review;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->getAuthor() !== $user && $subject->getTarget() !== $user;
    }
}
