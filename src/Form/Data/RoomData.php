<?php

namespace App\Form\Data;

use App\Entity\Game;
use App\Enum\SkillLevel;
use Symfony\Component\Validator\Constraints as Assert;

class RoomData
{
    #[Assert\NotNull(message: 'Оберіть гру.')]
    public ?Game $game = null;

    #[Assert\NotNull(message: 'Вкажіть кількість гравців.')]
    #[Assert\Range(notInRangeMessage: 'Ліміт: {{ min }}-{{ max }} гравців.', min: 2, max: 10)]
    public ?int $maxPlayers = 4;

    public ?SkillLevel $skillLevel = null;

    #[Assert\Length(max: 200, maxMessage: 'Опис не може бути довшим за {{ limit }} символів.')]
    public ?string $description = null;
}
