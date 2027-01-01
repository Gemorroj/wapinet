<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ForumTopicRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table]
#[ORM\Index(name: 'forum_topic_forum_idx', columns: ['forum_id'])]
#[ORM\Index(name: 'forum_topic_last_post_idx', columns: ['last_post_at'])]
#[ORM\Entity(repositoryClass: ForumTopicRepository::class)]
class ForumTopic
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: 'integer', nullable: false)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Forum::class)]
    #[ORM\JoinColumn(referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Forum $forum;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(type: 'string', length: 255, nullable: false)]
    private string $subject = '';

    #[ORM\Column(type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $lastPostAt;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $closed = false;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $sticky = false;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $views = 0;

    /**
     * PunBB identifier, used only by app:forum:migrate for idempotent re-runs.
     * Can be dropped after the legacy forum is decommissioned.
     */
    #[ORM\Column(type: 'integer', nullable: true, unique: true)]
    private ?int $legacyId = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->lastPostAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getForum(): Forum
    {
        return $this->forum;
    }

    public function setForum(Forum $forum): self
    {
        $this->forum = $forum;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getLastPostAt(): \DateTimeImmutable
    {
        return $this->lastPostAt;
    }

    public function setLastPostAt(\DateTimeImmutable $lastPostAt): self
    {
        $this->lastPostAt = $lastPostAt;

        return $this;
    }

    public function isClosed(): bool
    {
        return $this->closed;
    }

    public function setClosed(bool $closed): self
    {
        $this->closed = $closed;

        return $this;
    }

    public function isSticky(): bool
    {
        return $this->sticky;
    }

    public function setSticky(bool $sticky): self
    {
        $this->sticky = $sticky;

        return $this;
    }

    public function getViews(): int
    {
        return $this->views;
    }

    public function setViews(int $views): self
    {
        $this->views = $views;

        return $this;
    }

    public function getLegacyId(): ?int
    {
        return $this->legacyId;
    }

    public function setLegacyId(?int $legacyId): self
    {
        $this->legacyId = $legacyId;

        return $this;
    }
}
