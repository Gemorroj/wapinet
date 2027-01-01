<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add forum subscriptions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE forum_subscription (
                id INT AUTO_INCREMENT NOT NULL,
                user_id INT NOT NULL,
                topic_id INT NOT NULL,
                created_at DATETIME NOT NULL,
                INDEX forum_subscription_topic_idx (topic_id),
                UNIQUE INDEX forum_subscription_user_topic_idx (user_id, topic_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB
            SQL);
        $this->addSql('ALTER TABLE forum_subscription ADD CONSTRAINT fk_forum_subscription_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE forum_subscription ADD CONSTRAINT fk_forum_subscription_topic FOREIGN KEY (topic_id) REFERENCES forum_topic (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE forum_subscription');
    }
}
