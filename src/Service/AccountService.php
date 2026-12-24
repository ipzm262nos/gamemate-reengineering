<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Створення та видалення облікових записів. */
class AccountService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly UserRepository $users,
        private readonly RatingService $ratings,
    ) {}

    public function register(string $email, string $username, string $password): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setUsername($username)
            ->setRoles(['ROLE_USER', 'ROLE_PLAYER']);
        $user->setPassword($this->hasher->hashPassword($user, $password));

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /** Кімнати, повідомлення й відгуки видаляє база (ON DELETE CASCADE), рейтинги треба перерахувати. */
    public function delete(User $user): void
    {
        $ratedPlayers = $this->users->findRatedBy($user);
        $this->em->remove($user);
        $this->em->flush();

        foreach ($ratedPlayers as $player) {
            $this->ratings->recalcUserRating($player);
        }
    }
}
