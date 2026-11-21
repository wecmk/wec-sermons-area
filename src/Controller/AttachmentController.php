<?php

namespace App\Controller;

use App\Entity\CanBeDownloaded;
use App\Repository\AttachmentMetadataRepository;
use App\Services\Filesystem\FilesystemService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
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
        FilesystemService $filesystemService,
        AttachmentMetadataRepository $attachmentMetadataRepository,
        string $uuid
    ): BinaryFileResponse {
        $forceDownload = $request->query->get('force-dl', 'true') === 'true';
        $disposition = $forceDownload ? ResponseHeaderBag::DISPOSITION_ATTACHMENT : ResponseHeaderBag::DISPOSITION_INLINE;

        $attachment = $attachmentMetadataRepository->findOneBy(['uuid' => $uuid]);
        if ($attachment === null) {
            throw $this->createNotFoundException('Attachment not found.');
        }

        $response = $filesystemService->generateBinaryFileResponse($attachment->getUuid(), 200);
        if (
            $attachment->getEvent() instanceof CanBeDownloaded
            && $attachment->getIsPublic()
            && $attachment->getType()?->getCanBePublic()
            && $attachment->getComplete()
        ) {
            /** @var CanBeDownloaded $canBeDownloaded */
            $canBeDownloaded = $attachment->getEvent();
            $response->setContentDisposition($disposition, $canBeDownloaded->getFilename($attachment->getExtension()));
        } else {
            throw $this->createAccessDeniedException('File is not downloadable.');
        }

        return $response;
    }
}
