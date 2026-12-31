<?php

declare(strict_types=1);

namespace App\Tests\Service\Network;

use App\Service\Network\IpAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IpAddressTest extends TestCase
{
    public function testValidatesAddresses(): void
    {
        static::assertTrue(IpAddress::isValid('8.8.8.8'));
        static::assertTrue(IpAddress::isValid('2001:4860:4860::8888'));
        static::assertFalse(IpAddress::isValid('not-an-ip'));
        static::assertFalse(IpAddress::isValid(null));
    }

    public function testDetectsPublicAddresses(): void
    {
        static::assertTrue(IpAddress::isPublic('8.8.8.8'));
        static::assertFalse(IpAddress::isPublic('127.0.0.1'));
        static::assertFalse(IpAddress::isPublic('192.168.1.10'));
        static::assertFalse(IpAddress::isPublic('10.0.0.1'));
        static::assertFalse(IpAddress::isPublic('::1'));
    }

    public function testDetectsPublicAndIpv4Addresses(): void
    {
        static::assertTrue(IpAddress::isPublic('8.8.8.8'));
        static::assertFalse(IpAddress::isPublic('127.0.0.1'));
        static::assertFalse(IpAddress::isPublic('192.168.0.1'));
        static::assertFalse(IpAddress::isPublic(null));

        static::assertTrue(IpAddress::isIpv4('8.8.8.8'));
        static::assertFalse(IpAddress::isIpv4('2a00:1450:4010:c0e::64'));
    }

    #[DataProvider('nonPublicAddresses')]
    public function testRejectsSpecialAndEmbeddedAddresses(string $ip): void
    {
        static::assertFalse(IpAddress::isPublic($ip));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function nonPublicAddresses(): iterable
    {
        foreach ([
            '100.64.0.1',
            '192.0.0.1',
            '192.0.2.1',
            '198.18.0.1',
            '198.51.100.1',
            '203.0.113.1',
            '224.0.0.1',
            '::ffff:127.0.0.1',
            '::ffff:10.0.0.1',
            '64:ff9b::7f00:1',
            '2002:7f00:1::',
            '2001::1',
            '2001:db8::1',
            'ff00::1',
        ] as $ip) {
            yield $ip => [$ip];
        }
    }

    public function testAcceptsPublicIpv6Address(): void
    {
        static::assertTrue(IpAddress::isPublic('2606:4700:4700::1111'));
    }

    public function testBuildsIpv4ReverseNames(): void
    {
        static::assertSame('61.149.175.46', IpAddress::reverseLabel('46.175.149.61'));
        static::assertSame('61.149.175.46.in-addr.arpa', IpAddress::ptrName('46.175.149.61'));
    }

    public function testBuildsIpv6ReverseNames(): void
    {
        $label = \implode('.', \array_reverse(\str_split(\bin2hex((string) \inet_pton('2a00:1450:4010:c0e::64')))));

        static::assertSame($label, IpAddress::reverseLabel('2a00:1450:4010:c0e::64'));
        static::assertSame($label.'.ip6.arpa', IpAddress::ptrName('2a00:1450:4010:c0e::64'));
    }
}
