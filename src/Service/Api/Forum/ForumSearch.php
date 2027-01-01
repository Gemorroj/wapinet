<?php

declare(strict_types=1);

namespace App\Service\Api\Forum;

use App\Dto\Api\Forum\ForumSearchItem;
use App\Dto\Api\Forum\ForumSearchQuery;
use App\Dto\Api\Forum\ForumSearchResponse;
use App\Entity\ForumPost;
use App\Repository\ForumPostRepository;
use App\Repository\UserRepository;
use App\Service\Search\SearchEngineInterface;
use App\Service\Search\SearchRequest;
use App\Service\Search\SearchResult;

final readonly class ForumSearch
{
    private const string INDEX = 'forum_post';

    public function __construct(
        private SearchEngineInterface $engine,
        private ForumPostRepository $postRepository,
        private UserRepository $userRepository,
        private ForumPresenter $presenter,
    ) {
    }

    public function search(ForumSearchQuery $query): ForumSearchResponse
    {
        $text = \trim((string) $query->q);
        $username = \trim((string) $query->user);
        $hasFilters = '' !== $username || null !== $query->forum || null !== $query->period;

        if ('' === $text && !$hasFilters) {
            return new ForumSearchResponse([], 0, $query->page, $query->perPage);
        }

        $filters = [];

        if ('' !== $username) {
            $user = $this->userRepository->loadUserByIdentifier($username);

            if (null === $user) {
                return new ForumSearchResponse([], 0, $query->page, $query->perPage);
            }

            $filters[] = ['equals' => ['user_id' => (int) $user->getId()]];
        }

        if (null !== $query->forum) {
            $filters[] = ['equals' => ['forum_id' => $query->forum]];
        }

        $from = match ($query->period) {
            'today' => new \DateTimeImmutable('today'),
            'week' => new \DateTimeImmutable('-7 days'),
            'month' => new \DateTimeImmutable('-1 month'),
            'year' => new \DateTimeImmutable('-1 year'),
            default => null,
        };

        if (null !== $from) {
            $filters[] = ['range' => ['created_at_ts' => ['gte' => $from->getTimestamp()]]];
        }

        $result = $this->engine->search(new SearchRequest(
            self::INDEX,
            $text,
            $filters,
            $this->sort($query->sort),
            $query->page,
            $query->perPage,
            '' !== $text ? ['message', 'subject'] : [],
        ));

        $posts = $this->postRepository->findByIds($result->ids);

        return new ForumSearchResponse(
            \array_map(
                fn (ForumPost $post): ForumSearchItem => $this->presenter->searchItem(
                    $post,
                    $this->highlightTerms($result->highlights[(int) $post->getId()] ?? []),
                ),
                $posts,
            ),
            $result->total,
            $query->page,
            $query->perPage,
        );
    }

    /**
     * @param array<string, string> $fields
     *
     * @return list<string>
     */
    private function highlightTerms(array $fields): array
    {
        $terms = [];
        $pattern = '/'.\preg_quote(SearchResult::HIGHLIGHT_START, '/').'(.*?)'.\preg_quote(SearchResult::HIGHLIGHT_END, '/').'/su';

        foreach ($fields as $highlight) {
            if (!\preg_match_all($pattern, $highlight, $matches)) {
                continue;
            }

            foreach ($matches[1] as $marked) {
                $text = \strip_tags(\html_entity_decode($marked, \ENT_QUOTES | \ENT_HTML5, 'UTF-8'));

                if (!\preg_match_all('/[\p{L}\p{N}_]+/u', $text, $words)) {
                    continue;
                }

                foreach ($words[0] as $word) {
                    if (\mb_strlen($word) >= 2) {
                        $terms[\mb_strtolower($word)] = $word;
                    }
                }
            }
        }

        return \array_values($terms);
    }

    /**
     * @return list<array<string, string>>
     */
    private function sort(string $sort): array
    {
        return match ($sort) {
            'newest' => [['created_at_ts' => 'desc'], ['id' => 'desc']],
            'oldest' => [['created_at_ts' => 'asc'], ['id' => 'asc']],
            default => [['_score' => 'desc'], ['id' => 'desc']],
        };
    }
}
