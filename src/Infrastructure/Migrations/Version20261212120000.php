<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create enquiry and enquiry reply tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE enquiry (id INT AUTO_INCREMENT NOT NULL, subject VARCHAR(255) NOT NULL, content LONGTEXT NOT NULL, submitted_at DATETIME NOT NULL, status VARCHAR(32) NOT NULL, category VARCHAR(100) NOT NULL, user_id INT NOT NULL, INDEX IDX_ENQUIRY_USER (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE enquiry_reply (id INT AUTO_INCREMENT NOT NULL, content LONGTEXT NOT NULL, created_at DATETIME NOT NULL, enquiry_id INT NOT NULL, author_id INT NOT NULL, INDEX IDX_ENQUIRY_REPLY_ENQUIRY (enquiry_id), INDEX IDX_ENQUIRY_REPLY_AUTHOR (author_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE enquiry ADD CONSTRAINT FK_ENQUIRY_USER FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE enquiry_reply ADD CONSTRAINT FK_ENQUIRY_REPLY_ENQUIRY FOREIGN KEY (enquiry_id) REFERENCES enquiry (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE enquiry_reply ADD CONSTRAINT FK_ENQUIRY_REPLY_AUTHOR FOREIGN KEY (author_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE enquiry_reply');
        $this->addSql('DROP TABLE enquiry');
    }
}
