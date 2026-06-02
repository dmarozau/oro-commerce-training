<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ShipConsolidationBundle\Migrations\Schema\v1_0;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\EntityBundle\EntityConfig\DatagridScope;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Oro\Bundle\EntityExtendBundle\Migration\OroOptions;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

/**
 * Adds three extended fields:
 *
 *   1. oro_checkout.is_ship_consolidation  (boolean, nullable)
 *      — Whether the buyer opted in for consolidated shipment at checkout.
 *
 *   2. oro_order.is_ship_consolidation     (boolean, nullable)
 *      — Snapshot copied from Checkout when the order is placed
 *        (see CopyShipConsolidationToOrderListener).
 *
 *   3. oro_customer.consolidation_fee      (decimal 10,2, nullable)
 *      — Customer-level fee override. Checked first in ConsolidationFeeResolver
 *        before falling back to Website- and Organization-level system config.
 *
 * After running this migration, execute:
 *   bin/console oro:entity-extend:update
 * to generate the getter/setter methods on Checkout, Order and Customer entities.
 */
class AddShipConsolidationColumns implements Migration
{
    public function up(Schema $schema, QueryBag $queries): void
    {
        $this->addCheckoutFlag($schema);
        $this->addOrderFlag($schema);
        $this->addCustomerFee($schema);
    }

    /**
     * Adds is_ship_consolidation (boolean) to oro_checkout.
     * Registered in OroCommerce entity-extend system so that the Checkout entity
     * gains getIsShipConsolidation() / setIsShipConsolidation() after extend:update.
     */
    private function addCheckoutFlag(Schema $schema): void
    {
        $table = $schema->getTable('oro_checkout');

        if ($table->hasColumn('is_ship_consolidation')) {
            return;
        }

        $table->addColumn(
            'is_ship_consolidation',
            'boolean',
            [
                'notnull'       => false,
                OroOptions::KEY => [
                    'entity'    => ['label' => 'oro_training.ship_consolidation.checkout.is_ship_consolidation.label'],
                    'extend'    => ['owner' => ExtendScope::OWNER_CUSTOM],
                    'datagrid'  => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                    'form'      => ['is_enabled' => true],
                    'view'      => ['is_displayable' => true],
                    'merge'     => ['display' => false],
                    'dataaudit' => ['auditable' => false],
                ],
            ]
        );
    }

    /**
     * Adds is_ship_consolidation (boolean) to oro_order.
     */
    private function addOrderFlag(Schema $schema): void
    {
        $table = $schema->getTable('oro_order');

        if ($table->hasColumn('is_ship_consolidation')) {
            return;
        }

        $table->addColumn(
            'is_ship_consolidation',
            'boolean',
            [
                'notnull'       => false,
                OroOptions::KEY => [
                    'entity'    => ['label' => 'oro_training.ship_consolidation.order.is_ship_consolidation.label'],
                    'extend'    => ['owner' => ExtendScope::OWNER_CUSTOM],
                    'datagrid'  => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                    'form'      => ['is_enabled' => false],
                    'view'      => ['is_displayable' => true],
                    'merge'     => ['display' => false],
                    'dataaudit' => ['auditable' => true],
                ],
            ]
        );
    }

    /**
     * Adds consolidation_fee (decimal) to oro_customer.
     *
     * Represents a customer-level fee override. When set, ConsolidationFeeResolver
     * returns this value without querying the system configuration at all.
     */
    private function addCustomerFee(Schema $schema): void
    {
        $table = $schema->getTable('oro_customer');

        if ($table->hasColumn('consolidation_fee')) {
            return;
        }

        $table->addColumn(
            'consolidation_fee',
            'decimal',
            [
                'precision'     => 10,
                'scale'         => 2,
                'notnull'       => false,
                OroOptions::KEY => [
                    'entity'    => ['label' => 'oro_training.ship_consolidation.customer.consolidation_fee.label'],
                    'extend'    => ['owner' => ExtendScope::OWNER_CUSTOM],
                    'datagrid'  => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                    'form'      => ['is_enabled' => true],
                    'view'      => ['is_displayable' => true],
                    'merge'     => ['display' => false],
                    'dataaudit' => ['auditable' => true],
                ],
            ]
        );
    }
}
