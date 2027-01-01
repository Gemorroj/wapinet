<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\File;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class FileVoter extends Voter
{
    public const string DELETE = 'DELETE';
    public const string EDIT = 'EDIT';
    public const string VIEW = 'VIEW';

    public function __construct(private readonly AccessDecisionManagerInterface $decisionManager)
    {
    }

    protected function supports(string $attribute, $subject): bool
    {
        if (!\in_array($attribute, [self::DELETE, self::EDIT, self::VIEW], true)) {
            return false;
        }

        if (!$subject instanceof File) {
            return false;
        }

        return true;
    }

    public function supportsType(string $subjectType): bool
    {
        return \is_a($subjectType, File::class, true);
    }

    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $owner = $subject->getUser();

        if (null !== $owner && null !== $user->getId() && $user->getId() === $owner->getId()) {
            return true;
        }

        if ($this->decisionManager->decide($token, ['ROLE_ADMIN'])) {
            return true;
        }

        return false;
    }
}
