<?php

declare(strict_types=1);

namespace App\Tests\Service\Health;

use App\Exception\PublicHttpException;
use App\Service\Health\MailerTestSender;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

final class MailerTestSenderTest extends TestCase
{
    public function testSendsTestEmailToRecipient(): void
    {
        $transport = new class implements TransportInterface {
            public ?Email $email = null;

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $this->email = $message instanceof Email ? $message : null;

                return null;
            }

            public function __toString(): string
            {
                return 'test://';
            }
        };

        new MailerTestSender($transport, 'robot@wapinet.ru', 'Wapinet')->send('admin@example.com');

        static::assertInstanceOf(Email::class, $transport->email);
        static::assertSame('robot@wapinet.ru', $transport->email->getFrom()[0]->getAddress());
        static::assertSame('admin@example.com', $transport->email->getTo()[0]->getAddress());
        static::assertSame('Wapinet - тестовое письмо', $transport->email->getSubject());
    }

    public function testWrapsTransportFailure(): void
    {
        $transport = new class implements TransportInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new TransportException('SMTP unavailable');
            }

            public function __toString(): string
            {
                return 'test://';
            }
        };

        $sender = new MailerTestSender($transport, 'robot@wapinet.ru', 'Wapinet');

        $this->expectException(PublicHttpException::class);
        $this->expectExceptionMessage('Не удалось отправить тестовое письмо.');

        $sender->send('admin@example.com');
    }
}
