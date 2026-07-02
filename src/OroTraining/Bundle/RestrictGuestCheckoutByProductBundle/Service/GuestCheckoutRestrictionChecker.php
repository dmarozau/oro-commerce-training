<?php

declare(strict_types=1);

namespace OroTraining\Bundle\RestrictGuestCheckoutByProductBundle\Service;

use Oro\Bundle\EntityBundle\ORM\DoctrineHelper;
use Oro\Bundle\ProductBundle\Entity\Product;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class GuestCheckoutRestrictionChecker
{
    public const RESTRICT_GUEST_CHECKOUT_ENABLED = 'enabled';

    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private DoctrineHelper $doctrineHelper
    ) {
    }

    public function isRestrictedGuestCheckoutByProduct(Product $product): bool
    {
        if ($this->authorizationChecker->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            return false;
        }

        $restrict = $product->getRestrictGuestCheckout();
        if (!$restrict) {
            return false;
        }

        return $restrict->getId() === self::RESTRICT_GUEST_CHECKOUT_ENABLED;
    }

    public function isRestrictedGuestCheckoutByProductId(int $productId): bool
    {
        if (!$productId) {
            return false;
        }

        $product = $this->doctrineHelper->getEntityRepository(Product::class)->find($productId);
        if (!$product) {
            return false;
        }

        return $this->isRestrictedGuestCheckoutByProduct($product);
    }
}
