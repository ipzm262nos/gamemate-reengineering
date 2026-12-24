<?php

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: GameRepository::class)]
class Game
{
    public const NO_GENRE = 'Без жанру';

    #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Вкажіть назву гри.')]
    #[Assert\Length(max: 255, maxMessage: 'Назва не може бути довшою за {{ limit }} символів.')]
    private string $title;

    /** @var Collection<int, Genre> */
    #[ORM\ManyToMany(targetEntity: Genre::class)]
    private Collection $genres;

    public function __construct() {
        $this->genres = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $t): self { $this->title = $t; return $this; }

    /** @return Collection<int, Genre> */
    public function getGenres(): Collection { return $this->genres; }
    public function getGenreNames(): string {
        return implode(', ', $this->genres->map(static fn (Genre $g): string => $g->getTitle())->toArray()) ?: self::NO_GENRE;
    }
    public function addGenre(Genre $g): self {
        if (!$this->genres->contains($g)) $this->genres->add($g);
        return $this;
    }
    public function removeGenre(Genre $g): self {
        $this->genres->removeElement($g);
        return $this;
    }
}
