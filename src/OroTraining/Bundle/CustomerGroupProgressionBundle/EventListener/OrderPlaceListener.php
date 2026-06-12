<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerGroupProgressionBundle\EventListener;

use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Bundle\CustomerBundle\Entity\Customer;
use Oro\Bundle\CustomerBundle\Entity\CustomerGroup;
use Oro\Bundle\EntityBundle\ORM\DoctrineHelper;
use Oro\Bundle\OrderBundle\Entity\Order;
use Psr\Log\LoggerInterface;

class OrderPlaceListener
{
    // Group names as defined in the system – adjust if necessary
    private const GROUP_RETAIL    = 'Retail';
    private const GROUP_WHOLESALE = 'Wholesale Customers';
    private const GROUP_PARTNERS  = 'Partners';
    private const GROUP_DISTRIBUTOR  = 'Distributor';

    public function __construct(
        private ConfigManager $configManager,
        private DoctrineHelper $doctrineHelper,
        private ManagerRegistry $doctrine,
        private ?LoggerInterface $logger = null
    ) {
    }

    public function postPersist(Order $order, PostPersistEventArgs $args): void
    {
        //$args->getObject();
        $em = $args->getObjectManager();
        $customer = $order->getCustomer();
        if (!$customer) {
            return;
        }

        // Load thresholds and toggles from system configuration
        $retailEnabled     = (bool) $this->configManager->get('oro_training_customer_group_progression.retail_to_wholesale_enabled');
        $retailThreshold   = (float) $this->configManager->get('oro_training_customer_group_progression.retail_to_wholesale_threshold');

        $wholesaleEnabled  = (bool) $this->configManager->get('oro_training_customer_group_progression.wholesale_to_partners_enabled');
        $wholesaleThreshold = (float) $this->configManager->get('oro_training_customer_group_progression.wholesale_to_partners_threshold');

        // Total completed orders sum (including the new one)
        $totalSpent = $this->calculateTotalSpent($customer, $order);

        // Current customer group
        $currentGroup = $customer->getGroup();
        $currentGroupName = $currentGroup ? $currentGroup->getName() : null;

        // Determine which group the customer should be promoted to
        $targetGroup = null;
        if ($currentGroupName === self::GROUP_RETAIL) {
            // Retail customer: can jump directly to Partners if threshold is met and enabled
            if ($wholesaleEnabled && $totalSpent >= $wholesaleThreshold) {
                $targetGroup = $this->findGroupByName(self::GROUP_PARTNERS);
            } elseif ($retailEnabled && $totalSpent >= $retailThreshold) {
                // Otherwise normal Retail → Wholesale promotion
                $targetGroup = $this->findGroupByName(self::GROUP_WHOLESALE);
            }
        } elseif ($currentGroupName === self::GROUP_WHOLESALE) {
            // Wholesale customer: only upgrade to Partners if threshold is met and enabled
            if ($wholesaleEnabled && $totalSpent >= $wholesaleThreshold) {
                $targetGroup = $this->findGroupByName(self::GROUP_PARTNERS);
            }
        }

        // No promotion required
        if ($targetGroup === null) {
            return;
        }

        // Avoid unnecessary update if already in the target group
        if ($currentGroup && $currentGroup->getId() === $targetGroup->getId()) {
            return;
        }

        // Apply new group and save
        $customer->setGroup($targetGroup);
        $em->persist($customer);
        $em->flush();
    }

    private function calculateTotalSpent(Customer $customer, Order $newOrder): float
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->doctrine->getManagerForClass(Order::class);
        $orders = $entityManager->createQueryBuilder()
            ->from(Order::class, 'o')
            ->select('o')
            ->where('o.customer = :customer')
            ->setParameter('customer', $customer)
            ->getQuery()
            ->getResult();

        $validStatuses = ['shipped', 'closed'];
        $totalValue = 0.0;

        foreach ($orders as $order) {
            $status = $order->getInternalStatus();
            if ($status && in_array($status->getId(), $validStatuses, true)) {
                $total = $order->getTotal();
                $deltaValue = 0.0;
                $totalValue += (float) $total;
            }
        }

        return $totalValue;
    }

    private function findGroupByName(string $groupName): ?CustomerGroup
    {
        return $this->doctrineHelper
            ->getEntityRepository(CustomerGroup::class)
            ->findOneBy(['name' => $groupName]);
    }

    private function logInfo(string $message): void
    {
        $this->logger?->info($message);
    }
}
