<?php

declare(strict_types=1);

namespace App\Service\Api\Forum;

use App\Dto\Api\Forum\ForumAttachmentResponse;
use App\Dto\Api\Forum\ForumPostResponse;
use App\Dto\Api\Forum\ForumResponse;
use App\Dto\Api\Forum\ForumSearchItem;
use App\Dto\Api\Forum\ForumTopicSummary;
use App\Dto\Api\User\UserSummary;
use App\Entity\Forum;
use App\Entity\ForumAttachment;
use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use App\Repository\ForumAttachmentRepository;
use App\Security\ForumPostVoter;
use App\Service\Api\User\UserAvatar;
use App\Service\Bbcode;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final readonly class ForumPresenter
{
    public function __construct(
        private Bbcode $bbcode,
        private AuthorizationCheckerInterface $authorizationChecker,
        private ForumAttachmentRepository $attachmentRepository,
        private UserAvatar $userAvatar,
    ) {
    }

    public function forum(Forum $forum, int $topics, int $posts, ?\DateTimeImmutable $lastPostAt): ForumResponse
    {
        return new ForumResponse(
            (int) $forum->getId(),
            $forum->getName(),
            $forum->getDescription(),
            $forum->getPosition(),
            $topics,
            $posts,
            $lastPostAt,
        );
    }

    public function topic(ForumTopic $topic, int $replies, ?int $lastPostId, bool $subscribed = false, bool $hasNew = false): ForumTopicSummary
    {
        $forum = $topic->getForum();
        $user = $topic->getUser();

        return new ForumTopicSummary(
            (int) $topic->getId(),
            (int) $forum->getId(),
            $forum->getName(),
            $topic->getSubject(),
            null !== $user ? UserSummary::fromUser($user) : null,
            $topic->getCreatedAt(),
            $topic->getLastPostAt(),
            $topic->isClosed(),
            $topic->isSticky(),
            $topic->getViews(),
            $replies,
            $lastPostId,
            $subscribed,
            $hasNew,
        );
    }

    public function post(ForumPost $post): ForumPostResponse
    {
        return $this->postWithAttachments($post, $this->attachmentRepository->findByPost($post));
    }

    /**
     * @param list<ForumPost> $posts
     *
     * @return list<ForumPostResponse>
     */
    public function posts(array $posts): array
    {
        $ids = \array_map(static fn (ForumPost $post): int => (int) $post->getId(), $posts);
        $attachments = $this->attachmentRepository->findByPostIds($ids);

        return \array_map(
            fn (ForumPost $post): ForumPostResponse => $this->postWithAttachments(
                $post,
                $attachments[(int) $post->getId()] ?? [],
            ),
            $posts,
        );
    }

    public function attachment(ForumAttachment $attachment): ForumAttachmentResponse
    {
        $id = (int) $attachment->getId();

        return new ForumAttachmentResponse(
            $id,
            $attachment->getOriginalName(),
            $attachment->getMimeType(),
            $attachment->getFileSize(),
            $attachment->getDownloads(),
            '/api/forum/attachments/'.$id.'/download',
            $attachment->isPreviewable() ? '/api/forum/attachments/'.$id.'/preview' : null,
        );
    }

    /**
     * @param list<string> $highlightTerms
     */
    public function searchItem(ForumPost $post, array $highlightTerms): ForumSearchItem
    {
        $topic = $post->getTopic();
        $forum = $topic->getForum();
        $user = $post->getUser();

        return new ForumSearchItem(
            (int) $post->getId(),
            (int) $topic->getId(),
            $topic->getSubject(),
            (int) $forum->getId(),
            $forum->getName(),
            null !== $user ? UserSummary::fromUser($user) : null,
            $post->getCreatedAt(),
            $this->snippet($this->plainText($post), $highlightTerms),
            $highlightTerms,
        );
    }

    private function plainText(ForumPost $post): string
    {
        return \trim((string) \preg_replace('/\s+/u', ' ', \html_entity_decode(\strip_tags($this->bbcode->render($post->getMessage())), \ENT_QUOTES | \ENT_HTML5, 'UTF-8')));
    }

    /**
     * @param list<string> $highlightTerms
     */
    private function snippet(string $text, array $highlightTerms): string
    {
        $length = \mb_strlen($text);

        if ($length <= 300) {
            return $text;
        }

        $position = null;

        foreach ($highlightTerms as $term) {
            if ('' === $term) {
                continue;
            }

            $termPosition = \mb_stripos($text, $term);

            if (false !== $termPosition && (null === $position || $termPosition < $position)) {
                $position = $termPosition;
            }
        }

        $start = null !== $position ? \max(0, $position - 100) : 0;

        if ($start > 0) {
            $nextSpace = \mb_strpos($text, ' ', $start);

            if (false !== $nextSpace && $nextSpace < $position) {
                $start = $nextSpace + 1;
            } else {
                $previousSpace = \mb_strrpos(\mb_substr($text, 0, $start), ' ');
                $start = false !== $previousSpace ? $previousSpace + 1 : $position;
            }
        }

        $end = \min($length, $start + 300);

        if ($end < $length) {
            $lastSpace = \mb_strrpos(\mb_substr($text, 0, $end), ' ');

            if (false !== $lastSpace && $lastSpace > ($position ?? -1)) {
                $end = $lastSpace;
            }
        }

        $snippet = \trim(\mb_substr($text, $start, $end - $start));

        return (0 < $start ? '…' : '').$snippet.($end < $length ? '…' : '');
    }

    /**
     * @param list<ForumAttachment> $attachments
     */
    private function postWithAttachments(ForumPost $post, array $attachments): ForumPostResponse
    {
        $user = $post->getUser();

        return new ForumPostResponse(
            (int) $post->getId(),
            (int) $post->getTopic()->getId(),
            null !== $user ? UserSummary::fromUser($user) : null,
            $this->userAvatar->url($user),
            $this->userAvatar->isOnline($user),
            $post->getMessage(),
            $this->bbcode->render($post->getMessage()),
            $post->getCreatedAt(),
            $post->getUpdatedAt(),
            \array_map($this->attachment(...), $attachments),
            $this->authorizationChecker->isGranted(ForumPostVoter::EDIT, $post),
            $this->authorizationChecker->isGranted(ForumPostVoter::DELETE, $post),
        );
    }
}
