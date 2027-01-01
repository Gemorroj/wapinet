<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove PunBB legacy identifiers from forum tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE forum DROP INDEX UNIQ_852BBECD184998FC');
        $this->addSql('ALTER TABLE forum DROP legacy_id');
        $this->addSql('ALTER TABLE forum_attachment DROP INDEX UNIQ_FB6964FE184998FC');
        $this->addSql('ALTER TABLE forum_attachment DROP legacy_id');
        $this->addSql('ALTER TABLE forum_post DROP INDEX UNIQ_996BCC5A184998FC');
        $this->addSql('ALTER TABLE forum_post DROP legacy_id');
        $this->addSql('ALTER TABLE forum_topic DROP INDEX UNIQ_853478CC184998FC');
        $this->addSql('ALTER TABLE forum_topic DROP legacy_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE forum ADD legacy_id INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_852BBECD184998FC ON forum (legacy_id)');
        $this->addSql('ALTER TABLE forum_attachment ADD legacy_id INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FB6964FE184998FC ON forum_attachment (legacy_id)');
        $this->addSql('ALTER TABLE forum_post ADD legacy_id INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_996BCC5A184998FC ON forum_post (legacy_id)');
        $this->addSql('ALTER TABLE forum_topic ADD legacy_id INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_853478CC184998FC ON forum_topic (legacy_id)');
    }
}
