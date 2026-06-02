<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ShipConsolidationBundle\Workflow;

use Oro\Bundle\WorkflowBundle\Configuration\WorkflowDefinitionBuilderExtensionInterface;

/**
 * Adds is_ship_consolidation attribute to all checkout workflows (b2b_flow_checkout,
 * b2b_flow_checkout_single_page) so the flag is stored on the WorkflowItem and
 * synced to/from Checkout::isShipConsolidation via property_path.
 */
class ShipConsolidationWorkflowExtension implements WorkflowDefinitionBuilderExtensionInterface
{
    private const CHECKOUT_WORKFLOWS = [
        'b2b_flow_checkout',
        'b2b_flow_checkout_single_page',
    ];

    public function prepare($workflowName, array $configuration): array
    {
        if (!in_array($workflowName, self::CHECKOUT_WORKFLOWS, true)) {
            return $configuration;
        }

        $configuration['attributes']['is_ship_consolidation'] = [
            'type'          => 'bool',
            'label'         => 'Ship Consolidation',
            'property_path' => 'checkout.isShipConsolidation',
        ];

        return $configuration;
    }
}
