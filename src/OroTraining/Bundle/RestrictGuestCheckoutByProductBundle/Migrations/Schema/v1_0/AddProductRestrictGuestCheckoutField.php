<?php

declare(strict_types=1);

namespace OroTraining\Bundle\RestrictGuestCheckoutByProductBundle\Migrations\Schema\v1_0;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\EntityBundle\EntityConfig\DatagridScope;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Oro\Bundle\EntityExtendBundle\Migration\Extension\ExtendExtensionAwareInterface;
use Oro\Bundle\EntityExtendBundle\Migration\Extension\ExtendExtensionAwareTrait;
use Oro\Bundle\EntityExtendBundle\Migration\OroOptions;
use Oro\Bundle\EntityExtendBundle\Migration\Query\EnumDataValue;
use Oro\Bundle\EntityExtendBundle\Migration\Query\InsertEnumValuesQuery;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

class AddProductRestrictGuestCheckoutField implements Migration, ExtendExtensionAwareInterface
{
    use ExtendExtensionAwareTrait;

    public const RESTRICT_GUEST_CHECKOUT_ENUM_CODE = 'product_restrict_guest_checkout_type';

    /**
     * {@inheritDoc}
     */
    public function up(Schema $schema, QueryBag $queries): void
    {
        $this->addRestrictGuestCheckoutField($schema, $queries);
    }

    /**
     * Adds a single-select enum field for "Restrict Guest Checkout".
     *
     * Options:
     *   - enabled
     *   - disabled
     */
    private function addRestrictGuestCheckoutField(Schema $schema, QueryBag $queries): void
    {
        $this->extendExtension->addEnumField(
            $schema,
            'oro_product',
            'restrict_guest_checkout',
            self::RESTRICT_GUEST_CHECKOUT_ENUM_CODE,
            false, // not multiple
            false, // not immutable
            [
                'entity'    => ['label' => 'oro_training.restrict_guest_checkout_by_product.product.restrict_guest_checkout.label'],
                'extend'    => ['owner' => ExtendScope::OWNER_CUSTOM],
                'datagrid'  => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                'dataaudit' => ['auditable' => true],
                'importexport' => ['excluded' => false, 'order' => 20],
            ]
        );

        $queries->addPostQuery(new InsertEnumValuesQuery(
            $this->extendExtension,
            self::RESTRICT_GUEST_CHECKOUT_ENUM_CODE,
            [
                new EnumDataValue('disabled', 'Disabled', 1, true),
                new EnumDataValue('enabled', 'Enabled', 2),
            ]
        ));
    }
}
