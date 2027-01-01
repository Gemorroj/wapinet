<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add forum tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE forum (
                id INT AUTO_INCREMENT NOT NULL,
                name VARCHAR(200) NOT NULL,
                description LONGTEXT DEFAULT NULL,
                position INT DEFAULT 0 NOT NULL,
                legacy_id INT DEFAULT NULL,
                UNIQUE INDEX UNIQ_852BBECD184998FC (legacy_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE forum_topic (
                id INT AUTO_INCREMENT NOT NULL,
                forum_id INT NOT NULL,
                user_id INT DEFAULT NULL,
                subject VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL,
                last_post_at DATETIME NOT NULL,
                closed TINYINT(1) DEFAULT 0 NOT NULL,
                sticky TINYINT(1) DEFAULT 0 NOT NULL,
                views INT DEFAULT 0 NOT NULL,
                legacy_id INT DEFAULT NULL,
                INDEX forum_topic_forum_idx (forum_id),
                INDEX forum_topic_last_post_idx (last_post_at),
                INDEX IDX_853478CCA76ED395 (user_id),
                UNIQUE INDEX UNIQ_853478CC184998FC (legacy_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB
            SQL);
        $this->addSql('ALTER TABLE forum_topic ADD CONSTRAINT fk_forum_topic_forum FOREIGN KEY (forum_id) REFERENCES forum (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE forum_topic ADD CONSTRAINT fk_forum_topic_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL');

        $this->addSql(<<<'SQL'
            CREATE TABLE forum_post (
                id INT AUTO_INCREMENT NOT NULL,
                topic_id INT NOT NULL,
                user_id INT DEFAULT NULL,
                message LONGTEXT NOT NULL,
                ip VARCHAR(45) DEFAULT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME DEFAULT NULL,
                legacy_id INT DEFAULT NULL,
                INDEX forum_post_topic_idx (topic_id),
                INDEX IDX_996BCC5AA76ED395 (user_id),
                UNIQUE INDEX UNIQ_996BCC5A184998FC (legacy_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB
            SQL);
        $this->addSql('ALTER TABLE forum_post ADD CONSTRAINT fk_forum_post_topic FOREIGN KEY (topic_id) REFERENCES forum_topic (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE forum_post ADD CONSTRAINT fk_forum_post_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL');

        $this->addSql(<<<'SQL'
            CREATE TABLE forum_attachment (
                id INT AUTO_INCREMENT NOT NULL,
                post_id INT NOT NULL,
                original_name VARCHAR(255) NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                mime_type VARCHAR(128) NOT NULL,
                file_size INT DEFAULT 0 NOT NULL,
                downloads INT DEFAULT 0 NOT NULL,
                created_at DATETIME NOT NULL,
                legacy_id INT DEFAULT NULL,
                INDEX forum_attachment_post_idx (post_id),
                UNIQUE INDEX UNIQ_FB6964FE184998FC (legacy_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB
            SQL);
        $this->addSql('ALTER TABLE forum_attachment ADD CONSTRAINT fk_forum_attachment_post FOREIGN KEY (post_id) REFERENCES forum_post (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE forum_attachment');
        $this->addSql('DROP TABLE forum_post');
        $this->addSql('DROP TABLE forum_topic');
        $this->addSql('DROP TABLE forum');
    }
}
