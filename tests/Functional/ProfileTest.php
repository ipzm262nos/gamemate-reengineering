<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Enum\ReviewStatus;
use App\Enum\SkillLevel;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ProfileTest extends AppTestCase
{
    public function testFirstSaveCreatesProfileAndNextSaveReplacesGames(): void
    {
        $user = $this->user('player');
        $cs = $this->game('CS2');
        $dota = $this->game('Dota 2');
        $this->client->loginUser($user);

        $this->save(['nickname' => ' Pro ', 'skillLevel' => 'Pro', 'bio' => 'Граю ввечері', 'favoriteGames' => [$cs->getId()]]);
        self::assertResponseRedirects('/profile');
        $this->save(['nickname' => 'Pro', 'skillLevel' => 'Beginner', 'bio' => '', 'favoriteGames' => [$dota->getId()]]);

        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM profile'));
        $profile = $this->em()->find(User::class, $user->getId())->getProfile();
        self::assertSame('Pro', $profile->getNickname());
        self::assertSame(SkillLevel::Beginner, $profile->getSkillLevel());
        self::assertSame(['Dota 2'], $profile->getFavoriteGames()->map(fn ($g) => $g->getTitle())->getValues());
    }

    public function testNicknameReplacesUsernameOnPage(): void
    {
        $this->client->loginUser($this->user('player'));
        $this->client->request('GET', '/profile');
        self::assertSelectorTextContains('h1', 'player');

        $this->save(['nickname' => 'Shadow', 'skillLevel' => 'Pro']);
        $this->client->request('GET', '/profile');
        self::assertSelectorTextContains('h1', 'Shadow');
    }

    public function testStrangerCannotEditProfile(): void
    {
        $owner = $this->user('owner');

        $this->client->loginUser($this->user('stranger'))
            ->request('POST', '/profile/'.$owner->getId(), ['nickname' => 'hacked', 'skillLevel' => 'Pro']);

        self::assertResponseStatusCodeSame(405);
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM profile'));
    }

    public function testUnknownProfileIsNotFound(): void
    {
        $this->client->loginUser($this->user('player'))->request('GET', '/profile/999999');

        self::assertResponseStatusCodeSame(404);
    }

    #[DataProvider('invalidProfiles')]
    public function testInvalidProfileIsRejectedAndFormStaysOpen(array $data, string $message): void
    {
        $this->client->loginUser($this->user('player'));

        $this->save($data);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', $message);
        self::assertSelectorExists('[x-data="{ editing: true }"]');
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM profile'));
    }

    public static function invalidProfiles(): iterable
    {
        yield 'no skill level' => [['nickname' => 'Shadow'], 'Оберіть рівень гри'];
        yield 'unknown skill level' => [['nickname' => 'Shadow', 'skillLevel' => 'вигаданий'], 'Оберіть рівень гри'];
        yield 'blank nickname' => [['nickname' => '   ', 'skillLevel' => 'Pro'], 'Вкажіть нікнейм'];
        yield 'long nickname' => [['nickname' => str_repeat('n', 51), 'skillLevel' => 'Pro'], 'не може бути довшим за 50'];
    }

    public function testRatingIsShownOnlyAfterFirstApprovedReview(): void
    {
        $player = $this->user('player');
        $this->review($this->user('a'), $player, 3);
        $this->client->loginUser($player);

        $this->client->request('GET', '/profile');
        self::assertSelectorNotExists('.star-rating');
        self::assertStringContainsString('Ще немає оцінок', $this->client->getResponse()->getContent());

        $this->review($this->user('b'), $player, 5, ReviewStatus::Approved);
        $this->client->request('GET', '/profile');
        self::assertSelectorExists('.star-rating[style="--rating: 5;"]');
    }

    private function save(array $data): void
    {
        $this->post('/profile', $data, 'profile');
    }
}
