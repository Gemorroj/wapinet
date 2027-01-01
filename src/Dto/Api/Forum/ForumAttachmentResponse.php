<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

final readonly class ForumAttachmentResponse
{
    public function __construct(
        public int $id,
        public string $originalName,
        public string $mimeType,
        public int $fileSize,
        public int $downloads,
        public string $url,
        public ?string $previewUrl,
    ) {
    }
}
