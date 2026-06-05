<?php

declare(strict_types=1);

namespace OroTraining\Bundle\TelegramOrderNotificationBundle\EventListener;

use Doctrine\ORM\Event\PostPersistEventArgs;
use Oro\Bundle\OrderBundle\Entity\Order;
use Oro\Bundle\OrderBundle\Entity\OrderLineItem;
use OroTraining\Bundle\TelegramOrderNotificationBundle\Service\TelegramNotifier;

class OrderCreatedListener
{
    public function __construct(
        private readonly TelegramNotifier $notifier,
    ) {
    }

    public function postPersist(Order $order, PostPersistEventArgs $args): void
    {
        $this->notifier->sendMessage($this->buildMessage($order));
    }

    private function buildMessage(Order $order): string
    {
        $customerName = $order->getCustomerUser()
            ? trim($order->getCustomerUser()->getFirstName() . ' ' . $order->getCustomerUser()->getLastName())
            : 'Guest';

        $customerEmail = $order->getCustomerUser()
            ? $order->getCustomerUser()->getEmail()
            : 'n/a';

        $total    = number_format((float) $order->getTotal(), 2);
        $currency = $order->getCurrency();

        $lines = [];
        /** @var OrderLineItem $lineItem */
        foreach ($order->getLineItems() as $lineItem) {
            $productName = $lineItem->getProductName() ?: $lineItem->getProductSku();
            $sku         = $lineItem->getProductSku();
            $qty         = $lineItem->getQuantity();
            $unit        = $lineItem->getProductUnitCode() ?? '';

            $linePrice = $lineItem->getPrice()
                ? number_format((float) $lineItem->getPrice()->getValue(), 2)
                : '—';

            $lines[] = sprintf(
                '  • %s (SKU: %s) × %s %s @ %s %s',
                $productName,
                $sku,
                $qty,
                $unit,
                $linePrice,
                $currency
            );
        }

        return sprintf(
            "🛒 <b>New Order #%s</b>\n\n" .
            "👤 Customer: %s (%s)\n" .
            "💰 Total: %s %s\n\n" .
            "<b>Products:</b>\n%s",
            $order->getIdentifier(),
            $customerName,
            $customerEmail,
            $total,
            $currency,
            implode("\n", $lines)
        );
    }
}
