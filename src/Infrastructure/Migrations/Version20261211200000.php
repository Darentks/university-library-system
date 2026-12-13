<?php

declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Bind verification links to the current email issuance.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('user')->addColumn('email_verification_nonce', Types::STRING, ['length' => 32, 'notnull' => false]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('user')->dropColumn('email_verification_nonce');
    }
}
