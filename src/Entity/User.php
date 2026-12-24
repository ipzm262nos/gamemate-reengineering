<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column(length: 50, unique: true)]
    private string $username;

    #[ORM\Column]
    private string $password;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $blocked = false;

    #[ORM\Column(type: 'float', options: ['default' => '5'])]
    private float $rating = 5.0;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: Profile::class, cascade: ['persist', 'remove'])]
    private ?Profile $profile = null;

    public function isBlocked(): bool { return $this->blocked; }
    public function setBlocked(bool $b): self { $this->blocked = $b; return $this; }
    public function getUserIdentifier(): string { return $this->email; }

    public function getRoles(): array {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        return array_values(array_unique($roles));
    }

    /** @param string[] $roles */
    public function setRoles(array $roles): self {
        $this->roles = array_values(array_unique($roles));
        return $this;
    }

    public function getRating(): float {
        return $this->rating;
    }

    public function setRating(?float $rating): self
    {
        $this->rating = $rating !== null ? (float)$rating : 5.0;
        return $this;
    }

    /** Викликається на кожному запиті: false завершує сесію, тож блокування діє одразу. */
    public function isEqualTo(UserInterface $user): bool
    {
        return $user instanceof self
            && !$user->isBlocked()
            && $user->getUserIdentifier() === $this->getUserIdentifier()
            && $user->getPassword() === $this->getPassword()
            && $user->getRoles() === $this->getRoles();
    }

    public function eraseCredentials(): void {}
    public function getId(): ?int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = $email; return $this; }
    public function getUsername(): string { return $this->username; }
    public function setUsername(string $username): self { $this->username = $username; return $this; }
    public function getPassword(): string { return $this->password; }
    public function setPassword(string $p): self { $this->password = $p; return $this; }
    public function getProfile(): ?Profile { return $this->profile; }
    public function setProfile(?Profile $p): self { $this->profile = $p; return $this; }

    public function getDisplayName(): string
    {
        return $this->profile?->getNickname() ?? $this->username;
    }
}
