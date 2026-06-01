<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CartPromotionCmsBlockBundle\Form\Extension;

use Oro\Bundle\CMSBundle\Form\Type\ContentBlockSelectType;
use Oro\Bundle\EntityConfigBundle\Provider\ConfigProvider;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Oro\Bundle\PromotionBundle\Entity\Promotion;
use Oro\Bundle\PromotionBundle\Form\Type\PromotionType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

class PromotionTypeExtension extends AbstractTypeExtension
{
    public function __construct(private readonly ConfigProvider $extendConfigProvider)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$this->extendConfigProvider->hasConfig(Promotion::class, 'cms_block')) {
            return;
        }

        $fieldConfig = $this->extendConfigProvider->getConfig(Promotion::class, 'cms_block');
        if (!$fieldConfig->is('state', ExtendScope::STATE_ACTIVE)) {
            return;
        }

        $builder->add('cms_block', ContentBlockSelectType::class, [
            'required' => false,
            'label'    => 'Cart CMS Block',
        ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (isset($view->children['cms_block'])) {
            $view->children['cms_block']->vars['extra_field'] = true;
        }
    }

    public static function getExtendedTypes(): iterable
    {
        return [PromotionType::class];
    }
}
