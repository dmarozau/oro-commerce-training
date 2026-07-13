<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ProductHitNotificationBundle\Topic;

use Oro\Bundle\SyncBundle\Topic\BroadcastTopic;

/**
 * WebSocket topic that broadcasts "product hit" notifications to all
 * connected admin-panel users.
 *
 * Topic URI: oro_training.product_hit
 *
 * Payload:
 *   productId   (int)
 *   productName (string)
 *   productSku  (string)
 *   unitsSold   (int)
 */
class ProductHitWebSocketTopic extends BroadcastTopic
{
}
