<?php

namespace App\Tests\Functional;

use App\Entity\Genre;
use App\Tests\AppTestCase;

class CatalogTest extends AppTestCase
{
    public function testCatalogShowsAllGamesOrOneGenre(): void
    {
        $this->game('CS2', 'Shooter');
        $this->game('Dota 2', 'MOBA');
        $genre = $this->em()->getRepository(Genre::class)->findOneBy(['title' => 'MOBA']);
        $this->client->loginUser($this->user('player'));

        self::assertSame(['CS2', 'Dota 2'], $this->titles('/games'));
        self::assertSame(['Dota 2'], $this->titles('/games?genre='.$genre->getId()));
        self::assertSame([], $this->titles('/games?genre=999999'));
    }

    private function titles(string $url): array
    {
        return $this->client->request('GET', $url)->filter('.card h3')->each(fn ($node) => trim($node->text()));
    }
}
