<?php

namespace App\Form\Data;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['username'], entityClass: User::class, identifierFieldNames: ['id'], message: 'Цей нікнейм вже зайнятий.')]
class UserEditData
{
    public const ASSIGNABLE_ROLES = ['ROLE_MODERATOR', 'ROLE_ADMIN'];

    public ?int $id = null;

    #[Assert\NotBlank(message: 'Вкажіть ім\'я користувача.')]
    #[Assert\Length(max: 50, maxMessage: 'Ім\'я не може бути довшим за {{ limit }} символів.')]
    public ?string $username = null;

    /** @var list<string> */
    public array $roles = [];

    public bool $blocked = false;

    public static function fromUser(User $user): self
    {
        $data = new self();
        $data->id = $user->getId();
        $data->username = $user->getUsername();
        $data->roles = array_values(array_intersect(self::ASSIGNABLE_ROLES, $user->getRoles()));
        $data->blocked = $user->isBlocked();

        return $data;
    }

    public function applyTo(User $user): void
    {
        $user->setUsername((string) $this->username)
            ->setRoles([...$this->roles, 'ROLE_USER', 'ROLE_PLAYER'])
            ->setBlocked($this->blocked);
    }
}
