<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\Attachment\AttachmentDownloadService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route(path: '/attachment', name: 'attachment_')]
class AttachmentController extends AbstractController
{
    /**
     * Optional GET parameter force-dl=true (default to force download or false to stream).
     */
    #[Route(path: '/{uuid}', name: 'index', requirements: ['uuid' => Requirement::UUID])]
    public function index(
        Request $request,
        AttachmentDownloadService $attachmentDownloadService,
        string $uuid,
    ): BinaryFileResponse {
        return $attachmentDownloadService->createResponseForUuid($uuid, $request);
    }
}
