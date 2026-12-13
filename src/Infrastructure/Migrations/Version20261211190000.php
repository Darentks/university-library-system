<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store email two-factor preferences and retain protection for existing accounts.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('user')->addColumn('email_two_factor_enabled', Types::BOOLEAN, ['default' => true]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('user')->dropColumn('email_two_factor_enabled');
    }
}
