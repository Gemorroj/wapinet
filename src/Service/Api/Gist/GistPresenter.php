<?php

declare(strict_types=1);

namespace App\Service\Api\Gist;

use App\Dto\Api\Gist\GistListItem;
use App\Dto\Api\Gist\GistResponse;
use App\Dto\Api\User\UserSummary;
use App\Entity\Gist;
use App\Security\GistVoter;
use App\Service\Api\User\UserAvatar;
use App\Service\Bbcode;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final readonly class GistPresenter
{
    public function __construct(
        private Bbcode $bbcode,
        private UserAvatar $userAvatar,
        private AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    public function toListItem(Gist $gist): GistListItem
    {
        $user = $gist->getUser();

        return new GistListItem(
            (int) $gist->getId(),
            $gist->getSubject(),
            $gist->getCreatedAt(),
            $gist->getUpdatedAt(),
            UserSummary::fromUser($user),
            $this->userAvatar->url($user),
            $this->userAvatar->isOnline($user),
            $this->authorizationChecker->isGranted(GistVoter::EDIT, $gist),
            $this->authorizationChecker->isGranted(GistVoter::DELETE, $gist),
        );
    }

    public function toResponse(Gist $gist): GistResponse
    {
        $user = $gist->getUser();

        return new GistResponse(
            (int) $gist->getId(),
            $gist->getSubject(),
            $gist->getBody(),
            $this->bbcode->render($gist->getBody()),
            $gist->getCreatedAt(),
            $gist->getUpdatedAt(),
            UserSummary::fromUser($user),
            $this->userAvatar->url($user),
            $this->userAvatar->isOnline($user),
            $this->authorizationChecker->isGranted(GistVoter::EDIT, $gist),
            $this->authorizationChecker->isGranted(GistVoter::DELETE, $gist),
        );
    }
}
