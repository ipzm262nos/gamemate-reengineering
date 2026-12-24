<?php

namespace App\Form\Data;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['email'], entityClass: User::class, message: 'Цей email вже зареєстрований.')]
#[UniqueEntity(fields: ['username'], entityClass: User::class, message: 'Цей нікнейм вже зайнятий.')]
class RegistrationData
{
    #[Assert\NotBlank(message: 'Вкажіть email.')]
    #[Assert\Email(message: 'Некоректний email.')]
    #[Assert\Length(max: 180, maxMessage: 'Email не може бути довшим за {{ limit }} символів.')]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Вкажіть ім\'я користувача.')]
    #[Assert\Length(max: 50, maxMessage: 'Ім\'я не може бути довшим за {{ limit }} символів.')]
    public ?string $username = null;

    #[Assert\NotBlank(message: 'Вкажіть пароль.')]
    #[Assert\Length(min: 6, max: 4096, minMessage: 'Пароль повинен містити щонайменше {{ limit }} символів.', maxMessage: 'Пароль задовгий.')]
    public ?string $password = null;
}
