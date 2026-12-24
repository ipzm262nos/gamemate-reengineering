<?php

namespace App\Tests\Functional;

use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class AccessControlTest extends AppTestCase
{
    #[DataProvider('protectedPages')]
    public function testGuestIsSentToLogin(string $url): void
    {
        $this->client->request('GET', $url);

        self::assertResponseRedirects('http://localhost/login');
    }

    public static function protectedPages(): iterable
    {
        foreach (['/', '/rooms', '/rooms/create', '/games', '/profile', '/api/rooms/data', '/moderation/reviews', '/admin/dashboard'] as $url) {
            yield $url => [$url];
        }
    }

    #[DataProvider('staffPages')]
    public function testPageRequiresRole(string $url, int $player, int $moderator, int $admin): void
    {
        $users = [
            [$this->user('player'), $player],
            [$this->moderator(), $moderator],
            [$this->admin(), $admin],
        ];
        foreach ($users as [$user, $expected]) {
            $this->client->loginUser($user)->request('GET', $url);
            self::assertSame($expected, $this->client->getResponse()->getStatusCode(), $user->getUsername());
        }
    }

    public static function staffPages(): iterable
    {
        yield 'moderation' => ['/moderation/reviews', 403, 200, 200];
        yield 'admin dashboard' => ['/admin/dashboard', 403, 403, 200];
        yield 'admin users' => ['/admin/users', 403, 403, 200];
        yield 'admin games' => ['/admin/games', 403, 403, 200];
        yield 'admin new game' => ['/admin/games/new', 403, 403, 200];
    }

    public function testDashboardOnlyRedirectsToRooms(): void
    {
        $this->client->loginUser($this->user('player'))->request('GET', '/');

        self::assertResponseRedirects('/rooms');
    }
}
