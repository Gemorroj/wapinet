<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testAdminFlagMapsToSingleRole(): void
    {
        $user = new User();
        static::assertFalse($user->isAdmin());
        static::assertSame(['ROLE_USER'], $user->getRoles());

        $user->setAdmin(true);
        static::assertTrue($user->isAdmin());
        static::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $user->getRoles());

        $user->setAdmin(false);
        static::assertFalse($user->isAdmin());
        static::assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testObsoleteSuperAdminRoleDoesNotGrantAdminAccess(): void
    {
        $user = new User()->setRoles(['ROLE_SUPER_ADMIN']);

        static::assertFalse($user->isAdmin());
    }
}
