<?php

namespace OroTraining\Bundle\ShoppingListHideBundle\Layout\DataProvider;

use Oro\Bundle\CustomerBundle\Entity\CustomerGroup;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\CustomerBundle\Provider\CustomerUserRelationsProvider;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Layout data provider that checks if the current customer's group has "Hide Prices" enabled.
 * Available in layout YAML expressions as: data["oro_training_shopping_list_hide"].isPricesHidden()
 */
class ShoppingListHideDataProvider
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly CustomerUserRelationsProvider $relationsProvider,
    ) {
    }

    public function isPricesHidden(): bool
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
