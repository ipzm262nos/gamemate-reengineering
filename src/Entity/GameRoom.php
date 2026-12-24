<?php

namespace App\Entity;

use App\Repository\GameRoomRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GameRoomRepository::class)]
#[ORM\Index(name: 'idx_game_room_status', columns: ['status'])]
class GameRoom
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $roomCode;

    #[ORM\Column]
    private int $maxPlayers;

    #[ORM\Column(length: 20)]
    private string $status;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $owner;

    #[ORM\ManyToMany(targetEntity: User::class)]
    private Collection $participants;

    #[ORM\OneToOne(mappedBy: 'room', targetEntity: Chat::class, cascade: ['persist', 'remove'])]
    private ?Chat $chat = null;

    public function __construct() {
        $this->participants = new ArrayCollection();
        $this->status = self::STATUS_OPEN;
    }

    public function getId(): ?int { return $this->id; }
    public function getRoomCode(): string { return $this->roomCode; }
    public function setRoomCode(string $c): self { $this->roomCode = $c; return $this; }
    public function getMaxPlayers(): int { return $this->maxPlayers; }
    public function setMaxPlayers(int $m): self { $this->maxPlayers = $m; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $s): self { $this->status = $s; return $this; }
    public function getGame(): Game { return $this->game; }
    public function setGame(Game $g): self { $this->game = $g; return $this; }
    public function getOwner(): User { return $this->owner; }
    public function setOwner(User $o): self { $this->owner = $o; return $this; }
    public function getParticipants(): Collection { return $this->participants; }
    public function addParticipant(User $u): self {
        if (!$this->participants->contains($u)) $this->participants->add($u);
        return $this;
    }
    public function removeParticipant(User $u): self {
        $this->participants->removeElement($u);
        return $this;
    }
    public function getChat(): ?Chat { return $this->chat; }
    public function setChat(?Chat $c): self {
        $this->chat = $c;
        if ($c && $c->getRoom() !== $this) $c->setRoom($this);
        return $this;
    }
}
