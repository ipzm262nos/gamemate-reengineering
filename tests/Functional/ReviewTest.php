<?php

namespace App\Tests\Functional;

use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReviewStatus;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ReviewTest extends AppTestCase
{
    public function testTeammateSendsReviewThatWaitsForModeration(): void
    {
        [$author, $target] = $this->teammates();
        $url = '/profile/'.$target->getId();
        $this->client->loginUser($author);

        $form = $this->client->request('GET', $url)->selectButton('Надіслати відгук')->form();
        $this->client->submit($form, ['score' => 1, 'text' => 'Токсичний']);

        self::assertResponseRedirects($url);
        self::assertSame('pending', $this->scalar('SELECT status FROM review'));
        self::assertSame(5.0, $this->rating($target));
    }

    #[DataProvider('invalidReviews')]
    public function testInvalidReviewIsRejected(int $score, string $text): void
    {
        [$author, $target] = $this->teammates();

        $this->client->loginUser($author);
        $this->send($target, $score, $text);

        self::assertSame(0, $this->reviews());
    }

    public static function invalidReviews(): iterable
    {
        yield 'score below 1' => [0, 'Текст'];
        yield 'score above 5' => [6, 'Текст'];
        yield 'blank text' => [5, '   '];
    }

    public function testPlayerCannotReviewHimself(): void
    {
        [$user] = $this->teammates();

        $this->client->loginUser($user);
        $this->send($user, 5, 'Я найкращий');

        self::assertSame(0, $this->reviews());
    }

    public function testStrangerCannotReviewAndSeesWhy(): void
    {
        $target = $this->user('target');
        $this->room($target);
        $this->client->loginUser($this->user('stranger'));

        $page = $this->client->request('GET', '/profile/'.$target->getId());
        self::assertCount(0, $page->selectButton('Надіслати відгук'));
        self::assertStringContainsString('лише після спільної гри', $page->text());

        $this->send($target, 1, 'Не грали, але поганий');
        self::assertSame(0, $this->reviews());
    }

    public function testPlayersWhoLeftRoomStillPlayedTogether(): void
    {
        $author = $this->user('author');
        $target = $this->user('target');
        $room = $this->room($this->user('owner'));
        foreach ([$author, $target] as $player) {
            $this->client->loginUser($player);
            $this->post('/rooms/'.$room->getId().'/join', [], 'room');
        }
        $this->post('/rooms/'.$room->getId().'/leave', [], 'room');

        $this->client->loginUser($author);
        $this->send($target, 4, 'Норм');

        self::assertSame(1, $this->reviews());
    }

    public function testSecondReviewOfSamePlayerIsRefused(): void
    {
        [$author, $target] = $this->teammates();
        $this->client->loginUser($author);

        $this->send($target, 1, 'Перший');
        $this->send($target, 5, 'Другий');

        self::assertSame(['Перший'], $this->em()->getConnection()->fetchFirstColumn('SELECT text FROM review'));
        self::assertStringContainsString('вже залишили відгук', $this->client->followRedirect()->text());
    }

    public function testRejectedReviewCanBeRewritten(): void
    {
        [$author, $target] = $this->teammates();
        $this->review($author, $target, 1, ReviewStatus::Rejected)->setModeratedBy($target);
        $this->em()->flush();

        $this->client->loginUser($author);
        $this->send($target, 4, 'Коректний текст');

        $row = $this->em()->getConnection()->fetchAllAssociative('SELECT text, score, status, moderated_by_id FROM review');
        self::assertSame([['text' => 'Коректний текст', 'score' => 4, 'status' => 'pending', 'moderated_by_id' => null]], $row);
    }

    public function testApprovalSetsAverageOfApprovedReviews(): void
    {
        $target = $this->user('target');
        $moderator = $this->moderator();
        $this->review($this->user('a'), $target, 5, ReviewStatus::Approved);
        $this->review($this->user('b'), $target, 4, ReviewStatus::Approved);
        $this->review($this->user('c'), $target, 1, ReviewStatus::Rejected);
        $pending = $this->review($this->user('d'), $target, 2);

        $this->client->loginUser($moderator);
        $action = '/moderation/reviews/'.$pending->getId().'/approve';
        $this->client->submit($this->client->request('GET', '/moderation/reviews')->filter("form[action='$action']")->form());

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

    public function testDecisionCannotBeChanged(): void
    {
        $target = $this->user('target');
        $review = $this->review($this->user('author'), $target, 1);

        $this->client->loginUser($this->moderator());
        $this->moderate($review, 'approve');
        $this->moderate($review, 'reject');

        self::assertSame('approved', $this->scalar('SELECT status FROM review'));
        self::assertSame(1.0, $this->rating($target));
    }

    public function testModeratorCannotDecideOnOwnReviews(): void
    {
        $moderator = $this->moderator();
        $player = $this->user('player');
        $this->client->loginUser($moderator);

        foreach ([$this->review($moderator, $player, 1), $this->review($player, $moderator, 5)] as $review) {
            $this->moderate($review, 'approve');
            self::assertResponseStatusCodeSame(403);
        }
        self::assertSame(['pending'], $this->em()->getConnection()->fetchFirstColumn('SELECT DISTINCT status FROM review'));

        $this->client->request('GET', '/moderation/reviews');
        self::assertSelectorNotExists('form[action$="/approve"]');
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

    /** @return array{User, User} автор і отримувач зі спільної кімнати */
    private function teammates(): array
    {
        $author = $this->user('author');
        $target = $this->user('target');
        $this->room($author, others: [$target]);

        return [$author, $target];
    }

    private function send(User $target, int $score, string $text): void
    {
        $this->post('/user/'.$target->getId().'/review', compact('score', 'text'), 'review');
    }

    private function moderate(Review $review, string $action): void
    {
        $this->post('/moderation/reviews/'.$review->getId().'/'.$action, [], 'moderation');
    }

    private function reviews(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM review');
    }

    private function rating(User $user): float
    {
        return (float) $this->scalar('SELECT rating FROM users WHERE id = ?', [$user->getId()]);
    }
}
