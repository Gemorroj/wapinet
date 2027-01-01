<?php

declare(strict_types=1);

namespace App\Service\Api\Whois;

use App\Dto\Api\Whois\WhoisResponse;
use App\Service\Network\IpInsightLookup;

final readonly class WhoisLookup
{
    public function __construct(
        private WhoisGatewayInterface $gateway,
        private WhoisParser $parser,
        private WhoisDnsLookupInterface $dnsLookup,
        private IpInsightLookup $insightLookup,
    ) {
    }

    public function lookup(string $query, string $protocol): WhoisResponse
    {
        $query = \trim($query);

        if ('' === $query) {
            throw new WhoisInvalidQueryException('Пустой запрос.');
        }

        $kind = $this->parser->kind($query);
        $this->assertValidQuery($query, $kind);

        try {
            $data = $this->gateway->lookup($query, $protocol);
        } catch (\Throwable $exception) {
            throw new WhoisException('Не удалось получить данные WHOIS/RDAP.', 0, $exception);
        }

        $insight = \in_array($kind, ['ipv4', 'ipv6'], true) ? $this->insightLookup->lookup($query) : null;
        $dns = $this->dnsLookup->lookup($query, $kind);

        return $this->parser->parse(
            query: $query,
            kind: $kind,
            protocol: $data['protocol'],
            server: $data['server'],
            raw: $data['response'],
            dns: $dns,
            insight: $insight,
        );
    }

    private function assertValidQuery(string $query, string $kind): void
    {
        $valid = match ($kind) {
            'ipv4' => false !== \filter_var($query, \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV4),
            'ipv6' => false !== \filter_var($query, \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV6),
            'cidr' => $this->isValidCidr($query),
            'asn' => 1 === \preg_match('/^(?:AS)?\d{1,10}$/i', $query),
            default => $this->isValidDomain($query),
        };

        if (!$valid) {
            throw new WhoisInvalidQueryException('Некорректный запрос. Укажите домен, IP, CIDR или ASN.');
        }
    }

    private function isValidCidr(string $query): bool
    {
        $parts = \explode('/', $query, 2);

        if (2 !== \count($parts) || !\ctype_digit($parts[1])) {
            return false;
        }

        $mask = (int) $parts[1];

        if (false !== \filter_var($parts[0], \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV4)) {
            return $mask >= 0 && $mask <= 32;
        }

        if (false !== \filter_var($parts[0], \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV6)) {
            return $mask >= 0 && $mask <= 128;
        }

        return false;
    }

    private function isValidDomain(string $query): bool
    {
        if (\str_contains($query, '/') || 1 === \preg_match('/\s/u', $query)) {
            return false;
        }

        $ascii = \idn_to_ascii($query, \IDNA_DEFAULT, \INTL_IDNA_VARIANT_UTS46);

        return false !== $ascii && 1 === \preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i', $ascii);
    }
}
