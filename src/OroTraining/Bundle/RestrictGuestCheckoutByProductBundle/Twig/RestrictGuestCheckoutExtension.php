<?php

declare(strict_types=1);

namespace OroTraining\Bundle\RestrictGuestCheckoutByProductBundle\Twig;

use OroTraining\Bundle\RestrictGuestCheckoutByProductBundle\Service\GuestCheckoutRestrictionChecker;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Oro\Bundle\ProductBundle\Model\ProductView;
use Oro\Bundle\ProductBundle\Entity\Product;

class RestrictGuestCheckoutExtension extends AbstractExtension
{
    public function __construct(
        private GuestCheckoutRestrictionChecker $guestCheckoutRestrictionChecker
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('is_restricted_guest_checkout', [$this, 'isRestrictedGuestCheckout']),
        ];
    }

    public function isRestrictedGuestCheckout($product): bool
    {
        if (is_array($product)) {
            $productId = $product['id'] ?? null;
        } else if ($product instanceof ProductView) {
            $productId = $product->getId();
        } else if ($product instanceof Product) {
            return $this->guestCheckoutRestrictionChecker->isRestrictedGuestCheckoutByProduct($product);
        }

        if (!$productId) {
            return false;
        }

        return $this->guestCheckoutRestrictionChecker->isRestrictedGuestCheckoutByProductId((int) $productId);
    }
}
