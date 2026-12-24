<?php

namespace App\Tests\Functional;

use App\Entity\Review;
use App\Entity\User;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

class ReviewTest extends AppTestCase
{
    public function testNewReviewWaitsForModerationAndDoesNotAffectRating(): void
    {
        $target = $this->user('target');

        $this->client->loginUser($this->user('author'));
        $this->send($target, 1, 'Токсичний');

        self::assertResponseRedirects('/profile/'.$target->getId());
        self::assertSame('pending', $this->scalar('SELECT status FROM review'));
        self::assertSame(5.0, $this->rating($target));
    }

    #[DataProvider('invalidReviews')]
    public function testInvalidReviewIsRejected(int $score, string $text): void
    {
        $target = $this->user('target');

        $this->client->loginUser($this->user('author'));
        $this->send($target, $score, $text);

        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM review'));
    }

    public static function invalidReviews(): iterable
    {
        yield 'score below 1' => [0, 'Текст'];
        yield 'score above 5' => [6, 'Текст'];
        yield 'blank text' => [5, '   '];
    }

    public function testPlayerCannotReviewHimself(): void
    {
        $user = $this->user('player');

        $this->client->loginUser($user);
        $this->send($user, 5, 'Я найкращий');

        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM review'));
    }

    public function testApprovalSetsAverageOfApprovedReviews(): void
    {
        $author = $this->user('author');
        $target = $this->user('target');
        $moderator = $this->moderator();
        $this->review($author, $target, 5, Review::STATUS_APPROVED);
        $this->review($author, $target, 4, Review::STATUS_APPROVED);
        $this->review($author, $target, 1, Review::STATUS_REJECTED);
        $pending = $this->review($author, $target, 2);

        $this->client->loginUser($moderator);
        $this->moderate($pending, 'approve');

        self::assertResponseRedirects('/moderation/reviews');
        self::assertSame(3.67, $this->rating($target));
        $row = $this->em()->getConnection()->fetchAssociative('SELECT * FROM review WHERE id = ?', [$pending->getId()]);
        self::assertSame('approved', $row['status']);
        self::assertSame($moderator->getId(), (int) $row['moderated_by_id']);
        self::assertNotNull($row['moderated_at']);
    }

    public function testRejectionKeepsRating(): void
    {
        $target = $this->user('target');
        $review = $this->review($this->user('author'), $target, 1);

        $this->client->loginUser($this->moderator());
        $this->moderate($review, 'reject');

        self::assertSame('rejected', $this->scalar('SELECT status FROM review'));
        self::assertSame(5.0, $this->rating($target));
    }

    /** Має бути: після відхилення раніше схваленого відгуку рейтинг перераховується. */
    #[Group('legacy-defect')]
    public function testDefectRejectingApprovedReviewLeavesOldRating(): void
    {
        $target = $this->user('target');
        $review = $this->review($this->user('author'), $target, 1);

        $this->client->loginUser($this->moderator());
        $this->moderate($review, 'approve');
        $this->moderate($review, 'reject');

        self::assertSame('rejected', $this->scalar('SELECT status FROM review'));
        self::assertSame(1.0, $this->rating($target));
    }

    public function testPlayerCannotModerate(): void
    {
        $review = $this->review($this->user('author'), $this->user('target'), 1);

        $this->client->loginUser($this->user('player'));
        $this->moderate($review, 'approve');

        self::assertResponseStatusCodeSame(403);
        self::assertSame('pending', $this->scalar('SELECT status FROM review'));
    }

    public function testPendingReviewIsHiddenFromOtherPlayers(): void
    {
        $target = $this->user('target');
        $this->review($this->user('author'), $target, 1);
        $url = '/profile/'.$target->getId();

        $this->client->loginUser($this->user('stranger'))->request('GET', $url);
        self::assertStringContainsString('Тут поки що порожньо', $this->client->getResponse()->getContent());

        $this->client->loginUser($target)->request('GET', $url);
        self::assertStringNotContainsString('Тут поки що порожньо', $this->client->getResponse()->getContent());
    }

    /** Має бути: один відгук від автора на гравця, і лише після спільної гри. */
    #[Group('legacy-defect')]
    public function testDefectSameAuthorCanReviewRepeatedly(): void
    {
        $target = $this->user('target');
        $this->client->loginUser($this->user('author'));

        for ($i = 0; $i < 3; ++$i) {
            $this->send($target, 1, 'Спам');
        }

        self::assertSame(3, (int) $this->scalar('SELECT COUNT(*) FROM review'));
    }

    /** Має бути: запит без CSRF-токена відхиляється. */
    #[Group('legacy-defect')]
    public function testDefectModerationWorksWithoutCsrfToken(): void
    {
        $review = $this->review($this->user('author'), $this->user('target'), 1);

        $this->client->loginUser($this->moderator());
        $this->moderate($review, 'approve');

        self::assertSame('approved', $this->scalar('SELECT status FROM review'));
    }

    private function send(User $target, int $score, string $text): void
    {
        $this->client->request('POST', '/user/'.$target->getId().'/review', compact('score', 'text'));
    }

    private function moderate(Review $review, string $action): void
    {
        $this->client->request('POST', '/moderation/reviews/'.$review->getId().'/'.$action);
    }

    private function rating(User $user): float
    {
        return (float) $this->scalar('SELECT rating FROM users WHERE id = ?', [$user->getId()]);
    }
}
