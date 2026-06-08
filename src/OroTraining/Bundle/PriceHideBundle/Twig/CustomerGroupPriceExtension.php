<?php

namespace OroTraining\Bundle\PriceHideBundle\Twig;

use Oro\Bundle\CustomerBundle\Entity\CustomerGroup;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\CustomerBundle\Provider\CustomerUserRelationsProvider;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Provides Twig function:
 *   - is_customer_group_prices_hidden
 */
class CustomerGroupPriceExtension extends AbstractExtension
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly CustomerUserRelationsProvider $relationsProvider,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('is_customer_group_prices_hidden', [$this, 'isCustomerGroupPricesHidden']),
        ];
    }

    /**
     * Returns true when the current customer's group has the "hide_prices" flag enabled.
     */
    public function isCustomerGroupPricesHidden(): bool
    {
        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();

        /** @var CustomerGroup|null $group */
        $group = $this->relationsProvider->getCustomerGroup(
            $user instanceof CustomerUser ? $user : null
        );

        if ($group === null) {
            return false;
        }

        return (bool) $group->getHidePrices();
    }
}
