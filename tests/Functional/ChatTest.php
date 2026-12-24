<?php

namespace App\Tests\Functional;

use App\Entity\GameRoom;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\Group;

class ChatTest extends AppTestCase
{
    public function testParticipantSendsAndReadsMessages(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $this->client->loginUser($owner);

        $this->client->xmlHttpRequest('POST', $this->url($room, 'chat'), ['text' => '  Привіт!  ']);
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

        $this->client->loginUser($owner)->request('POST', $this->url($room, 'chat'), ['text' => 'Привіт']);

        self::assertResponseRedirects($this->url($room, 'chat'));
    }

    public function testEmptyMessageIsRejected(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);

        $this->client->loginUser($owner)->xmlHttpRequest('POST', $this->url($room, 'chat'), ['text' => '   ']);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM message'));
    }

    public function testClosedRoomHidesChat(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner, status: GameRoom::STATUS_CLOSED);
        $this->message($room, $owner, 'секрет');
        $this->client->loginUser($owner);

        $this->client->request('GET', $this->url($room, 'chat'));
        self::assertResponseRedirects('/rooms');

        $this->client->request('GET', $this->url($room, 'messages'));
        self::assertSame(['status' => 'closed', 'messages' => []], $this->json());
    }

    /** Має бути: 403 для всіх, хто не є учасником кімнати. */
    #[Group('legacy-defect')]
    public function testDefectStrangerReadsAndWritesChat(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $this->message($room, $owner, 'приватне');
        $this->client->loginUser($this->user('stranger'));

        $this->client->request('GET', $this->url($room, 'messages'));
        self::assertSame('приватне', $this->json()['messages'][0]['text']);

        $this->client->xmlHttpRequest('POST', $this->url($room, 'chat'), ['text' => 'я тут']);
        self::assertResponseIsSuccessful();
        self::assertSame(2, (int) $this->scalar('SELECT COUNT(*) FROM message'));
    }

    /** Має бути: текст вставляється в сторінку через textContent, а не innerHTML. */
    #[Group('legacy-defect')]
    public function testDefectMessageTextIsInsertedAsHtml(): void
    {
        $owner = $this->user('owner');
        $room = $this->room($owner);
        $this->message($room, $owner, '<img src=x onerror=alert(1)>');
        $this->client->loginUser($owner);

        $this->client->request('GET', $this->url($room, 'messages'));
        self::assertSame('<img src=x onerror=alert(1)>', $this->json()['messages'][0]['text']);

        $this->client->request('GET', $this->url($room, 'chat'));
        $page = $this->client->getResponse()->getContent();
        self::assertStringContainsString('box.innerHTML +=', $page);
        self::assertStringContainsString('${m.text}', $page);
    }

    private function url(GameRoom $room, string $action): string
    {
        return '/rooms/'.$room->getId().'/'.$action;
    }
}
