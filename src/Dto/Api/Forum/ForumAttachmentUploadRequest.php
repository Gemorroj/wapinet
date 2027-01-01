<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final readonly class ForumAttachmentUploadRequest
{
    public function __construct(
        #[Assert\File(maxSize: '20M')]
        #[OA\Property(type: 'string', format: 'binary', nullable: true)]
        public ?UploadedFile $file = null,
        #[Assert\Length(max: 2048)]
        #[Assert\Url(requireTld: true)]
        #[OA\Property(type: 'string', format: 'uri', nullable: true)]
        public ?string $url = null,
    ) {
    }

    #[Assert\Callback]
    public function validateSource(ExecutionContextInterface $context): void
    {
        $hasFile = null !== $this->file;
        $hasUrl = null !== $this->url && '' !== \trim($this->url);

        if (!$hasFile && !$hasUrl) {
            $context->buildViolation('Укажите файл или ссылку.')->atPath('file')->addViolation();

            return;
        }

        if ($hasFile && $hasUrl) {
            $context->buildViolation('Укажите только файл или только ссылку.')->atPath('file')->addViolation();
        }
    }
}
