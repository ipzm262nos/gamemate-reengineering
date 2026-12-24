<?php

namespace App\Form\Data;

use App\Entity\Game;
use App\Entity\Genre;
use App\Enum\SkillLevel;

class LobbyFilterData
{
    public ?Game $game = null;
    public ?Genre $genre = null;
    public ?SkillLevel $skill = null;
    public bool $free = false;
}
