<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Bridge\Doctrine\Types\UlidType;

final class Version20261223131500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the tenant and tenant membership tables';
    }

    public function up(Schema $schema): void
    {
        $tenant = $schema->createTable('platform_tenant');
        $tenant->addColumn('id', UlidType::NAME);
        $tenant->addColumn('domain', Types::STRING, [
            'length' => 255,
            'notnull' => false,
        ]);
        $tenant->addColumn('timezone', Types::STRING, [
            'length' => 64,
            'notnull' => false,
        ]);
        $tenant->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $tenant->addColumn('name', Types::STRING, [
            'length' => 255,
        ]);
        $tenant->addColumn('created_by_id', UlidType::NAME, [
            'notnull' => false,
        ]);
        $tenant->setPrimaryKey(['id']);
        $tenant->addUniqueIndex(['domain'], 'UNIQ_A4BEDF3FA7A91E0B');

        $membership = $schema->createTable('platform_user_tenant');
        $membership->addColumn('id', UlidType::NAME);
        $membership->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $membership->addColumn('user_id', UlidType::NAME);
        $membership->addColumn('tenant_id', UlidType::NAME);
        $membership->setPrimaryKey(['id']);
        $membership->addUniqueIndex(['user_id', 'tenant_id'], 'uniq_user_tenant');
        $membership->addIndex(['user_id'], 'IDX_64ACD9F8A76ED395');
        $membership->addIndex(['tenant_id'], 'IDX_64ACD9F89033212A');
        $membership->addForeignKeyConstraint('users', ['user_id'], ['id'], [
            'onDelete' => 'CASCADE',
        ], 'FK_64ACD9F8A76ED395');
        $membership->addForeignKeyConstraint('platform_tenant', ['tenant_id'], ['id'], [
            'onDelete' => 'CASCADE',
        ], 'FK_64ACD9F89033212A');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('platform_user_tenant');
        $schema->dropTable('platform_tenant');
    }
}
