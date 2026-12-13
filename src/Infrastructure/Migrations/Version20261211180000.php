<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store one pending email change per user.';
    }

    public function up(Schema $schema): void
    {
        $user = $schema->getTable('user');
        $user->addColumn('pending_email', Types::STRING, ['length' => 254, 'notnull' => false]);
        $user->addColumn('pending_email_token', Types::STRING, ['length' => 64, 'notnull' => false]);
        $user->addColumn('pending_email_expires_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
    }

    public function down(Schema $schema): void
    {
        $user = $schema->getTable('user');
        $user->dropColumn('pending_email');
        $user->dropColumn('pending_email_token');
        $user->dropColumn('pending_email_expires_at');
    }
}
