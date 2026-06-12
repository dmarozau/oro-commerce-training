<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerGroupProgressionBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Provides system configuration settings that control automatic Customer Group
 * upgrades based on cumulative order spend (LTV):
 *
 *   All Customers → Wholesale Customers  (configurable threshold, e.g. $5 000)
 *   Wholesale Customers → Partners       (configurable threshold, e.g. $50 000)
 *
 * Each transition can be independently enabled or disabled by an administrator.
 */
class OroTrainingCustomerGroupProgressionBundle extends Bundle
{
}
