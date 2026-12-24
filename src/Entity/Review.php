<?php

namespace App\Entity;

use App\Repository\ReviewRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ORM\Index(name: 'idx_review_target_status', columns: ['target_id', 'status'])]
#[ORM\UniqueConstraint(name: 'uniq_review_author_target', columns: ['author_id', 'target_id'])]
#[ORM\Index(name: 'idx_review_status', columns: ['status'])]
class Review
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'text')]
    private string $text;

    #[ORM\Column]
    private int $score;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_PENDING;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $author;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $target;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $moderatedBy = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $moderatedAt = null;

    public function getId(): ?int { return $this->id; }
    public function getScore(): int { return $this->score; }
    public function setScore(int $s): self { $this->score = $s; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $s): self { $this->status = $s; return $this; }
    public function getText(): string { return $this->text; }
    public function setText(string $t): self { $this->text = $t; return $this; }
    public function getAuthor(): User { return $this->author; }
    public function setAuthor(User $a): self { $this->author = $a; return $this; }
    public function getTarget(): User { return $this->target; }
    public function setTarget(User $t): self { $this->target = $t; return $this; }
    public function getModeratedBy(): ?User { return $this->moderatedBy; }
    public function setModeratedBy(?User $u): self { $this->moderatedBy = $u; return $this; }
    public function getModeratedAt(): ?\DateTimeImmutable { return $this->moderatedAt; }
    public function setModeratedAt(?\DateTimeImmutable $d): self { $this->moderatedAt = $d; return $this; }
}
