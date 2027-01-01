<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Message\NewsEmailMessage;
use App\MessageHandler\NewsEmailHandler;
use App\Repository\NewsRepository;
use App\Repository\UserRepository;
use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Psr\Log\NullLogger;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;

final class NewsEmailHandlerTest extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $userIds = [];

    /** @var list<int> */
    private array $subscriberIds = [];

    /** @var list<int> */
    private array $newsIds = [];

    protected function tearDown(): void
    {
        $connection = static::getContainer()->get(Connection::class);

        if ([] !== $this->newsIds) {
            $connection->executeStatement('DELETE FROM news WHERE id IN (?)', [$this->newsIds], [ArrayParameterType::INTEGER]);
        }

        if ([] !== $this->userIds) {
            $connection->executeStatement('DELETE FROM `user` WHERE id IN (?)', [$this->userIds], [ArrayParameterType::INTEGER]);
        }

        if ([] !== $this->subscriberIds) {
            $connection->executeStatement('DELETE FROM user_subscriber WHERE id IN (?)', [$this->subscriberIds], [ArrayParameterType::INTEGER]);
        }

        parent::tearDown();
    }

    public function testSendsNewsEmailOnlyToSubscribers(): void
    {
        static::createClient();
        $connection = static::getContainer()->get(Connection::class);

        $connection->insert('news', [
            'subject' => 'Новость для рассылки',
            'body' => 'Текст новости',
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
        ]);
        $newsId = (int) $connection->lastInsertId();
        $this->newsIds[] = $newsId;

        $subscribedEmail = $this->createUserWithNewsSubscription(true);
        $unsubscribedEmail = $this->createUserWithNewsSubscription(false);
        $withoutSubscriberEmail = $this->createUserWithoutSubscription();

        $sent = [];
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(static function (RawMessage $message) use (&$sent): void {
            $sent[] = $message;
        });

        $handler = new NewsEmailHandler(
            static::getContainer()->get(NewsRepository::class),
            static::getContainer()->get(UserRepository::class),
            $mailer,
            new NullLogger(),
            'Wapinet',
            'robot@example.com',
        );

        $handler(new NewsEmailMessage($newsId));

        $recipients = [];
        foreach ($sent as $message) {
            \assert($message instanceof \Symfony\Component\Mime\Email);
            foreach ($message->getTo() as $address) {
                $recipients[] = $address->getAddress();
            }
        }

        static::assertContains($subscribedEmail, $recipients);
        static::assertNotContains($unsubscribedEmail, $recipients);
        static::assertNotContains($withoutSubscriberEmail, $recipients);
    }

    public function testContinuesAfterPerRecipientFailure(): void
    {
        static::createClient();
        $connection = static::getContainer()->get(Connection::class);

        $connection->insert('news', [
            'subject' => 'Новость с ошибкой рассылки',
            'body' => 'Текст новости',
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
        ]);
        $newsId = (int) $connection->lastInsertId();
        $this->newsIds[] = $newsId;

        $this->createUserWithNewsSubscription(true);
        $this->createUserWithNewsSubscription(true);

        $calls = 0;
        $sent = [];
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(static function (RawMessage $message) use (&$calls, &$sent): void {
            ++$calls;

            if (1 === $calls) {
                throw new \RuntimeException('Broken recipient.');
            }

            $sent[] = $message;
        });

        $handler = new NewsEmailHandler(
            static::getContainer()->get(NewsRepository::class),
            static::getContainer()->get(UserRepository::class),
            $mailer,
            new NullLogger(),
            'Wapinet',
            'robot@example.com',
        );

        $handler(new NewsEmailMessage($newsId));

        static::assertGreaterThanOrEqual(2, $calls);
        static::assertNotEmpty($sent);
    }

    private function createUserWithoutSubscription(): string
    {
        $connection = static::getContainer()->get(Connection::class);
        $username = 'news_'.\bin2hex(\random_bytes(4));
        $email = $username.'@example.com';
        $connection->insert('user', [
            'username' => $username,
            'email' => $email,
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => null,
            'subscriber_id' => null,
        ]);
        $this->userIds[] = (int) $connection->lastInsertId();

        return $email;
    }

    private function createUserWithNewsSubscription(bool $emailNews): string
    {
        $connection = static::getContainer()->get(Connection::class);

        $connection->insert('user_subscriber', ['email_news' => $emailNews ? 1 : 0]);
        $subscriberId = (int) $connection->lastInsertId();
        $this->subscriberIds[] = $subscriberId;

        $username = 'news_'.\bin2hex(\random_bytes(4));
        $email = $username.'@example.com';
        $connection->insert('user', [
            'username' => $username,
            'email' => $email,
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => null,
            'subscriber_id' => $subscriberId,
        ]);
        $this->userIds[] = (int) $connection->lastInsertId();

        return $email;
    }
}
