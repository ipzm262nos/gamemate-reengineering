<?php

namespace App\Tests;

use App\Entity\Chat;
use App\Entity\Game;
use App\Entity\GameRoom;
use App\Entity\Genre;
use App\Entity\Message;
use App\Entity\Profile;
use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReviewStatus;
use App\Enum\RoomStatus;
use App\Enum\SkillLevel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Спільна основа характеризаційних тестів: чиста база перед кожним тестом і фабрики даних.
 */
abstract class AppTestCase extends WebTestCase
{
    private const TABLES = [
        'message', 'chat', 'game_room_user', 'game_room', 'review',
        'profile_game', 'profile', 'game_genre', 'game', 'genre', 'users',
    ];

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        foreach (self::TABLES as $table) {
            $this->em()->getConnection()->executeStatement("DELETE FROM $table");
        }
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    /** Значення просто з бази, повз кеш Doctrine. */
    protected function scalar(string $sql, array $params = []): mixed
    {
        return $this->em()->getConnection()->fetchOne($sql, $params);
    }

    protected function user(string $name, array $roles = ['ROLE_USER', 'ROLE_PLAYER']): User
    {
        $user = (new User())
            ->setEmail($name.'@example.test')
            ->setUsername($name)
            ->setRoles($roles)
            ->setPassword('not-a-real-hash');

        return $this->save($user);
    }

    protected function admin(): User
    {
        return $this->user('admin', ['ROLE_PLAYER', 'ROLE_ADMIN']);
    }

    protected function moderator(): User
    {
        return $this->user('moderator', ['ROLE_PLAYER', 'ROLE_MODERATOR']);
    }

    protected function game(string $title = 'CS2', string ...$genres): Game
    {
        $game = (new Game())->setTitle($title);
        foreach ($genres as $name) {
            $game->addGenre($this->save((new Genre())->setTitle($name)));
        }

        return $this->save($game);
    }

    /** @param User[] $others */
    protected function room(User $owner, int $max = 4, array $others = [], RoomStatus $status = RoomStatus::Open, ?Game $game = null): GameRoom
    {
        $room = (new GameRoom())
            ->setRoomCode(strtoupper(bin2hex(random_bytes(5))))
            ->setMaxPlayers($max)
            ->setGame($game ?? $this->game())
            ->setOwner($owner)
            ->addParticipant($owner);
        foreach ($others as $other) {
            $room->addParticipant($other);
        }
        $room->setChat(new Chat());
        if ($status === RoomStatus::Closed) {
            $room->close();
        }

        return $this->save($room);
    }

    /** @param Game[] $games */
    protected function profile(User $user, SkillLevel $level, array $games): Profile
    {
        $profile = (new Profile())->setUser($user)->setNickname('nick-'.$user->getUsername())->setSkillLevel($level);
        foreach ($games as $game) {
            $profile->addFavoriteGame($game);
        }
        $user->setProfile($profile);

        return $this->save($profile);
    }

    protected function message(GameRoom $room, User $author, string $text): Message
    {
        $message = (new Message())->setAuthor($author)->setText($text);
        $room->getChat()->addMessage($message);

        return $this->save($message);
    }

    protected function review(User $author, User $target, int $score, ReviewStatus $status = ReviewStatus::Pending): Review
    {
        return $this->save((new Review())
            ->setAuthor($author)->setTarget($target)
            ->setScore($score)->setText('Відгук')->setStatus($status));
    }

    /** POST із дійсним CSRF-токеном; користувач уже має бути залогінений через loginUser(). */
    protected function post(string $url, array $data, string $tokenId, bool $ajax = false): void
    {
        $session = static::getContainer()->get('session.factory')->createSession();
        $session->setId($this->client->getCookieJar()->get($session->getName())->getValue());
        $session->start();
        $session->set('_csrf/'.$tokenId, 'test-token');
        $session->save();

        $server = $ajax ? ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'] : [];
        $this->client->request('POST', $url, $data + ['_token' => 'test-token'], server: $server);
    }

    protected function json(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @template T of object
     * @param T $entity
     * @return T
     */
    private function save(object $entity): object
    {
        $this->em()->persist($entity);
        $this->em()->flush();

        return $entity;
    }
}
