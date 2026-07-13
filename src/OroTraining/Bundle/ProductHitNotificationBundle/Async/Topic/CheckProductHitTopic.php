<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ProductHitNotificationBundle\Async\Topic;

use Oro\Component\MessageQueue\Topic\AbstractTopic;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * MQ topic that triggers a "product hit" check for a specific product.
 * Sent when an order transitions to shipped or closed status.
 */
class CheckProductHitTopic extends AbstractTopic
{
    public static function getName(): string
    {
        return 'oro_training.product_hit.check';
    }

    public static function getDescription(): string
    {
        return 'Checks whether a product has sold 100+ units in the last 24 hours and sends a WebSocket notification if so.';
    }

    public function configureMessageBody(OptionsResolver $resolver): void
    {
        $resolver
            ->setRequired(['productId', 'productName', 'productSku'])
            ->setAllowedTypes('productId', 'int')
            ->setAllowedTypes('productName', 'string')
            ->setAllowedTypes('productSku', 'string');
    }
}
