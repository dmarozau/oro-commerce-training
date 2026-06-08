<?php

namespace OroTraining\Bundle\PriceHideBundle\Migrations\Schema\v1_0;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Oro\Bundle\EntityExtendBundle\Migration\OroOptions;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

/**
 * Adds 'hide_prices' extend boolean field to the CustomerGroup entity.
 */
class AddHidePricesFieldToCustomerGroup implements Migration
{
    public function up(Schema $schema, QueryBag $queries): void
    {
        $schema->getTable('oro_customer_group')->addColumn(
            'hide_prices',
            'boolean',
            [
                'notnull' => false,
                'default' => false,
                OroOptions::KEY => [
                    'entity' => [
                        'label' => 'oro_training.price_hide.customer_group.hide_prices.label',
                    ],
                    'extend' => [
                        'owner' => ExtendScope::OWNER_CUSTOM,
                    ],
                    'form'  => ['is_enabled' => true],
                    'view'  => ['is_displayable' => false],
                ],
            ]
        );
    }
}
