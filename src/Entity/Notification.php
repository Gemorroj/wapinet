<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\NotificationSource;
use App\Enum\NotificationType;
use App\Repository\NotificationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table]
#[ORM\Index(name: 'notification_user_created_idx', columns: ['user_id', 'created_at'])]
#[ORM\Index(name: 'notification_user_read_idx', columns: ['user_id', 'read_at'])]
#[ORM\Index(name: 'notification_source_idx', columns: ['source_type', 'source_id'])]
#[ORM\UniqueConstraint(name: 'notification_user_dedupe_idx', columns: ['user_id', 'dedupe_key'])]
#[ORM\Entity(repositoryClass: NotificationRepository::class)]
class Notification
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: 'integer', nullable: false)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: 'enum', enumType: NotificationType::class, nullable: false)]
    private NotificationType $type;

    #[ORM\Column(type: 'enum', enumType: NotificationSource::class, nullable: true)]
    private ?NotificationSource $sourceType = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $sourceId = null;

    #[ORM\Column(type: 'string', length: 128, nullable: true)]
    private ?string $dedupeKey = null;

    #[ORM\Column(type: 'string', length: 255, nullable: false)]
    private string $subject;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $url = null;

    #[ORM\Column(type: 'string', length: 180, nullable: true)]
    private ?string $actor = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $readAt = null;

    public function __construct(User $user, NotificationType $type, string $subject, ?string $url = null, ?string $actor = null)
    {
        $this->user = $user;
        $this->type = $type;
        $this->subject = \mb_substr($subject, 0, 255, 'UTF-8');
        $this->url = $url;
        $this->actor = $actor;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getType(): NotificationType
    {
        return $this->type;
    }

    public function getSourceType(): ?NotificationSource
    {
        return $this->sourceType;
    }

    public function getSourceId(): ?int
    {
        return $this->sourceId;
    }

    public function setSource(?NotificationSource $sourceType, ?int $sourceId): self
    {
        $this->sourceType = $sourceType;
        $this->sourceId = $sourceId;

        return $this;
    }

    public function getDedupeKey(): ?string
    {
        return $this->dedupeKey;
    }

    public function setDedupeKey(?string $dedupeKey): self
    {
        $this->dedupeKey = $dedupeKey;

        return $this;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getActor(): ?string
    {
        return $this->actor;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getReadAt(): ?\DateTimeImmutable
    {
        return $this->readAt;
    }

    public function markRead(): self
    {
        if (null === $this->readAt) {
            $this->readAt = new \DateTimeImmutable();
        }

        return $this;
    }
}
