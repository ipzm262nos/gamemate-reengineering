<?php

namespace App\Form\Data;

use App\Entity\Game;
use App\Entity\Profile;
use App\Entity\User;
use App\Enum\SkillLevel;
use Symfony\Component\Validator\Constraints as Assert;

class ProfileData
{
    #[Assert\NotBlank(message: 'Вкажіть нікнейм.')]
    #[Assert\Length(max: 50, maxMessage: 'Нікнейм не може бути довшим за {{ limit }} символів.')]
    public ?string $nickname = null;

    #[Assert\NotNull(message: 'Оберіть рівень гри.')]
    public ?SkillLevel $skillLevel = SkillLevel::Beginner;

    #[Assert\Length(max: 2000, maxMessage: 'Біографія не може бути довшою за {{ limit }} символів.')]
    public ?string $bio = null;

    /** @var iterable<Game> */
    public iterable $favoriteGames = [];

    public static function fromUser(User $user): self
    {
        $data = new self();
        $data->nickname = $user->getDisplayName();
        if ($profile = $user->getProfile()) {
            $data->skillLevel = $profile->getSkillLevel();
            $data->bio = $profile->getBio();
            $data->favoriteGames = $profile->getFavoriteGames()->toArray();
        }

        return $data;
    }

    public function applyTo(Profile $profile): void
    {
        $profile->setNickname((string) $this->nickname)
            ->setSkillLevel($this->skillLevel ?? SkillLevel::Beginner)
            ->setBio($this->bio);

        $profile->getFavoriteGames()->clear();
        foreach ($this->favoriteGames as $game) {
            $profile->addFavoriteGame($game);
        }
    }
}
