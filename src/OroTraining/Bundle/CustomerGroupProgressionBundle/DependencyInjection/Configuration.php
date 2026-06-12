<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerGroupProgressionBundle\DependencyInjection;

use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Bundle\ConfigBundle\DependencyInjection\SettingsBuilder;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Defines the 4 system configuration settings for automatic Customer Group progression.
 *
 * Settings:
 *   retail_to_wholesale_enabled   (bool)    – enable/disable the transition
 *   retail_to_wholesale_threshold (integer) – cumulative spend in USD to trigger upgrade
 *   wholesale_to_partners_enabled (bool)    – enable/disable the transition
 *   wholesale_to_partners_threshold (integer) – cumulative spend in USD to trigger upgrade
 */
class Configuration implements ConfigurationInterface
{
    public const ROOT_NODE = 'oro_training_customer_group_progression';

    public const DEFAULT_REGISTRATION_GROUP     = 'default_registration_group';
    public const RETAIL_TO_WHOLESALE_ENABLED   = 'retail_to_wholesale_enabled';
    public const RETAIL_TO_WHOLESALE_THRESHOLD = 'retail_to_wholesale_threshold';
    public const WHOLESALE_TO_PARTNERS_ENABLED   = 'wholesale_to_partners_enabled';
    public const WHOLESALE_TO_PARTNERS_THRESHOLD = 'wholesale_to_partners_threshold';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ROOT_NODE);

        SettingsBuilder::append(
            $treeBuilder->getRootNode(),
            [
                // --- Default group assigned right after registration ---
                // null = no group assigned (old behaviour preserved)
                self::DEFAULT_REGISTRATION_GROUP => [
                    'value' => null,
                    'type'  => 'integer',
                ],

                // --- Retail → Wholesale Customers ---
                self::RETAIL_TO_WHOLESALE_ENABLED => [
                    'value' => true,
                    'type'  => 'boolean',
                ],
                self::RETAIL_TO_WHOLESALE_THRESHOLD => [
                    'value' => 5000,
                    'type'  => 'integer',
                ],

                // --- Wholesale Customers → Partners ---
                self::WHOLESALE_TO_PARTNERS_ENABLED => [
                    'value' => true,
                    'type'  => 'boolean',
                ],
                self::WHOLESALE_TO_PARTNERS_THRESHOLD => [
                    'value' => 50000,
                    'type'  => 'integer',
                ],
            ]
        );

        return $treeBuilder;
    }

    /**
     * Returns the full config key (e.g. "oro_training_customer_group_progression.retail_to_wholesale_threshold")
     * ready to pass to ConfigManager::get().
     */
    public static function getConfigKey(string $settingName): string
    {
        return self::ROOT_NODE . ConfigManager::SECTION_MODEL_SEPARATOR . $settingName;
    }
}
