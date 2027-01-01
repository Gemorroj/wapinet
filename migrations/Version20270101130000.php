<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add notifications and remove event email subsystem';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE notification (
                id INT AUTO_INCREMENT NOT NULL,
                user_id INT NOT NULL,
                type ENUM('forum_reply', 'friend_add', 'friend_delete', 'friend_file_add', 'friend_gist_add') NOT NULL,
                source_type ENUM('forum_topic', 'user', 'file', 'gist') DEFAULT NULL,
                source_id INT DEFAULT NULL,
                dedupe_key VARCHAR(128) DEFAULT NULL,
                subject VARCHAR(255) NOT NULL,
                url VARCHAR(255) DEFAULT NULL,
                actor VARCHAR(180) DEFAULT NULL,
                created_at DATETIME NOT NULL,
                read_at DATETIME DEFAULT NULL,
                INDEX notification_user_created_idx (user_id, created_at),
                INDEX notification_user_read_idx (user_id, read_at),
                INDEX notification_source_idx (source_type, source_id),
                UNIQUE INDEX notification_user_dedupe_idx (user_id, dedupe_key),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB
            SQL);
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('DROP TABLE event');
        $this->addSql('ALTER TABLE user_subscriber DROP email_friends');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user_subscriber ADD email_friends TINYINT(1) DEFAULT 1 NOT NULL');
        $this->addSql(<<<'SQL'
            CREATE TABLE event (
                id INT AUTO_INCREMENT NOT NULL,
                user_id INT NOT NULL,
                created_at DATETIME NOT NULL,
                subject VARCHAR(255) NOT NULL,
                variables JSON DEFAULT NULL,
                template VARCHAR(255) NOT NULL,
                need_email TINYINT(1) DEFAULT 0 NOT NULL,
                INDEX IDX_3BAE0AA7A76ED395 (user_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB
            SQL);
        $this->addSql('ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA7A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('DROP TABLE notification');
    }
}
