<?php

namespace App\Entity;

use App\Enum\SkillLevel;
use App\Repository\ProfileRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProfileRepository::class)]
class Profile
{
    #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private string $nickname;

    #[ORM\Column(length: 20, enumType: SkillLevel::class)]
    private SkillLevel $skillLevel;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bio = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToOne(inversedBy: 'profile')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    /** @var Collection<int, Game> */
    #[ORM\ManyToMany(targetEntity: Game::class)]
    private Collection $favoriteGames;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->favoriteGames = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getNickname(): string { return $this->nickname; }
    public function setNickname(string $n): self { $this->nickname = $n; return $this; }
    public function getSkillLevel(): SkillLevel { return $this->skillLevel; }
    public function setSkillLevel(SkillLevel $s): self { $this->skillLevel = $s; return $this; }
    public function getBio(): ?string { return $this->bio; }
    public function setBio(?string $b): self { $this->bio = $b; return $this; }
    public function getUser(): User { return $this->user; }
    public function setUser(User $u): self { $this->user = $u; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, Game> */
    public function getFavoriteGames(): Collection { return $this->favoriteGames; }

    public function addFavoriteGame(Game $game): self
    {
        if (!$this->favoriteGames->contains($game)) {
            $this->favoriteGames->add($game);
        }
        return $this;
    }

    public function removeFavoriteGame(Game $game): self
    {
        $this->favoriteGames->removeElement($game);
        return $this;
    }
}
