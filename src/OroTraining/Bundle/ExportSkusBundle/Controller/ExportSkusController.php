<?php

declare(strict_types=1);

namespace OroTraining\Bundle\ExportSkusBundle\Controller;

use Oro\Bundle\ImportExportBundle\File\FileManager;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Serves the temporary SKU CSV file produced by ExportSkusMassActionHandler.
 *
 * The file is read from Gaufrette storage into a local temp file via FileManager,
 * then sent as an attachment and deleted after the response is streamed.
 */
class ExportSkusController
{
    public function __construct(
        private readonly FileManager $fileManager,
    ) {
    }

    #[Route(
        path: '/training/export-skus/{fileName}/download',
        name: 'oro_training_export_skus_download',
        requirements: ['fileName' => '[a-zA-Z0-9]+\.csv'],
        methods: ['GET'],
    )]
    public function downloadAction(string $fileName): BinaryFileResponse
    {
        if (!$this->fileManager->isFileExist($fileName)) {
            throw new NotFoundHttpException('Export file not found or has already been downloaded.');
        }

        // Write from Gaufrette storage to a local temp file so BinaryFileResponse
        // can stream it and delete it afterwards with deleteFileAfterSend().
        $localPath = $this->fileManager->writeToTmpLocalStorage($fileName);
        $this->fileManager->deleteFile($fileName);

        $response = new BinaryFileResponse($localPath);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'product_skus.csv');
        $response->deleteFileAfterSend(true);

        return $response;
    }
}
