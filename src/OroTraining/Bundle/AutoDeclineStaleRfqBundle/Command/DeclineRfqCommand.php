<?php

declare(strict_types=1);

namespace OroTraining\Bundle\AutoDeclineStaleRfqBundle\Command;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\WorkflowBundle\Entity\ProcessTrigger;
use Oro\Bundle\WorkflowBundle\Entity\Repository\ProcessTriggerRepository;
use Oro\Bundle\WorkflowBundle\Model\ProcessData;
use Oro\Bundle\WorkflowBundle\Model\ProcessHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'oro-training:decline:stale-rfq',
    description: 'Manually executes the auto-decline process for stale open RFQs.',
)]
class DeclineRfqCommand extends Command
{
    private const PROCESS_NAME = 'auto_decline_stale_rfqs';

    public function __construct(
        private readonly ManagerRegistry $registry,
        private readonly ProcessHandler $processHandler,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var ProcessTriggerRepository $repository */
        $repository = $this->registry->getRepository(ProcessTrigger::class);

        $triggers = $repository->findByDefinitionName(self::PROCESS_NAME);
        if (!$triggers) {
            $output->writeln(sprintf(
                '<error>No triggers found for process "%s". Run oro:process:configuration:load first.</error>',
                self::PROCESS_NAME
            ));

            return Command::FAILURE;
        }

        $entityManager = $this->registry->getManager();
        $processData = new ProcessData();

        foreach ($triggers as $trigger) {
            $output->writeln(sprintf(
                '<info>Executing trigger #%d (cron: %s) of process "%s"...</info>',
                $trigger->getId(),
                $trigger->getCron(),
                self::PROCESS_NAME
            ));

            $entityManager->beginTransaction();
            try {
                $this->processHandler->handleTrigger($trigger, $processData);
                $entityManager->flush();
                $this->processHandler->finishTrigger($trigger, $processData);
                $entityManager->commit();
            } catch (\Throwable $e) {
                $this->processHandler->finishTrigger($trigger, $processData);
                $entityManager->rollback();
                $output->writeln(sprintf('<error>Failed: %s</error>', $e->getMessage()));

                return Command::FAILURE;
            }
        }

        $output->writeln('<info>Done.</info>');

        return Command::SUCCESS;
    }
}

