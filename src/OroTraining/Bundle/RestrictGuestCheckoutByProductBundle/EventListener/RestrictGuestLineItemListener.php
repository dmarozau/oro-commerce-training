<?php

declare(strict_types=1);

namespace OroTraining\Bundle\RestrictGuestCheckoutByProductBundle\EventListener;

use Doctrine\Persistence\Event\LifecycleEventArgs;
use Oro\Bundle\ShoppingListBundle\Entity\LineItem;
use Oro\Bundle\ProductBundle\Entity\Product;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use OroTraining\Bundle\RestrictGuestCheckoutByProductBundle\Service\GuestCheckoutRestrictionChecker;

class RestrictGuestLineItemListener
{
    public function __construct(
        private GuestCheckoutRestrictionChecker $guestCheckoutRestrictionChecker
    ) {
    }

    /**
     * @throws AccessDeniedHttpException
     */
    public function prePersist(LineItem $lineItem, LifecycleEventArgs $args): void
    {
        $this->checkRestrictedProduct($lineItem);
    }

    /**
     * @throws AccessDeniedHttpException
     */
    public function preUpdate(LineItem $lineItem, LifecycleEventArgs $args): void
    {
        $this->checkRestrictedProduct($lineItem);
    }

    private function checkRestrictedProduct(LineItem $lineItem): void
    {
        $product = $lineItem->getProduct();
        if (!$product instanceof Product) {
            return;
        }

        if ($this->guestCheckoutRestrictionChecker->isRestrictedGuestCheckoutByProduct($product)) {
            throw new AccessDeniedHttpException('You must be logged in to add this product to the shopping list.');
        }
    }
}
