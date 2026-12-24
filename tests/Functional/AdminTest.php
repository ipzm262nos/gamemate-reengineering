<?php

namespace App\Tests\Functional;

use App\Entity\Game;
use App\Entity\User;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\Group;

class AdminTest extends AppTestCase
{
    public function testAdminCreatesAndEditsGame(): void
    {
        $this->game('Old', 'Shooter', 'RPG');
        [$shooter, $rpg] = $this->em()->getConnection()->fetchFirstColumn('SELECT id FROM genre ORDER BY id');
        $this->client->loginUser($this->admin());

        $this->client->request('POST', '/admin/games/new', ['title' => 'New', 'genres' => [$shooter]]);
        self::assertResponseRedirects('/admin/games');
        $id = $this->scalar("SELECT id FROM game WHERE title = 'New'");

        $this->client->request('POST', "/admin/games/$id/edit", ['title' => 'Renamed', 'genres' => [$rpg]]);
        $game = $this->em()->find(Game::class, $id);
        self::assertSame('Renamed', $game->getTitle());
        self::assertSame(['RPG'], $game->getGenres()->map(fn ($g) => $g->getTitle())->getValues());
    }

    public function testAdminDeletesUnusedGameWithToken(): void
    {
        $id = $this->game()->getId();
        $this->client->loginUser($this->admin());

        $this->client->request('POST', "/admin/games/$id/delete", ['_token' => 'wrong']);
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM game'));

        $this->client->submit($this->deleteForm('/admin/games', "/admin/games/$id/delete"));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM game'));
    }

    public function testAdminDeletesUserWithoutRelatedData(): void
    {
        $id = $this->user('player')->getId();
        $this->client->loginUser($this->admin());

        $this->client->submit($this->deleteForm('/admin/users', "/admin/user/$id/delete"));

        self::assertResponseRedirects('/admin/users');
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM users WHERE id = ?', [$id]));
    }

    /** Має бути: видалення (або анонімізація) працює і для активних гравців. На MyISAM лишаються «осиротілі» кімнати. */
    #[Group('legacy-defect')]
    public function testDefectDeletingRoomOwnerCausesServerError(): void
    {
        $owner = $this->user('owner');
        $this->room($owner);
        $this->client->loginUser($this->admin());

        $this->client->submit($this->deleteForm('/admin/users', '/admin/user/'.$owner->getId().'/delete'));

        self::assertResponseStatusCodeSame(500);
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM users WHERE id = ?', [$owner->getId()]));
    }

    /** Має бути: запит без CSRF-токена відхиляється, а ролі беруться лише з дозволеного списку. */
    #[Group('legacy-defect')]
    public function testDefectRolesChangeWithoutCsrfTokenAndWhitelist(): void
    {
        $id = $this->user('player')->getId();
        $this->client->loginUser($this->admin());

        $this->client->request('POST', "/admin/user/$id/edit", ['username' => 'renamed', 'roles' => ['ROLE_ANYTHING'], 'blocked' => 'on']);

        self::assertResponseRedirects('/admin/users');
        $user = $this->em()->find(User::class, $id);
        self::assertSame('renamed', $user->getUsername());
        self::assertEqualsCanonicalizing(['ROLE_ANYTHING', 'ROLE_USER', 'ROLE_PLAYER'], $user->getRoles());
        self::assertTrue($user->isBlocked());
    }

    private function deleteForm(string $page, string $action): \Symfony\Component\DomCrawler\Form
    {
        return $this->client->request('GET', $page)->filter("form[action='$action']")->form();
    }
}
