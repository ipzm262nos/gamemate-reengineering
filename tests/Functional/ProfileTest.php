<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\Group;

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
        self::assertSame('Beginner', $profile->getSkillLevel());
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

        self::assertResponseIsSuccessful();
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM profile'));
    }

    public function testUnknownProfileIsNotFound(): void
    {
        $this->client->loginUser($this->user('player'))->request('GET', '/profile/999999');

        self::assertResponseStatusCodeSame(404);
    }

    /** Має бути: помилка валідації замість 500. */
    #[Group('legacy-defect')]
    public function testDefectMissingSkillLevelCausesServerError(): void
    {
        $this->client->loginUser($this->user('player'));

        $this->save(['nickname' => 'Shadow']);

        self::assertResponseStatusCodeSame(500);
    }

    /** Має бути: порожній нікнейм і довільний рівень гри відхиляються. */
    #[Group('legacy-defect')]
    public function testDefectProfileValuesAreNotValidated(): void
    {
        $this->client->loginUser($this->user('player'));

        $this->save(['nickname' => '   ', 'skillLevel' => 'вигаданий']);

        self::assertSame('', $this->scalar('SELECT nickname FROM profile'));
        self::assertSame('вигаданий', $this->scalar('SELECT skill_level FROM profile'));
    }

    /** Має бути: без відгуків показується «Ще немає оцінок». */
    #[Group('legacy-defect')]
    public function testDefectPlayerWithoutReviewsShowsMaximumRating(): void
    {
        $this->client->loginUser($this->user('player'))->request('GET', '/profile');

        self::assertSelectorExists('.star-rating[style="--rating: 5;"]');
    }

    private function save(array $data): void
    {
        $this->client->request('POST', '/profile', $data);
    }
}
