<?php

declare(strict_types=1);

namespace OroTraining\Bundle\VipCustomerDiscountShippingBundle\EventListener;

use Oro\Bundle\CheckoutBundle\Entity\Checkout;
use Oro\Bundle\CurrencyBundle\Entity\Price;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\ShippingBundle\Event\ApplicableMethodsEvent;
use OroTraining\Bundle\VipCustomerDiscountShippingBundle\Service\ShippingDiscountEligibilityChecker;

class VipShippingDiscountListener
{
    private const DISCOUNT_PERCENT = 50;

    public function __construct(
        private readonly ShippingDiscountEligibilityChecker $checker,
    ) {
    }

    public function modifyPrices(ApplicableMethodsEvent $event): void
    {
        $sourceEntity = $event->getSourceEntity();
        if (!$sourceEntity instanceof Checkout) {
            return;
        }

        $customerUser = $sourceEntity->getCustomerUser();
        if (!$customerUser instanceof CustomerUser) {
            return;
        }

        $lineItems = $sourceEntity->getLineItems();
        if ($lineItems->isEmpty()) {
            return;
        }


        $hasEligibleProduct = false;
        foreach ($lineItems as $lineItem) {
            $product = $lineItem->getProduct();
            if ($product && $this->checker->isEligible($customerUser, $product)) {
                $hasEligibleProduct = true;
                break;
            }
        }

        if (!$hasEligibleProduct) {
            return;
        }

        $methodCollection = $event->getMethodCollection();
        foreach ($methodCollection->getAllMethodsTypesViews() as $methodId => $methodTypes) {
            foreach ($methodTypes as $typeId => $typeView) {
                /** @var Price $originalPrice */
                $originalPrice = $typeView['price'];
                $discountedValue = $originalPrice->getValue() * (1 - self::DISCOUNT_PERCENT / 100);

                $typeView['price'] = Price::create(
                    round($discountedValue, 2),
                    $originalPrice->getCurrency()
                );

                $methodCollection->removeMethodTypeView($methodId, $typeId);
                $methodCollection->addMethodTypeView($methodId, $typeId, $typeView);
            }
        }
    }
}
