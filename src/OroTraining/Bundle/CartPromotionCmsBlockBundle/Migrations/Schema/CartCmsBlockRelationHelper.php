<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CartPromotionCmsBlockBundle\Migrations\Schema;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Oro\Bundle\EntityExtendBundle\Migration\Extension\ExtendExtension;

class CartCmsBlockRelationHelper
{
    public function addCartCmsBlockRelation(Schema $schema, ExtendExtension $extendExtension): void
    {
        $extendExtension->addManyToOneRelation(
            $schema,
            $schema->getTable('oro_promotion'),
            'cms_block',
            'oro_cms_content_block',
            'id',
            [
                'extend'   => [
                    'owner'     => ExtendScope::OWNER_CUSTOM,
                    'nullable'  => true,
                    'on_delete' => 'SET NULL',
                ],
                'entity'   => ['label' => 'Cart CMS Block'],
                'view'     => ['is_displayable' => true],
                'form'     => ['is_enabled' => false],
                'datagrid' => ['is_visible' => 0],
            ]
        );
    }
}
