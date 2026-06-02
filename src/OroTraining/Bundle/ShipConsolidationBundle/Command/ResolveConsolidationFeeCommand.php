<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ShipConsolidationBundle\Command;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\CustomerBundle\Entity\Customer;
use OroTraining\Bundle\ShipConsolidationBundle\Service\ConsolidationFeeResolver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'oro-training:consolidation-fee:resolve',
    description: 'Resolves the effective consolidation fee for a given customer.',
)]
class ResolveConsolidationFeeCommand extends Command
{
    public function __construct(
        private readonly ConsolidationFeeResolver $feeResolver,
        private readonly ManagerRegistry $doctrine,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('customer-id', InputArgument::REQUIRED, 'Customer ID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $customerId = (int) $input->getArgument('customer-id');

        /** @var Customer|null $customer */
        $customer = $this->doctrine->getRepository(Customer::class)->find($customerId);

        if (!$customer) {
            $io->error(sprintf('Customer with ID %d not found.', $customerId));

            return Command::FAILURE;
        }

        $io->title(sprintf('Consolidation Fee Resolver — Customer #%d "%s"', $customerId, $customer->getName()));

        $entityFee = $customer->getConsolidationFee();
        $io->writeln(sprintf('  Entity-level fee (customer field): %s', null !== $entityFee ? (string) $entityFee : '<comment>null</comment>'));

        $fee = $this->feeResolver->getFee($customer);

        if (null === $fee) {
            $io->warning('Resolved fee: null (not configured at any scope)');
        } else {
            $io->success(sprintf('Resolved fee: %s', number_format($fee, 2)));
        }

        return Command::SUCCESS;
    }
}
