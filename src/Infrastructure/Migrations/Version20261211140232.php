<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211140232 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add minimal borrow and append-only late_fee tables';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE borrow (id INT AUTO_INCREMENT NOT NULL, borrowed_at DATETIME NOT NULL, due_at DATETIME NOT NULL, returned_at DATETIME DEFAULT NULL, pending_reminder_sent_at DATETIME DEFAULT NULL, last_overdue_reminder_sent_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, book_id INT NOT NULL, extended_from_id INT DEFAULT NULL, INDEX IDX_55DBA8B0A76ED395 (user_id), INDEX IDX_55DBA8B016A2B381 (book_id), INDEX IDX_55DBA8B0F8E2FAD3 (extended_from_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE late_fee (id INT AUTO_INCREMENT NOT NULL, amount NUMERIC(10, 2) NOT NULL, reason VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, borrow_id INT NOT NULL, INDEX IDX_F4A03875D4C006C8 (borrow_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE borrow ADD CONSTRAINT FK_55DBA8B0A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE borrow ADD CONSTRAINT FK_55DBA8B016A2B381 FOREIGN KEY (book_id) REFERENCES book (id)');
        $this->addSql('ALTER TABLE borrow ADD CONSTRAINT FK_55DBA8B0F8E2FAD3 FOREIGN KEY (extended_from_id) REFERENCES borrow (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE late_fee ADD CONSTRAINT FK_F4A03875D4C006C8 FOREIGN KEY (borrow_id) REFERENCES borrow (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE borrow DROP FOREIGN KEY FK_55DBA8B0A76ED395');
        $this->addSql('ALTER TABLE borrow DROP FOREIGN KEY FK_55DBA8B016A2B381');
        $this->addSql('ALTER TABLE borrow DROP FOREIGN KEY FK_55DBA8B0F8E2FAD3');
        $this->addSql('ALTER TABLE late_fee DROP FOREIGN KEY FK_F4A03875D4C006C8');
        $this->addSql('DROP TABLE late_fee');
        $this->addSql('DROP TABLE borrow');
    }
}
