<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CartPromotionCmsBlockBundle\Migrations\Schema\v1_0;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\EntityExtendBundle\Migration\Extension\ExtendExtension;
use Oro\Bundle\EntityExtendBundle\Migration\Extension\ExtendExtensionAwareInterface;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;
use OroTraining\Bundle\CartPromotionCmsBlockBundle\Migrations\Schema\CartCmsBlockRelationHelper;

class AddCartCmsBlockToPromotion implements Migration, ExtendExtensionAwareInterface
{
    private ExtendExtension $extendExtension;

    public function setExtendExtension(ExtendExtension $extendExtension): void
    {
        $this->extendExtension = $extendExtension;
    }

    public function up(Schema $schema, QueryBag $queries): void
    {
        (new CartCmsBlockRelationHelper())->addCartCmsBlockRelation($schema, $this->extendExtension);
    }
}
