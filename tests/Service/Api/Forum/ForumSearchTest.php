<?php

declare(strict_types=1);

namespace App\Tests\Service\Api\Forum;

use App\Dto\Api\Forum\ForumSearchQuery;
use App\Repository\ForumPostRepository;
use App\Repository\UserRepository;
use App\Service\Api\Forum\ForumPresenter;
use App\Service\Api\Forum\ForumSearch;
use App\Service\Search\SearchEngineInterface;
use App\Service\Search\SearchRequest;
use App\Service\Search\SearchResult;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ForumSearchTest extends KernelTestCase
{
    public function testSearchBuildsManticoreRequestAndMapsPosts(): void
    {
        self::bootKernel();

        $connection = static::getContainer()->get(Connection::class);
        $suffix = \bin2hex(\random_bytes(4));
        $connection->insert('forum', ['name' => 'Search forum '.$suffix, 'position' => 0]);
        $forumId = (int) $connection->lastInsertId();
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $connection->insert('forum_topic', [
            'forum_id' => $forumId,
            'subject' => 'Search topic '.$suffix,
            'created_at' => $now,
            'last_post_at' => $now,
            'closed' => 0,
            'sticky' => 0,
            'views' => 0,
        ]);
        $topicId = (int) $connection->lastInsertId();
        $connection->insert('forum_post', [
            'topic_id' => $topicId,
            'message' => \str_repeat('prefix ', 80).'[b]hello[/b] world'.\str_repeat(' suffix', 60),
            'created_at' => $now,
        ]);
        $postId = (int) $connection->lastInsertId();

        $engine = new ForumSearchEngineSpy([$postId], [
            $postId => [
                'message' => 'prefix '.SearchResult::HIGHLIGHT_START.'hello'.SearchResult::HIGHLIGHT_END.' world',
                'subject' => 'Search topic '.$suffix,
            ],
        ]);
        $container = static::getContainer();
        $search = new ForumSearch(
            $engine,
            $container->get(ForumPostRepository::class),
            $container->get(UserRepository::class),
            $container->get(ForumPresenter::class),
        );

        $response = $search->search(new ForumSearchQuery(q: 'hello', page: 2, perPage: 5));

        static::assertNotNull($engine->request);
        static::assertSame('forum_post', $engine->request->index);
        static::assertSame('hello', $engine->request->text);
        static::assertSame([['_score' => 'desc'], ['id' => 'desc']], $engine->request->sort);
        static::assertSame(2, $engine->request->page);
        static::assertSame(5, $engine->request->perPage);
        static::assertSame(1, $response->total);
        static::assertSame(2, $response->page);
        static::assertSame(5, $response->perPage);
        static::assertSame(['message', 'subject'], $engine->request->highlightFields);
        static::assertSame(['hello'], $response->items[0]->highlightTerms);
        static::assertSame($postId, $response->items[0]->postId);
        static::assertSame($topicId, $response->items[0]->topicId);
        static::assertSame('Search topic '.$suffix, $response->items[0]->topicSubject);
        static::assertStringContainsString('hello world', $response->items[0]->snippet);
        static::assertStringStartsWith('…', $response->items[0]->snippet);
        static::assertStringEndsWith('…', $response->items[0]->snippet);

        $connection->delete('forum', ['id' => $forumId]);
    }

    public function testSearchUsesHighlightTermsFromEngine(): void
    {
        self::bootKernel();

        $connection = static::getContainer()->get(Connection::class);
        $suffix = \bin2hex(\random_bytes(4));
        $connection->insert('forum', ['name' => 'Search forum '.$suffix, 'position' => 0]);
        $forumId = (int) $connection->lastInsertId();
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $connection->insert('forum_topic', [
            'forum_id' => $forumId,
            'subject' => 'Настройка '.$suffix,
            'created_at' => $now,
            'last_post_at' => $now,
            'closed' => 0,
            'sticky' => 0,
            'views' => 0,
        ]);
        $topicId = (int) $connection->lastInsertId();
        $connection->insert('forum_post', [
            'topic_id' => $topicId,
            'message' => \str_repeat('alpha ', 60).'[b]настройках[/b]'.\str_repeat(' omega', 60),
            'created_at' => $now,
        ]);
        $postId = (int) $connection->lastInsertId();

        $engine = new ForumSearchEngineSpy([$postId], [
            $postId => [
                'message' => SearchResult::HIGHLIGHT_START.'настройках'.SearchResult::HIGHLIGHT_END,
                'subject' => SearchResult::HIGHLIGHT_START.'Настройка'.SearchResult::HIGHLIGHT_END,
            ],
        ]);
        $container = static::getContainer();
        $search = new ForumSearch(
            $engine,
            $container->get(ForumPostRepository::class),
            $container->get(UserRepository::class),
            $container->get(ForumPresenter::class),
        );

        $response = $search->search(new ForumSearchQuery(q: 'настройка'));

        static::assertContains('настройках', $response->items[0]->highlightTerms);
        static::assertContains('Настройка', $response->items[0]->highlightTerms);
        static::assertStringContainsString('настройках', $response->items[0]->snippet);
        static::assertStringStartsWith('…alpha ', $response->items[0]->snippet);
        static::assertStringEndsWith(' omega…', $response->items[0]->snippet);

        $connection->delete('forum', ['id' => $forumId]);
    }

    public function testSearchSortsByDate(): void
    {
        self::bootKernel();

        $engine = new ForumSearchEngineSpy();
        $container = static::getContainer();
        $search = new ForumSearch(
            $engine,
            $container->get(ForumPostRepository::class),
            $container->get(UserRepository::class),
            $container->get(ForumPresenter::class),
        );

        $search->search(new ForumSearchQuery(q: 'hello', sort: 'newest'));

        static::assertNotNull($engine->request);
        static::assertSame([['created_at_ts' => 'desc'], ['id' => 'desc']], $engine->request->sort);

        $search->search(new ForumSearchQuery(q: 'hello', sort: 'oldest'));

        static::assertNotNull($engine->request);
        static::assertSame([['created_at_ts' => 'asc'], ['id' => 'asc']], $engine->request->sort);
    }

    public function testEmptyQueryReturnsEmptyResultWithoutSearch(): void
    {
        self::bootKernel();

        $engine = new ForumSearchEngineSpy();
        $container = static::getContainer();
        $search = new ForumSearch(
            $engine,
            $container->get(ForumPostRepository::class),
            $container->get(UserRepository::class),
            $container->get(ForumPresenter::class),
        );

        $response = $search->search(new ForumSearchQuery(q: '   '));

        static::assertSame(0, $response->total);
        static::assertSame([], $response->items);
        static::assertNull($engine->request);
    }

    public function testUserFilterSearchesOnlyUserPosts(): void
    {
        self::bootKernel();

        $connection = static::getContainer()->get(Connection::class);
        $username = 'forum_search_'.\bin2hex(\random_bytes(4));
        $connection->insert('user', [
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => null,
        ]);
        $userId = (int) $connection->lastInsertId();

        $engine = new ForumSearchEngineSpy();
        $container = static::getContainer();
        $search = new ForumSearch(
            $engine,
            $container->get(ForumPostRepository::class),
            $container->get(UserRepository::class),
            $container->get(ForumPresenter::class),
        );

        $response = $search->search(new ForumSearchQuery(user: $username, sort: 'newest'));

        static::assertSame(0, $response->total);
        static::assertNotNull($engine->request);
        static::assertSame('', $engine->request->text);
        static::assertSame([['equals' => ['user_id' => $userId]]], $engine->request->filters);
        static::assertSame([], $engine->request->highlightFields);

        $engine = new ForumSearchEngineSpy();
        $search = new ForumSearch(
            $engine,
            $container->get(ForumPostRepository::class),
            $container->get(UserRepository::class),
            $container->get(ForumPresenter::class),
        );

        $response = $search->search(new ForumSearchQuery(user: 'missing_'.\bin2hex(\random_bytes(4))));

        static::assertSame(0, $response->total);
        static::assertNull($engine->request);

        $connection->delete('user', ['id' => $userId]);
    }

    public function testForumAndPeriodFilters(): void
    {
        self::bootKernel();

        $engine = new ForumSearchEngineSpy();
        $container = static::getContainer();
        $search = new ForumSearch(
            $engine,
            $container->get(ForumPostRepository::class),
            $container->get(UserRepository::class),
            $container->get(ForumPresenter::class),
        );

        $response = $search->search(new ForumSearchQuery(forum: 7, period: 'today'));

        static::assertSame(0, $response->total);
        static::assertNotNull($engine->request);
        static::assertSame('', $engine->request->text);
        static::assertSame([
            ['equals' => ['forum_id' => 7]],
            ['range' => ['created_at_ts' => ['gte' => new \DateTimeImmutable('today')->getTimestamp()]]],
        ], $engine->request->filters);
        static::assertSame([], $engine->request->highlightFields);
    }
}

final class ForumSearchEngineSpy implements SearchEngineInterface
{
    public ?SearchRequest $request = null;

    /**
     * @param list<int>                         $ids
     * @param array<int, array<string, string>> $highlights
     */
    public function __construct(
        private readonly array $ids = [],
        private readonly array $highlights = [],
    ) {
    }

    public function search(SearchRequest $request): SearchResult
    {
        $this->request = $request;

        return new SearchResult($this->ids, \count($this->ids), $this->highlights);
    }
}
