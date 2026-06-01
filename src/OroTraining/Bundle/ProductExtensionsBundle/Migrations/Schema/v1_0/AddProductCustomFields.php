<?php

namespace OroTraining\Bundle\ProductExtensionsBundle\Migrations\Schema\v1_0;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\EntityBundle\EntityConfig\DatagridScope;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Oro\Bundle\EntityExtendBundle\Migration\Extension\ExtendExtensionAwareInterface;
use Oro\Bundle\EntityExtendBundle\Migration\Extension\ExtendExtensionAwareTrait;
use Oro\Bundle\EntityExtendBundle\Migration\OroOptions;
use Oro\Bundle\EntityExtendBundle\Migration\Query\EnumDataValue;
use Oro\Bundle\EntityExtendBundle\Migration\Query\InsertEnumValuesQuery;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

/**
 * Adds three custom fields to the Product entity:
 *   - external_id      (string)       — ID продукта во внешней системе (ERP/1C/SAP)
 *   - packaging_type   (enum/select)  — Тип упаковки
 *   - certifications   (multi-enum)   — Сертификаты
 */
class AddProductCustomFields implements Migration, ExtendExtensionAwareInterface
{
    use ExtendExtensionAwareTrait;

    // Enum codes must be unique across the whole application
    public const PACKAGING_TYPE_ENUM_CODE = 'prod_packaging_type';
    public const CERTIFICATIONS_ENUM_CODE = 'prod_certifications';

    /**
     * {@inheritDoc}
     */
    public function up(Schema $schema, QueryBag $queries): void
    {
        $this->addExternalIdField($schema);
        $this->addPackagingTypeField($schema, $queries);
        $this->addCertificationsField($schema, $queries);
    }

    /**
     * Adds a plain string field for storing an external system identifier (ERP, 1C, SAP, etc.).
     */
    private function addExternalIdField(Schema $schema): void
    {
        $schema->getTable('oro_product')->addColumn(
            'external_id',
            'string',
            [
                'length'   => 255,
                'notnull'  => false,
                OroOptions::KEY => [
                    'entity'      => ['label' => 'oro_training.product_extensions.product.external_id.label'],
                    'extend'      => [
                        'owner' => ExtendScope::OWNER_CUSTOM,
                    ],
                    'datagrid'    => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                    'form'        => ['is_enabled' => true],
                    'view'        => ['is_displayable' => true],
                    'merge'       => ['display' => false],
                    'dataaudit'   => ['auditable' => true],
                    'importexport' => ['excluded' => false, 'order' => 10],
                ],
            ]
        );
    }

    /**
     * Adds a single-select enum field for packaging type.
     *
     * Options:
     *   box    — Box  (default)
     *   pallet — Pallet
     *   piece  — Piece
     *   bag    — Bag
     */
    private function addPackagingTypeField(Schema $schema, QueryBag $queries): void
    {
        $this->extendExtension->addEnumField(
            $schema,
            'oro_product',
            'packaging_type',
            self::PACKAGING_TYPE_ENUM_CODE,
            false, // not multiple
            false, // not immutable
            [
                'entity'    => ['label' => 'oro_training.product_extensions.product.packaging_type.label'],
                'extend'    => ['owner' => ExtendScope::OWNER_CUSTOM],
                'datagrid'  => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                'dataaudit' => ['auditable' => true],
                'importexport' => ['excluded' => false, 'order' => 20],
            ]
        );

        $queries->addPostQuery(new InsertEnumValuesQuery(
            $this->extendExtension,
            self::PACKAGING_TYPE_ENUM_CODE,
            [
                new EnumDataValue('box',    'Box',    1, true),
                new EnumDataValue('pallet', 'Pallet', 2),
                new EnumDataValue('piece',  'Piece',  3),
                new EnumDataValue('bag',    'Bag',    4),
            ]
        ));
    }

    /**
     * Adds a multi-select enum field for product certifications.
     *
     * Options:
     *   ce       — CE
     *   iso_9001 — ISO 9001
     *   gost     — GOST
     *   rohs     — RoHS
     *   iso14001 — ISO 14001
     */
    private function addCertificationsField(Schema $schema, QueryBag $queries): void
    {
        $this->extendExtension->addEnumField(
            $schema,
            'oro_product',
            'certifications',
            self::CERTIFICATIONS_ENUM_CODE,
            true, // multiple = true → multi-select
            false,
            [
                'entity'    => ['label' => 'oro_training.product_extensions.product.certifications.label'],
                'extend'    => ['owner' => ExtendScope::OWNER_CUSTOM],
                'datagrid'  => ['is_visible' => DatagridScope::IS_VISIBLE_FALSE],
                'dataaudit' => ['auditable' => true],
                'importexport' => ['excluded' => false, 'order' => 30],
            ]
        );

        $queries->addPostQuery(new InsertEnumValuesQuery(
            $this->extendExtension,
            self::CERTIFICATIONS_ENUM_CODE,
            [
                new EnumDataValue('ce',       'CE',       1),
                new EnumDataValue('iso_9001', 'ISO 9001', 2),
                new EnumDataValue('gost',     'GOST',     3),
                new EnumDataValue('rohs',     'RoHS',     4),
                new EnumDataValue('iso14001', 'ISO 14001', 5),
            ]
        ));
    }
}
