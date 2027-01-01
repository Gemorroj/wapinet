<?php

namespace App\Service\Api\File;

use App\Entity\File;
use App\Exception\PublicHttpException;
use App\Security\FileVoter;
use App\Service\Api\RateLimitKey;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final readonly class FileAccess
{
    public function __construct(
        private Security $security,
        private PasswordHasherFactoryInterface $passwordHasherFactory,
        #[Autowire(service: 'limiter.api_file_password')]
        private RateLimiterFactoryInterface $passwordLimiter,
    ) {
    }

    public function assertCanAccess(File $file, Request $request): void
    {
        $privileged = $this->security->isGranted(FileVoter::VIEW, $file);

        if ($file->isHidden() && !$privileged) {
            throw new PublicHttpException(404, 'Файл не найден.');
        }

        if (null === $file->getPassword() || $privileged) {
            return;
        }

        $password = \rawurldecode((string) $request->headers->get('X-File-Password', ''));

        if ('' === $password) {
            throw new PublicHttpException(403, 'Для доступа к файлу требуется пароль.');
        }

        $limit = $this->passwordLimiter->create(RateLimitKey::ip($request).':file:'.$file->getId())->consume();

        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(\max(0, $limit->getRetryAfter()->getTimestamp() - \time()));
        }

        $hasher = $this->passwordHasherFactory->getPasswordHasher($file);

        if (!$hasher->verify($file->getPassword(), $password)) {
            throw new PublicHttpException(403, 'Неверный пароль к файлу.');
        }
    }
}
