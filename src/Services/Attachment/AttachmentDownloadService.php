<?php

declare(strict_types=1);

namespace App\Services\Attachment;

use App\Entity\AttachmentMetadata;
use App\Entity\CanBeDownloaded;
use App\Repository\AttachmentMetadataRepository;
use App\Services\Filesystem\FilesystemService;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class AttachmentDownloadService
{
    public function __construct(
        private readonly AttachmentMetadataRepository $attachmentMetadataRepository,
        private readonly FilesystemService $filesystemService,
    ) {
    }

    public function createResponseForUuid(string $uuid, Request $request): BinaryFileResponse
    {
        $attachment = Uuid::isValid($uuid)
            ? $this->attachmentMetadataRepository->findOneWithRelationsByUuid(Uuid::fromString($uuid))
            : null;

        return $this->buildDownloadResponse($attachment, $request);
    }

    public function createResponseForIdentifier(string $id, Request $request): BinaryFileResponse
    {
        $attachment = Uuid::isValid($id)
            ? $this->attachmentMetadataRepository->findOneWithRelationsByUuid(Uuid::fromString($id))
            : (ctype_digit($id) ? $this->attachmentMetadataRepository->findOneWithRelationsById((int) $id) : null);

        return $this->buildDownloadResponse($attachment, $request);
    }

    public function buildDownloadResponse(?AttachmentMetadata $attachment, Request $request): BinaryFileResponse
    {
        if ($attachment === null) {
            throw new NotFoundHttpException('Attachment not found.');
        }

        if (!$attachment->isDownloadable()) {
            throw new AccessDeniedException('File is not downloadable.');
        }

        $forceDownload = $request->query->get('force-dl', 'true') === 'true';
        $disposition = $forceDownload
            ? ResponseHeaderBag::DISPOSITION_ATTACHMENT
            : ResponseHeaderBag::DISPOSITION_INLINE;

        $canBeDownloaded = $attachment->getEvent();
        if (!$canBeDownloaded instanceof CanBeDownloaded) {
            throw new AccessDeniedException('File is not downloadable.');
        }

        $response = $this->filesystemService->generateBinaryFileResponseForMetadata($attachment);
        $response->setContentDisposition($disposition, $canBeDownloaded->getFilename($attachment->getExtension()));

        return $response;
    }
}
