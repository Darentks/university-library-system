<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212131500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add optional private image attachments to enquiries and replies';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE enquiry ADD image_filename VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE enquiry_reply ADD image_filename VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE enquiry DROP image_filename');
        $this->addSql('ALTER TABLE enquiry_reply DROP image_filename');
    }
}
