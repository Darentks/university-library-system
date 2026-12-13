<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213050605 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE borrow DROP INDEX IDX_55DBA8B0F8E2FAD3, ADD UNIQUE INDEX UNIQ_55DBA8B0F8E2FAD3 (extended_from_id)');
        $this->addSql('ALTER TABLE borrow DROP FOREIGN KEY `FK_55DBA8B016A2B381`');
        $this->addSql('ALTER TABLE borrow DROP FOREIGN KEY `FK_55DBA8B0A76ED395`');
        $this->addSql('ALTER TABLE borrow DROP borrowed_at');
        $this->addSql('ALTER TABLE borrow ADD CONSTRAINT FK_55DBA8B016A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE borrow ADD CONSTRAINT FK_55DBA8B0A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE enquiry RENAME INDEX idx_enquiry_user TO IDX_9D996984A76ED395');
        $this->addSql('ALTER TABLE enquiry_reply RENAME INDEX idx_enquiry_reply_enquiry TO IDX_5310EC03BD918DFF');
        $this->addSql('ALTER TABLE enquiry_reply RENAME INDEX idx_enquiry_reply_author TO IDX_5310EC03F675F31B');
        $this->addSql('ALTER TABLE user ADD email_two_factor_enabled TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE borrow DROP INDEX UNIQ_55DBA8B0F8E2FAD3, ADD INDEX IDX_55DBA8B0F8E2FAD3 (extended_from_id)');
        $this->addSql('ALTER TABLE borrow DROP FOREIGN KEY FK_55DBA8B0A76ED395');
        $this->addSql('ALTER TABLE borrow DROP FOREIGN KEY FK_55DBA8B016A2B381');
        $this->addSql('ALTER TABLE borrow ADD borrowed_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE borrow ADD CONSTRAINT `FK_55DBA8B0A76ED395` FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE borrow ADD CONSTRAINT `FK_55DBA8B016A2B381` FOREIGN KEY (book_id) REFERENCES book (id)');
        $this->addSql('ALTER TABLE enquiry RENAME INDEX idx_9d996984a76ed395 TO IDX_ENQUIRY_USER');
        $this->addSql('ALTER TABLE enquiry_reply RENAME INDEX idx_5310ec03f675f31b TO IDX_ENQUIRY_REPLY_AUTHOR');
        $this->addSql('ALTER TABLE enquiry_reply RENAME INDEX idx_5310ec03bd918dff TO IDX_ENQUIRY_REPLY_ENQUIRY');
        $this->addSql('ALTER TABLE user DROP email_two_factor_enabled');
    }
}
