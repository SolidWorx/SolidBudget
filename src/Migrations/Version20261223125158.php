<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Bridge\Doctrine\Types\UlidType;

final class Version20261223125158 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the password reset request table';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('reset_password_request');
        $table->addColumn('id', UlidType::NAME);
        $table->addColumn('selector', Types::STRING, [
            'length' => 20,
        ]);
        $table->addColumn('hashed_token', Types::STRING, [
            'length' => 100,
        ]);
        $table->addColumn('requested_at', Types::DATETIME_IMMUTABLE);
        $table->addColumn('expires_at', Types::DATETIME_IMMUTABLE);
        $table->addColumn('user_id', UlidType::NAME);
        $table->setPrimaryKey(['id']);
        $table->addIndex(['selector'], 'IDX_7CE748A9692E25D');
        $table->addIndex(['user_id'], 'IDX_7CE748AA76ED395');
        $table->addForeignKeyConstraint('users', ['user_id'], ['id'], [
            'onDelete' => 'CASCADE',
        ], 'FK_7CE748AA76ED395');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('reset_password_request');
    }
}
