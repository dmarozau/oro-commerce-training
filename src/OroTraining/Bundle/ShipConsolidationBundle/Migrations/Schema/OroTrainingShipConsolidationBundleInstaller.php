<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ShipConsolidationBundle\Migrations\Schema;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\MigrationBundle\Migration\Installation;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;
use OroTraining\Bundle\ShipConsolidationBundle\Migrations\Schema\v1_0\AddShipConsolidationColumns;

/**
 * Entry point for a clean installation.
 * Delegates to the versioned migration class so the logic stays in one place.
 */
class OroTrainingShipConsolidationBundleInstaller implements Installation
{
    public function getMigrationVersion(): string
    {
        return 'v1_0';
    }

    public function up(Schema $schema, QueryBag $queries): void
    {
        (new AddShipConsolidationColumns())->up($schema, $queries);
    }
}
