<?php

namespace OroTraining\Bundle\ShoppingListHideBundle\Menu;

use Knp\Menu\ItemInterface;
use Oro\Bundle\NavigationBundle\Event\ConfigureMenuEvent;
use OroTraining\Bundle\ShoppingListHideBundle\Layout\DataProvider\ShoppingListHideDataProvider;

/**
 * Hides "Shopping Lists" menu item for customer groups with hidden prices.
 */
class ShoppingListHideMenuBuilder
{
    private ShoppingListHideDataProvider $dataProvider;

    public function __construct(ShoppingListHideDataProvider $dataProvider)
    {
        $this->dataProvider = $dataProvider;
    }

    public function onMenuConfigure(ConfigureMenuEvent $event): void
    {
        if (!$this->dataProvider->isPricesHidden()) {
            return;
        }

        $this->hideItem($event->getMenu(), 'frontend_shopping_lists');
    }

    private function hideItem(ItemInterface $menu, string $name): void
    {
        $item = $menu->getChild($name);
        if ($item !== null) {
            $item->setDisplay(false);
            return;
        }

        foreach ($menu->getChildren() as $child) {
            $this->hideItem($child, $name);
        }
    }
}
