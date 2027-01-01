<?php

declare(strict_types=1);

namespace App\Service\Api\User;

use App\Dto\Api\User\AdminUserUpdateRequest;
use App\Dto\Api\User\ProfileUpdateRequest;
use App\Dto\Api\User\RegisterRequest;
use App\Dto\Api\User\SubscriberUpdateRequest;
use App\Entity\File;
use App\Entity\Gist;
use App\Entity\User;
use App\Entity\UserFriend;
use App\Entity\UserSubscriber;
use App\Enum\NotificationSource;
use App\Exception\PublicHttpException;
use App\Message\FriendAddMessage;
use App\Message\FriendDeleteMessage;
use App\Repository\ApiTokenRepository;
use App\Repository\NotificationRepository;
use App\Repository\UserFriendRepository;
use App\Repository\UserRepository;
use App\Service\Captcha\CaptchaUnavailableException;
use App\Service\Captcha\CaptchaVerifierInterface;
use App\Service\FileManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final readonly class UserService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private ApiTokenRepository $apiTokenRepository,
        private UserFriendRepository $friendRepository,
        private NotificationRepository $notificationRepository,
        private PasswordHasherFactoryInterface $passwordHasherFactory,
        private CaptchaVerifierInterface $captchaVerifier,
        private MessageBusInterface $messageBus,
        private FileManager $fileManager,
    ) {
    }

    public function register(RegisterRequest $payload, Request $request): User
    {
        try {
            $captchaValid = $this->captchaVerifier->verify($payload->captchaToken ?? '', $request->getClientIp());
        } catch (CaptchaUnavailableException $exception) {
            throw new PublicHttpException(503, 'Captcha service is unavailable.', $exception);
        }

        if (!$captchaValid) {
            throw new PublicHttpException(403, 'Captcha verification failed.');
        }

        $username = \trim($payload->username);

        if (null !== $this->userRepository->findOneBy(['username' => $username])) {
            throw new PublicHttpException(422, 'Пользователь с таким username уже зарегистрирован.');
        }

        if (null !== $this->userRepository->findOneBy(['email' => $payload->email])) {
            throw new PublicHttpException(422, 'Пользователь с таким email уже зарегистрирован.');
        }

        $user = new User();
        $user->setUsername($username);
        $user->setEmail($payload->email);
        $user->setPlainPassword($payload->password);
        $user->makeEncodedPassword($this->passwordHasherFactory);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function updateProfile(User $user, ProfileUpdateRequest $payload): User
    {
        $this->applyProfile($user, $payload);
        $this->entityManager->flush();

        return $user;
    }

    public function update(User $user, AdminUserUpdateRequest $payload, User $currentUser): User
    {
        if ($currentUser->getId() === $user->getId() && (!$payload->enabled || !$payload->admin)) {
            throw new PublicHttpException(422, 'Нельзя отключить или снять права администратора у собственной учётной записи.');
        }

        $username = \trim($payload->username);
        $email = \trim($payload->email);

        if (null !== ($existing = $this->userRepository->findOneBy(['username' => $username])) && $existing !== $user) {
            throw new PublicHttpException(409, 'Пользователь с таким username уже существует.');
        }

        if (null !== ($existing = $this->userRepository->findOneBy(['email' => $email])) && $existing !== $user) {
            throw new PublicHttpException(409, 'Пользователь с таким email уже существует.');
        }

        $user->setUsername($username);
        $user->setEmail($email);
        $user->setEnabled($payload->enabled);
        $user->setAdmin($payload->admin);

        if (null !== $payload->password && '' !== $payload->password) {
            $user->setPlainPassword($payload->password);
            $user->makeEncodedPassword($this->passwordHasherFactory);

            foreach ($this->apiTokenRepository->findBy(['user' => $user]) as $apiToken) {
                $this->entityManager->remove($apiToken);
            }
        }

        $this->applyProfile($user, $payload);

        $this->entityManager->flush();

        return $user;
    }

    public function delete(User $user, User $currentUser): void
    {
        if ($currentUser->getId() === $user->getId()) {
            throw new PublicHttpException(422, 'Нельзя удалить собственную учётную запись.');
        }

        $userId = (int) $user->getId();
        $files = $this->entityManager->getRepository(File::class)->findBy(['user' => $user]);
        $gists = $this->entityManager->getRepository(Gist::class)->findBy(['user' => $user]);
        $fileIds = \array_map(static fn (File $file): int => (int) $file->getId(), $files);
        $gistIds = \array_map(static fn (Gist $gist): int => (int) $gist->getId(), $gists);
        $oldFiles = \array_map(static fn (File $file): File => clone $file, $files);

        $this->entityManager->wrapInTransaction(function () use ($user, $userId, $files, $gists, $fileIds, $gistIds): void {
            foreach ($fileIds as $fileId) {
                $this->notificationRepository->deleteBySource(NotificationSource::File, $fileId);
            }

            foreach ($gistIds as $gistId) {
                $this->notificationRepository->deleteBySource(NotificationSource::Gist, $gistId);
            }

            foreach ($files as $file) {
                $this->entityManager->remove($file);
            }

            foreach ($gists as $gist) {
                $this->entityManager->remove($gist);
            }

            $this->notificationRepository->deleteBySource(NotificationSource::User, $userId);
            $this->entityManager->remove($user);
            $this->entityManager->flush();
        });

        foreach ($oldFiles as $oldFile) {
            $this->fileManager->cleanupFile($oldFile);
        }
    }

    public function updateSubscriber(User $user, SubscriberUpdateRequest $payload): void
    {
        $subscriber = $user->getSubscriber() ?? new UserSubscriber();
        $subscriber->setEmailNews($payload->emailNews);
        $user->setSubscriber($subscriber);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }

    public function addFriend(User $user, User $friend): void
    {
        if ($user->getId() === $friend->getId()) {
            throw new PublicHttpException(422, 'Нельзя добавить себя в друзья.');
        }

        if (null !== $this->friendRepository->getFriend($user, $friend)) {
            throw new PublicHttpException(409, 'Пользователь уже в друзьях.');
        }

        $userFriend = new UserFriend();
        $userFriend->setUser($user);
        $userFriend->setFriend($friend);
        $user->getFriends()->add($userFriend);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new FriendAddMessage((int) $user->getId(), (int) $friend->getId()));
    }

    public function removeFriend(User $user, User $friend): void
    {
        $userFriend = $this->friendRepository->getFriend($user, $friend);

        if (null === $userFriend) {
            throw new PublicHttpException(409, 'Пользователь не в друзьях.');
        }

        $user->getFriends()->removeElement($userFriend);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new FriendDeleteMessage((int) $user->getId(), (int) $friend->getId()));
    }

    private function applyProfile(User $user, ProfileUpdateRequest|AdminUserUpdateRequest $payload): void
    {
        $user->setSex($payload->sex);
        $user->setBirthday(null !== $payload->birthday && '' !== \trim($payload->birthday) ? new \DateTimeImmutable($payload->birthday) : null);
        $user->setTimezone($payload->timezone);
        $user->setCountry($payload->country);
        $user->setVk(self::nullable($payload->vk));
        $user->setInfo(self::nullable($payload->info));
        $user->setUpdatedAtValue();
    }

    private static function nullable(?string $value): ?string
    {
        return null !== $value && '' !== \trim($value) ? \trim($value) : null;
    }
}
