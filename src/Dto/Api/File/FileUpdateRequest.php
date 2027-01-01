<?php

namespace App\Dto\Api\File;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final readonly class FileUpdateRequest
{
    /**
     * @param list<string>|null $tags
     */
    public function __construct(
        #[Assert\Length(max: 5000)]
        public ?string $description = null,
        #[Assert\Count(max: 30)]
        #[Assert\All([
            new Assert\Type('string'),
            new Assert\Length(max: 255),
        ])]
        public ?array $tags = null,
        #[Assert\Length(max: 100)]
        public ?string $password = null,
        #[Assert\File(maxSize: '50M')]
        #[OA\Property(type: 'string', format: 'binary', nullable: true)]
        public ?UploadedFile $file = null,
        #[Assert\Url(requireTld: true)]
        #[OA\Property(type: 'string', format: 'uri', nullable: true)]
        public ?string $url = null,
        public ?bool $hidden = null,
    ) {
    }

    #[Assert\Callback]
    public function validatePassword(ExecutionContextInterface $context): void
    {
        if (null === $this->password || '' === $this->password) {
            return;
        }

        if (\mb_strlen($this->password) < 6) {
            $context->buildViolation('Пароль должен быть не короче 6 символов.')
                ->atPath('password')
                ->addViolation();
        }
    }
}
