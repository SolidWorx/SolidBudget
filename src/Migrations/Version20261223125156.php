<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Bridge\Doctrine\Types\UlidType;

final class Version20261223125156 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Baseline: users table';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('users');
        $table->addColumn('id', UlidType::NAME);
        $table->addColumn('first_name', Types::STRING, [
            'length' => 45,
            'notnull' => false,
        ]);
        $table->addColumn('last_name', Types::STRING, [
            'length' => 45,
            'notnull' => false,
        ]);
        $table->addColumn('mobile', Types::STRING, [
            'length' => 255,
            'notnull' => false,
        ]);
        $table->addColumn('email', Types::STRING, [
            'length' => 180,
        ]);
        $table->addColumn('enabled', Types::BOOLEAN);
        $table->addColumn('verified', Types::BOOLEAN);
        $table->addColumn('password', Types::STRING, [
            'length' => 255,
        ]);
        $table->addColumn('last_login', Types::DATETIME_MUTABLE, [
            'notnull' => false,
        ]);
        $table->addColumn('roles', Types::JSON);
        $table->addColumn('google_id', Types::STRING, [
            'length' => 45,
            'notnull' => false,
        ]);
        $table->addColumn('timezone', Types::STRING, [
            'length' => 64,
            'notnull' => false,
        ]);
        $table->addColumn('locale', Types::STRING, [
            'length' => 16,
            'notnull' => false,
        ]);
        $table->addColumn('preferences', Types::JSON, [
            'notnull' => false,
        ]);
        $table->addColumn('totp_secret', Types::STRING, [
            'length' => 64,
            'notnull' => false,
        ]);
        $table->addColumn('auth_code', Types::STRING, [
            'length' => 45,
            'notnull' => false,
        ]);
        $table->addColumn('email_auth_enabled', Types::BOOLEAN, [
            'notnull' => false,
        ]);
        $table->addColumn('trusted_version', Types::INTEGER, [
            'default' => 0,
        ]);
        $table->addColumn('backup_codes', Types::JSON, [
            'notnull' => false,
        ]);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['email'], 'UNIQ_1483A5E9E7927C74');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('users');
    }
}
