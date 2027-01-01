<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Repository\FileRepository;
use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\Connection;

final class FileStatisticsTest extends WebTestCaseWapinet
{
    public function testStatisticsExcludeHiddenAndPasswordProtectedFiles(): void
    {
        static::createClient();
        $connection = static::getContainer()->get(Connection::class);
        $repository = static::getContainer()->get(FileRepository::class);
        $before = $repository->getStatistic();
        $hashes = [];

        try {
            foreach ([[true, null], [false, 'password-hash']] as $index => [$hidden, $password]) {
                $hash = \md5('statistics-'.\bin2hex(\random_bytes(8)));
                $hashes[] = $hash;
                $connection->insert('file', [
                    'user_id' => null,
                    'ip' => '127.0.0.1',
                    'browser' => 'test',
                    'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
                    'count_views' => 10 + $index,
                    'mime_type' => 'text/plain',
                    'file_size' => 1000 + $index,
                    'file_name' => $hash.'.txt',
                    'original_file_name' => 'statistics.txt',
                    'description' => '',
                    'hash' => $hash,
                    'hidden' => $hidden ? 1 : 0,
                    'password' => $password,
                ]);
            }

            $after = $repository->getStatistic();

            static::assertSame((int) $before['count_files'], (int) $after['count_files']);
            static::assertSame((int) $before['size_files'], (int) $after['size_files']);
            static::assertSame((int) $before['count_views'], (int) $after['count_views']);
        } finally {
            if ([] !== $hashes) {
                $connection->executeStatement('DELETE FROM file WHERE hash IN (?)', [$hashes], [\Doctrine\DBAL\ArrayParameterType::STRING]);
            }
        }
    }

    public function testStatisticsArePublic(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/files/statistics');

        static::assertResponseIsSuccessful();
        static::assertStringContainsString('max-age=60', (string) $client->getResponse()->headers->get('Cache-Control'));

        $data = \json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        static::assertArrayHasKey('countFiles', $data);
        static::assertArrayHasKey('sizeFiles', $data);
        static::assertArrayHasKey('countViews', $data);
        static::assertArrayHasKey('users', $data);
        static::assertSame(
            ['video', 'audio', 'image', 'text', 'office', 'archive', 'android', 'java', 'windows', 'playlist', 'torrent', 'other'],
            \array_keys($data['categories']),
        );
    }
}
