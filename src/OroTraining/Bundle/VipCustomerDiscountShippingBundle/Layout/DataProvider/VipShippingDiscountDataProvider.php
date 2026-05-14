<?php

declare(strict_types=1);

namespace OroTraining\Bundle\VipCustomerDiscountShippingBundle\Layout\DataProvider;

use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\ProductBundle\Entity\Product;
use OroTraining\Bundle\VipCustomerDiscountShippingBundle\Service\ShippingDiscountEligibilityChecker;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class VipShippingDiscountDataProvider
{
    public function __construct(
        private readonly ShippingDiscountEligibilityChecker $checker,
        private readonly TokenStorageInterface $tokenStorage,
    ) {
    }

    public function isEligible(Product $product): bool
    {
        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof CustomerUser) {
            return false;
        }

        return $this->checker->isEligible($user, $product);
    }
}
