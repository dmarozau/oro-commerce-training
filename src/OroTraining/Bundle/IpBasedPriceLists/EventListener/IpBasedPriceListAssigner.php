<?php

declare(strict_types=1);

namespace OroTraining\Bundle\IpBasedPriceLists\EventListener;

use Oro\Bundle\CustomerBundle\Entity\Customer;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\PricingBundle\Entity\PriceList;
use Oro\Bundle\PricingBundle\Entity\PriceListToCustomer;
use Oro\Bundle\PricingBundle\Model\PriceListRelationTriggerHandler;
use Oro\Bundle\PricingBundle\Entity\Repository\PriceListToCustomerRepository;
use Doctrine\Persistence\ManagerRegistry;
use OroTraining\Bundle\IpBasedPriceLists\Guesser\GeoIpGuesser;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

class IpBasedPriceListAssigner
{
    private const US_PRICE_LIST_NAME = 'Retail US';
    private const ABROAD_PRICE_LIST_NAME = 'Retail Abroad';

    public function __construct(
        private ManagerRegistry $doctrine,
        private GeoIpGuesser $geoIpGuesser,
        private readonly PriceListRelationTriggerHandler $triggerHandler,
    ) {
    }

    public function onInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $customerUser = $event->getAuthenticationToken()->getUser();
        if (!$customerUser instanceof CustomerUser) {
            return;
        }

        if (!$customerUser->getAllowIpTracking()) {
            $this->assignPriceListByName($customerUser, self::ABROAD_PRICE_LIST_NAME);
            return;
        }

        $isUs = $this->geoIpGuesser->isUS();
        $priceListName = ($isUs) ? self::US_PRICE_LIST_NAME : self::ABROAD_PRICE_LIST_NAME;
        $this->assignPriceListByName($customerUser, $priceListName);
    }

    private function assignPriceListByName(CustomerUser $customerUser, string $priceListName): void
    {
        $customer = $customerUser->getCustomer();
        if (!$customer instanceof Customer) {
            return;
        }

        $em = $this->doctrine->getManagerForClass(PriceListToCustomer::class);
        /** @var \Oro\Bundle\PricingBundle\Entity\Repository\PriceListRepository $priceListRepo */
        $priceListRepo = $this->doctrine->getRepository(PriceList::class);
        $priceList = $priceListRepo->findOneBy(['name' => $priceListName]);

        if (!$priceList instanceof PriceList) {
            $this->logger->warning(
                'IP-based price list assignment failed: Price list "{name}" not found.',
                ['name' => $priceListName]
            );
            return;
        }

        $website = $customerUser->getWebsite();
        if (!$website) {
            $this->logger->warning('IP-based price list assignment failed: Customer user has no website.');
            return;
        }

        $existingAssignment = $em->getRepository(PriceListToCustomer::class)
            ->findOneBy(['customer' => $customer, 'priceList' => $priceList, 'website' => $website]);

        if ($existingAssignment) {
            return;
        }

        $this->removeBundleAssignments($customer, $website);

        $assignment = new PriceListToCustomer();
        $assignment->setCustomer($customer);
        $assignment->setPriceList($priceList);
        $assignment->setWebsite($website);
        $assignment->setSortOrder(0);

        $em->persist($assignment);
        $em->flush();

        try {
            $this->triggerHandler->handlePriceListStatusChange($priceList);
        } catch (\Exception $e) {
            $this->logger->error(
                'Failed to rebuild CPL after IP-based assignment: {message}',
                ['message' => $e->getMessage()]
            );
        }
    }

    private function removeBundleAssignments(Customer $customer, $website): void
    {
        $em = $this->doctrine->getManagerForClass(PriceListToCustomer::class);
        $priceListRepo = $this->doctrine->getRepository(PriceList::class);

        $ourPriceListNames = [self::US_PRICE_LIST_NAME, self::ABROAD_PRICE_LIST_NAME];
        $ourPriceLists = $priceListRepo->findBy(['name' => $ourPriceListNames]);

        if (empty($ourPriceLists)) {
            return;
        }

        $qb = $em->createQueryBuilder();
        $qb->delete(PriceListToCustomer::class, 'p')
            ->where('p.customer = :customer')
            ->andWhere('p.website = :website')
            ->andWhere('p.priceList IN (:our_price_lists)')
            ->setParameter('website', $website)
            ->setParameter('customer', $customer)
            ->setParameter('our_price_lists', $ourPriceLists)
            ->getQuery()
            ->execute();
    }
}
