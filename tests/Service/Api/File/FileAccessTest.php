<?php

declare(strict_types=1);

namespace App\Tests\Service\Api\File;

use App\Entity\File;
use App\Exception\PublicHttpException;
use App\Service\Api\File\FileAccess;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class FileAccessTest extends TestCase
{
    public function testRejectsQueryPassword(): void
    {
        $fileAccess = $this->createFileAccessWithHasher(false);
        $file = (new File())->setId(1)->setHidden(false)->setPassword('hash');
        $request = Request::create('/api/files/1?password=secret', 'GET');

        $this->expectException(PublicHttpException::class);
        $this->expectExceptionMessage('Для доступа к файлу требуется пароль.');

        $fileAccess->assertCanAccess($file, $request);
    }

    public function testRateLimitsWrongPasswordAttempts(): void
    {
        $fileAccess = $this->createFileAccessWithHasher(false);
        $file = (new File())->setId(2)->setHidden(false)->setPassword('hash');
        $request = Request::create('/api/files/2', 'GET', server: ['HTTP_X_FILE_PASSWORD' => 'wrong']);

        for ($attempt = 0; $attempt < 10; ++$attempt) {
            try {
                $fileAccess->assertCanAccess($file, $request);
                static::fail('Expected invalid password exception.');
            } catch (PublicHttpException $exception) {
                static::assertSame(403, $exception->getStatusCode());
            }
        }

        $this->expectException(TooManyRequestsHttpException::class);

        $fileAccess->assertCanAccess($file, $request);
    }

    public function testAcceptsEncodedNonAsciiPasswordHeader(): void
    {
        $hasher = $this->createMock(PasswordHasherInterface::class);
        $hasher->expects($this->once())->method('verify')->with('hash', 'пароль')->willReturn(true);

        $passwordHasherFactory = $this->createStub(PasswordHasherFactoryInterface::class);
        $passwordHasherFactory->method('getPasswordHasher')->willReturn($hasher);

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $limiter = new RateLimiterFactory(
            ['id' => 'test_password_encoded', 'policy' => 'sliding_window', 'limit' => 10, 'interval' => '1 minute'],
            new InMemoryStorage(),
        );

        $file = (new File())->setId(3)->setHidden(false)->setPassword('hash');
        $request = Request::create('/api/files/3', 'GET', server: ['HTTP_X_FILE_PASSWORD' => \rawurlencode('пароль')]);

        new FileAccess($security, $passwordHasherFactory, $limiter)->assertCanAccess($file, $request);
    }

    private function createFileAccessWithHasher(bool $valid): FileAccess
    {
        $hasher = $this->createStub(PasswordHasherInterface::class);
        $hasher->method('verify')->willReturn($valid);

        $passwordHasherFactory = $this->createStub(PasswordHasherFactoryInterface::class);
        $passwordHasherFactory->method('getPasswordHasher')->willReturn($hasher);

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $limiter = new RateLimiterFactory(
            ['id' => 'test_password', 'policy' => 'sliding_window', 'limit' => 10, 'interval' => '1 minute'],
            new InMemoryStorage(),
        );

        return new FileAccess($security, $passwordHasherFactory, $limiter);
    }
}
