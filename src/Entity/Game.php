<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Game
{
    #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $title;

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
    public function addGenre(Genre $g): self {
        if (!$this->genres->contains($g)) $this->genres->add($g);
        return $this;
    }
    public function removeGenre(Genre $g): self {
        $this->genres->removeElement($g);
        return $this;
    }
}
