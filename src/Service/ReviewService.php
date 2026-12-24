<?php

namespace App\Service;

use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReviewStatus;
use App\Exception\DomainRuleException;
use App\Repository\ReviewRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

class ReviewService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReviewRepository $reviews,
        private readonly ReviewPolicy $policy,
        private readonly RatingService $ratings,
    ) {}

    public function submit(User $author, User $target, int $score, string $text): Review
    {
        if ($reason = $this->policy->refusalReason($author, $target)) {
            throw new DomainRuleException($reason);
        }

        // Після відмови модератора той самий запис відгуку використовується повторно
        $review = $this->reviews->findOneBy(['author' => $author, 'target' => $target]) ?? new Review();
        $review->setAuthor($author)
            ->setTarget($target)
            ->setScore($score)
            ->setText($text)
            ->setStatus(ReviewStatus::Pending)
            ->setModeratedBy(null)
            ->setModeratedAt(null);

        try {
            $this->em->persist($review);
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            // Два однакові запити одночасно: другий зупиняє обмеження в базі
            throw new DomainRuleException('Ви вже залишили відгук про цього гравця.');
        }

        return $review;
    }

    public function approve(Review $review, User $moderator): void
    {
        $this->decide($review, $moderator, ReviewStatus::Approved);
        $this->ratings->recalcUserRating($review->getTarget());
    }

    public function reject(Review $review, User $moderator): void
    {
        $this->decide($review, $moderator, ReviewStatus::Rejected);
    }

    private function decide(Review $review, User $moderator, ReviewStatus $status): void
    {
        if ($review->getStatus() !== ReviewStatus::Pending) {
            throw new DomainRuleException('Рішення щодо цього відгуку вже ухвалено.');
        }

        $review->setStatus($status)
            ->setModeratedBy($moderator)
            ->setModeratedAt(new \DateTimeImmutable());
        $this->em->flush();
    }
}
