<?php

declare(strict_types=1);

namespace OroTraining\Bundle\VipCustomerDiscountShippingBundle\EventListener\Frontend;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\ProductBundle\Entity\Product;
use Oro\Bundle\ProductBundle\Event\BuildResultProductListEvent;
use OroTraining\Bundle\VipCustomerDiscountShippingBundle\Service\ShippingDiscountEligibilityChecker;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProductListVipShippingDiscountLabelListener
{
    public function __construct(
        private readonly ShippingDiscountEligibilityChecker $checker,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ManagerRegistry $doctrine,
    ) {
    }

    public function onBuildResult(BuildResultProductListEvent $event): void
    {
        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof CustomerUser) {
            return;
        }

        foreach ($event->getProductViews() as $productView) {
            $product = $this->doctrine->getRepository(Product::class)->find($productView->getId());
            if ($product === null) {
                continue;
            }
            $eligible = $this->checker->isEligible($user, $product);
            $productView->set('show_shipping_discount', $eligible);
            $productView->set('shipping_discount_percent', $eligible ? 50 : 0);
        }
    }
}
