<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Override;
use Symfony\Bridge\Doctrine\Types\UlidType;

final class Version20261223154500 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Add tenant roles, member deactivation and invitations';
    }

    public function up(Schema $schema): void
    {
        $membership = $schema->getTable('platform_user_tenant');
        $membership->addColumn('role', Types::STRING, [
            'length' => 64,
            'default' => 'member',
        ]);
        $membership->addColumn('deactivated_at', Types::DATETIME_IMMUTABLE, [
            'notnull' => false,
        ]);

        $invitation = $schema->createTable('platform_tenant_invitation');
        $invitation->addColumn('id', UlidType::NAME);
        $invitation->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $invitation->addColumn('accepted_at', Types::DATETIME_IMMUTABLE, [
            'notnull' => false,
        ]);
        $invitation->addColumn('revoked_at', Types::DATETIME_IMMUTABLE, [
            'notnull' => false,
        ]);
        $invitation->addColumn('email', Types::STRING, [
            'length' => 255,
        ]);
        $invitation->addColumn('role', Types::STRING, [
            'length' => 64,
        ]);
        $invitation->addColumn('token_hash', Types::STRING, [
            'length' => 64,
        ]);
        $invitation->addColumn('expires_at', Types::DATETIME_IMMUTABLE);
        $invitation->addColumn('tenant_id', UlidType::NAME);
        $invitation->addColumn('invited_by_id', UlidType::NAME, [
            'notnull' => false,
        ]);
        $invitation->setPrimaryKey(['id']);
        $invitation->addIndex(['tenant_id', 'email'], 'idx_invitation_tenant_email');
        $invitation->addUniqueIndex(['token_hash'], 'uniq_invitation_token_hash');
        $invitation->addIndex(['tenant_id'], 'IDX_297F08BD9033212A');
        $invitation->addIndex(['invited_by_id'], 'IDX_297F08BDA7B4A7E3');
        $invitation->addForeignKeyConstraint('platform_tenant', ['tenant_id'], ['id'], [
            'onDelete' => 'CASCADE',
        ], 'FK_297F08BD9033212A');
        $invitation->addForeignKeyConstraint('users', ['invited_by_id'], ['id'], [
            'onDelete' => 'SET NULL',
        ], 'FK_297F08BDA7B4A7E3');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $schema->dropTable('platform_tenant_invitation');

        $membership = $schema->getTable('platform_user_tenant');
        $membership->dropColumn('deactivated_at');
        $membership->dropColumn('role');
    }
}
