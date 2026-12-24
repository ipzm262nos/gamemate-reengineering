<?php

namespace App\Tests\Functional;

use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class AuthenticationTest extends AppTestCase
{
    public function testRegisteredPlayerCanLogIn(): void
    {
        $this->register('new@example.test', 'newbie', 'secret1');
        self::assertResponseRedirects('/login');
        self::assertSame('["ROLE_USER", "ROLE_PLAYER"]', $this->scalar('SELECT roles FROM users'));
        self::assertNotSame('secret1', $this->scalar('SELECT password FROM users'));

        $this->logIn('new@example.test', 'secret1');
        self::assertResponseRedirects('http://localhost/');

        $this->client->request('GET', '/rooms');
        self::assertResponseIsSuccessful();
    }

    #[DataProvider('invalidRegistrations')]
    public function testInvalidRegistrationIsRejected(string $email, string $username, string $password, string $message): void
    {
        $this->user('taken');

        $this->register($email, $username, $password);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString($message, $this->client->getResponse()->getContent());
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM users'));
    }

    public static function invalidRegistrations(): iterable
    {
        yield 'empty email' => ['', 'player', 'secret1', 'Вкажіть email'];
        yield 'invalid email' => ['not-an-email', 'player', 'secret1', 'Некоректний email'];
        yield 'empty username' => ['p@example.test', '  ', 'secret1', 'Вкажіть ім'];
        yield 'long username' => ['p@example.test', str_repeat('u', 51), 'secret1', 'не може бути довшим за 50'];
        yield 'short password' => ['p@example.test', 'player', '12345', 'щонайменше 6 символів'];
        yield 'email taken' => ['taken@example.test', 'player', 'secret1', 'вже зареєстрований'];
        yield 'username taken' => ['p@example.test', 'taken', 'secret1', 'вже зайнятий'];
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->register('new@example.test', 'newbie', 'secret1');
        $this->logIn('new@example.test', 'wrong-password');

        self::assertResponseRedirects('http://localhost/login');
        $this->client->request('GET', '/rooms');
        self::assertResponseRedirects('http://localhost/login');
    }

    public function testBlockedUserCannotLogIn(): void
    {
        $this->register('new@example.test', 'newbie', 'secret1');
        $this->em()->getConnection()->executeStatement('UPDATE users SET blocked = 1');

        $this->logIn('new@example.test', 'secret1');

        self::assertResponseRedirects('http://localhost/login');
        $this->client->followRedirect();
        self::assertStringContainsString('заблоковано', $this->client->getResponse()->getContent());
    }

    public function testBlockingEndsOpenSessionImmediately(): void
    {
        $this->client->loginUser($this->user('player'));
        $this->client->request('GET', '/rooms');
        self::assertResponseIsSuccessful();
        $this->em()->getConnection()->executeStatement('UPDATE users SET blocked = 1');

        $this->client->request('GET', '/rooms');

        self::assertResponseRedirects('http://localhost/login');
    }

    private function register(string $email, string $username, string $password): void
    {
        $form = $this->client->request('GET', '/register')->filter('form')->form();
        $this->client->submit($form, compact('email', 'username', 'password'));
    }

    private function logIn(string $email, string $password): void
    {
        $form = $this->client->request('GET', '/login')->filter('form')->form();
        $this->client->submit($form, ['_username' => $email, '_password' => $password]);
    }
}
