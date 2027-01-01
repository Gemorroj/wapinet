<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\ForumPostCreatedMessage;
use App\Repository\ForumPostRepository;
use App\Repository\ForumSubscriptionRepository;
use App\Repository\NotificationRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class ForumPostCreatedHandler
{
    public function __construct(
        private ForumPostRepository $postRepository,
        private ForumSubscriptionRepository $subscriptionRepository,
        private NotificationRepository $notificationRepository,
    ) {
    }

    public function __invoke(ForumPostCreatedMessage $message): void
    {
        $post = $this->postRepository->find($message->postId);

        if (null === $post) {
            return;
        }

        $topic = $post->getTopic();
        $topicId = (int) $topic->getId();
        $subscriberIds = $this->subscriptionRepository->findSubscriberIds($topic);
        $authorId = $post->getUser()?->getId();

        if (null !== $authorId) {
            $subscriberIds = \array_values(\array_filter(
                $subscriberIds,
                static fn (int $userId): bool => $userId !== $authorId,
            ));
        }

        $this->notificationRepository->upsertForumReplies(
            $subscriberIds,
            $topicId,
            'Ответ в теме «'.$topic->getSubject().'»',
            '/forum/topic/'.$topicId.'?post='.(int) $post->getId(),
            $post->getUser()?->getUsername(),
        );
    }
}
