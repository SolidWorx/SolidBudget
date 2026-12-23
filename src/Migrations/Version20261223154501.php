<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;
use SolidWorx\Platform\PlatformBundle\Doctrine\Migration\UserTenantRoleBackfill;

/**
 * Separate from the migration that adds `role`: addSql() statements run before Schema changes.
 */
final class Version20261223154501 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Make the first member of each existing workspace its owner';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(UserTenantRoleBackfill::sql($this->connection));
    }

    #[Override]
    public function down(Schema $schema): void
    {
        // Nothing to undo: reverting the previous migration drops the column.
    }
}
