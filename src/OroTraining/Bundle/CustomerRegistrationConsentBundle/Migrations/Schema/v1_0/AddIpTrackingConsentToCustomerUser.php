<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerRegistrationConsentBundle\Migrations\Schema\v1_0;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\EntityBundle\EntityConfig\DatagridScope;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Oro\Bundle\EntityExtendBundle\Migration\OroOptions;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

/**
 * Adds the `allow_ip_tracking` boolean field to the `oro_customer_user` table.
 *
 * After running `php bin/console oro:entity-extend:update`, the CustomerUser
 * entity proxy will expose:
 *   - getAllowIpTracking(): ?bool
 *   - setAllowIpTracking(?bool $value): self
 */
class AddIpTrackingConsentToCustomerUser implements Migration
{
    public function up(Schema $schema, QueryBag $queries): void
    {
        $table = $schema->getTable('oro_customer_user');

        $table->addColumn(
            'allow_ip_tracking',
            'boolean',
            [
                'notnull' => false,
                'default' => false,
                OroOptions::KEY => [
                    'entity'     => [
                        'label'       => 'oro_training.customer_registration_consent.customer_user.allow_ip_tracking.label',
                        'description' => 'oro_training.customer_registration_consent.customer_user.allow_ip_tracking.description',
                    ],
                    'extend'     => [
                        'owner' => ExtendScope::OWNER_CUSTOM,
                    ],
                    'datagrid'   => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                    // is_enabled=true: DynamicFieldsExtension (registered globally
                    // without extended_type) will automatically inject this field
                    // into any admin form whose data_class is CustomerUser —
                    // including the CustomerUser edit form in the back-office.
                    'form'       => ['is_enabled' => true],
                    'view'       => ['is_displayable' => true],
                    'dataaudit'  => ['auditable' => true],
                    'importexport' => ['excluded' => false, 'order' => 100],
                ],
            ]
        );
    }
}
