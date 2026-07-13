<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ProductHitNotificationBundle\EventListener;

use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Oro\Bundle\OrderBundle\Entity\Order;
use Oro\Bundle\OrderBundle\Entity\OrderLineItem;
use Oro\Bundle\OrderBundle\Provider\OrderStatusesProviderInterface;
use Oro\Component\MessageQueue\Client\MessageProducerInterface;
use OroTraining\Bundle\ProductHitNotificationBundle\Async\Topic\CheckProductHitTopic;

/**
 * Doctrine postUpdate listener for the Order entity.
 *
 * When an order's internalStatus transitions to "shipped" or "closed",
 * a CheckProductHitTopic message is sent to the message queue for every
 * product in that order so the async processor can evaluate whether any
 * of them has reached the hit threshold (100 units in 24 h).
 */
class OrderStatusChangeListener
{
    private const TRIGGER_STATUSES = [
        OrderStatusesProviderInterface::INTERNAL_STATUS_SHIPPED,
        OrderStatusesProviderInterface::INTERNAL_STATUS_CLOSED,
    ];

    public function __construct(
        private readonly MessageProducerInterface $bufferedMessageProducer,
    ) {
    }

    public function postPersist(Order $order, PostPersistEventArgs $args): void
    {
        $this->proccessOrder($order);
    }

    public function postUpdate(Order $order, LifecycleEventArgs $args)
    {

        $this->proccessOrder($order);
    }

    private function proccessOrder(Order $order)
    {
        $newStatus = $order->getInternalStatus();

        if ($newStatus === null || !in_array($newStatus->getId(), self::TRIGGER_STATUSES, true)) {
            return;
        }

        /** @var OrderLineItem $lineItem */
        foreach ($order->getLineItems() as $lineItem) {
            $product = $lineItem->getProduct();

            if (!$product) {
                continue;
            }

            $this->bufferedMessageProducer->send(CheckProductHitTopic::getName(), [
                'productId'   => $product->getId(),
                'productName' => (string) $product->getName(),
                'productSku'  => (string) $product->getSku(),
            ]);
        }
    }
}
