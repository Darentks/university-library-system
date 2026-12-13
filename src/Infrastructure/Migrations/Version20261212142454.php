<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212142454 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store attendee email addresses on bookings';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking ADD attendee_emails JSON DEFAULT \'[]\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking DROP attendee_emails');
    }
}
