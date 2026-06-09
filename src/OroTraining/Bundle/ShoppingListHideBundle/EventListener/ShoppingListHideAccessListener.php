<?php

namespace OroTraining\Bundle\ShoppingListHideBundle\EventListener;

use OroTraining\Bundle\ShoppingListHideBundle\Layout\DataProvider\ShoppingListHideDataProvider;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Denies access to all Shopping List endpoints for customer groups with "Hide Prices" enabled.
 * Fires before the controller is invoked, so direct HTTP/API calls are also blocked.
 */
class ShoppingListHideAccessListener
{
    private const PRODUCT_MANIPULATION_PROTECTED_ROUTES = [
        // Frontend controller routes
        'oro_shopping_list_frontend_add_product',// PLP "Add to Shopping List" button
        'oro_shopping_list_add_products_massaction',// PLP "Add to Shopping List" button for several products at once
        'oro_shopping_list_frontend_line_item_batch_update',
        'oro_shopping_list_frontend_product_kit_line_item_create',// "Configure and Add to Shopping List" button for product kits
        'oro_shopping_list_frontend_product_kit_line_item_update',// Update button on shopping list for product kits

        // REST API routes
        'oro_api_shopping_list_frontend_put_line_item',// PDP "Add to Shopping List" button
    ];

    private const SHOPPING_LIST_PROTECTED_ROUTES = [
        // View / manage shopping lists — frontend controllers
        'oro_shopping_list_frontend_view',// View shopping list
        'oro_shopping_list_frontend_index',// https://127.0.0.1:8000/customer/shoppinglist/all
        'oro_shopping_list_frontend_update',// Edit shopping list
        'oro_shopping_list_frontend_create',// Creating new shopping list through right top "+" button
        'oro_shopping_list_frontend_move_mass_action',// Move from one shopping list to another

        'oro_api_set_shopping_list_owner',// Reassign shopping list from one Administrator to another
    ];

    private const PROTECTED_ROUTES = [
        ...self::PRODUCT_MANIPULATION_PROTECTED_ROUTES,
        ...self::SHOPPING_LIST_PROTECTED_ROUTES,
    ];

    private const PRODUCT_MANIPULATION_ERROR_MESSAGE = 'Adding products to a shopping list is not allowed for this customer group.';
    private const SHOPPING_LIST_ERROR_MESSAGE = 'Shopping list access is not allowed for this customer group.';

    public function __construct(
        private readonly ShoppingListHideDataProvider $dataProvider,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $route = $event->getRequest()->attributes->get('_route');

        if (!in_array($route, self::PROTECTED_ROUTES, true)) {
            return;
        }

        if ($this->dataProvider->isPricesHidden()) {

            $errorMessage = in_array($route, self::PRODUCT_MANIPULATION_PROTECTED_ROUTES, true)
                ? self::PRODUCT_MANIPULATION_ERROR_MESSAGE
                : null;

            if (!$errorMessage) {
                $errorMessage = in_array($route, self::SHOPPING_LIST_PROTECTED_ROUTES, true)
                    ? self::SHOPPING_LIST_ERROR_MESSAGE
                    : null;
            }

            throw new AccessDeniedException(
                (string)$errorMessage
            );
        }
    }
}
