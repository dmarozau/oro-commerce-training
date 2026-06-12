<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerGroupProgressionBundle\EventListener;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Bundle\CustomerBundle\Entity\Customer;
use Oro\Bundle\CustomerBundle\Entity\CustomerGroup;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\FormBundle\Event\FormHandler\AfterFormProcessEvent;
use OroTraining\Bundle\CustomerGroupProgressionBundle\DependencyInjection\Configuration;

/**
 * Listens to the BEFORE_FLUSH event fired by FrontendCustomerUserHandler
 * (i.e. the storefront registration form handler) and assigns the default
 * Customer Group configured in System → Configuration to the newly created
 * Customer right before it is persisted.
 *
 * If no default group is configured — nothing happens (old behaviour preserved).
 * If the Customer already has a group — nothing happens (no override).
 */
class CustomerRegistrationGroupListener
{
    public function __construct(
        private readonly ConfigManager $configManager,
        private readonly ManagerRegistry $doctrine,
    ) {
    }

    public function onBeforeFlush(AfterFormProcessEvent $event): void
    {
        $customerUser = $event->getData();

        // Only act during new CustomerUser creation
        if (!$customerUser instanceof CustomerUser || $customerUser->getId()) {
            return;
        }

        $customer = $customerUser->getCustomer();
        if (!$customer instanceof Customer) {
            return;
        }

        // If the customer already has a group set — respect it, do not override
        if ($customer->getGroup() !== null) {
            return;
        }

        // Read the configured default group ID (null = field left empty by admin)
        $groupId = $this->configManager->get(
            Configuration::getConfigKey(Configuration::DEFAULT_REGISTRATION_GROUP)
        );

        if (!$groupId) {
            return;
        }

        $group = $this->doctrine
            ->getManagerForClass(CustomerGroup::class)
            ->find(CustomerGroup::class, (int) $groupId);

        if ($group instanceof CustomerGroup) {
            $customer->setGroup($group);
        }
    }
}
