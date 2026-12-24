<?php

namespace App\Tests\Functional;

use App\Entity\GameRoom;
use App\Enum\RoomStatus;
use App\Tests\AppTestCase;

class ChatTest extends AppTestCase
{
    public function testParticipantSendsAndReadsMessages(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $this->client->loginUser($owner);

        $this->post($this->url($room, 'chat'), ['text' => '  Привіт!  '], 'chat', ajax: true);
        self::assertSame(['ok' => true], $this->json());

        $this->client->request('GET', $this->url($room, 'messages'));
        $data = $this->json();
        self::assertSame('Привіт!', $data['messages'][0]['text']);
        self::assertSame('owner', $data['messages'][0]['author']);
        self::assertSame($owner->getId(), $data['messages'][0]['authorId']);
        self::assertMatchesRegularExpression('/^\d\d:\d\d$/', $data['messages'][0]['createdAt']);
        self::assertSame([['id' => $owner->getId(), 'name' => 'owner']], $data['participants']);
        self::assertSame(1, $data['participantsCount']);
        self::assertSame('open', $data['status']);
    }

    public function testPlainFormPostRedirectsBackToChat(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);

        $this->client->loginUser($owner);
        $this->post($this->url($room, 'chat'), ['text' => 'Привіт'], 'chat');

        self::assertResponseRedirects($this->url($room, 'chat'));
    }

    public function testEmptyMessageIsRejected(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);

        $this->client->loginUser($owner);
        $this->post($this->url($room, 'chat'), ['text' => '   '], 'chat', ajax: true);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM message'));
    }

    public function testOnlyNewMessagesAreReturned(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $first = $this->message($room, $owner, 'перше');
        $second = $this->message($room, $owner, 'друге');
        $this->client->loginUser($owner);

        foreach ([0 => ['перше', 'друге'], $first->getId() => ['друге'], $second->getId() => []] as $after => $texts) {
            $this->client->request('GET', $this->url($room, 'messages').'?after='.$after);
            self::assertSame($texts, array_column($this->json()['messages'], 'text'));
        }
    }

    public function testTooLongMessageIsRejected(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $this->client->loginUser($owner);

        $this->post($this->url($room, 'chat'), ['text' => str_repeat('ї', 1001)], 'chat', ajax: true);
        self::assertResponseStatusCodeSame(400);
        $this->post($this->url($room, 'chat'), ['text' => str_repeat('ї', 1000)], 'chat', ajax: true);
        self::assertResponseIsSuccessful();
    }

    public function testChatQueriesDoNotDependOnParticipantCount(): void
    {
        $queries = [];
        foreach ([1, 6] as $count) {
            $owner = $this->user("owner$count");
            $players = array_map(fn (int $i) => $this->user("p$count-$i"), range(1, $count));
            $room = $this->room($owner, 10, $players);
            foreach ($players as $player) {
                $this->message($room, $player, 'привіт');
            }
            $this->em()->clear();
            $this->client->loginUser($owner);
            static::getContainer()->get('doctrine.debug_data_holder')->reset();
            $this->client->request('GET', $this->url($room, 'messages'));
            self::assertCount($count, $this->json()['messages']);
            $queries[] = count(static::getContainer()->get('doctrine.debug_data_holder')->getData()['default']);
        }

        self::assertSame($queries[0], $queries[1]);
    }

    public function testClosedRoomHidesChat(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner, status: RoomStatus::Closed);
        $this->message($room, $owner, 'секрет');
        $this->client->loginUser($owner);

        $this->client->request('GET', $this->url($room, 'chat'));
        self::assertResponseRedirects('/rooms');

        $this->client->request('GET', $this->url($room, 'messages'));
        self::assertSame(['status' => 'closed', 'messages' => []], $this->json());
    }

    public function testStrangerCannotReadOrWriteChat(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $this->message($room, $owner, 'приватне');

        // Роль адміністратора теж не відкриває чужі розмови
        foreach ([$this->user('stranger'), $this->admin()] as $stranger) {
            $this->client->loginUser($stranger);
            foreach (['messages', 'chat'] as $page) {
                $this->client->request('GET', $this->url($room, $page));
                self::assertResponseStatusCodeSame(403);
            }
            $this->post($this->url($room, 'chat'), ['text' => 'я тут'], 'chat', ajax: true);
            self::assertResponseStatusCodeSame(403);
        }
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM message'));
    }

    public function testPlayerLosesAccessAfterLeaving(): void
    {
        $guest = $this->user('guest');
        $room = $this->room($this->user('owner'), others: [$guest]);
        $this->client->loginUser($guest);

        $this->client->request('GET', $this->url($room, 'messages'));
        self::assertResponseIsSuccessful();
        $this->post($this->url($room, 'leave'), [], 'room');
        $this->client->request('GET', $this->url($room, 'messages'));
        self::assertResponseStatusCodeSame(403);
    }

    /** Самі дані віддаються як є, тому сторінки не повинні вставляти їх через innerHTML. */
    public function testPagesNeverInsertDataAsHtml(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $this->client->loginUser($owner);

        foreach (['/rooms' => 'js/lobby.js', $this->url($room, 'chat') => 'js/chat.js'] as $page => $script) {
            $this->client->request('GET', $page);
            self::assertSelectorExists("script[src='/$script']");
            self::assertStringNotContainsString('innerHTML', $this->client->getResponse()->getContent());
            self::assertStringNotContainsString('innerHTML', file_get_contents(dirname(__DIR__, 2)."/public/$script"));
        }
    }

    private function url(GameRoom $room, string $action): string
    {
        return '/rooms/'.$room->getId().'/'.$action;
    }
}
