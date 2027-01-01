<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\NewsEmailMessage;
use App\Repository\NewsRepository;
use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class NewsEmailHandler
{
    public function __construct(
        private NewsRepository $newsRepository,
        private UserRepository $userRepository,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        #[Autowire('%wapinet_title%')]
        private string $siteTitle,
        #[Autowire('%env(ROBOT_EMAIL)%')]
        private string $robotEmail,
    ) {
    }

    public function __invoke(NewsEmailMessage $message): void
    {
        $news = $this->newsRepository->find($message->newsId);

        if (null === $news) {
            return;
        }

        foreach ($this->userRepository->getNewsSubscribers() as $user) {
            try {
                $email = new TemplatedEmail()
                    ->from($this->robotEmail)
                    ->to($user->getEmail())
                    ->subject($this->siteTitle.' - Новость на сайте.')
                    ->htmlTemplate('User/Subscriber/Email/news.html.twig')
                    ->context([
                        'subject' => 'Новость на сайте.',
                        'news' => $news,
                    ]);

                $this->mailer->send($email);
            } catch (\Throwable $e) {
                $this->logger->warning('Не удалось отправить email о новости', ['exception' => $e, 'userId' => $user->getId()]);
            }
        }
    }
}
