<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261212140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make email two-factor authentication opt-in for new accounts.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('user')->getColumn('email_two_factor_enabled')->setDefault(false);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('user')->getColumn('email_two_factor_enabled')->setDefault(true);
    }
}
