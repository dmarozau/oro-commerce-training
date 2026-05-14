<?php

declare(strict_types=1);

namespace OroTraining\Bundle\VipCustomerDiscountShippingBundle\Service;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\ProductBundle\Entity\Product;

class ShippingDiscountEligibilityChecker
{
    /**
     * Determine whether current user is eligible
     * for the shipping discount for given product.
     *
     * @param CustomerUser $user
     * @param Product $product
     * @return bool
     */
    public function isEligible(CustomerUser $user, Product $product): bool
    {
        $tier = $user->getCustomer()?->getLoyaltyTierSnapshot();
        $packagingType = $product->getPackagingType()?->getId();

        return in_array($tier, ['gold', 'platinum'], true)
            && in_array($packagingType, ['box', 'pallet'], true);
    }
}
