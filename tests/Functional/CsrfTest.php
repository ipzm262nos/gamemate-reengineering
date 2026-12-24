<?php

namespace App\Tests\Functional;

use App\Enum\ReviewStatus;
use App\Tests\AppTestCase;

class CsrfTest extends AppTestCase
{
    /** Жоден запит, що змінює дані, не виконується без токена. */
    public function testStateChangingRequestsRequireToken(): void
    {
        $admin = $this->admin();
        $player = $this->user('player');
        $game = $this->game();
        $foreignRoom = $this->room($player, game: $game);
        $ownRoom = $this->room($admin, others: [$player], game: $game);
        $review = $this->review($player, $this->user('target'), 1, ReviewStatus::Pending);
        $this->client->loginUser($admin);

        $requests = [
            '/rooms/create' => ['game_id' => $game->getId(), 'maxPlayers' => 4],
            '/rooms/'.$foreignRoom->getId().'/join' => [],
            '/rooms/'.$ownRoom->getId().'/leave' => [],
            '/rooms/'.$ownRoom->getId().'/chat' => ['text' => 'привіт'],
            '/user/'.$player->getId().'/review' => ['score' => 5, 'text' => 'ок'],
            '/moderation/reviews/'.$review->getId().'/approve' => [],
            '/moderation/reviews/'.$review->getId().'/reject' => [],
            '/profile' => ['nickname' => 'x', 'skillLevel' => 'Pro'],
            '/admin/user/'.$player->getId().'/edit' => ['username' => 'x'],
            '/admin/games/new' => ['title' => 'x'],
            '/admin/games/'.$game->getId().'/edit' => ['title' => 'x'],
            '/register' => ['email' => 'x@example.test', 'username' => 'x', 'password' => 'secret1'],
        ];
        $before = $this->snapshot();
        foreach ($requests as $url => $data) {
            foreach ([[], ['_token' => 'wrong']] as $token) {
                $this->client->request('POST', $url, $data + $token);
                // 422 або повернення з повідомленням: форма Symfony; 403: дії без полів
                self::assertContains($this->client->getResponse()->getStatusCode(), str_ends_with($url, '/review') ? [302] : [403, 422], $url);
            }
        }
        self::assertSame($before, $this->snapshot());
    }

    private function snapshot(): array
    {
        $tables = ['users', 'profile', 'game', 'game_room', 'game_room_user', 'message', 'review'];

        return array_combine($tables, array_map(
            fn (string $table) => $this->em()->getConnection()->fetchAllAssociative("SELECT * FROM $table"),
            $tables,
        ));
    }
}
