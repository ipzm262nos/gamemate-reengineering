<?php

namespace App\Tests\Functional;

use App\Entity\GameRoom;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

class RoomTest extends AppTestCase
{
    public function testCreatingRoomAddsOwnerAndChat(): void
    {
        $owner = $this->user('owner');
        $game = $this->game();

        $this->client->loginUser($owner);
        $this->post('/rooms/create', ['game_id' => $game->getId(), 'maxPlayers' => 3], 'room');

        $room = $this->em()->getRepository(GameRoom::class)->findOneBy([]);
        self::assertResponseRedirects('/rooms/'.$room->getId().'/chat');
        self::assertSame(3, $room->getMaxPlayers());
        self::assertSame(GameRoom::STATUS_OPEN, $room->getStatus());
        self::assertMatchesRegularExpression('/^[0-9A-F]{6}$/', $room->getRoomCode());
        self::assertSame($owner->getId(), $room->getOwner()->getId());
        self::assertCount(1, $room->getParticipants());
        self::assertNotNull($room->getChat());
    }

    #[DataProvider('playerLimits')]
    public function testPlayerLimitIsFromTwoToTen(int $max, int $expectedRooms): void
    {
        $game = $this->game();

        $this->client->loginUser($this->user('owner'));
        $this->post('/rooms/create', ['game_id' => $game->getId(), 'maxPlayers' => $max], 'room');

        self::assertSame($expectedRooms, (int) $this->scalar('SELECT COUNT(*) FROM game_room'));
    }

    public static function playerLimits(): iterable
    {
        yield [1, 0];
        yield [2, 1];
        yield [10, 1];
        yield [11, 0];
    }

    public function testRoomForUnknownGameIsNotCreated(): void
    {
        $this->client->loginUser($this->user('owner'));
        $this->post('/rooms/create', ['game_id' => 999999, 'maxPlayers' => 4], 'room');

        self::assertResponseRedirects('/rooms/create');
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM game_room'));
    }

    public function testPlayerJoinsFromLobbyAndLeavesFromChat(): void
    {
        $room = $this->room($this->user('owner'));
        $url = '/rooms/'.$room->getId();
        $this->client->loginUser($this->user('guest'));

        $this->client->submit($this->client->request('GET', '/rooms')->filter("#rooms-container form[action='$url/join']")->form());
        self::assertResponseRedirects($url.'/chat');
        self::assertSame(2, $this->participants($room));
        self::assertSame('guest приєднався 👋', $this->scalar('SELECT text FROM message'));

        $this->client->submit($this->client->followRedirect()->filter("form[action='$url/leave']")->form());
        self::assertResponseRedirects('/rooms');
        self::assertSame(1, $this->participants($room));
    }

    public function testLinkCannotJoinOrLeave(): void
    {
        $room = $this->room($this->user('owner'));
        $this->client->loginUser($this->user('guest'));

        foreach (['join', 'leave'] as $action) {
            $this->client->request('GET', '/rooms/'.$room->getId().'/'.$action);
            self::assertResponseStatusCodeSame(405);
        }
        self::assertSame(1, $this->participants($room));
    }

    public function testJoiningTwiceChangesNothing(): void
    {
        $guest = $this->user('guest');
        $room = $this->room($this->user('owner'), others: [$guest]);

        $this->client->loginUser($guest);
        $this->post('/rooms/'.$room->getId().'/join', [], 'room');

        self::assertResponseRedirects('/rooms/'.$room->getId().'/chat');
        self::assertSame(2, $this->participants($room));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM message'));
    }

    public function testFullRoomCannotBeJoined(): void
    {
        $room = $this->room($this->user('owner'), 2, [$this->user('second')]);

        $this->client->loginUser($this->user('third'));
        $this->post('/rooms/'.$room->getId().'/join', [], 'room');

        self::assertResponseRedirects('/rooms');
        self::assertSame(2, $this->participants($room));
    }

    public function testClosedRoomCannotBeJoined(): void
    {
        $room = $this->room($this->user('owner'), status: GameRoom::STATUS_CLOSED);

        $this->client->loginUser($this->user('guest'));
        $this->post('/rooms/'.$room->getId().'/join', [], 'room');

        self::assertResponseRedirects('/rooms');
        self::assertSame(1, $this->participants($room));
    }

    public function testGuestLeavingKeepsRoomOpen(): void
    {
        $guest = $this->user('guest');
        $room = $this->room($this->user('owner'), others: [$guest]);

        $this->client->loginUser($guest);
        $this->post('/rooms/'.$room->getId().'/leave', [], 'room');

        self::assertResponseRedirects('/rooms');
        self::assertSame(1, $this->participants($room));
        self::assertSame('open', $this->scalar('SELECT status FROM game_room'));
    }

    public function testOwnerLeavingClosesRoom(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner, others: [$this->user('guest')]);

        $this->client->loginUser($owner);
        $this->post('/rooms/'.$room->getId().'/leave', [], 'room');

        self::assertSame('closed', $this->scalar('SELECT status FROM game_room'));
        self::assertSame(1, $this->participants($room));
    }

    public function testLobbyShowsOnlyOpenRooms(): void
    {
        $owner = $this->user('owner');
        $this->room($owner, 2, [$this->user('second')], game: $this->game('Dota 2', 'MOBA'));
        $this->room($owner, status: GameRoom::STATUS_CLOSED, game: $this->game('Valorant'));

        $this->client->loginUser($owner)->request('GET', '/rooms');
        self::assertSelectorCount(1, '#rooms-container .room-card');
        self::assertSelectorTextContains('#rooms-container .room-card h3', 'Dota 2');

        $this->client->request('GET', '/api/rooms/data');
        $rooms = $this->json();
        self::assertCount(1, $rooms);
        unset($rooms[0]['id']);
        self::assertSame([
            'currentPlayers' => 2,
            'maxPlayers' => 2,
            'isFull' => true,
            'gameTitle' => 'Dota 2',
            'gameGenre' => 'MOBA',
        ], $rooms[0]);
    }

    /** Має бути: кількість запитів не залежить від кількості кімнат. */
    #[Group('legacy-defect')]
    public function testDefectLobbyHasNPlusOneQueries(): void
    {
        $few = $this->lobbyQueries(2);
        $many = $this->lobbyQueries(10);

        self::assertGreaterThanOrEqual(8, $many - $few, "2 кімнати: $few, 10 кімнат: $many");
    }

    private function lobbyQueries(int $rooms): int
    {
        $this->em()->getConnection()->executeStatement('DELETE FROM chat');
        $this->em()->getConnection()->executeStatement('DELETE FROM game_room');
        $viewer = $this->user('viewer'.$rooms);
        for ($i = 0; $i < $rooms; ++$i) {
            $this->room($viewer, game: $this->game("Game $rooms-$i", "Genre $rooms-$i"));
        }
        $this->em()->clear();

        $this->client->loginUser($viewer);
        static::getContainer()->get('doctrine.debug_data_holder')->reset();
        $this->client->request('GET', '/api/rooms/data');
        self::assertCount($rooms, $this->json());

        return count(static::getContainer()->get('doctrine.debug_data_holder')->getData()['default']);
    }

    private function participants(GameRoom $room): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM game_room_user WHERE game_room_id = ?', [$room->getId()]);
    }
}
