<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerGroupProgressionBundle\EventListener;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Bundle\ConfigBundle\Event\ConfigSettingsUpdateEvent;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\CustomerBundle\Entity\CustomerGroup;

class DefaultCustomerGroupSystemConfigListener
{
    public function __construct(
        private ManagerRegistry $doctrine,
        private string $configKey
    ) {
    }

    public function onFormPreSetData(ConfigSettingsUpdateEvent $event): void
    {
        /** @var string $settingsKey */
        $settingsKey = str_replace(
            \Oro\Bundle\ConfigBundle\Config\ConfigManager::SECTION_MODEL_SEPARATOR,
            \Oro\Bundle\ConfigBundle\Config\ConfigManager::SECTION_VIEW_SEPARATOR,
            $this->configKey
        );

        $settings = $event->getSettings();
        $group = null;
        if (isset($settings[$settingsKey]['value'])) {
            $id = (int)$settings[$settingsKey]['value'];
            if ($id) {
                $group = $this->doctrine
                    ->getManagerForClass(CustomerGroup::class)
                    ->find(CustomerGroup::class, $id);
            }
        }
        $settings[$settingsKey]['value'] = $group;
        $event->setSettings($settings);
    }

    public function onSettingsSaveBefore(ConfigSettingsUpdateEvent $event): void
    {
        $settings = $event->getSettings();
        if (isset($settings[$this->configKey]['value'])) {
            $value = $settings[$this->configKey]['value'];
            if ($value instanceof CustomerGroup) {
                $settings[$this->configKey]['value'] = $value->getId();
                $event->setSettings($settings);
            }
        }
    }
}
