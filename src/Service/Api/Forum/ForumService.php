<?php

declare(strict_types=1);

namespace App\Service\Api\Forum;

use App\Dto\Api\Forum\ForumPostCreateRequest;
use App\Dto\Api\Forum\ForumPostUpdateRequest;
use App\Dto\Api\Forum\ForumSaveRequest;
use App\Dto\Api\Forum\ForumTopicCreateRequest;
use App\Dto\Api\Forum\ForumTopicModerateRequest;
use App\Entity\Forum;
use App\Entity\ForumAttachment;
use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use App\Entity\User;
use App\Enum\NotificationSource;
use App\Exception\PublicHttpException;
use App\Message\ForumPostCreatedMessage;
use App\Repository\ForumAttachmentRepository;
use App\Repository\ForumPostRepository;
use App\Repository\ForumRepository;
use App\Repository\ForumSubscriptionRepository;
use App\Repository\NotificationRepository;
use App\Service\Api\File\RemoteFileFetcher;
use App\Service\FileManager;
use App\Service\MimeGuesser;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class ForumService
{
    private const int MAX_ATTACHMENTS = 5;
    private const int MAX_ATTACHMENT_SIZE = 20 * 1024 * 1024;
    private const string MAX_ATTACHMENTS_ERROR = 'К сообщению можно прикрепить не более '.self::MAX_ATTACHMENTS.' файлов.';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ForumRepository $forumRepository,
        private ForumPostRepository $postRepository,
        private ForumAttachmentRepository $attachmentRepository,
        private ForumSubscriptionRepository $subscriptionRepository,
        private NotificationRepository $notificationRepository,
        private MimeGuesser $mimeGuesser,
        private RemoteFileFetcher $remoteFileFetcher,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function createForum(ForumSaveRequest $payload): Forum
    {
        return $this->entityManager->wrapInTransaction(function () use ($payload): Forum {
            $forum = new Forum();
            $this->applyForum($forum, $payload);

            if (null === $payload->position) {
                $forum->setPosition($this->forumRepository->getNextPosition());
            }

            $this->entityManager->persist($forum);
            $this->entityManager->flush();

            return $forum;
        });
    }

    public function updateForum(Forum $forum, ForumSaveRequest $payload): Forum
    {
        return $this->entityManager->wrapInTransaction(function () use ($forum, $payload): Forum {
            $this->applyForum($forum, $payload);

            $this->entityManager->persist($forum);
            $this->entityManager->flush();

            return $forum;
        });
    }

    /**
     * @param list<int> $ids
     */
    public function reorderForums(array $ids): void
    {
        if (\count($ids) !== \count(\array_unique($ids))) {
            throw new PublicHttpException(422, 'Список разделов содержит повторы.');
        }

        $forums = $this->forumRepository->findBy([], ['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending]);
        $byId = [];

        foreach ($forums as $forum) {
            $byId[(int) $forum->getId()] = $forum;
        }

        foreach ($ids as $id) {
            if (!isset($byId[$id])) {
                throw new PublicHttpException(422, 'Раздел не найден.');
            }
        }

        $wanted = \array_fill_keys($ids, true);
        $ordered = \array_map(static fn (Forum $forum): int => (int) $forum->getId(), $forums);
        $slots = [];

        foreach ($ordered as $index => $id) {
            if (isset($wanted[$id])) {
                $slots[] = $index;
            }
        }

        foreach ($slots as $index => $slot) {
            $ordered[$slot] = $ids[$index];
        }

        $this->entityManager->wrapInTransaction(function () use ($byId, $ordered): void {
            foreach ($ordered as $position => $id) {
                $byId[$id]->setPosition($position);
            }

            $this->entityManager->flush();
        });
    }

    public function deleteForum(Forum $forum): void
    {
        $this->entityManager->wrapInTransaction(function () use ($forum): void {
            $this->removeAttachments($this->attachmentRepository->findByForum($forum));
            $this->notificationRepository->deleteForumTopicNotificationsByForum((int) $forum->getId());
            $this->entityManager->remove($forum);
            $this->entityManager->flush();
        });
    }

    public function createTopic(ForumTopicCreateRequest $payload, User $user, Request $request): ForumTopic
    {
        $forum = $this->forumRepository->find($payload->forumId);

        if (null === $forum) {
            throw new PublicHttpException(404, 'Раздел не найден.');
        }

        return $this->entityManager->wrapInTransaction(function () use ($forum, $payload, $user, $request): ForumTopic {
            $topic = new ForumTopic();
            $topic->setForum($forum);
            $topic->setUser($user);
            $topic->setSubject(\trim($payload->subject));

            $post = new ForumPost();
            $post->setTopic($topic);
            $post->setUser($user);
            $post->setMessage(\trim($payload->message));
            $post->setIp($request->getClientIp());
            $topic->setLastPostAt($post->getCreatedAt());

            $this->entityManager->persist($topic);
            $this->entityManager->persist($post);
            $this->entityManager->flush();
            $this->subscriptionRepository->subscribe($user, $topic);

            return $topic;
        });
    }

    public function createPost(ForumTopic $topic, ForumPostCreateRequest $payload, User $user, Request $request): ForumPost
    {
        if ($topic->isClosed()) {
            throw new PublicHttpException(422, 'Тема закрыта.');
        }

        $post = $this->entityManager->wrapInTransaction(function () use ($topic, $payload, $user, $request): ForumPost {
            $post = new ForumPost();
            $post->setTopic($topic);
            $post->setUser($user);
            $post->setMessage(\trim($payload->message));
            $post->setIp($request->getClientIp());
            $topic->setLastPostAt($post->getCreatedAt());

            $this->entityManager->persist($post);
            $this->entityManager->flush();
            $this->subscriptionRepository->subscribe($user, $topic);

            return $post;
        });

        $this->messageBus->dispatch(new ForumPostCreatedMessage((int) $post->getId()));

        return $post;
    }

    public function updatePost(ForumPost $post, ForumPostUpdateRequest $payload): void
    {
        $this->entityManager->wrapInTransaction(function () use ($post, $payload): void {
            $post->setMessage(\trim($payload->message));
            $post->touchUpdatedAt();

            $this->entityManager->persist($post);
            $this->entityManager->flush();
        });
    }

    public function deletePost(ForumPost $post): void
    {
        $topic = $post->getTopic();

        if ($this->postRepository->isFirstPost($post)) {
            if ($this->postRepository->count(['topic' => $topic]) > 1) {
                throw new PublicHttpException(422, 'Нельзя удалить первое сообщение темы с ответами. Удалить тему целиком может администратор.');
            }

            $this->deleteTopic($topic);

            return;
        }

        $this->entityManager->wrapInTransaction(function () use ($post, $topic): void {
            $this->removeAttachments($this->attachmentRepository->findByPost($post));
            $this->entityManager->remove($post);
            $this->entityManager->flush();

            $latest = $this->postRepository->getLatestPostAt($topic);

            if (null !== $latest) {
                $topic->setLastPostAt($latest);
                $this->entityManager->persist($topic);
                $this->entityManager->flush();
            }
        });
    }

    public function deleteTopic(ForumTopic $topic): void
    {
        $this->entityManager->wrapInTransaction(function () use ($topic): void {
            $this->removeAttachments($this->attachmentRepository->findByTopic($topic));
            $this->notificationRepository->deleteBySource(NotificationSource::ForumTopic, (int) $topic->getId());
            $this->entityManager->remove($topic);
            $this->entityManager->flush();
        });
    }

    public function moderateTopic(ForumTopic $topic, ForumTopicModerateRequest $payload): void
    {
        $forum = null;

        if (null !== $payload->forumId) {
            $forum = $this->forumRepository->find($payload->forumId);

            if (null === $forum) {
                throw new PublicHttpException(404, 'Раздел не найден.');
            }
        }

        $this->entityManager->wrapInTransaction(function () use ($topic, $payload, $forum): void {
            if (null !== $payload->closed) {
                $topic->setClosed($payload->closed);
            }

            if (null !== $payload->sticky) {
                $topic->setSticky($payload->sticky);
            }

            if (null !== $forum) {
                $topic->setForum($forum);
            }

            $this->entityManager->persist($topic);
            $this->entityManager->flush();
        });
    }

    public function incrementAttachmentDownloads(ForumAttachment $attachment): void
    {
        $this->entityManager->wrapInTransaction(function () use ($attachment): void {
            $attachment->incrementDownloads();
            $this->entityManager->persist($attachment);
            $this->entityManager->flush();
        });
    }

    public function addAttachment(ForumPost $post, ?UploadedFile $file, ?string $url): ForumAttachment
    {
        if ($this->attachmentRepository->countByPost($post) >= self::MAX_ATTACHMENTS) {
            throw new PublicHttpException(422, self::MAX_ATTACHMENTS_ERROR);
        }

        if (null === $file) {
            $url = \trim((string) $url);

            if ('' === $url) {
                throw new PublicHttpException(422, 'Укажите файл или ссылку.');
            }

            $file = $this->remoteFileFetcher->fetch($url, self::MAX_ATTACHMENT_SIZE);
        }

        $originalName = FileManager::sanitizeFileName($file->getClientOriginalName(), 'file');
        $mimeType = $this->mimeGuesser->getMimeType($file);

        $attachment = $this->entityManager->wrapInTransaction(function () use ($post, $file, $originalName, $mimeType): ?ForumAttachment {
            // Serialize uploads for the same post so concurrent requests cannot exceed the limit.
            $this->entityManager->lock($post, LockMode::PESSIMISTIC_WRITE);

            if ($this->attachmentRepository->countByPost($post) >= self::MAX_ATTACHMENTS) {
                return null;
            }

            $attachment = new ForumAttachment();
            $attachment->setPost($post);
            $attachment->setOriginalName($originalName);
            $attachment->setMimeType($mimeType);
            $attachment->setFile($file);

            $this->entityManager->persist($attachment);
            $this->entityManager->flush();

            return $attachment;
        });

        if (null === $attachment) {
            throw new PublicHttpException(422, self::MAX_ATTACHMENTS_ERROR);
        }

        return $attachment;
    }

    private function applyForum(Forum $forum, ForumSaveRequest $payload): void
    {
        $forum->setName(\trim($payload->name));
        $forum->setDescription($payload->description);

        if (null !== $payload->position) {
            $forum->setPosition($payload->position);
        }
    }

    /**
     * @param list<ForumAttachment> $attachments
     */
    private function removeAttachments(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            $this->entityManager->remove($attachment);
        }
    }
}
