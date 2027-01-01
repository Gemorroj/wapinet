<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Service\Network\IpGeoLookup;
use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class OnlineControllerTest extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $userIds = [];

    /** @var list<string> */
    private array $browsers = [];

    protected function tearDown(): void
    {
        $connection = static::getContainer()->get(Connection::class);

        if ([] !== $this->userIds) {
            $connection->executeStatement(
                'DELETE FROM api_token WHERE user_id IN (?)',
                [$this->userIds],
                [ArrayParameterType::INTEGER],
            );
            $connection->executeStatement(
                'DELETE FROM `user` WHERE id IN (?)',
                [$this->userIds],
                [ArrayParameterType::INTEGER],
            );
        }

        if ([] !== $this->browsers) {
            $connection->executeStatement(
                'DELETE FROM online WHERE browser IN (?)',
                [$this->browsers],
                [ArrayParameterType::STRING],
            );
        }

        parent::tearDown();
    }

    public function testPublicListHidesSensitiveFields(): void
    {
        $client = static::createClient();
        $browser = $this->createOnlineEntry('8.8.8.8');
        $client->request('GET', '/api/online');

        static::assertResponseIsSuccessful();

        $data = $this->json($client);
        $item = $this->findItem($data, $browser);

        static::assertNull($item['ip']);
        static::assertNull($item['path']);
        static::assertArrayHasKey('geo', $item);
        static::assertNull($item['geo']);
        static::assertGreaterThan(0, $data['count']);
        static::assertStringContainsString('max-age=15', (string) $client->getResponse()->headers->get('Cache-Control'));
        static::assertStringContainsString('private', (string) $client->getResponse()->headers->get('Cache-Control'));
        static::assertStringContainsString('Authorization', (string) $client->getResponse()->headers->get('Vary'));
    }

    public function testExpiredEntriesAreNotCountedWithoutVisit(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/online/count');
        static::assertResponseIsSuccessful();
        $before = $this->json($client)['count'];

        $browser = $this->createOnlineEntry('127.0.0.1', new \DateTimeImmutable('-10 minutes'));

        $client->request('GET', '/api/online/count');
        static::assertResponseIsSuccessful();
        static::assertSame($before, $this->json($client)['count']);

        $client->request('GET', '/api/online');
        static::assertResponseIsSuccessful();

        $data = $this->json($client);
        static::assertSame($before, $data['count']);
        static::assertNull($this->findItemOrNull($data, $browser));
    }

    public function testPublicCount(): void
    {
        $client = static::createClient();
        $this->createOnlineEntry();

        $client->request('GET', '/api/online/count');

        static::assertResponseIsSuccessful();
        static::assertStringContainsString('max-age=15', (string) $client->getResponse()->headers->get('Cache-Control'));

        $data = $this->json($client);

        static::assertSame(['count'], \array_keys($data));
        static::assertGreaterThanOrEqual(1, $data['count']);
    }

    public function testVisitBeaconIsTracked(): void
    {
        $client = static::createClient();
        $browser = 'tracked_browser_'.\bin2hex(\random_bytes(4));
        $this->browsers[] = $browser;

        $client->jsonRequest('POST', '/api/online/visit', ['path' => '/files/tags'], ['HTTP_USER_AGENT' => $browser]);

        static::assertResponseStatusCodeSame(204);

        $connection = static::getContainer()->get(Connection::class);

        static::assertSame('/files/tags', $connection->fetchOne('SELECT path FROM online WHERE browser = ?', [$browser]));
    }

    public function testRepeatedVisitUpdatesPath(): void
    {
        $client = static::createClient();
        $browser = 'tracked_browser_'.\bin2hex(\random_bytes(4));
        $this->browsers[] = $browser;

        $client->jsonRequest('POST', '/api/online/visit', ['path' => '/files'], ['HTTP_USER_AGENT' => $browser]);
        static::assertResponseStatusCodeSame(204);

        $client->jsonRequest('POST', '/api/online/visit', ['path' => '/files/42'], ['HTTP_USER_AGENT' => $browser]);
        static::assertResponseStatusCodeSame(204);

        $connection = static::getContainer()->get(Connection::class);

        static::assertSame('/files/42', $connection->fetchOne('SELECT path FROM online WHERE browser = ?', [$browser]));
    }

    public function testVisitBeaconTruncatesLongUserAgent(): void
    {
        $client = static::createClient();
        $browser = \str_repeat('a', 700);
        $expected = \substr($browser, 0, 500);
        $this->browsers[] = $expected;

        $client->jsonRequest('POST', '/api/online/visit', ['path' => '/files'], ['HTTP_USER_AGENT' => $browser]);

        static::assertResponseStatusCodeSame(204);

        $connection = static::getContainer()->get(Connection::class);

        static::assertSame($expected, $connection->fetchOne('SELECT browser FROM online WHERE browser = ?', [$expected]));
    }

    public function testRestRequestsKeepReportedPage(): void
    {
        $client = static::createClient();
        $browser = 'tracked_browser_'.\bin2hex(\random_bytes(4));
        $this->browsers[] = $browser;

        $client->jsonRequest('POST', '/api/online/visit', ['path' => '/files'], ['HTTP_USER_AGENT' => $browser]);
        static::assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/online/count', [], [], ['HTTP_USER_AGENT' => $browser]);
        static::assertResponseIsSuccessful();

        $client->request('GET', '/api/online', [], [], ['HTTP_USER_AGENT' => $browser]);
        static::assertResponseIsSuccessful();

        $connection = static::getContainer()->get(Connection::class);

        static::assertSame('/files', $connection->fetchOne('SELECT path FROM online WHERE browser = ?', [$browser]));
    }

    public function testVisitBeaconRejectsInvalidPath(): void
    {
        $client = static::createClient();
        $browser = 'tracked_browser_'.\bin2hex(\random_bytes(4));
        $this->browsers[] = $browser;

        $client->jsonRequest('POST', '/api/online/visit', ['path' => 'files'], ['HTTP_USER_AGENT' => $browser]);

        static::assertResponseStatusCodeSame(422);

        $connection = static::getContainer()->get(Connection::class);

        static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM online WHERE browser = ?', [$browser]));
    }

    public function testVisitBeaconRejectsPathWithTrailingNewline(): void
    {
        $client = static::createClient();
        $browser = 'tracked_browser_'.\bin2hex(\random_bytes(4));
        $this->browsers[] = $browser;

        $client->jsonRequest('POST', '/api/online/visit', ['path' => "/files\n"], ['HTTP_USER_AGENT' => $browser]);

        static::assertResponseStatusCodeSame(422);

        $connection = static::getContainer()->get(Connection::class);

        static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM online WHERE browser = ?', [$browser]));
    }

    public function testRestRequestWithoutBeaconDoesNotCreateEntry(): void
    {
        $client = static::createClient();
        $browser = 'tracked_browser_'.\bin2hex(\random_bytes(4));
        $this->browsers[] = $browser;

        $client->request('GET', '/api/online/count', [], [], ['HTTP_USER_AGENT' => $browser]);

        static::assertResponseIsSuccessful();

        $connection = static::getContainer()->get(Connection::class);

        static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM online WHERE browser = ?', [$browser]));
    }

    public function testAdminSeesIpAndPath(): void
    {
        $client = static::createClient();
        $browser = $this->createOnlineEntry();
        $username = $this->createAdmin();
        $token = $this->login($client, $username);

        $client->request('GET', '/api/online', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        static::assertResponseIsSuccessful();

        $item = $this->findItem($this->json($client), $browser);

        static::assertSame('127.0.0.1', $item['ip']);
        static::assertSame('/test/path', $item['path']);
        static::assertNull($item['geo']);
    }

    public function testAdminSeesGeoForPublicIp(): void
    {
        $client = static::createClient();
        $lookup = static::getContainer()->get(IpGeoLookup::class);
        if (null === $lookup->lookup('8.8.8.8')) {
            static::markTestSkipped('GeoLite2 database is unavailable.');
        }

        $browser = $this->createOnlineEntry('8.8.8.8');
        $username = $this->createAdmin();
        $token = $this->login($client, $username);

        $client->request('GET', '/api/online', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        static::assertResponseIsSuccessful();

        $item = $this->findItem($this->json($client), $browser);

        static::assertSame('8.8.8.8', $item['ip']);
        static::assertIsArray($item['geo']);
        static::assertMatchesRegularExpression('/^[A-Z]{2}$/', $item['geo']['countryCode']);
        static::assertNotEmpty($item['geo']['country']);
    }

    private function createOnlineEntry(string $ip = '127.0.0.1', ?\DateTimeImmutable $datetime = null): string
    {
        $connection = static::getContainer()->get(Connection::class);
        $browser = 'test_browser_'.\bin2hex(\random_bytes(4));
        $this->browsers[] = $browser;

        $connection->insert('online', [
            'datetime' => ($datetime ?? new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'ip' => $ip,
            'browser' => $browser,
            'path' => '/test/path',
        ]);

        return $browser;
    }

    private function createAdmin(): string
    {
        $connection = static::getContainer()->get(Connection::class);
        $username = 'api_online_admin_'.\bin2hex(\random_bytes(4));

        $connection->insert('user', [
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => 'ROLE_ADMIN',
        ]);
        $this->userIds[] = (int) $connection->lastInsertId();

        return $username;
    }

    private function login(KernelBrowser $client, string $username): string
    {
        $client->jsonRequest('POST', '/api/auth/login', [
            'username' => $username,
            'password' => 'secret',
        ]);

        static::assertResponseIsSuccessful();

        return $this->json($client)['token'];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>|null
     */
    private function findItemOrNull(array $data, string $browser): ?array
    {
        foreach ($data['items'] as $item) {
            if ($item['browser'] === $browser) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function findItem(array $data, string $browser): array
    {
        return $this->findItemOrNull($data, $browser) ?? static::fail('Online entry not found.');
    }

    /**
     * @return array<string, mixed>
     */
    private function json(KernelBrowser $client): array
    {
        return \json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }
}
