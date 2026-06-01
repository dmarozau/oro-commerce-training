<?php

namespace OroTraining\Bundle\StorefrontBrandFilterBundle\Migrations\Data\ORM;

use Doctrine\Common\DataFixtures\AbstractFixture;
use Doctrine\Persistence\ObjectManager;
use Oro\Bundle\CustomerBundle\Entity\CustomerUserRole;
use Oro\Bundle\SecurityBundle\Acl\Extension\ActionMaskBuilder;
use Oro\Bundle\SecurityBundle\Acl\Persistence\AclManager;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;

/**
 * Grants the "oro_training_brand_filter" ACL action to the built-in
 * ROLE_FRONTEND_ADMINISTRATOR customer user role.
 * All other roles start without the permission; admins can adjust this
 * in the Customer Roles UI.
 */
class LoadBrandFilterAclData extends AbstractFixture implements ContainerAwareInterface
{
    use ContainerAwareTrait;

    private const ACL_OID = 'action:oro_training_brand_filter';
    private const GRANTED_ROLE = 'ROLE_FRONTEND_ADMINISTRATOR';

    public function load(ObjectManager $manager): void
    {
        /** @var AclManager $aclManager */
        $aclManager = $this->container->get('oro_security.acl.manager');
        if (!$aclManager->isAclEnabled()) {
            return;
        }

        $oid = $aclManager->getOid(self::ACL_OID);

        $adminRole = $manager->getRepository(CustomerUserRole::class)
            ->findOneBy(['role' => self::GRANTED_ROLE]);

        if ($adminRole) {
            $sid = $aclManager->getSid($adminRole);
            $aclManager->setPermission($sid, $oid, ActionMaskBuilder::MASK_EXECUTE);
        }

        $aclManager->flush();
    }
}
