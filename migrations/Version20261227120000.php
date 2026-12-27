<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Collapses the obsolete ROLE_SUPER_ADMIN/ROLE_ADMIN split into the single ROLE_ADMIN role.
 */
final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Collapse ROLE_SUPER_ADMIN and ROLE_ADMIN into ROLE_ADMIN';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE `user` SET roles = NULL WHERE roles IS NOT NULL AND roles NOT LIKE '%ROLE_ADMIN%' AND roles NOT LIKE '%ROLE_SUPER_ADMIN%'");
        $this->addSql("UPDATE `user` SET roles = 'ROLE_ADMIN' WHERE roles IS NOT NULL AND (roles LIKE '%ROLE_ADMIN%' OR roles LIKE '%ROLE_SUPER_ADMIN%')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE `user` SET roles = 'ROLE_SUPER_ADMIN' WHERE roles LIKE '%ROLE_ADMIN%'");
    }
}
