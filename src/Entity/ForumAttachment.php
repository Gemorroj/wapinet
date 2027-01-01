<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\FileMime;
use App\Repository\ForumAttachmentRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File as BaseFile;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[Vich\Uploadable]
#[ORM\Table]
#[ORM\Index(name: 'forum_attachment_post_idx', columns: ['post_id'])]
#[ORM\Entity(repositoryClass: ForumAttachmentRepository::class)]
class ForumAttachment
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: 'integer', nullable: false)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ForumPost::class)]
    #[ORM\JoinColumn(referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ForumPost $post;

    #[ORM\Column(type: 'string', length: 255, nullable: false)]
    private string $originalName = '';

    #[ORM\Column(type: 'string', length: 255, nullable: false)]
    private string $fileName = '';

    #[ORM\Column(type: 'string', length: 128, nullable: false)]
    private string $mimeType = 'application/octet-stream';

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $fileSize = 0;

    #[Vich\UploadableField(mapping: 'forum_attachment', fileNameProperty: 'fileName', size: 'fileSize')]
    private ?BaseFile $file = null;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $downloads = 0;

    #[ORM\Column(type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $createdAt;

    /**
     * PunBB identifier, used only by app:forum:migrate for idempotent re-runs.
     * Can be dropped after the legacy forum is decommissioned.
     */
    #[ORM\Column(type: 'integer', nullable: true, unique: true)]
    private ?int $legacyId = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPost(): ForumPost
    {
        return $this->post;
    }

    public function setPost(ForumPost $post): self
    {
        $this->post = $post;

        return $this;
    }

    public function getOriginalName(): string
    {
        return $this->originalName;
    }

    public function setOriginalName(string $originalName): self
    {
        $this->originalName = $originalName;

        return $this;
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function setFileName(string $fileName): self
    {
        $this->fileName = $fileName;

        return $this;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function setMimeType(string $mimeType): self
    {
        $this->mimeType = '' !== $mimeType ? $mimeType : 'application/octet-stream';

        return $this;
    }

    public function getFileSize(): int
    {
        return $this->fileSize;
    }

    public function setFileSize(int $fileSize): self
    {
        $this->fileSize = $fileSize;

        return $this;
    }

    public function isPreviewable(): bool
    {
        return \in_array(\strtolower($this->mimeType), FileMime::IMAGE_THUMBNAIL, true);
    }

    public function getFile(): ?BaseFile
    {
        return $this->file;
    }

    public function setFile(?BaseFile $file): self
    {
        $this->file = $file;

        return $this;
    }

    public function getDownloads(): int
    {
        return $this->downloads;
    }

    public function setDownloads(int $downloads): self
    {
        $this->downloads = $downloads;

        return $this;
    }

    public function incrementDownloads(): self
    {
        ++$this->downloads;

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
