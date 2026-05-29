<?php

namespace OroTraining\Bundle\StorefrontBrandFilterBundle\Api\Processor;

use Oro\Component\ChainProcessor\ContextInterface;
use Oro\Component\ChainProcessor\ProcessorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Denies access to filter[brand] for customer users that lack the
 * "oro_training_brand_filter" ACL permission.
 */
class CheckBrandFilterPermission implements ProcessorInterface
{
    private const PERMISSION = 'oro_training_brand_filter';
    private const FILTER_KEY = 'brand';

    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker
    ) {
    }

    public function process(ContextInterface $context): void
    {
        if (null === $context->getFilterValues()->get(self::FILTER_KEY)) {
            return;
        }

        if (!$this->authorizationChecker->isGranted(self::PERMISSION)) {
            throw new AccessDeniedException(
                'Access Denied. You do not have permission to filter products by brand.'
            );
        }
    }
}
