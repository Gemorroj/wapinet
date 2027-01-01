<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * Verifies unsalted SHA-1 hashes imported from PunBB and lets Symfony
 * upgrade them to the current hasher after a successful login.
 */
final class LegacyPunbbPasswordHasher implements PasswordHasherInterface
{
    public function hash(#[\SensitiveParameter] string $plainPassword): string
    {
        throw new \LogicException('Legacy PunBB passwords are read-only.');
    }

    public function verify(string $hashedPassword, #[\SensitiveParameter] string $plainPassword): bool
    {
        if (PasswordHasherInterface::MAX_PASSWORD_LENGTH < \strlen($plainPassword)) {
            return false;
        }

        if (40 !== \strlen($hashedPassword)) {
            return false;
        }

        return \hash_equals(\strtolower($hashedPassword), \sha1($plainPassword));
    }

    public function needsRehash(string $hashedPassword): bool
    {
        return true;
    }
}
