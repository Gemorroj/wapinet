<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove news author';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE news DROP FOREIGN KEY FK_1DD39950B03A8386');
        $this->addSql('DROP INDEX IDX_1DD39950B03A8386 ON news');
        $this->addSql('ALTER TABLE news DROP COLUMN created_by_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE news ADD created_by_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_1DD39950B03A8386 ON news (created_by_id)');
        $this->addSql('ALTER TABLE news ADD CONSTRAINT FK_1DD39950B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
    }
}
