<?php

namespace OroTraining\Bundle\PriceHideBundle\Form\Extension;

use Oro\Bundle\CustomerBundle\Form\Type\CustomerGroupType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Adds 'hide_prices' checkbox to the CustomerGroup edit form.
 */
class CustomerGroupHidePricesFormExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [CustomerGroupType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(
            'hidePrices',
            CheckboxType::class,
            [
                'label'    => 'oro_training.price_hide.customer_group.hide_prices.label',
                'required' => false,
            ]
        );
    }
}
