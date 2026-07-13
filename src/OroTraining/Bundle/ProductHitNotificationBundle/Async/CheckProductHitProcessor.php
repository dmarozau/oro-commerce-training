<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ProductHitNotificationBundle\Async;

use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\OrderBundle\Entity\OrderLineItem;
use Oro\Bundle\OrderBundle\Provider\OrderStatusesProviderInterface;
use Oro\Bundle\SyncBundle\Client\WebsocketClientInterface;
use Oro\Component\MessageQueue\Client\TopicSubscriberInterface;
use Oro\Component\MessageQueue\Consumption\MessageProcessorInterface;
use Oro\Component\MessageQueue\Transport\MessageInterface;
use Oro\Component\MessageQueue\Transport\SessionInterface;
use OroTraining\Bundle\ProductHitNotificationBundle\Async\Topic\CheckProductHitTopic;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

/**
 * Processes a product hit check: queries total units sold in the last 24 hours
 * for the given product (from shipped/closed orders) and, if the count reaches
 * the threshold, broadcasts a WebSocket notification to all connected admin users.
 */
class CheckProductHitProcessor implements MessageProcessorInterface, TopicSubscriberInterface
{
    // private const HIT_THRESHOLD = 100;
    private const HIT_THRESHOLD = 1;
    private const CACHE_TTL     = 86400; // 24 hours in seconds
    private const CACHE_KEY_PREFIX = 'product_hit_notified_';
    private const WEBSOCKET_TOPIC  = 'oro_training.product_hit';

    private const HIT_STATUSES = [
        OrderStatusesProviderInterface::INTERNAL_STATUS_SHIPPED,
        OrderStatusesProviderInterface::INTERNAL_STATUS_CLOSED,
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WebsocketClientInterface $websocketClient,
        private readonly CacheItemPoolInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedTopics(): array
    {
        return [CheckProductHitTopic::getName()];
    }

    public function process(MessageInterface $message, SessionInterface $session): string
    {
        $body        = $message->getBody();
        $productId   = $body['productId'];
        $productName = $body['productName'];
        $productSku  = $body['productSku'];

        $cacheKey  = self::CACHE_KEY_PREFIX . $productId;
        $cacheItem = $this->cache->getItem($cacheKey);

        if ($cacheItem->isHit()) {
            // Already notified within the last 24 hours — skip.
            return self::ACK;
        }

        $unitsSold = $this->countUnitsSoldLastDay($productId);

        if ($unitsSold < self::HIT_THRESHOLD) {
            return self::ACK;
        }

        $this->logger->info(
            '[ProductHit] Product became a hit.',
            ['productId' => $productId, 'sku' => $productSku, 'unitsSold' => $unitsSold]
        );

        $this->websocketClient->publish(self::WEBSOCKET_TOPIC, [
            'productId'   => $productId,
            'productName' => $productName,
            'productSku'  => $productSku,
            'unitsSold'   => $unitsSold,
        ]);

        $cacheItem->set(true)->expiresAfter(self::CACHE_TTL);
        $this->cache->save($cacheItem);

        return self::ACK;
    }

    private function countUnitsSoldLastDay(int $productId): int
    {
        $since = new \DateTimeImmutable('-24 hours', new \DateTimeZone('UTC'));

        $result = $this->entityManager
            ->createQueryBuilder()
            ->select('SUM(oli.quantity)')
            ->from(OrderLineItem::class, 'oli')
            ->join('oli.order', 'o')
            ->where('oli.product = :productId')
            ->andWhere('IDENTITY(o.status) IN (:statuses)')
            ->andWhere('o.createdAt >= :since')
            ->setParameter('productId', $productId)
            ->setParameter('statuses', self::HIT_STATUSES)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $result;
    }
}
