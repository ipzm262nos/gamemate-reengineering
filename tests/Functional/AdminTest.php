<?php

namespace App\Tests\Functional;

use App\Entity\Game;
use App\Entity\User;
use App\Enum\ReviewStatus;
use App\Tests\AppTestCase;

class AdminTest extends AppTestCase
{
    public function testAdminCreatesAndEditsGame(): void
    {
        $this->game('Old', 'Shooter', 'RPG');
        [$shooter, $rpg] = $this->em()->getConnection()->fetchFirstColumn('SELECT id FROM genre ORDER BY id');
        $this->client->loginUser($this->admin());

        $this->post('/admin/games/new', ['title' => 'New', 'genres' => [$shooter]], 'admin_game');
        self::assertResponseRedirects('/admin/games');
        $id = $this->scalar("SELECT id FROM game WHERE title = 'New'");

        $this->post("/admin/games/$id/edit", ['title' => 'Renamed', 'genres' => [$rpg]], 'admin_game');
        $game = $this->em()->find(Game::class, $id);
        self::assertSame('Renamed', $game->getTitle());
        self::assertSame(['RPG'], $game->getGenres()->map(fn ($g) => $g->getTitle())->getValues());
    }

    public function testGameNeedsTitle(): void
    {
        $id = $this->game('CS2')->getId();
        $this->client->loginUser($this->admin());

        foreach (['/admin/games/new', "/admin/games/$id/edit"] as $url) {
            $this->post($url, ['title' => ' '], 'admin_game');
            self::assertResponseStatusCodeSame(422);
        }
        self::assertSame(['CS2'], $this->em()->getConnection()->fetchFirstColumn('SELECT title FROM game'));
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

    public function testDeletingUserRemovesHisDataAndRecalculatesRatings(): void
    {
        $owner = $this->user('owner');
        $guest = $this->user('guest');
        $foreignRoom = $this->room($guest, others: [$owner]);
        $this->message($foreignRoom, $owner, 'моє');
        $this->message($foreignRoom, $guest, 'чуже');
        $ownRoom = $this->room($owner, others: [$guest]);
        $this->message($ownRoom, $guest, 'у кімнаті власника');
        $this->review($owner, $guest, 1, ReviewStatus::Approved);
        $other = $this->review($this->user('other'), $guest, 4, ReviewStatus::Approved);
        $other->setModeratedBy($owner);
        $this->em()->flush();
        $this->em()->getConnection()->executeStatement('UPDATE users SET rating = 2.5 WHERE id = ?', [$guest->getId()]);
        $this->client->loginUser($this->admin());

        $this->client->submit($this->deleteForm('/admin/users', '/admin/user/'.$owner->getId().'/delete'));

        self::assertResponseRedirects('/admin/users');
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM users WHERE id = ?', [$owner->getId()]));
        self::assertSame([$foreignRoom->getId()], $this->em()->getConnection()->fetchFirstColumn('SELECT id FROM game_room'));
        self::assertSame(['чуже'], $this->em()->getConnection()->fetchFirstColumn('SELECT text FROM message'));
        self::assertSame([$other->getId()], $this->em()->getConnection()->fetchFirstColumn('SELECT id FROM review'));
        self::assertNull($this->scalar('SELECT moderated_by_id FROM review'));
        self::assertSame(4.0, (float) $this->scalar('SELECT rating FROM users WHERE id = ?', [$guest->getId()]));
    }

    public function testGameWithOpenRoomCannotBeDeleted(): void
    {
        $game = $this->game();
        $room = $this->room($this->user('owner'), game: $game);
        $action = '/admin/games/'.$game->getId().'/delete';
        $this->client->loginUser($this->admin());

        $this->client->submit($this->deleteForm('/admin/games', $action));
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM game'));
        $this->client->followRedirect();
        self::assertStringContainsString('поки для неї є відкриті кімнати', $this->client->getResponse()->getContent());

        $this->em()->getConnection()->executeStatement("UPDATE game_room SET status = 'closed' WHERE id = ?", [$room->getId()]);
        $this->client->submit($this->deleteForm('/admin/games', $action));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM game'));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM game_room'));
    }

    public function testAdminCannotGiveTakenUsername(): void
    {
        $id = $this->user('player')->getId();
        $this->user('taken');
        $this->client->loginUser($this->admin());

        $this->post("/admin/user/$id/edit", ['username' => 'taken'], 'admin_user');

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('вже зайнятий', $this->client->getResponse()->getContent());
        self::assertSame('player', $this->scalar('SELECT username FROM users WHERE id = ?', [$id]));
    }

    public function testAdminAssignsOnlyKnownRoles(): void
    {
        $id = $this->user('player')->getId();
        $this->client->loginUser($this->admin());

        $this->post("/admin/user/$id/edit", ['username' => 'renamed', 'roles' => ['ROLE_MODERATOR', 'ROLE_ANYTHING']], 'admin_user');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('player', $this->scalar('SELECT username FROM users WHERE id = ?', [$id]));

        $this->post("/admin/user/$id/edit", ['username' => 'renamed', 'roles' => ['ROLE_MODERATOR'], 'blocked' => 'on'], 'admin_user');

        self::assertResponseRedirects('/admin/users');
        $user = $this->em()->find(User::class, $id);
        self::assertSame('renamed', $user->getUsername());
        self::assertEqualsCanonicalizing(['ROLE_MODERATOR', 'ROLE_USER', 'ROLE_PLAYER'], $user->getRoles());
        self::assertTrue($user->isBlocked());
    }

    private function deleteForm(string $page, string $action): \Symfony\Component\DomCrawler\Form
    {
        return $this->client->request('GET', $page)->filter("form[action='$action']")->form();
    }
}
