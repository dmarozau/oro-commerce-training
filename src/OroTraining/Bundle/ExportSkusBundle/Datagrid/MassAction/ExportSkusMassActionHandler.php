<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ExportSkusBundle\Datagrid\MassAction;

use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionHandlerArgs;
use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionHandlerInterface;
use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionResponse;
use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionResponseInterface;
use Oro\Bundle\ImportExportBundle\File\FileManager;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Mass action handler that collects SKUs of selected products and writes a CSV
 * to the Gaufrette-backed import/export file storage. Returns a one-time download
 * URL via the redirectUrl option so the custom JS action can trigger a file download.
 */
class ExportSkusMassActionHandler implements MassActionHandlerInterface
{
    private const SUCCESS_MESSAGE = 'oro_training.export_skus.mass_action.success';
    private const EMPTY_MESSAGE   = 'oro_training.export_skus.mass_action.empty';

    public function __construct(
        private readonly RouterInterface $router,
        private readonly TranslatorInterface $translator,
        private readonly FileManager $fileManager,
    ) {
    }

    public function handle(MassActionHandlerArgs $args): MassActionResponseInterface
    {
        set_time_limit(0);

        $skus = [];

        foreach ($args->getResults() as $result) {
            $sku = $result->getValue('sku');
            if ($sku !== null && $sku !== '') {
                $skus[] = $sku;
            }
        }

        if (empty($skus)) {
            return new MassActionResponse(
                false,
                $this->translator->trans(self::EMPTY_MESSAGE)
            );
        }

        $fileName = FileManager::generateUniqueFileName('csv');
        $this->fileManager->writeToStorage($this->buildCsvContent($skus), $fileName);

        $downloadUrl = $this->router->generate(
            'oro_training_export_skus_download',
            ['fileName' => $fileName]
        );

        return new MassActionResponse(
            true,
            $this->translator->trans(self::SUCCESS_MESSAGE, ['%count%' => count($skus)]),
            ['redirectUrl' => $downloadUrl]
        );
    }

    /**
     * Builds the CSV content in memory — no filesystem I/O.
     *
     * @param string[] $skus
     */
    private function buildCsvContent(array $skus): string
    {
        $handle = fopen('php://memory', 'r+');
        fputcsv($handle, ['SKU']);
        foreach ($skus as $sku) {
            fputcsv($handle, [$sku]);
        }
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content;
    }
}
