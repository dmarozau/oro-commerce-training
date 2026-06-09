<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerRegistrationConsentBundle\Form\Extension;

use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\CustomerBundle\Form\Type\FrontendCustomerUserRegistrationType;
use Oro\Bundle\EntityConfigBundle\Provider\ConfigProvider;
use Oro\Bundle\EntityExtendBundle\EntityConfig\ExtendScope;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Symfony AbstractTypeExtension — does NOT create a new form.
 * Instead it "hooks into" an existing form type and adds fields to it.
 *
 * Target: FrontendCustomerUserRegistrationType (storefront registration form).
 * Adds a single "Allow IP tracking" checkbox that is persisted on CustomerUser.
 */
class RegistrationIpConsentExtension extends AbstractTypeExtension
{
    private const FIELD_NAME = 'allow_ip_tracking';

    public function __construct(private readonly ConfigProvider $extendConfigProvider)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Guard 1: check whether the migration has ever been executed.
        // If the field is not yet registered in EntityConfig, do nothing — no error.
        if (!$this->extendConfigProvider->hasConfig(CustomerUser::class, self::FIELD_NAME)) {
            return;
        }

        // Guard 2: check the field's lifecycle state.
        // After the migration runs, the state is NEW.
        // Only after `oro:entity-extend:update` regenerates the entity proxy
        // does the state become ACTIVE — meaning setAllowIpTracking() actually exists.
        $fieldConfig = $this->extendConfigProvider->getConfig(CustomerUser::class, self::FIELD_NAME);
        if (!$fieldConfig->is('state', ExtendScope::STATE_ACTIVE)) {
            return;
        }

        $builder->add(
            self::FIELD_NAME,
            CheckboxType::class,
            [
                'required' => false,
                'label'    => 'oro_training.customer_registration_consent.form.allow_ip_tracking.label',
                'attr'     => [
                    'data-role' => 'ip-tracking-consent',
                ],
            ]
        );
    }

    public static function getExtendedTypes(): iterable
    {
        return [FrontendCustomerUserRegistrationType::class];
    }
}
