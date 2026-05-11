<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CartPromotionCmsBlockBundle\Layout\DataProvider;

use Oro\Bundle\PromotionBundle\Provider\PromotionProvider;
use Oro\Bundle\PromotionBundle\Entity\Promotion;
use Oro\Bundle\ShoppingListBundle\Entity\ShoppingList;

class CartPromotionCmsBlockProvider
{
    public function __construct(
        private readonly PromotionProvider $promotionProvider,
    ) {
    }

    /**
     * Returns CMS block aliases for all applicable promotions
     * that have a CMS block assigned.
     *
     * @return string[]
     */
    public function getCmsBlockAliases(ShoppingList $shoppingList): array
    {
        $aliases = [];
        $promotions = $this->promotionProvider->getPromotions($shoppingList);
        foreach ($promotions as $promotion) {
            if (!$promotion instanceof Promotion) {
                continue;
            }

            $cmsBlock = $promotion->getCmsBlock();
            if (!$cmsBlock) {
                continue;
            }

            $alias = $cmsBlock->getAlias();
            if ($alias) {
                $aliases[] = $alias;
            }
        }

        return array_values(array_unique($aliases));
    }

    public function hasCmsBlockAliases(ShoppingList $shoppingList): bool
    {
        return count($this->getCmsBlockAliases($shoppingList)) > 0;
    }
}