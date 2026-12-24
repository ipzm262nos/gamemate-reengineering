<?php

namespace App\Tests\Integration;

use App\Entity\GameRoom;
use App\Tests\AppTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class RoomCommandsTest extends AppTestCase
{
    public function testClearCommandDeletesAllRooms(): void
    {
        $owner = $this->user('owner');
        $this->message($this->room($owner), $owner, 'привіт');

        self::assertSame(0, $this->command('app:clear-rooms')->execute([]));

        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM game_room'));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM message'));
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM users'));
    }

    public function testOnlyInactiveRoomsAreClosedAndDataIsKept(): void
    {
        $owner = $this->user('owner');
        $active = $this->room($owner);
        $this->message($active, $owner, 'старе');
        $inactive = $this->room($owner);
        $this->message($inactive, $owner, 'давно');
        $this->em()->getConnection()->executeStatement("UPDATE message SET created_at = '2026-01-01 00:00:00'");
        $this->message($active, $owner, 'нове');

        $tester = $this->command('app:close-inactive-rooms');
        self::assertSame(0, $tester->execute(['--hours' => '5']));

        self::assertStringContainsString('Закрито кімнат: 1', $tester->getDisplay());
        self::assertSame('open', $this->roomStatus($active));
        self::assertSame('closed', $this->roomStatus($inactive));
        self::assertSame(3, (int) $this->scalar('SELECT COUNT(*) FROM message'));
    }

    public function testInvalidHoursAreRejected(): void
    {
        foreach (['0', '-1', 'abc'] as $hours) {
            self::assertSame(2, $this->command('app:close-inactive-rooms')->execute(['--hours' => $hours]));
        }
    }

    /** Раніше перший запит після очищення кешу видаляв усі кімнати. */
    public function testCacheClearDoesNotTouchRooms(): void
    {
        $owner = $this->user('owner');
        $this->room($owner);
        static::getContainer()->get('cache_clearer')->clear(sys_get_temp_dir().'/gamemate_no_such_dir');

        $this->client->loginUser($owner)->request('GET', '/rooms');

        self::assertSelectorCount(1, '#rooms-container .room-card');
    }

    private function command(string $name): CommandTester
    {
        return new CommandTester((new Application(static::$kernel))->find($name));
    }

    private function roomStatus(GameRoom $room): string
    {
        return $this->scalar('SELECT status FROM game_room WHERE id = ?', [$room->getId()]);
    }
}
