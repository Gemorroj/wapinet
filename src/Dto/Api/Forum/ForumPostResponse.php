<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use App\Dto\Api\User\UserSummary;

final readonly class ForumPostResponse
{
    /**
     * @param list<ForumAttachmentResponse> $attachments
     */
    public function __construct(
        public int $id,
        public int $topicId,
        public ?UserSummary $user,
        public string $avatarUrl,
        public bool $isOnline,
        public string $message,
        public string $messageHtml,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $updatedAt,
        public array $attachments,
        public bool $canEdit,
        public bool $canDelete,
    ) {
    }
}
