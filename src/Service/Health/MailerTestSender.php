<?php

declare(strict_types=1);

namespace App\Service\Health;

use App\Exception\PublicHttpException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;

final readonly class MailerTestSender
{
    public function __construct(
        private TransportInterface $transport,
        #[Autowire('%env(ROBOT_EMAIL)%')]
        private string $robotEmail,
        #[Autowire('%wapinet_title%')]
        private string $siteTitle,
    ) {
    }

    public function send(string $to): void
    {
        $email = new Email()
            ->from($this->robotEmail)
            ->to($to)
            ->subject($this->siteTitle.' - тестовое письмо')
            ->text('Это тестовое письмо из админки Wapinet.');

        try {
            $this->transport->send($email);
        } catch (\Throwable $exception) {
            throw new PublicHttpException(503, 'Не удалось отправить тестовое письмо.', $exception);
        }
    }
}
