<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\Attachment\AttachmentDownloadService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class PublicSermonsController extends AbstractController
{
    /**
     * Optional GET parameter force-dl=true (default to force download or false to stream).
     */
    #[Route(path: '/publicsermon/{id}/download', name: 'public_sermon_download_v2', methods: ['GET'])]
    public function download(
        Request $request,
        AttachmentDownloadService $attachmentDownloadService,
        string $id,
    ): BinaryFileResponse {
        return $attachmentDownloadService->createResponseForIdentifier($id, $request);
    }
}
