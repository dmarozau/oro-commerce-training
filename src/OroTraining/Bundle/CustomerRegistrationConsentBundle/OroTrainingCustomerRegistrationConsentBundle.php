<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerRegistrationConsentBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Adds an IP-tracking consent checkbox to the storefront registration form
 * and persists the user's decision as a boolean field on CustomerUser.
 */
class OroTrainingCustomerRegistrationConsentBundle extends Bundle
{
}
