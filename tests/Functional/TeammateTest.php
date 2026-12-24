<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Enum\ReviewStatus;
use App\Enum\RoomStatus;
use App\Enum\SkillLevel;
use App\Tests\AppTestCase;

class TeammateTest extends AppTestCase
{
    public function testBestMatchesComeFirstAndUnsuitablePlayersAreHidden(): void
    {
        $cs = $this->game('CS2');
        $dota = $this->game('Dota 2');
        $me = $this->player('me', SkillLevel::Pro, [$cs, $dota]);
        $this->player('partial', SkillLevel::Beginner, [$dota]);
        $this->player('ideal', SkillLevel::Pro, [$cs, $dota]);
        $this->player('stranger', SkillLevel::Pro, [$this->game('Chess')]);
        $this->player('blocked', SkillLevel::Pro, [$cs, $dota])->setBlocked(true);
        $this->user('without-profile');
        $this->em()->flush();

        $page = $this->client->loginUser($me)->request('GET', '/teammates');

        self::assertSame(['nick-ideal', 'nick-partial'], $page->filter('.teammate-card .truncate')->each(fn ($n) => $n->text()));
        self::assertSame(['93%', '48%'], $page->filter('.match-score')->each(fn ($n) => $n->text()));
        self::assertStringContainsString('Спільні ігри: CS2, Dota 2', $page->filter('.teammate-card')->text());
    }

    public function testRatingChangesScoreOnlyWhenPlayerHasReviews(): void
    {
        $game = $this->game();
        $me = $this->player('me', SkillLevel::Pro, [$game]);
        $rated = $this->player('rated', SkillLevel::Pro, [$game]);
        $rated->setRating(1.0);
        $this->review($me, $rated, 1, ReviewStatus::Approved);

        $page = $this->client->loginUser($me)->request('GET', '/teammates');

        self::assertSame('88%', $page->filter('.match-score')->text());
    }

    public function testPlayerJoinsRoomOfTeammate(): void
    {
        $game = $this->game();
        $me = $this->player('me', SkillLevel::Pro, [$game]);
        $mate = $this->player('mate', SkillLevel::Pro, [$game]);
        $room = $this->room($mate, game: $game);
        $this->room($mate, status: RoomStatus::Closed, game: $game);
        $this->room($mate, 2, [$this->user('third')], game: $game);

        $this->client->loginUser($me);
        $this->client->submit($this->client->request('GET', '/teammates')->selectButton('Приєднатися до кімнати')->form());

        self::assertResponseRedirects('/rooms/'.$room->getId().'/chat');
    }

    public function testPlayerWithoutGamesIsAskedToFillProfile(): void
    {
        $page = $this->client->loginUser($this->user('newbie'))->request('GET', '/teammates');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Додайте улюблені ігри', $page->text());
    }

    public function testQueriesDoNotDependOnPlayerCount(): void
    {
        $game = $this->game();
        $me = $this->player('me', SkillLevel::Pro, [$game]);
        $counts = [];
        foreach ([2, 8] as $total) {
            for ($i = count($counts) * 2; $i < $total; ++$i) {
                $this->player("p$i", SkillLevel::Pro, [$game]);
            }
            $this->em()->clear();
            $this->client->loginUser($me);
            static::getContainer()->get('doctrine.debug_data_holder')->reset();
            $page = $this->client->request('GET', '/teammates');
            self::assertCount($total, $page->filter('.teammate-card'));
            $counts[] = count(static::getContainer()->get('doctrine.debug_data_holder')->getData()['default']);
            $me = $this->em()->find(User::class, $me->getId());
            $game = $me->getProfile()->getFavoriteGames()->first();
        }

        self::assertSame($counts[0], $counts[1]);
    }

    public function testDashboardShowsOwnRoomsMatchesAndFreshRooms(): void
    {
        $game = $this->game();
        $me = $this->player('me', SkillLevel::Pro, [$game]);
        $mate = $this->player('mate', SkillLevel::Pro, [$game]);
        $mine = $this->room($me, game: $game);
        $fresh = $this->room($mate, game: $game);
        $this->room($mate, 2, [$this->user('third')], game: $game);

        $page = $this->client->loginUser($me)->request('GET', '/');

        self::assertResponseIsSuccessful();
        $rooms = fn (string $section) => $page->filter("$section .room-card")->each(fn ($n) => (int) $n->attr('data-id'));
        self::assertSame([$mine->getId()], $rooms('#my-rooms'));
        self::assertSame([$fresh->getId()], $rooms('#fresh-rooms'));
        self::assertSame(['nick-mate'], $page->filter('#matches .teammate-card .truncate')->each(fn ($n) => $n->text()));
        self::assertStringContainsString('Гравців на платформі: 3. Відкритих кімнат: 3.', $page->text());
    }

    private function player(string $name, SkillLevel $level, array $games): User
    {
        return $this->profile($this->user($name), $level, $games)->getUser();
    }
}
