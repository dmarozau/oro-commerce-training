<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ProductStatusFilterBundle\EventListener;

use Oro\Bundle\DataGridBundle\Datasource\Orm\OrmDatasource;
use Oro\Bundle\DataGridBundle\Event\BuildAfter;
use Oro\Bundle\ProductBundle\Entity\Product;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class ProductGridListener
{
    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {
    }

    public function onBuildAfter(BuildAfter $event): void
    {
        $datasource = $event->getDatagrid()->getDatasource();

        if (!$datasource instanceof OrmDatasource) {
            return;
        }

        // Administrators see all products, including disabled ones
        if ($this->authorizationChecker->isGranted('ROLE_ADMINISTRATOR')) {
            return;
        }

        $datasource->getQueryBuilder()
            ->andWhere('product.status = :productStatus')
            ->setParameter('productStatus', Product::STATUS_ENABLED);
    }
}
