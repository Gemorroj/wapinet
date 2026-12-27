<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringFailedMessage;
use App\Dto\Api\Monitoring\MonitoringFailedMessagesResponse;
use App\Dto\Api\Monitoring\MonitoringMessengerResponse;
use App\Dto\Api\Monitoring\MonitoringRetryResponse;
use App\Service\Health\MessengerHealth;
use Symfony\Component\Messenger\Failure\FailedMessageRepository;
use Symfony\Component\Messenger\Stamp\ErrorDetailsStamp;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final readonly class MessengerMonitoringProvider
{
    public function __construct(
        private MessengerHealth $messengerHealth,
        private FailedMessageRepository $failedMessageRepository,
    ) {
    }

    public function collect(): MonitoringMessengerResponse
    {
        $counts = $this->messengerHealth->counts();

        return new MonitoringMessengerResponse($counts['async'], $counts['failed']);
    }

    public function failedMessages(int $limit = 100): MonitoringFailedMessagesResponse
    {
        $items = [];

        foreach ($this->failedMessageRepository->all(null, null, $limit) as $envelope) {
            $id = FailedMessageRepository::getMessageId($envelope);
            $failedAt = $envelope->last(RedeliveryStamp::class)?->getRedeliveredAt();

            $items[] = new MonitoringFailedMessage(
                null !== $id ? (string) $id : '',
                $envelope->getMessage()::class,
                null !== $failedAt ? \DateTimeImmutable::createFromInterface($failedAt) : null,
                $envelope->last(ErrorDetailsStamp::class)?->getExceptionMessage(),
            );
        }

        return new MonitoringFailedMessagesResponse($items);
    }

    public function retryFailed(int $limit = 50): MonitoringRetryResponse
    {
        $envelopes = [];

        foreach ($this->failedMessageRepository->all(null, null, $limit) as $envelope) {
            $envelopes[] = $envelope;
        }

        $retried = 0;
        $failed = 0;

        foreach ($envelopes as $envelope) {
            try {
                $this->failedMessageRepository->redispatch($envelope);
                ++$retried;
            } catch (\Throwable) {
                ++$failed;
            }
        }

        return new MonitoringRetryResponse($retried, $failed);
    }
}
