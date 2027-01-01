<?php

declare(strict_types=1);

namespace App\Service\Api\User;

use App\Dto\Api\User\AdminUserListItem;
use App\Dto\Api\User\AdminUserResponse;
use App\Dto\Api\User\UserCounters;
use App\Dto\Api\User\UserListItem;
use App\Dto\Api\User\UserProfileResponse;
use App\Entity\User;
use App\Repository\FileRepository;
use App\Repository\ForumPostRepository;
use App\Repository\ForumTopicRepository;
use App\Repository\GistRepository;
use App\Repository\UserFriendRepository;
use App\Service\Bbcode;
use App\Service\Vk;

final readonly class UserPresenter
{
    public function __construct(
        private FileRepository $fileRepository,
        private GistRepository $gistRepository,
        private ForumTopicRepository $forumTopicRepository,
        private ForumPostRepository $forumPostRepository,
        private UserFriendRepository $friendRepository,
        private Bbcode $bbcode,
        private Vk $vk,
        private UserAvatar $userAvatar,
    ) {
    }

    public function listItem(User $user): UserListItem
    {
        return new UserListItem(
            (int) $user->getId(),
            $user->getUsername(),
            $this->userAvatar->url($user),
            $this->userAvatar->isOnline($user),
        );
    }

    public function adminListItem(User $user): AdminUserListItem
    {
        return new AdminUserListItem(
            (int) $user->getId(),
            $user->getUsername(),
            $user->getEmail(),
            $user->isAdmin(),
            $user->isEnabled(),
            $user->getCreatedAt(),
            $user->getLastActivity(),
        );
    }

    public function adminUser(User $user): AdminUserResponse
    {
        return new AdminUserResponse(
            (int) $user->getId(),
            $user->getUsername(),
            $user->getEmail(),
            $user->isAdmin(),
            $user->isEnabled(),
            $user->getSex(),
            $user->getBirthday()?->format('Y-m-d'),
            $user->getInfo(),
            $user->getTimezone(),
            $user->getCountry(),
            $user->getVk(),
            $user->getCreatedAt(),
            $user->getUpdatedAt(),
            $user->getLastActivity(),
        );
    }

    public function profile(User $user, ?User $viewer, bool $withVk = true): UserProfileResponse
    {
        $info = $user->getInfo();
        $canSeeEmail = null !== $viewer && ($viewer->getId() === $user->getId() || $viewer->isAdmin());

        return new UserProfileResponse(
            (int) $user->getId(),
            $user->getUsername(),
            $canSeeEmail ? $user->getEmail() : null,
            $this->userAvatar->url($user, 200),
            $this->userAvatar->isOnline($user),
            $user->getSex(),
            $user->getBirthday()?->format('Y-m-d'),
            $user->getCountry(),
            $user->getCountryName(),
            $user->getTimezone(),
            $this->toImmutable($user->getCreatedAt()),
            null !== $user->getLastActivity() ? $this->toImmutable($user->getLastActivity()) : null,
            $user->getVk(),
            $info,
            null !== $info ? $this->bbcode->render($info) : null,
            null !== $viewer && null !== $this->friendRepository->getFriend($viewer, $user),
            null !== $viewer && $viewer->getId() === $user->getId(),
            new UserCounters(
                $this->fileRepository->countUser($user),
                $this->gistRepository->countUser($user),
                $this->forumTopicRepository->countByUser($user),
                $this->forumPostRepository->countByUser($user),
                $this->friendRepository->getFriendsCount($user),
            ),
            $withVk ? $this->vk->profile($user->getVk()) : null,
        );
    }

    private function toImmutable(\DateTimeInterface $dateTime): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromInterface($dateTime);
    }
}
