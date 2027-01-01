<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringMailerResponse;
use App\Service\Health\Ginfo;
use Ginfo\Info\Mail\Smtp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Transport\Dsn;

final readonly class MailerMonitoringProvider
{
    private const float SMTP_TIMEOUT = 3.0;

    public function __construct(
        private Ginfo $ginfo,
        #[Autowire('%env(MAILER_DSN)%')]
        private string $mailerDsn,
    ) {
    }

    public function collect(): MonitoringMailerResponse
    {
        try {
            $dsn = Dsn::fromString($this->mailerDsn);
        } catch (\Throwable) {
            return $this->unchecked(null, null, null, 'Некорректный MAILER_DSN.');
        }

        $scheme = \strtolower($dsn->getScheme());
        $host = $dsn->getHost();
        $port = $dsn->getPort();

        if (!\in_array($scheme, ['smtp', 'smtps'], true)) {
            return $this->unchecked($scheme, $host, $port, 'Проверяются только SMTP-транспорты.');
        }

        $resolvedPort = $port ?? ('smtps' === $scheme ? 465 : 25);
        $autoTls = '' === $dsn->getOption('auto_tls') || \filter_var($dsn->getOption('auto_tls', true), \FILTER_VALIDATE_BOOL);
        $requireTls = $dsn->getBooleanOption('require_tls');
        $encryption = 'smtps' === $scheme || 465 === $resolvedPort ? Smtp::ENCRYPTION_TLS : ($autoTls ? Smtp::ENCRYPTION_STARTTLS : Smtp::ENCRYPTION_NONE);
        $verifyPeer = '' === $dsn->getOption('verify_peer') || \filter_var($dsn->getOption('verify_peer', true), \FILTER_VALIDATE_BOOL);
        $username = Smtp::ENCRYPTION_NONE === $encryption ? null : $dsn->getUser();
        $password = Smtp::ENCRYPTION_NONE === $encryption ? null : $dsn->getPassword();

        try {
            $smtp = $this->ginfo->getGinfo()->getSmtp($host, $resolvedPort, $encryption, $username, $password, self::SMTP_TIMEOUT, $verifyPeer);

            // auto_tls in Symfony Mailer upgrades only when the server advertises STARTTLS.
            if (
                Smtp::ENCRYPTION_STARTTLS === $encryption
                && !$requireTls
                && !$smtp->isAvailable()
                && \str_contains((string) $smtp->getError(), 'STARTTLS is not supported')
            ) {
                $smtp = $this->ginfo->getGinfo()->getSmtp($host, $resolvedPort, Smtp::ENCRYPTION_NONE, $username, $password, self::SMTP_TIMEOUT, $verifyPeer);
            }
        } catch (\Throwable $exception) {
            return new MonitoringMailerResponse(
                $scheme,
                $host,
                $resolvedPort,
                true,
                false,
                $exception->getMessage(),
                null,
                null,
                null,
                [],
                null,
            );
        }

        return new MonitoringMailerResponse(
            $scheme,
            $smtp->getHost(),
            $smtp->getPort(),
            true,
            $smtp->isAvailable(),
            $smtp->getError(),
            $smtp->getTime(),
            $smtp->isTls(),
            $smtp->getBanner(),
            \array_keys($smtp->getCapabilities()),
            $smtp->isAuthenticated(),
        );
    }

    private function unchecked(?string $scheme, ?string $host, ?int $port, string $error): MonitoringMailerResponse
    {
        return new MonitoringMailerResponse($scheme, $host, $port, false, false, $error, null, null, null, [], null);
    }
}
