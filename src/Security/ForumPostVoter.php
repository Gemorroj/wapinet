<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\ForumPost;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ForumPostVoter extends Voter
{
    public const string EDIT = 'EDIT';
    public const string DELETE = 'DELETE';

    public function __construct(private readonly AccessDecisionManagerInterface $decisionManager)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::EDIT, self::DELETE], true) && $subject instanceof ForumPost;
    }

    public function supportsType(string $subjectType): bool
    {
        return \is_a($subjectType, ForumPost::class, true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        if (null !== $subject->getUser() && $subject->getUser()->getId() === $user->getId()) {
            return true;
        }

        return $this->decisionManager->decide($token, ['ROLE_ADMIN']);
    }
}
