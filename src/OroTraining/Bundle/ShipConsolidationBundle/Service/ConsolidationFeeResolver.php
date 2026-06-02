<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ShipConsolidationBundle\Service;

use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Bundle\CustomerBundle\Entity\Customer;

/**
 * Resolves the Consolidation Fee for a given customer using a priority chain:
 *
 *   1. Customer entity field `consolidation_fee` (highest priority).
 *      Set directly on the Customer record via entity-extend.
 *      When not null, this value is returned immediately.
 *
 *   2. System Configuration @ Customer scope.
 *      Set in System Configuration UI per customer.
 *
 *   3. System Configuration @ Website scope.
 *      Set in System Configuration UI per website.
 *
 *   4. System Configuration @ Organization scope (global default).
 *      Set in System Configuration UI at the global level.
 *
 * Steps 2-4 are handled automatically by ConfigManager when a Customer entity
 * is passed as the $scopeIdentifier — the platform traverses scope managers in
 * priority order (customer → website → global) until a non-null value is found.
 */
class ConsolidationFeeResolver
{
    public const CONFIG_KEY = 'oro_training_ship_consolidation.consolidation_fee';

    public function __construct(
        private readonly ConfigManager $configManager,
    ) {
    }

    /**
     * Returns the effective consolidation fee for the given customer.
     *
     * Returns null when no fee is configured at any scope level.
     */
    public function getFee(Customer $customer): ?float
    {
        // Priority 1: customer entity-level override stored on the entity itself.
        // Available after `bin/console oro:entity-extend:update` runs the migration.
        $entityFee = $customer->getConsolidationFee();
        if (null !== $entityFee) {
            return (float) $entityFee;
        }

        // Priority 2-4: ConfigManager chains Customer → Website → Organization
        // automatically when a Customer entity is passed as $scopeIdentifier.
        $configFee = $this->configManager->get(self::CONFIG_KEY, false, false, $customer);

        return null !== $configFee ? (float) $configFee : null;
    }
}
