<?php

namespace App\Tests\Integration;

use App\Command\ClearRoomsCommand;
use App\EventSubscriber\ClearRoomsOnStartSubscriber;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ClearRoomsTest extends AppTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/gamemate_'.bin2hex(random_bytes(4));
        mkdir($this->dir.'/var', 0777, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->dir.'/var/.rooms_cleared');
        rmdir($this->dir.'/var');
        rmdir($this->dir);
        parent::tearDown();
    }

    public function testCommandDeletesAllRooms(): void
    {
        $owner = $this->user('owner');
        $this->message($this->room($owner), $owner, 'привіт');

        $tester = new CommandTester(new ClearRoomsCommand($this->em(), $this->dir));

        self::assertSame(0, $tester->execute([]));
        self::assertSame(0, $this->rooms());
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM message'));
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM users'));
    }

    /** Має бути: очищення кешу не впливає на дані користувачів. */
    #[Group('legacy-defect')]
    public function testDefectFirstRequestAfterCacheClearDeletesRooms(): void
    {
        $owner = $this->user('owner');
        $game = $this->game();
        $subscriber = new ClearRoomsOnStartSubscriber($this->em(), static::getContainer()->get(UrlGeneratorInterface::class), $this->dir);

        $this->room($owner, game: $game);
        $event = $this->request($subscriber, '/rooms/1/chat');
        self::assertSame(0, $this->rooms());
        self::assertSame('/rooms', $event->getResponse()?->headers->get('Location'));

        $this->room($owner, game: $game);
        $this->request($subscriber, '/rooms');
        self::assertSame(1, $this->rooms(), 'Другий запит кімнати не чіпає');

        $subscriber->clear('');
        $this->request($subscriber, '/rooms');
        self::assertSame(0, $this->rooms(), 'Після очищення кешу кімнати знову зникають');
    }

    private function request(ClearRoomsOnStartSubscriber $subscriber, string $path): RequestEvent
    {
        $event = new RequestEvent(static::$kernel, Request::create($path), HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onKernelRequest($event);

        return $event;
    }

    private function rooms(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM game_room');
    }
}
