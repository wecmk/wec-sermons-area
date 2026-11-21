<?php

namespace App\Controller;

use App\Entity\CanBeDownloaded;
use App\Repository\AttachmentMetadataRepository;
use App\Services\Filesystem\FilesystemService;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class PublicSermonsController extends AbstractController
{
    /**
     * Optional GET parameter force-dl=true (default to force download or false to stream).
     */
    #[Route(path: '/publicsermon/{id}/download', name: 'public_sermon_download_v2', methods: ['GET'])]
    public function download(
        Request $request,
        FilesystemService $filesystemService,
        AttachmentMetadataRepository $attachmentMetadataRepository,
        string $id
    ): BinaryFileResponse {
        $attachment = Uuid::isValid($id)
            ? $attachmentMetadataRepository->findOneBy(['uuid' => Uuid::fromString($id)])
            : (ctype_digit($id) ? $attachmentMetadataRepository->find((int) $id) : null);

        if ($attachment === null) {
            throw $this->createNotFoundException('Attachment not found.');
        }

        $forceDownload = $request->query->get('force-dl', 'true') === 'true';
        $disposition = $forceDownload ? ResponseHeaderBag::DISPOSITION_ATTACHMENT : ResponseHeaderBag::DISPOSITION_INLINE;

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
